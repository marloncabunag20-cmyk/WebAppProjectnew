<?php
session_start();
require_once 'db_connect.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullName = trim($_POST['fullName'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = 'Customer';
    $houseNumber = trim($_POST['houseNumber'] ?? '');
    $street = trim($_POST['street'] ?? '');
    $barangay = trim($_POST['barangay'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $province = trim($_POST['province'] ?? '');
    $zipCode = trim($_POST['zipCode'] ?? '');
    $latitude = !empty($_POST['latitude']) ? floatval($_POST['latitude']) : null;
    $longitude = !empty($_POST['longitude']) ? floatval($_POST['longitude']) : null;
    $branchId = null;

    if (empty($fullName) || empty($username) || empty($password) || empty($houseNumber) || empty($street) || empty($barangay) || empty($city) || empty($province) || empty($zipCode)) {
        echo "<script>showBootstrapError('All fields are required!');</script>";
        echo "<script>setTimeout(() => window.location.href='../page/registrationPage.php', 2000);</script>";
        exit();
    }

    $checkSql = "SELECT UserID FROM user WHERE Username = ?";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->bind_param("s", $username);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();

    if ($checkResult->num_rows > 0) {
        echo "<script>showBootstrapError('Username already exists!');</script>";
        echo "<script>setTimeout(() => window.location.href='../page/registrationPage.php', 2000);</script>";
        $checkStmt->close();
        $conn->close();
        exit();
    }
    $checkStmt->close();

    $insertSql = "INSERT INTO user (FullName, Username, Password, Role, BranchID, HouseNumber, Street, Barangay, City, Province, ZipCode, Latitude, Longitude) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $insertStmt = $conn->prepare($insertSql);
    $insertStmt->bind_param("ssssissssssdd", $fullName, $username, $password, $role, $branchId, $houseNumber, $street, $barangay, $city, $province, $zipCode, $latitude, $longitude);

    if ($insertStmt->execute()) {
        echo "<script>showBootstrapSuccess('Registration successful! Please login.');</script>";
        echo "<script>setTimeout(() => window.location.href='../page/loginPage.html', 2000);</script>";

    } else {
        echo "<script>showBootstrapError('Registration failed. Please try again.');</script>";
        echo "<script>setTimeout(() => window.location.href='../page/registrationPage.php', 2000);</script>";

    }

    $insertStmt->close();
    $conn->close();
    exit();
} else {
    header("Location: ../page/registrationPage.php");
    exit();
}
