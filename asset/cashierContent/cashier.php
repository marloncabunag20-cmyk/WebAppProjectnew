<?php

require_once '../php/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Cashier') {
    header("Location: ../index.html");
    exit();
}

$cashierId = $_SESSION['user_id'];
$branchId = $_SESSION['branch_id'] ?? null;
$branchName = $_SESSION['branch_name'] ?? 'Unknown Branch';

if (!$branchId) {
    exit();
}

// Products for quick sell (unchanged)
$productsSql = "SELECT p.ProductID, p.ProductName, p.Size, p.Price, bi.Stock FROM products p JOIN branch_inventory bi ON p.ProductID = bi.ProductID WHERE bi.BranchID = ? ORDER BY p.ProductID";
$productsStmt = $conn->prepare($productsSql);
$productsStmt->bind_param("i", $branchId);
$productsStmt->execute();
$productsResult = $productsStmt->get_result();
$products = [];
while ($row = $productsResult->fetch_assoc()) {
    $products[] = $row;
}
$productsStmt->close();

// Today's Orders
$today = date('Y-m-d');
$ordersSql = "SELECT o.OrderGroupID,MIN(o.OrderDate) as OrderDate,o.OrderType,COUNT(oi.ItemID) AS ItemCount,SUM(oi.Subtotal) AS OrderTotal,GROUP_CONCAT(DISTINCT CONCAT(p.ProductName, ' - ', p.Size, ' (x', oi.Quantity, ')') SEPARATOR ', ') AS ProductSummary,MAX(o.Status) as OrderStatus,GROUP_CONCAT(DISTINCT COALESCE(u.FullName, o.CustomerName) SEPARATOR ', ') AS CustomerNames,o.CustomerName FROM `order` o JOIN order_items oi ON o.OrderGroupID = oi.OrderGroupID JOIN products p ON oi.ProductID = p.ProductID LEFT JOIN `user` u ON o.UserID = u.UserID WHERE o.BranchID = ? AND DATE(o.OrderDate) = ? GROUP BY o.OrderGroupID, o.OrderType, o.CustomerName ORDER BY MIN(o.OrderDate) DESC";
$ordersStmt = $conn->prepare($ordersSql);
$ordersStmt->bind_param("is", $branchId, $today);
$ordersStmt->execute();
$ordersResult = $ordersStmt->get_result();

$todaysOrders = [];
$todaysTotal = 0;
$walkinTotal = 0;
$onlineTotal = 0;
$pendingCount = 0;
while ($row = $ordersResult->fetch_assoc()) {
    $todaysOrders[] = $row;
    $todaysTotal += $row['OrderTotal'];
    if ($row['OrderType'] === 'Walk-in') {
        $walkinTotal += $row['OrderTotal'];
    } else {
        $onlineTotal += $row['OrderTotal'];
    }
    if ($row['OrderStatus'] === 'Pending') {
        $pendingCount++;
    }
}
$ordersStmt->close();

$conn->close();
?>

<div class="kiosk-tabs">
    <button class="tab-btn active" onclick="switchTab('sell')" id="tab-sell">
        <i class="bi bi-lightning-charge me-1"></i>Quick Sell
    </button>
    <button class="tab-btn" onclick="switchTab('orders')" id="tab-orders">
        <i class="bi bi-list-check me-1"></i>Today's Order
        <?php if ($pendingCount > 0): ?>
            <span class="badge-count pulse"><?php echo $pendingCount; ?></span>
        <?php endif; ?>
    </button>
</div>

