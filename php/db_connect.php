<?php
/**
 * JC Gas - Database Connection
 * Reusable database connection file
 */

$host = "localhost";
$user = "root";
$pass = "";
$db   = "jcgasdb";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

/**
 * Format a full address string from user/branch data.
 * Returns: "House #, Street, Barangay, City, Province, Zipcode"
 */
function formatAddress($data) {
    $parts = [];
    if (!empty($data['HouseNumber'])) $parts[] = $data['HouseNumber'];
    if (!empty($data['Street']))      $parts[] = $data['Street'];
    if (!empty($data['Barangay']))    $parts[] = $data['Barangay'];
    if (!empty($data['City']))        $parts[] = $data['City'];
    if (!empty($data['Province']))    $parts[] = $data['Province'];
    if (!empty($data['ZipCode']))     $parts[] = $data['ZipCode'];
    return implode(', ', $parts) ?: 'No address';
}

/**
 * Find the nearest branch that has sufficient stock for a product.
 * Priority: 1) Same City + Barangay, 2) Same City, 3) Any branch with stock.
 * Returns BranchID or null if none found.
 */
function findNearestBranchWithStock($conn, $userId, $productId, $quantity) {
    $userSql = "SELECT City, Barangay, Latitude, Longitude FROM user WHERE UserID = ?";
    $userStmt = $conn->prepare($userSql);
    $userStmt->bind_param("i", $userId);
    $userStmt->execute();
    $userResult = $userStmt->get_result();
    $user = $userResult->fetch_assoc();
    $userStmt->close();

    if (!$user) return null;

    $sql = "
        SELECT b.BranchID, b.City, b.Barangay, b.Latitude, b.Longitude, bi.Stock
        FROM branches b
        JOIN branch_inventory bi ON b.BranchID = bi.BranchID
        WHERE bi.ProductID = ? AND bi.Stock >= ?
        ORDER BY
            (b.City = ?) DESC,
            (b.Barangay = ?) DESC,
            b.BranchID ASC
        LIMIT 1
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("iiss", $productId, $quantity, $user['City'], $user['Barangay']);
    $stmt->execute();
    $result = $stmt->get_result();
    $branch = $result->fetch_assoc();
    $stmt->close();

    return $branch ? $branch['BranchID'] : null;
}
?>