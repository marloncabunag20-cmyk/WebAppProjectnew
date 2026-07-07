<?php
session_start();
require_once 'db_connect.php';

// Only admin can add stock
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.html");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $productId = intval($_POST['productId'] ?? 0);
    $quantity = intval($_POST['quantity'] ?? 0);
    $branchId = intval($_POST['branchId'] ?? 0);

    if ($productId <= 0 || $quantity <= 0 || $branchId <= 0) {
        echo "<script>alert('Invalid input!', 'error'); window.location.href='../page/admin.php';</script>";
        exit();
    }

    $checkSql = "SELECT * FROM branch_inventory WHERE BranchID = ? AND ProductID = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("ii", $branchId, $productId);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {
        $updateSql = "UPDATE branch_inventory SET Stock = Stock + ? WHERE BranchID = ? AND ProductID = ?";
        $updateStmt = $conn->prepare($updateSql);
        $updateStmt->bind_param("iii", $quantity, $branchId, $productId);
        $success = $updateStmt->execute();
        $updateStmt->close();
    } else {
        $insertSql = "INSERT INTO branch_inventory (BranchID, ProductID, Stock) VALUES (?, ?, ?)";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->bind_param("iii", $branchId, $productId, $quantity);
        $success = $insertStmt->execute();
        $insertStmt->close();
    }
    $checkStmt->close();

    if ($success) {
        echo "<script>alert('Stock added successfully!', 'success'); window.location.href='../page/admin.php';</script>";
    } else {
        echo "<script>alert('Failed to add stock.', 'error'); window.location.href='../page/admin.php';</script>";
    }

    $conn->close();
    exit();
}

header("Location: ../page/admin.php");
exit();
