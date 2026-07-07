<?php
require_once '../php/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Cashier') {
    header("Location: ../index.html");
    exit();
}
$pendingSql = "SELECT o.OrderGroupID, o.OrderID, MIN(o.OrderDate) as OrderDate, COUNT(oi.ItemID) as ItemCount, SUM(oi.Subtotal) as OrderTotal, GROUP_CONCAT(DISTINCT CONCAT(p.ProductName, ' - ', p.Size, ' (x', oi.Quantity, ')') SEPARATOR ', ') AS ItemsSummary, GROUP_CONCAT(DISTINCT COALESCE(u.FullName, o.CustomerName) SEPARATOR ', ') AS CustomerNames, GROUP_CONCAT(DISTINCT CONCAT(u.HouseNumber, ', ', u.Street, ', ', u.Barangay, ', ', u.City) SEPARATOR ' | ') AS Addresses FROM `order` o JOIN order_items oi ON o.OrderGroupID = oi.OrderGroupID JOIN products p ON oi.ProductID = p.ProductID LEFT JOIN `user` u ON o.UserID = u.UserID WHERE o.BranchID = ? AND o.Status = 'Pending' AND o.OrderType = 'Online' GROUP BY o.OrderGroupID ORDER BY MIN(o.OrderDate) ASC";
$pendingStmt = $conn->prepare($pendingSql);
$pendingStmt->bind_param("i", $branchId);
$pendingStmt->execute();
$pendingResult = $pendingStmt->get_result();
$pendingOrders = [];
while ($row = $pendingResult->fetch_assoc()) {
    $pendingOrders[] = $row;
}
$pendingStmt->close();
?>
<div class="sidebar-section">
    <div class="sidebar-header">
        <h3><i class="bi bi-bell-fill me-2"></i>Incoming Order/s</h3>
        <?php if (count($pendingOrders) > 0): ?>
            <span class="badge-count pulse"><?php echo count($pendingOrders); ?></span>
        <?php endif; ?>
    </div>
    <div class="sidebar-content">
        <?php if (empty($pendingOrders)): ?>
            <div class="empty-orders">
                <i class="bi bi-inbox text-muted" style="font-size: 2.5rem;"></i>
                <p>No new order/s</p>
            </div>
        <?php else: ?>
            <?php foreach ($pendingOrders as $order): ?>
                <div class="order-card group-card">
                    <div class="order-card-header">
                        <span class="order-id">Order #<?php echo htmlspecialchars($order['OrderID'] ?? 'N/A'); ?></span>
                        <span class="order-time"><?php echo date('h:i A', strtotime($order['OrderDate'])); ?></span>
                    </div>
                    <div class="order-card-body">
                        <p class="product-name small"><?php echo htmlspecialchars(substr($order['ItemsSummary'], 0, 80)) . '...'; ?></p>
                        <div class="group-total mb-2">₱<?php echo number_format($order['OrderTotal'], 2); ?> (<?php echo $order['ItemCount']; ?> items)</div>
                        <p class="customer-info"><i class="bi bi-person me-1"></i><?php echo htmlspecialchars($order['CustomerNames']); ?></p>
                        <?php if ($order['Addresses']): ?>
                            <p class="address-info small"><i class="bi bi-geo-alt me-1"></i><?php echo htmlspecialchars(substr($order['Addresses'], 0, 60)); ?></p>
                        <?php endif; ?>
                    </div>
                    <form action="../php/process_order.php" method="POST" class="order-card-action">
                        <input type="hidden" name="groupId" value="<?php echo $order['OrderGroupID']; ?>">
                        <input type="hidden" name="action" value="accept_order">
                        <button name="status" value="Processing" class="btn btn-warning btn-sm w-100">
                            <i class="bi bi-check-circle me-1"></i>Accept Order</button>
                    </form>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Walk-in unchanged -->
<div class="sidebar-section walkin-panel">
    <!-- Walk-in panel unchanged for brevity -->
    <div class="sidebar-header">
        <h3><i class="bi bi-cart-plus me-2"></i>Walk-in Order</h3>
        <span class="badge-count" id="walkinCount">0</span>
    </div>
    <div class="sidebar-content">
        <!-- Recent Walk-in Orders -->
        <div class="recent-walkins mb-3">
            <h6 class="mb-2"><i class="bi bi-receipt me-1"></i>Recent Walk-ins</h6>
            <?php
            // Query recent walk-in orders for this branch (last 24h, limit 5)
            $recentWalkinsSql = "SELECT o.OrderGroupID, o.OrderID, o.OrderDate, o.TotalAmount, o.CustomerName,
                            GROUP_CONCAT(CONCAT(p.ProductName, ' ', p.Size, ' (x', oi.Quantity, ')') SEPARATOR ', ') as ItemsSummary,
                            COUNT(oi.ItemID) as ItemCount
                            FROM `order` o 
                            JOIN order_items oi ON o.OrderGroupID = oi.OrderGroupID 
                            JOIN products p ON oi.ProductID = p.ProductID 
                            WHERE o.BranchID = ? AND o.OrderType = 'Walk-in' AND o.Status = 'Completed'
                            AND o.OrderDate > DATE_SUB(NOW(), INTERVAL 1 DAY)
                            GROUP BY o.OrderGroupID 
                            ORDER BY o.OrderDate DESC LIMIT 5";
            $recentStmt = $conn->prepare($recentWalkinsSql);
            $recentStmt->bind_param("i", $branchId);
            $recentStmt->execute();
            $recentResult = $recentStmt->get_result();

            if ($recentResult->num_rows === 0) {
                echo '<p class="text-muted text-center small mb-0">No recent walk-ins</p>';
            } else {
                while ($row = $recentResult->fetch_assoc()) {
                    echo '<div class="walkin-order-card mb-2 p-2 bg-light rounded">';
                    echo '<div class="small"><strong>#' . htmlspecialchars($row['OrderID']) . '</strong> <span class="float-end">' . date('H:i', strtotime($row['OrderDate'])) . '</span></div>';
                    echo '<div class="small text-truncate" style="max-width: 200px;" title="' . htmlspecialchars($row['ItemsSummary']) . '">' . htmlspecialchars(substr($row['ItemsSummary'], 0, 60)) . '...</div>';
                    echo '<div class="small"><span class="float-start">' . $row['ItemCount'] . ' items</span> <strong class="float-end text-success">₱' . number_format($row['TotalAmount'], 2) . '</strong></div>';
                    if ($row['CustomerName']) {
                        echo '<div class="small text-muted">' . htmlspecialchars($row['CustomerName']) . '</div>';
                    }
                    echo '</div>';
                }
            }
            $recentStmt->close();
            ?>
        </div>

        <!-- Current Walk-in Cart -->
        <div id="walkinItems" class="walkin-items">
            <p class="text-muted text-center small">Select products from Quick Sell</p>
        </div>
        <div class="walkin-total">
            <span>Total:</span>
            <strong id="walkinTotal">₱0.00</strong>
        </div>
    </div>
</div>