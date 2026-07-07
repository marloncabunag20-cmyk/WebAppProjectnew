<?php
session_start();
require_once __DIR__ . '/../../php/db_connect.php';

$orderGroupId = $_GET['id'] ?? 0;
$userId = $_SESSION['user_id'] ?? 0;

// Fetch order details
$orderSql = "
    SELECT o.*, b.BranchName, u.FullName
    FROM `order` o
    LEFT JOIN branches b ON o.BranchID = b.BranchID
    LEFT JOIN `user` u ON o.UserID = u.UserID
    WHERE o.OrderGroupID = ? AND u.UserID = ?
";
$stmt = $conn->prepare($orderSql);
$stmt->bind_param("ii", $orderGroupId, $userId);
$stmt->execute();
$orderResult = $stmt->get_result();
$order = $orderResult->fetch_assoc();

$stmt->close();

// Fetch order items
$itemsSql = "
    SELECT oi.*, p.ProductName, p.Size
    FROM order_items oi
    JOIN products p ON oi.ProductID = p.ProductID
    WHERE oi.OrderGroupID = ?
";
$itemsStmt = $conn->prepare($itemsSql);
$itemsStmt->bind_param("i", $orderGroupId);
$itemsStmt->execute();
$itemsResult = $itemsStmt->get_result();
$items = [];
while ($row = $itemsResult->fetch_assoc()) {
    $items[] = $row;
}
$itemsStmt->close();
$conn->close();
?>

<?php if ($order): ?>
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle me-2"></i>
        Are you sure you want to cancel this order? <strong>This action cannot be undone.</strong>
    </div>

    <div class="order-details mb-4">
        <h6 class="fw-bold mb-3"><i class="bi bi-info-circle me-2"></i>Order Details:</h6>
        <div class="row g-3">
            <div class="col-md-6">
                <table class="table table-sm table-borderless">
                    <tr>
                        <th class="small fw-bold">Order ID:</th>
                        <td class="small">#<?php echo $order['OrderID']; ?></td>
                    </tr>
                    <tr>
                        <th class="small fw-bold">Date:</th>
                        <td class="small"><?php echo date('M d, Y h:i A', strtotime($order['OrderDate'])); ?></td>
                    </tr>
                    <tr>
                        <th class="small fw-bold">Status:</th>
                        <td><span class="badge bg-warning text-dark fs-6"><?php echo $order['Status']; ?></span></td>
                    </tr>
                </table>
            </div>
            <div class="col-md-6">
                <table class="table table-sm table-borderless">
                    <tr>
                        <th class="small fw-bold">Branch:</th>
                        <td class="small"><?php echo htmlspecialchars($order['BranchName'] ?? 'N/A'); ?></td>
                    </tr>
                    <tr>
                        <th class="small fw-bold">Total:</th>
                        <td class="h6 fw-bold text-danger">₱<?php echo number_format($order['TotalAmount'], 2); ?></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="order-items mb-4">
        <h6 class="fw-bold mb-3"><i class="bi bi-list-ul me-2"></i>Items (<?php echo count($items); ?>):</h6>
        <?php if (!empty($items)): ?>
            <div class="table-responsive">
                <table class="table table-sm">
                    <thead class="table-light">
                        <tr>
                            <th>Product</th>
                            <th class="text-end">Qty</th>
                            <th class="text-end">Price</th>
                            <th class="text-end">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td>
                                    <small><?php echo htmlspecialchars($item['ProductName'] . ' - ' . $item['Size']); ?></small>
                                </td>
                                <td class="text-end"><strong><?php echo $item['Quantity']; ?>x</strong></td>
                                <td class="text-end small text-muted">₱<?php echo number_format($item['UnitPrice'], 2); ?></td>
                                <td class="text-end small fw-bold">₱<?php echo number_format($item['Subtotal'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="alert alert-info">No items found for this order.</div>
        <?php endif; ?>
    </div>

    <form id="cancelOrderForm" onsubmit="submitCancelOrder(event)">
        <input type="hidden" name="order_group_id" value="<?php echo $orderGroupId; ?>">
        <div class="mb-4">
            <label for="cancelReason" class="form-label fw-bold">Reason for cancellation <span class="text-danger">*</span></label>
            <textarea class="form-control" id="cancelReason" name="cancel_reason" rows="4"
                placeholder="e.g., Changed my mind, Wrong address, Order too expensive, Other customer needs..."
                required maxlength="500"></textarea>
            <div class="form-text">Maximum 500 characters. This helps us improve service.</div>
        </div>

        <div id="cancelOrderMessage" class="alert mt-3" style="display: none;"></div>

        <div class="d-md-flex gap-2 justify-content-between">
            <div class="d-grid d-md-none">
                <button type="button" class="btn btn-secondary btn-lg" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-2"></i>Cancel
                </button>
            </div>
            <div class="d-grid flex-grow-1 d-md-block">
                <button type="submit" class="btn btn-danger btn-lg w-100 w-md-auto">
                    <i class="bi bi-x-octagon me-2"></i>Confirm Cancellation
                </button>
            </div>
        </div>
    </form>

    <script>
        // Focus on textarea when modal loads
        document.getElementById('cancelReason').focus();
    </script>

<?php else: ?>
    <div class="alert alert-danger p-4">


        <h4 class="alert-heading mb-3"><i class="bi bi-exclamation-octagon me-2"></i>Order Not Found</h4>
        <p class="mb-4">The requested order could not be loaded. It may have been already cancelled, deleted, or you don't have access to it.</p>
        <div class="text-center">
            <button type="button" class="btn btn-outline-secondary" onclick="bootstrap.Modal.getInstance(document.getElementById('cancelOrderModal')).hide()">
                <i class="bi bi-arrow-left me-2"></i>Back to Orders
            </button>
        </div>
    </div>
<?php endif; ?>