<div class="tab-content active" id="content-sell">
    <div class="stats-cards">
        <div class="stat-card">
            <h4>Orders Today</h4>
            <div class="value"><?php echo count($todaysOrders); ?></div>
        </div>
        <div class="stat-card">
            <h4>Total Sales</h4>
            <div class="value">₱<?php echo number_format($todaysTotal, 0); ?></div>
        </div>
        <div class="stat-card">
            <h4>Walk-in</h4>
            <div class="value">₱<?php echo number_format($walkinTotal, 0); ?></div>
        </div>
        <div class="stat-card">
            <h4>Online</h4>
            <div class="value">₱<?php echo number_format($onlineTotal, 0); ?></div>
        </div>
    </div>
    <!-- Quick sell products & form unchanged -->
    <h2 style="color: #FF6600; margin: 25px 0 15px;"><i class="bi bi-lightning-charge me-2"></i>Quick Sell</h2>
    <div class="kiosk-products">
        <?php foreach ($products as $product): ?>
            <div class="kiosk-product" data-id="<?php echo $product['ProductID']; ?>" data-name="<?php echo htmlspecialchars($product['ProductName'] . ' - ' . $product['Size']); ?>" data-price="<?php echo $product['Price']; ?>" data-stock="<?php echo $product['Stock']; ?>">
                <div class="icon">⛽</div>
                <h3><?php echo htmlspecialchars($product['Size']); ?> LPG</h3>
                <div class="price">₱<?php echo number_format($product['Price'], 2); ?></div>
                <div class="stock <?php echo $product['Stock'] < 10 ? 'low-stock' : ''; ?>">Stock: <?php echo $product['Stock']; ?></div>
                <div class="quick-actions">
                    <button class="btn-qty" data-id="<?php echo $product['ProductID']; ?>" data-delta="-1">−</button>
                    <input type="number" id="qty-<?php echo $product['ProductID']; ?>" value="0" min="0" max="<?php echo $product['Stock']; ?>" class="qty-display" onchange="updateWalkin()">
                    <button class="btn-qty" data-id="<?php echo $product['ProductID']; ?>" data-delta="1">+</button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <!-- <form action="../php/walkin_order.php" method="POST" id="walkinForm" class="place-order-bar" onsubmit="return confirm('Place walk-in order for ₱' + document.getElementById('barTotal').textContent + '?')"> -->
    <form action="../php/walkin_order.php" method="POST" id="walkinForm" class="place-order-bar" onsubmit="showWalkinConfirm(event, this); return false;">
        <div id="walkinFormInputs"></div>
        <div class="place-order-info">
            <input type="text" name="customerName" class="form-control" placeholder="Customer Name (optional)">
            <div>
                <!-- <label for="walkinPayment" class="form-label small text-white mb-1" style="font-size: 0.8rem;">Payment:</label> -->
                <select id="walkinPayment" class="form-select form-select-sm" style="width: 180px; font-size: 0.85rem;" onchange="updateWalkin()">
                    <option value="">Select Payment</option>
                    <option value="CASH">CASH</option>
                    <option value="CASH ON DELIVERY">CASH ON DELIVERY</option>
                    <option value="GCASH" disabled>GCASH (coming soon)</option>
                    <option value="PAYMAYA" disabled>PAYMAYA (coming soon)</option>
                </select>
            </div>
            <div class="place-order-summary">
                <span class="item-count"><span id="barItemCount">0</span> item(s)</span>
                <span class="bar-total" id="barTotal">₱0.00</span>
            </div>
        </div>
        <button type="submit" class="btn-place-order" id="btnPlaceOrder" disabled>
            <i class="bi bi-check2-circle me-2"></i>Place Order
        </button>
    </form>
    <!-- <form action="../php/walkin_order.php" method="POST" id="walkinForm" class="place-order-bar" onsubmit="return confirm('Place walk-in order for ₱' + document.getElementById('barTotal').textContent + '?')">
            <div id="walkinFormInputs"></div>
            <div class="place-order-info">
                <input type="text" name="customerName" class="form-control" placeholder="Customer Name (optional)">
                <div class="place-order-summary">
                    <span class="item-count"><span id="barItemCount">0</span> item(s)</span>
                    <span class="bar-total" id="barTotal">₱0.00</span>
                </div>
            </div>
            <button type="submit" class="btn-place-order" id="btnPlaceOrder" disabled>
                <i class="bi bi-check2-circle me-2"></i>Place Order
            </button>
        </form> -->
</div>

<div class="tab-content" id="content-orders">
    <div class="orders-header">
        <h2><i class="bi bi-list-check me-2"></i>Today's Orders — <?php echo htmlspecialchars($branchName); ?></h2>
        <?php if ($pendingCount > 0): ?>
            <span class="badge-count pulse"><?php echo $pendingCount; ?> pending orders</span>
        <?php endif; ?>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Products</th>
                    <th>Items</th>
                    <th>Total</th>
                    <th>Customer</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($todaysOrders)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center; padding: 30px;">No order today.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($todaysOrders as $order): ?>
                        <tr class="group-row <?php echo $order['OrderStatus'] === 'Pending' ? 'pending-order' : ''; ?>"
                            data-bs-toggle="collapse" data-bs-target="#details-<?php echo $order['OrderGroupID']; ?>">
                            <td class="fw-bold">#<?php echo $order['OrderGroupID']; ?></td>
                            <td class="product-list" style="max-width: 250px;" title="<?php echo htmlspecialchars($order['ProductSummary']); ?>">
                                <?php echo htmlspecialchars($order['ProductSummary']); ?>
                            </td>
                            <td><?php echo $order['ItemCount']; ?></td>
                            <td class="fw-bold text-success">₱<?php echo number_format($order['OrderTotal'], 2); ?></td>
                            <td><?php echo htmlspecialchars($order['CustomerNames'] ?: $order['CustomerName']); ?></td>
                            <td>
                                <span class="badge bg-<?php echo $order['OrderType'] === 'Walk-in' ? 'warning text-dark' : 'info'; ?>">
                                    <?php echo $order['OrderType']; ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-<?php echo $order['OrderStatus'] === 'Completed' ? 'success' : ($order['OrderStatus'] === 'Pending' ? 'warning text-dark' : 'primary'); ?>">
                                    <?php echo $order['OrderStatus']; ?>
                                </span>
                            </td>
                            <td>
                                <form action="../php/process_order.php" method="POST" style="display:inline;">
                                    <input type="hidden" name="groupId" value="<?php echo $order['OrderGroupID']; ?>">
                                    <input type="hidden" name="action" value="order_update">
                                    <?php if ($order['OrderStatus'] === 'Pending'): ?>
                                        <button name="status" value="Processing" class="btn btn-success btn-sm rounded-pill">Accept Order</button>
                                    <?php elseif ($order['OrderStatus'] === 'Processing'): ?>
                                        <button name="status" value="In-Transit" class="btn btn-info btn-sm rounded-pill">Ship Order</button>
                                    <?php elseif ($order['OrderStatus'] === 'In-Transit'): ?>
                                        <button name="status" value="Completed" class="btn btn-success btn-sm rounded-pill">Complete Order</button>
                                    <?php endif; ?>
                                </form>
                            </td>
                        </tr>
                        <!-- Expandable Details Row -->
                        <tr class="collapse" id="details-<?php echo $order['OrderGroupID']; ?>">
                            <td colspan="8">
                                <div class="p-3 bg-light">
                                    <strong>Full Items:</strong> <?php echo htmlspecialchars($order['ProductSummary']); ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>