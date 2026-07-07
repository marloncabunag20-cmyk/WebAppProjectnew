<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'db_connect.php';

$conn->autocommit(FALSE);

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Cashier') {
    header("Location: ../index.html");
    exit();
}

$cashierId = $_SESSION['user_id'];
$branchId = $_SESSION['branch_id'] ?? null;

if (!$branchId) {
    echo "<script>alert('No branch assigned.'); window.location.href='../page/cashierPage.php';</script>";
    exit();
}

$productIds = $_POST['productId'] ?? [];
$quantities = $_POST['quantity'] ?? [];
$prices = $_POST['price'] ?? [];
$customerName = trim($_POST['customerName'] ?? '');

if (empty($productIds) || !is_array($productIds)) {
    echo "<script>alert('No products selected.'); window.location.href='../page/cashierPage.php';</script>";
    exit();
}

// Filter only items with quantity > 0
$items = [];
$totalAmount = 0;
for ($i = 0; $i < count($productIds); $i++) {
    $qty = intval($quantities[$i] ?? 0);
    if ($qty > 0) {
        $pid = intval($productIds[$i]);
        $price = floatval($prices[$i]);
        $items[] = [
            'productId' => $pid,
            'quantity' => $qty,
            'price' => $price,
            'total' => $qty * $price
        ];
        $totalAmount += $qty * $price;
    }
}

if (empty($items)) {
    echo "<script>alert('No valid items to process.'); window.location.href='../page/cashierPage.php';</script>";
    exit();
}

// Validate stock for all items
$stockErrors = [];
foreach ($items as $item) {
    $checkSql = "SELECT Stock FROM branch_inventory WHERE BranchID = ? AND ProductID = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("ii", $branchId, $item['productId']);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    $stock = $checkResult->fetch_assoc()['Stock'] ?? 0;
    $checkStmt->close();

    if ($item['quantity'] > $stock) {
        $stockErrors[] = "Product ID {$item['productId']}: requested {$item['quantity']} but only {$stock} available.";
    }
}

if (!empty($stockErrors)) {
    $errorMsg = implode("\\n", $stockErrors);
    echo "<script>showAlert('Stock Issues:\\n" . addslashes($errorMsg) . "', 'error', '../page/cashierPage.php');</script>";
    exit();
}

$conn->begin_transaction();

// Generate display OrderID only (OrderGroupID will auto-generate)
$orderId = 'ORD' . strtoupper(substr(uniqid(), -6));

// Create order header first - let OrderGroupID AUTO_INCREMENT
$orderHeaderSql = "INSERT INTO `order` (OrderID, UserID, BranchID, OrderType, TotalAmount, CustomerName, Status) VALUES (?, ?, ?, 'Walk-in', ?, ?, 'Completed')";
$headerStmt = $conn->prepare($orderHeaderSql);
$headerStmt->bind_param("siids", $orderId, $cashierId, $branchId, $totalAmount, $customerName);
$headerStmt->execute();
$orderGroupId = $conn->insert_id;  // Get auto-generated ID
$headerStmt->close();

// Insert items
foreach ($items as $item) {
    $itemSql = "INSERT INTO order_items (OrderGroupID, ProductID, Quantity, UnitPrice, Subtotal) VALUES (?, ?, ?, ?, ?)";
    $itemStmt = $conn->prepare($itemSql);
    $itemStmt->bind_param("iiidd", $orderGroupId, $item['productId'], $item['quantity'], $item['price'], $item['total']);
    $itemStmt->execute();
    $itemStmt->close();

    // Update stock
    $updateSql = "UPDATE branch_inventory SET Stock = Stock - ? WHERE BranchID = ? AND ProductID = ?";
    $updateStmt = $conn->prepare($updateSql);
    $updateStmt->bind_param("iii", $item['quantity'], $branchId, $item['productId']);
    $updateStmt->execute();
    $updateStmt->close();
}

$conn->commit();

echo "<script>alert('Walk-in order #{$orderId} placed successfully! Total: ₱" . number_format($totalAmount, 2) . "'); window.location.href='../page/cashierPage.php';</script>";

$conn->close();
exit();
