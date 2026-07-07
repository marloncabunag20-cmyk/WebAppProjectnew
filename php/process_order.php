<?php
session_start();
require_once 'db_connect.php';


$groupId = $_POST['groupId'] ?? $_POST['orderId'] ?? null;
if (empty($groupId) || !is_numeric($groupId)) {
    exit("Invalid group ID");
}
$groupId = intval($groupId);

$action = $_POST['action'] ?? '';
$newStatus = $_POST['status'] ?? '';

if (empty($groupId)) {
    exit("Invalid group ID");
}

// Auth and action handling after group fetch
// Fetch group - different auth logic based on role/action
$cashierBranchId = $_SESSION['branch_id'] ?? 0;
if ($action === 'customer_cancel') {
    // Strict UserID match for customer cancel
    $groupSql = "SELECT Status, BranchID, UserID FROM `order` WHERE OrderGroupID = ? AND UserID = ?";
    $groupStmt = $conn->prepare($groupSql);
    $groupStmt->bind_param("ii", $groupId, $_SESSION['user_id']);
} else {
    // Cashier actions: match BranchID (allows processing customer orders at their branch)
    $groupSql = "SELECT Status, BranchID, UserID FROM `order` WHERE OrderGroupID = ? AND BranchID = ?";
    $groupStmt = $conn->prepare($groupSql);
    $groupStmt->bind_param("ii", $groupId, $cashierBranchId);
}
if (!$groupStmt) {
    die("Prepare failed for group status: " . $conn->error);
}
$groupStmt->execute();
$group = $groupStmt->get_result()->fetch_assoc();
$groupStmt->close();

if (!$group) {
    exit("Order group not found");
}

// Role-based authorization
if ($action === 'customer_cancel') {
    if ($_SESSION['role'] !== 'Customer' || $group['Status'] !== 'Pending') {
        exit("Unauthorized: Only customer can cancel pending orders");
    }
    $newStatus = 'Cancelled';
} elseif ($_SESSION['role'] !== 'Cashier') {
    exit("Unauthorized: Only cashier can update status");
}

if ($group['Status'] === $newStatus) {
    header("Location: ../page/cashierPage.php?msg=NoChange");
    exit();
}

$conn->begin_transaction();
try {
    // If accepting Pending → Processing, deduct stock for ALL items in group
    if ($group['Status'] === 'Pending' && $newStatus === 'Processing') {
        // Get all items for this group
        $itemsSql = "SELECT oi.ProductID, oi.Quantity, o.BranchID 
                     FROM order_items oi 
                     JOIN `order` o ON oi.OrderGroupID = o.OrderGroupID 
                     WHERE oi.OrderGroupID = ?";
        $itemsStmt = $conn->prepare($itemsSql);
        if (!$itemsStmt) {
            throw new Exception("Prepare failed for items: " . $conn->error);
        }
        $itemsStmt->bind_param("i", $groupId);
        $itemsStmt->execute();
        $itemsResult = $itemsStmt->get_result();
        
        while ($item = $itemsResult->fetch_assoc()) {
            $updateStock = "UPDATE branch_inventory SET Stock = Stock - ? WHERE BranchID = ? AND ProductID = ?";
            $stockStmt = $conn->prepare($updateStock);
            if (!$stockStmt) {
                throw new Exception("Prepare failed for stock update ProductID " . $item['ProductID'] . ": " . $conn->error);
            }
            $stockStmt->bind_param("iii", $item['Quantity'], $item['BranchID'], $item['ProductID']);
            $stockStmt->execute();
            
            if ($stockStmt->affected_rows === 0) {
                throw new Exception("Insufficient stock for ProductID " . $item['ProductID']);
            }
            $stockStmt->close();
        }
        $itemsStmt->close();
    }

    // Update order group status (affects all items)
    $updateStatus = "UPDATE `order` SET Status = ? WHERE OrderGroupID = ?";
    $statusStmt = $conn->prepare($updateStatus);
    if (!$statusStmt) {
        throw new Exception("Prepare failed for status update: " . $conn->error);
    }
    $statusStmt->bind_param("si", $newStatus, $groupId);
    $statusStmt->execute();
    $statusStmt->close();

    $conn->commit();
    $msg = $action === 'group_accept' ? 'GroupAccepted' : ($action === 'customer_cancel' ? 'OrderCancelled' : 'StatusUpdated');
    if ($_SESSION['role'] === 'Customer') {
        header("Location: ../page/customerPage.php?msg=" . $msg);
    } else {
        header("Location: ../page/cashierPage.php?msg=" . $msg);
    }
} catch (Exception $e) {
    $conn->rollback();
    $errorMsg = urlencode($e->getMessage());
    if ($_SESSION['role'] === 'Customer') {
        header("Location: ../page/customerPage.php?error=" . $errorMsg);
    } else {
        header("Location: ../page/cashierPage.php?error=" . $errorMsg);
    }
    exit();
}

$conn->close();
exit();
?>
