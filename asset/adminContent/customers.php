<?php

$customersResult = $conn->query("
    SELECT UserID, FullName, Username, HouseNumber, Street, Barangay, City, Province, ZipCode, CreatedAt
    FROM user WHERE Role = 'Customer' ORDER BY CreatedAt DESC
");
$customers = [];
while ($row = $customersResult->fetch_assoc()) {
    $customers[] = $row;
}

$cashiersResult = $conn->query("
    SELECT u.UserID, u.FullName, u.Username, u.CreatedAt, b.BranchName, b.Address
    FROM user u LEFT JOIN branches b ON u.BranchID = b.BranchID WHERE u.Role = 'Cashier' ORDER BY b.BranchName, u.FullName
");
$cashiers = [];
while ($row = $cashiersResult->fetch_assoc()) {
    $cashiers[] = $row;
}

$branchesResult = $conn->query("
    SELECT b.BranchID, b.BranchName, b.Address, b.ContactNumber,
           COUNT(DISTINCT u.UserID) AS CashierCount,
           COUNT(DISTINCT o.UserID) AS CustomerCount
    FROM branches b
    LEFT JOIN `user` u ON b.BranchID = u.BranchID AND u.Role = 'Cashier'
    LEFT JOIN `order` o ON b.BranchID = o.BranchID
    GROUP BY b.BranchID
");
$branches = [];
while ($row = $branchesResult->fetch_assoc()) {
    $branches[] = $row;
}
$conn->close();
?>

<div class="table-section">
    <div class="table-header">
        <h2><i class="bi bi-shop me-2"></i>Branches Overview</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Branch</th>
                    <th>Address</th>
                    <th>Contact</th>
                    <th>Cashiers</th>
                    <th>Unique Customers</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($branches as $b): ?>
                    <tr>
                        <td class="fw-semibold"><i class="bi bi-shop text-primary me-2"></i><?php echo htmlspecialchars($b['BranchName']); ?></td>
                        <td><?php echo htmlspecialchars($b['Address']); ?></td>
                        <td><?php echo htmlspecialchars($b['ContactNumber']); ?></td>
                        <td><span class="badge bg-dark"><?php echo $b['CashierCount']; ?></span></td>
                        <td><span class="badge bg-info"><?php echo $b['CustomerCount']; ?></span></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="table-section">
    <div class="table-header">
        <h2><i class="bi bi-person-badge me-2"></i>Cashiers / Staff</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Branch</th>
                    <th>Joined</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($cashiers)): ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted py-4">No cashiers found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($cashiers as $c): ?>
                        <tr>
                            <td class="fw-semibold"><i class="bi bi-person text-primary me-2"></i><?php echo htmlspecialchars($c['FullName']); ?></td>
                            <td><?php echo htmlspecialchars($c['Username']); ?></td>
                            <td><span class="badge bg-light text-dark border"><?php echo htmlspecialchars($c['BranchName'] ?? 'Unassigned'); ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($c['CreatedAt'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="table-section">
    <div class="table-header">
        <h2><i class="bi bi-person me-2"></i>All Customers</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>Username</th>
                    <th>Address</th>
                    <th>Joined</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">No customers found.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $c): ?>
                        <tr>
                            <td class="fw-semibold">#<?php echo $c['UserID']; ?></td>
                            <td><?php echo htmlspecialchars($c['FullName']); ?></td>
                            <td><?php echo htmlspecialchars($c['Username']); ?></td>
                            <td><small class="text-muted"><?php echo htmlspecialchars(formatAddress($c)); ?></small></td>
                            <td><?php echo date('M d, Y', strtotime($c['CreatedAt'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="../js/adminScript.js"></script>