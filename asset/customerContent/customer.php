<?php
require_once '../php/db_connect.php';

$userId = $_SESSION['user_id'];

$productsSql = "
    SELECT p.ProductID, p.ProductName, p.Size, p.Price, SUM(bi.Stock) as TotalStock
    FROM products p
    LEFT JOIN branch_inventory bi ON p.ProductID = bi.ProductID
    GROUP BY p.ProductID
    ORDER BY p.ProductID
";
$productsResult = $conn->query($productsSql);
$products = [];
while ($row = $productsResult->fetch_assoc()) {
    $products[] = $row;
}

$cartCount = 0; // Cart system removed

$groupSql = "
SELECT 
        o.OrderGroupID,
        o.OrderID,
        o.Status,
        o.OrderType,
        o.OrderDate,
        b.BranchName,
        COALESCE(u.FullName, o.CustomerName, 'Customer') AS CustomerDisplayName,
        COUNT(oi.ItemID) AS ItemCount,
        SUM(oi.Subtotal) AS GroupTotal,
        GROUP_CONCAT(CONCAT(p.ProductName, ' x', oi.Quantity) SEPARATOR ', ') AS ProductSummary,
        o.PaymentMethod
    FROM `order` o 
    JOIN order_items oi ON o.OrderGroupID = oi.OrderGroupID
    JOIN products p ON oi.ProductID = p.ProductID
    LEFT JOIN branches b ON o.BranchID = b.BranchID
    LEFT JOIN `user` u ON o.UserID = u.UserID
    WHERE o.UserID = ?
    GROUP BY o.OrderGroupID
    ORDER BY o.OrderDate DESC
    LIMIT 10
";
$groupStmt = $conn->prepare($groupSql);
$groupStmt->bind_param("i", $userId);
$groupStmt->execute();
$groupResult = $groupStmt->get_result();
$orderGroups = [];
while ($row = $groupResult->fetch_assoc()) {
    $orderGroups[] = $row;
}
$groupStmt->close();
?>

<!--- Modal now loaded dynamically via JS -->


<div class="customer-kiosk-main">
    <div class="tab-header d-flex justify-content-between align-items-center">
        <h1 class="fw-bold mb-0"><i class="bi bi-lightning-charge me-2 text-success"></i>Quick Shop</h1>
        <div class="kiosk-tabs">
            <button class="tab-btn active" onclick="switchTab('shop')" id="tab-shop">
                <i class="bi bi-lightning-charge me-1"></i> Shop
            </button>
            <button class="tab-btn" onclick="switchTab('history')" id="tab-history">
                <i class="bi bi-clock-history me-1"></i> History
            </button>
        </div>
    </div>

    <div class="customer-products">
        <?php foreach ($products as $product): ?>
            <div class="customer-product" data-id="<?php echo $product['ProductID']; ?>" data-name="<?php echo htmlspecialchars($product['ProductName'] . ' - ' . $product['Size']); ?>" data-price="<?php echo $product['Price']; ?>" data-max="<?php echo $product['TotalStock']; ?>">
                <div class="icon">⛽</div>
                <h3><?php echo htmlspecialchars($product['Size']); ?> LPG</h3>
                <div class="price">₱<?php echo number_format($product['Price'], 2); ?></div>
                <div class="stock <?php echo $product['TotalStock'] < 10 ? 'low-stock' : ''; ?>">
                    <?php echo $product['TotalStock']; ?> available
                </div>
                <div class="quick-actions">
                    <button type="button" class="btn-qty minus zero" onclick="adjustQty(<?php echo $product['ProductID']; ?>, -1)">−</button>
                    <input type="number" id="qty-<?php echo $product['ProductID']; ?>" value="0" min="0" max="<?php echo $product['TotalStock']; ?>" class="qty-display" onchange="updateCustomerCart()">
                    <button type="button" class="btn-qty plus zero" onclick="adjustQty(<?php echo $product['ProductID']; ?>, 1)">+</button>
                </div>
                <input type="hidden" id="price-<?php echo $product['ProductID']; ?>" value="<?php echo $product['Price']; ?>">
            </div>
        <?php endforeach; ?>
    </div>

</div>

<div style="display: none;">
    <form id="customerOrderForm" action="../php/place_order.php" method="POST">
        <input type="hidden" name="user_role" value="Customer">
        <div id="orderFormInputs"><!-- Dynamic inputs --></div>
    </form>
</div>

<div class="history-table" style="display: none;">
    <h2 class="fw-bold mb-3"><i class="bi bi-clock-history me-2"></i>My Recent Orders</h2>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Order #</th>
                    <th>Total</th>
                    <th>Branch</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($orderGroups)): ?>
                    <tr>
                        <td colspan="11" class="text-center text-muted py-4">No orders yet. Start shopping!</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($orderGroups as $order): ?>
                        <tr class="order-group-row">
                            <td class="fw-semibold">#<?php echo $order['OrderID']; ?></td>
                            <td class="fw-bold">₱<?php echo number_format($order['GroupTotal'], 2); ?></td>
                            <td><?php echo htmlspecialchars($order['BranchName']); ?></td>
                            <td>
                                <span class="badge status-badge bg-<?php echo $order['Status'] === 'Completed' ? 'success' : ($order['Status'] === 'Pending' ? 'warning text-dark' : ($order['Status'] === 'Cancelled' ? 'danger' : 'primary')); ?>">
                                    <?php echo htmlspecialchars($order['Status']); ?>
                                </span>
                            </td>
                            <td class="text-muted small"><?php echo date('M d, Y h:i A', strtotime($order['OrderDate'])); ?></td>
                            <td>
                                <?php if ($order['Status'] === 'Pending'): ?>
                                    <div>
                                        <!-- <input type="hidden" name="groupId" value="<?php echo $order['OrderGroupID']; ?>"> -->
                                        <!-- <input type="hidden" name="action" value="customer_cancel"> -->
                                        <button data-bs-toggle="collapse" data-bs-target="#order-<?php echo $order['OrderGroupID']; ?>" class="btn btn-sm btn-outline-success" type="button"><i class="bi bi-eye"></i></button>
                <button onclick="cancelOrderModal('<?php echo $order['OrderGroupID']; ?>');" class="btn btn-sm btn-outline-danger" type="button" title="Cancel Order">Cancel</button>
                                    </div>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr class="order-group-details collapse" id="order-<?php echo $order['OrderGroupID']; ?>">
                            <td colspan="8">
                                <div class="order-detail-inner">
                                    <small class="text-muted">Order Details:</small>
                                    <p class="mb-0"><?php echo htmlspecialchars($order['ProductSummary']); ?></p>
                                    <p class="mb-0"><?php echo htmlspecialchars($order['OrderType']); ?></p>
                                    <p class="mb-0"><?php echo $order['PaymentMethod'] ? htmlspecialchars($order['PaymentMethod']) : 'Not set'; ?></p>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>