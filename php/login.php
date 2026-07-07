<?php
session_start();
require_once 'db_connect.php';

$username = $_POST['username'];
$password = $_POST['password'];

$sql = "SELECT u.*, b.BranchName FROM user u LEFT JOIN branches b ON u.BranchID = b.BranchID WHERE u.Username = ? AND u.Password = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $username, $password);
$stmt->execute();
$result = $stmt->get_result();

if ($user = $result->fetch_assoc()) {
    $_SESSION['user_id'] = $user['UserID'];
    $_SESSION['username'] = $user['Username'];
    $_SESSION['role'] = $user['Role'];
    $_SESSION['branch_id'] = $user['BranchID'];
    $_SESSION['branch_name'] = $user['BranchName'];

    if ($user['Role'] === 'Admin') {
        header("Location: ../page/admin.php");
    } elseif ($user['Role'] === 'Cashier') {
        header("Location: ../page/cashierPage.php");
    } else {
        header("Location: ../page/customerPage.php");
    }
    exit();
} else {
    echo "<script>showCustomAlert('Invalid username or password', 'error'); window.location.href='../page/loginPage.html';</script>";

}

$conn->close();
?>
