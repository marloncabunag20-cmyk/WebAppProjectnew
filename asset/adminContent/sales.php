<?php

$filterBranch = isset($_GET['branch']) ? intval($_GET['branch']) : 0;
$filterType = isset($_GET['type']) ? $_GET['type'] : '';
$filterDate = isset($_GET['date']) ? $_GET['date'] : '';
$filterStatus = isset($_GET['status']) ? $_GET['status'] : '';

$branchesResult = $conn->query("SELECT BranchID, BranchName FROM branches ORDER BY BranchID");
$branches = [];
while ($row = $branchesResult->fetch_assoc()) {
    $branches[] = $row;
}

// Grouped orders query
$groupSql = "
    SELECT 
        o.OrderGroupID, 
        MIN(o.OrderDate) as OrderDate,
        o.OrderType, 
        o.Status,
        o.CustomerName,
        o.BranchID,
        b.BranchName, 
        u.FullName AS UserName, 
        u.Role AS UserRole,
        SUM(oi.Subtotal) AS OrderTotal,
        COUNT(oi.ItemID) AS ItemCount,
        GROUP_CONCAT(DISTINCT CONCAT(p.ProductName, ' - ', p.Size, ' (x', oi.Quantity, ')') SEPARATOR ', ') AS ItemsSummary
FROM `order` o
    JOIN order_items oi ON o.OrderGroupID = oi.OrderGroupID
    JOIN products p ON oi.ProductID = p.ProductID
    LEFT JOIN branches b ON o.BranchID = b.BranchID
    LEFT JOIN `user` u ON o.UserID = u.UserID
WHERE 1=1
";
$groupParams = [];

$groupTypes = "";
if ($filterBranch > 0) {
    $groupSql .= " AND o.BranchID = ?";
    $groupParams[] = $filterBranch;
    $groupTypes .= "i";
}
if ($filterType) {
    $groupSql .= " AND o.OrderType = ?";
    $groupParams[] = $filterType;
    $groupTypes .= "s";
}
if ($filterStatus) {
    $groupSql .= " AND o.Status = ?";
    $groupParams[] = $filterStatus;
    $groupTypes .= "s";
}
if ($filterDate) {
    $groupSql .= " AND DATE(o.OrderDate) = ?";
    $groupParams[] = $filterDate;
    $groupTypes .= "s";
}
$groupSql .= " GROUP BY o.OrderGroupID, o.OrderType, o.CustomerName, o.BranchID, b.BranchName, u.FullName, u.Role ORDER BY MIN(o.OrderDate) DESC LIMIT 200";

$groupStmt = $conn->prepare($groupSql);
if (!empty($groupParams)) {
    $groupStmt->bind_param($groupTypes, ...$groupParams);
}
$groupStmt->execute();
$groupResult = $groupStmt->get_result();

// Completed revenue totals (independent of filters)
$revenueSql = "SELECT COUNT(DISTINCT o.OrderGroupID) as total_orders, SUM(oi.Subtotal) as total_revenue FROM `order` o JOIN order_items oi ON o.OrderGroupID = oi.OrderGroupID WHERE o.Status = 'Completed'";
$revenueResult = $conn->query($revenueSql);
$revenueRow = $revenueResult->fetch_assoc();
$totalRevenue = $revenueRow['total_revenue'] ?? 0;
$totalOrders = $revenueRow['total_orders'] ?? 0;

$orderGroups = [];
$groupResult->data_seek(0); // Reset result for list
while ($groupRow = $groupResult->fetch_assoc()) {
    $orderGroups[] = $groupRow;
}


// Fetch items for all groups
$itemsSql = "
    SELECT oi.OrderGroupID, p.ProductName, p.Size, oi.Quantity, oi.Subtotal,
           o.CustomerName, b.BranchName, u.FullName AS UserName, u.Role AS UserRole,
           o.OrderDate, u.HouseNumber, u.Street, u.Barangay, u.City, u.Province, u.ZipCode
FROM order_items oi
JOIN `order` o ON oi.OrderGroupID = o.OrderGroupID
    JOIN products p ON oi.ProductID = p.ProductID
    LEFT JOIN branches b ON o.BranchID = b.BranchID
    LEFT JOIN `user` u ON o.UserID = u.UserID
    WHERE 1=1
";
$itemsParams = [];

$itemsTypes = "";
if ($filterBranch > 0) {
    $itemsSql .= " AND o.BranchID = ?";
    $itemsParams[] = $filterBranch;
    $itemsTypes .= "i";
}
if ($filterType) {
    $itemsSql .= " AND o.OrderType = ?";
    $itemsParams[] = $filterType;
    $itemsTypes .= "s";
}
if ($filterStatus) {
    $itemsSql .= " AND o.Status = ?";
    $itemsParams[] = $filterStatus;
    $itemsTypes .= "s";
}
if ($filterDate) {
    $itemsSql .= " AND DATE(o.OrderDate) = ?";
    $itemsParams[] = $filterDate;
    $itemsTypes .= "s";
}
$itemsSql .= " ORDER BY o.OrderDate DESC, oi.Subtotal DESC";

$itemsStmt = $conn->prepare($itemsSql);
if (!empty($itemsParams)) {
    $itemsStmt->bind_param($itemsTypes, ...$itemsParams);
}
$itemsStmt->execute();
$itemsResult = $itemsStmt->get_result();

$allItems = [];
while ($itemRow = $itemsResult->fetch_assoc()) {
    $allItems[$itemRow['OrderGroupID']][] = $itemRow;
}
$itemsStmt->close();
$groupStmt->close();
$conn->close();
?>

