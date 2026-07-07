<?php

$totalTanks = 0;
$soldToday = 0;
$revenueToday = 0;
$totalOrders = 0;
$totalCustomers = 0;
$totalCashiers = 0;

$tanksResult = $conn->query("SELECT SUM(Stock) as total FROM branch_inventory");
if ($tanksResult && $row = $tanksResult->fetch_assoc()) $totalTanks = $row['total'] ?? 0;

$today = date('Y-m-d');
$salesResult = $conn->query("SELECT SUM(oi.Quantity) as sold, SUM(o.TotalAmount) as revenue FROM `order` o JOIN order_items oi ON o.OrderGroupID = oi.OrderGroupID WHERE DATE(o.OrderDate) = '$today' AND o.Status = 'Completed'");
if ($salesResult && $row = $salesResult->fetch_assoc()) {
    $soldToday = $row['sold'] ?? 0;
    $revenueToday = $row['revenue'] ?? 0;
}

$ordersResult = $conn->query("SELECT COUNT(*) as total FROM `order` WHERE Status = 'Completed'");
if ($ordersResult && $row = $ordersResult->fetch_assoc()) $totalOrders = $row['total'] ?? 0;

$customersResult = $conn->query("SELECT COUNT(*) as total FROM `user` WHERE Role = 'Customer'");
if ($customersResult && $row = $customersResult->fetch_assoc()) $totalCustomers = $row['total'] ?? 0;

$cashiersResult = $conn->query("SELECT COUNT(*) as total FROM `user` WHERE Role = 'Cashier'");
if ($cashiersResult && $row = $cashiersResult->fetch_assoc()) $totalCashiers = $row['total'] ?? 0;

$branchResult = $conn->query("
    SELECT b.BranchName, COUNT(o.OrderGroupID) AS OrdersToday, IFNULL(SUM(o.TotalAmount), 0) AS RevenueToday
    FROM branches b
LEFT JOIN `order` o ON b.BranchID = o.BranchID AND DATE(o.OrderDate) = CURDATE() AND o.Status = 'Completed'
    GROUP BY b.BranchID
");

$conn->close();
?>

<div class="cards">
    <div class="card-box">
        <h3><i class="bi bi-box-seam text-primary"></i> Total Stock</h3>
        <p><?php echo $totalTanks; ?></p>
    </div>
    <div class="card-box">
        <h3><i class="bi bi-bag-check text-success"></i> Sold Today</h3>
        <p><?php echo $soldToday; ?></p>
    </div>
    <div class="card-box">
        <h3><i class="bi bi-currency-dollar text-warning"></i> Revenue Today</h3>
        <p>₱<?php echo number_format($revenueToday, 0); ?></p>
    </div>
    <div class="card-box">
        <h3><i class="bi bi-receipt text-info"></i> Total Orders</h3>
        <p><?php echo $totalOrders; ?></p>
    </div>
    <div class="card-box">
        <h3><i class="bi bi-people text-secondary"></i> Customers</h3>
        <p><?php echo $totalCustomers; ?></p>
    </div>
    <div class="card-box">
        <h3><i class="bi bi-person-badge text-dark"></i> Cashiers</h3>
        <p><?php echo $totalCashiers; ?></p>
    </div>
</div>

<div class="table-section">
    <div class="table-header">
        <h2><i class="bi bi-shop me-2"></i>Branch Performance Today</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Branch</th>
                    <th>Orders Today</th>
                    <th>Revenue Today</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($branch = $branchResult->fetch_assoc()): ?>
                    <tr>
                        <td><i class="bi bi-shop text-primary me-2"></i><?php echo htmlspecialchars($branch['BranchName']); ?></td>
                        <td><?php echo $branch['OrdersToday']; ?></td>
                        <td class="fw-bold text-success">₱<?php echo number_format($branch['RevenueToday'], 2); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<script src="../js/adminScript.js"></script>