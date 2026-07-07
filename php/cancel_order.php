<?php
session_start();
require_once 'db_connect.php';

header('Content-Type: application/json');

$response = ['success' => false, 'message' => ''];

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    $response['message'] = 'Please login first.';
    echo json_encode($response);
    exit();
}

// Validate input
if (!isset($_POST['order_group_id']) || empty($_POST['order_group_id'])) {
    $response['message'] = 'Invalid order ID.';
    echo json_encode($response);
    exit();
}

$orderGroupId = $_POST['order_group_id'];
$cancelReason = $_POST['cancel_reason'] ?? 'No reason provided';
$userId = $_SESSION['user_id'];

// Check if order exists and belongs to user
$checkSql = "SELECT OrderGroupID, Status FROM `order` WHERE OrderGroupID = ? AND UserID = ?";
$checkStmt = $conn->prepare($checkSql);
$checkStmt->bind_param("ii", $orderGroupId, $userId);
$checkStmt->execute();
$checkResult = $checkStmt->get_result();

if ($checkResult->num_rows === 0) {
    $response['message'] = 'Order not found.';
    echo json_encode($response);
    exit();
}

$order = $checkResult->fetch_assoc();
$checkStmt->close();

// Check if order can be cancelled
if ($order['Status'] !== 'Pending') {
    $response['message'] = 'Only pending orders can be cancelled.';
    echo json_encode($response);
    exit();
}

// Update order status to Cancelled
$updateSql = "UPDATE `order` SET Status = 'Cancelled', CancelReason = ?, CancelledBy = ?, CancelDate = NOW() WHERE OrderGroupID = ?";
$updateStmt = $conn->prepare($updateSql);
$updateStmt->bind_param("sii", $cancelReason, $userId, $orderGroupId);

if ($updateStmt->execute()) {
    $response['success'] = true;
    $response['message'] = 'Order cancelled successfully.';
} else {
    $response['message'] = 'Failed to cancel order. Please try again.';
}

$updateStmt->close();
$conn->close();

echo json_encode($response);