<style>
    .order-group-row {
        cursor: pointer;
    }

    .order-group-row:hover {
        background-color: #f8f9fa;
    }

    .items-collapse {
        margin-top: 10px;
    }

    .group-summary {
        font-weight: bold;
    }
</style>

<div class="table-section">
    <div class="table-header">
        <h2><i class="bi bi-funnel me-2"></i>Filters</h2>
    </div>
    <form method="GET" class="filter-form">
        <input type="hidden" name="page" value="sales">
        <select name="branch">
            <option value="0">All Branches</option>
            <?php foreach ($branches as $b): ?>
                <option value="<?php echo $b['BranchID']; ?>" <?php echo $filterBranch == $b['BranchID'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($b['BranchName']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <select name="type">
            <option value="">All Types</option>
            <option value="Online" <?php echo $filterType === 'Online' ? 'selected' : ''; ?>>Online</option>
            <option value="Walk-in" <?php echo $filterType === 'Walk-in' ? 'selected' : ''; ?>>Walk-in</option>
        </select>
        <select name="status">
            <option value="">All Status</option>
            <option value="Pending" <?php echo $filterStatus === 'Pending' ? 'selected' : ''; ?>>Pending</option>
            <option value="Processing" <?php echo $filterStatus === 'Processing' ? 'selected' : ''; ?>>Processing</option>
            <option value="In-Transit" <?php echo $filterStatus === 'In-Transit' ? 'selected' : ''; ?>>In-Transit</option>
            <option value="Completed" <?php echo $filterStatus === 'Completed' ? 'selected' : ''; ?>>Completed</option>
            <option value="Cancelled" <?php echo $filterStatus === 'Cancelled' ? 'selected' : ''; ?>>

        </select>
        <input type="date" name="date" value="<?php echo htmlspecialchars($filterDate); ?>">
        <button type="submit" class="btn btn-primary"><i class="bi bi-funnel me-1"></i>Apply</button>
        <a href="admin.php?page=sales" class="btn btn-secondary">Clear</a>
    </form>
</div>

<div class="cards" style="margin-bottom: 20px;">
    <div class="card-box">
        <h3><i class="bi bi-receipt text-primary"></i> Total Orders</h3>
        <p><?php echo $totalOrders; ?></p>
    </div>
    <div class="card-box">
        <h3><i class="bi bi-currency-dollar text-success"></i> Total Revenue</h3>
        <p>₱<?php echo number_format($totalRevenue, 2); ?></p>
    </div>
</div>

<div class="table-section">
    <div class="table-header">
        <h2><i class="bi bi-list me-2"></i>Order List</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Items #</th>
                    <th>Branch</th>
                    <th>Customer</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orderGroups)): ?>
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">No orders found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orderGroups as $group):
                        $items = $allItems[$group['OrderGroupID']] ?? [];
                    ?>
                        <tr class="order-group-row" data-bs-toggle="collapse" data-bs-target="#collapse-<?php echo $group['OrderGroupID']; ?>" style="cursor: pointer;">
                            <td class="fw-semibold">#<?php echo $group['OrderGroupID']; ?> <i class="bi bi-chevron-down ms-2"></i></td>
                            <td>
                                <?php if ($group['OrderType'] === 'Walk-in'): ?>
                                    <span class="badge bg-warning text-dark">WALK-IN</span>
                                <?php else: ?>
                                    <span class="badge bg-info">ONLINE</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php 
                                $statusClass = match($group['Status']) {
                                    'Pending' => 'bg-warning text-dark',
                                    'Processing' => 'bg-info',
                                    'In-Transit' => 'bg-primary',
                                    'Completed' => 'bg-success',
                                    'Cancelled' => 'bg-danger',
                                    default => 'bg-secondary'
                                };
                                ?>
                                <span class="badge <?php echo $statusClass; ?>"><?php echo htmlspecialchars($group['Status']); ?></span>
                            </td>
                            <td class="fw-bold group-summary">₱<?php echo number_format($group['OrderTotal'], 2); ?></td>
                            <td><?php echo $group['ItemCount']; ?></td>
                            <td><?php echo htmlspecialchars($group['BranchName'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($group['CustomerName'] ?? $group['UserName'] ?? '—'); ?></td>
                            <td><small><?php echo htmlspecialchars($group['UserName']); ?> (<?php echo $group['UserRole']; ?>)</small></td>
                            <td class="text-muted small"><?php echo date('M d, Y h:i A', strtotime($group['OrderDate'])); ?></td>
                        </tr>
                        <tr>
                            <td colspan="8" class="p-0">
                                <div class="collapse" id="collapse-<?php echo $group['OrderGroupID']; ?>">
                                    <div class="items-collapse card card-body p-3">
                                        <?php if (empty($items)): ?>
                                            <p class="text-muted mb-0">No items for this order.</p>
                                        <?php else: ?>
                                            <table class="table table-sm mb-0">
                                                <thead>
                                                    <tr>
                                                        <th>Product</th>
                                                        <th>Size</th>
                                                        <th>Qty</th>
                                                        <th>Subtotal</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($items as $item): ?>
                                                        <tr>
                                                            <td><?php echo htmlspecialchars($item['ProductName']); ?></td>
                                                            <td><?php echo htmlspecialchars($item['Size']); ?></td>
                                                            <td><?php echo $item['Quantity']; ?></td>
                                                            <td>₱<?php echo number_format($item['Subtotal'], 2); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script src="../js/adminScript.js"></script>