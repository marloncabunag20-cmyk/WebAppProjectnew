<?php
session_start();
require_once 'db_connect.php';
error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_SESSION['user_id'])) {
    header("Location: ../page/customerPage.php");
    exit();
}

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? 'Customer';
$branchId = isset($_POST['branchId']) ? intval($_POST['branchId']) : null;

if ($userRole === 'Customer' || $branchId === null) {
    $branchQuery = "SELECT BranchID FROM branch_inventory WHERE Stock > 0 GROUP BY BranchID ORDER BY SUM(Stock) DESC LIMIT 1";
    $branchResult = $conn->query($branchQuery);
    $branchId = ($branchResult && $row = $branchResult->fetch_assoc()) ? $row['BranchID'] : 1;
}

if ($userRole === 'Cashier' && !empty($_SESSION['branch_id'])) {
    $branchId = intval($_SESSION['branch_id']);
}

if (isset($_POST['selected']) && is_array($_POST['selected'])) {
    $selected = $_POST['selected'];
    $quantities = $_POST['qty'] ?? [];
    $prices = $_POST['price'] ?? [];

    if (empty($selected)) {
        echo "<script>alert('Error', 'Please select at least one product!', 'error', {redirect: '../page/customerPage.php'})</script>";
        exit();
    }

    $orderId = 'ORD' . strtoupper(substr(uniqid(), -6));
    $orderId = 'ORD' . strtoupper(substr(uniqid(), -6));
    $totalAmount = 0;
    $successItems = 0;

    $conn->begin_transaction();
    try {
        $hasStock = false;
        foreach ($selected as $prodId) {
            $productId = intval($prodId);
            $quantity = intval($quantities[$prodId] ?? 0);
            if ($quantity <= 0) continue;

            $checkSql = "SELECT Stock FROM branch_inventory WHERE BranchID = ? AND ProductID = ? AND Stock >= ?";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param("iii", $branchId, $productId, $quantity);
            $checkStmt->execute();
            $result = $checkStmt->get_result()->fetch_assoc();
            $checkStmt->close();

            if ($result) $hasStock = true;
        }

        if (!$hasStock) {
            throw new Exception('No branches have sufficient stock for your order');
        }

        $paymentMethod = $_POST['payment_method'] ?? NULL;
        $headerSql = "INSERT INTO `order` (OrderID, UserID, BranchID, OrderType, PaymentMethod, CustomerName) VALUES (?, ?, ?, 'Online', ?, NULL)";
        $headerStmt = $conn->prepare($headerSql);
        $headerStmt->bind_param("siis", $orderId, $userId, $branchId, $paymentMethod);
        if (!$headerStmt->execute()) {
            throw new Exception('Header insert failed: ' . $conn->error);
        }
        $orderGroupId = $conn->insert_id;
        $headerStmt->close();

        foreach ($selected as $prodId) {
            $productId = intval($prodId);
            $quantity = intval($quantities[$prodId] ?? 0);
            $price = floatval($prices[$prodId] ?? 0);

            if ($productId <= 0 || $quantity <= 0) continue;

            $checkSql = "SELECT Stock FROM branch_inventory WHERE BranchID = ? AND ProductID = ?";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param("ii", $branchId, $productId);
            $checkStmt->execute();
            $stock = $checkStmt->get_result()->fetch_assoc()['Stock'] ?? 0;
            $checkStmt->close();

            if ($quantity > $stock) continue;

            $subtotal = $quantity * $price;
            $totalAmount += $subtotal;

            $itemSql = "INSERT INTO order_items (OrderGroupID, ProductID, Quantity, UnitPrice, Subtotal) VALUES (?, ?, ?, ?, ?)";
            $itemStmt = $conn->prepare($itemSql);
            $itemStmt->bind_param("siiid", $orderGroupId, $productId, $quantity, $price, $subtotal);
            $itemStmt->execute();

            $updateSql = "UPDATE branch_inventory SET Stock = Stock - ? WHERE BranchID = ? AND ProductID = ?";
            $updateStmt = $conn->prepare($updateSql);
            $updateStmt->bind_param("iii", $quantity, $branchId, $productId);
            $updateStmt->execute();
            $updateStmt->close();

            $successItems++;
            $itemStmt->close();
        }

        $updateTotal = "UPDATE `order` SET TotalAmount = ? WHERE OrderGroupID = ?";
        $totalStmt = $conn->prepare($updateTotal);
        $totalStmt->bind_param("di", $totalAmount, $orderGroupId);
        $totalStmt->execute();
        $totalStmt->close();

        $conn->commit();

        if ($successItems === 0) {
            throw new Exception('No valid items could be processed (check stock availability)');
        }

        $msg = "✅ Order #$orderGroupId created successfully!\\n" .
            "$successItems items • ₱" . number_format($totalAmount, 2);
        $redirect = $userRole === 'Cashier' ? '../page/cashierPage.php' : '../page/customerPage.php';
        echo "<script>alert('Success', " . json_encode($msg) . ", 'success', {redirect: " . json_encode($redirect) . "});</script>";
        echo "<script> window.location.href='../page/customerPage.php';</script>";
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $errorMsg = 'Order failed: ' . str_replace(['\\n', '\\r'], ' ', $e->getMessage());
        echo "<script> window.location.href='../page/customerPage.php';</script>";
    }
    exit();
}

$productId = intval($_POST['productId'] ?? 0);
$quantity = intval($_POST['quantity'] ?? 0);
$price = floatval($_POST['price'] ?? 0);

if ($productId > 0 && $quantity > 0 && $price > 0) {
    $orderGroupId = 'ORD' . strtoupper(substr(uniqid(), -6));
    $totalAmount = $quantity * $price;

    $conn->begin_transaction();
    try {
        $paymentMethod = $_POST['payment_method'] ?? NULL;
        $headerSql = "INSERT INTO `order` (OrderGroupID, OrderID, UserID, BranchID, OrderType, PaymentMethod, TotalAmount) VALUES (?, ?, ?, ?, 'Online', ?, ?)";
        $headerStmt = $conn->prepare($headerSql);
        $headerStmt->bind_param("ssiids", $orderGroupId, $orderGroupId, $userId, $branchId, $paymentMethod, $totalAmount);
        $headerStmt->execute();

        $itemSql = "INSERT INTO order_items (OrderGroupID, ProductID, Quantity, UnitPrice, Subtotal) VALUES (?, ?, ?, ?, ?)";
        $itemStmt = $conn->prepare($itemSql);
        $itemStmt->bind_param("siiid", $orderGroupId, $productId, $quantity, $price, $totalAmount);
        $itemStmt->execute();

        $updateSql = "UPDATE branch_inventory SET Stock = Stock - ? WHERE BranchID = ? AND ProductID = ?";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("iii", $quantity, $branchId, $productId);
        $updateStmt->execute();

        $conn->commit();
        $redirect = $userRole === 'Cashier' ? '../page/cashierPage.php' : '../page/customerPage.php';
        echo "<script>alert('Success', 'Order #$orderGroupId placed! ₱" . number_format($totalAmount, 2) . "', 'success', {redirect: " . json_encode($redirect) . "});</script>";
    } catch (Exception $e) {
        $conn->rollback();
        echo "<script>alert('Error', 'Error: " . addslashes($e->getMessage()) . "', 'error', {redirect: '../page/customerPage.php'});</script>";
    }
}

$conn->close();
