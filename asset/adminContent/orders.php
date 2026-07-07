<?php
$filterStatus = isset($_GET['status']) ? $_GET['status'] : '';
$filterBranch = isset($_GET['branch']) ? intval($_GET['branch']) : 0;
$filterDate = isset($_GET['date']) ? $_GET['date'] : '';

$branchesResult = $conn->query("SELECT BranchID, BranchName FROM branches ORDER BY BranchID");
$branches = [];
while ($row = $branchesResult->fetch_assoc()) {
    $branches[] = $row;
}

$sql = "
    SELECT 
        o.OrderGroupID, 
        o.OrderDate,
        o.OrderType, 
        o.Status,
        o.CustomerName,
        o.TotalAmount,
        COUNT(oi.ItemID) AS ItemCount,
        b.BranchName,
        u.FullName AS UserName, 
        u.Role AS UserRole
    FROM `order` o
    LEFT JOIN order_items oi ON o.OrderGroupID = oi.OrderGroupID
    LEFT JOIN branches b ON o.BranchID = b.BranchID
    LEFT JOIN `user` u ON o.UserID = u.UserID
    WHERE 1=1
";

$params = [];
$types = "";

if ($filterStatus) {
    $sql .= " AND o.Status = ?";
    $params[] = $filterStatus;
    $types .= "s";
}
if ($filterBranch > 0) {
    $sql .= " AND o.BranchID = ?";
    $params[] = $filterBranch;
    $types .= "i";
}
if ($filterDate) {
    $sql .= " AND DATE(o.OrderDate) = ?";
    $params[] = $filterDate;
    $types .= "s";
}

$sql .= " GROUP BY o.OrderGroupID ORDER BY o.OrderDate DESC LIMIT 100";

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$orders = [];
$totalCompleted = 0;
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
    if ($row['Status'] === 'Completed') {
        $totalCompleted++;
    }
}
$stmt->close();
$conn->close();
?>

<style>
.order-status-badge {
    font-size: 0.8em;
}

.order-card {
    transition: box-shadow 0.2s;
}

.order-card:hover {
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}
</style>

<div class="table-section">
    <div class="table-header">
        <h2><i class="bi bi-receipt-cutoff me-2"></i>Orders Management</h2>
    </div>
    
    <!-- Filters -->
    <form method="GET" class="filter-form mb-4">
        <input type="hidden" name="page" value="orders">
        <select name="status">
            <option value="">All Status</option>
            <option value="Pending" <?php echo $filterStatus === 'Pending' ? 'selected' : ''; ?>>Pending</option>
            <option value="Processing" <?php echo $filterStatus === 'Processing' ? 'selected' : ''; ?>>Processing</option>
            <option value="In-Transit" <?php echo $filterStatus === 'In-Transit' ? 'selected' : ''; ?>>In-Transit</option>
            <option value="Completed" <?php echo $filterStatus === 'Completed' ? 'selected' : ''; ?>>Completed</option>
            <option value="Cancelled" <?php echo $filterStatus === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
        </select>
        <select name="branch">
            <option value="0">All Branches</option>
            <?php foreach ($branches as $b): ?>
                <option value="<?php echo $b['BranchID']; ?>" <?php echo $filterBranch == $b['BranchID'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($b['BranchName']); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="date" value="<?php echo htmlspecialchars($filterDate); ?>">
        <button type="submit" class="btn btn-primary">
            <i class="bi bi-funnel me-1"></i>Filter
        </button>
        <a href="admin.php?page=orders" class="btn btn-secondary">Clear</a>
    </form>

    <!-- Stats Cards -->
    <div class="cards mb-4">
        <div class="card-box">
            <h3><i class="bi bi-list-ul text-primary"></i>Total Orders</h3>
            <p><?php echo count($orders); ?></p>
        </div>
        <div class="card-box">
            <h3><i class="bi bi-check-circle text-success"></i>Completed</h3>
            <p><?php echo $totalCompleted; ?></p>
        </div>
        <div class="card-box">
            <h3><i class="bi bi-clock text-warning"></i>Pending</h3>
            <p><?php echo count(array_filter($orders, fn($o) => $o['Status'] === 'Pending')); ?></p>
        </div>
    </div>

    <!-- Orders Table -->
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Status</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th>Customer</th>
                    <th>Branch</th>
                    <th>Total</th>
                    <th>User</th>
                    <th>Items</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orders)): ?>
                    <tr>
                        <td colspan="9" class="text-center text-muted py-5">
                            <i class="bi bi-inbox display-4 mb-3 opacity-50"></i>
                            <p>No orders found matching your filters.</p>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td class="fw-bold">#<?php echo $order['OrderGroupID']; ?></td>
                            <td>
                                <?php 
                                $statusClass = match($order['Status']) {
                                    'Pending' => 'bg-warning text-dark',
                                    'Processing' => 'bg-info',
                                    'In-Transit' => 'bg-primary',
                                    'Completed' => 'bg-success',
                                    'Cancelled' => 'bg-danger',
                                    default => 'bg-secondary'
                                };
                                ?>
                                <span class="badge <?php echo $statusClass; ?>"><?php echo $order['Status']; ?></span>
                            </td>
                            <td>
                                <span class="badge <?php echo $order['OrderType'] === 'Walk-in' ? 'bg-warning text-dark' : 'bg-info'; ?>">
                                    <?php echo $order['OrderType']; ?>
                                </span>
                            </td>
                            <td><?php echo date('M d, Y H:i', strtotime($order['OrderDate'])); ?></td>
                            <td><?php echo htmlspecialchars($order['CustomerName'] ?? $order['UserName'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($order['BranchName'] ?? 'N/A'); ?></td>
                            <td class="fw-bold text-success">₱<?php echo number_format($order['TotalAmount'], 2); ?></td>
                            <td><small class="text-muted"><?php echo htmlspecialchars($order['UserName']); ?> (<?php echo $order['UserRole']; ?>)</small></td>
                            <td><span class="badge bg-primary"><?php echo $order['ItemCount']; ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="../js/adminScript.js"></script>
