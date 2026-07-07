<?php

$branchPerformance = $conn->query("
    SELECT b.BranchName, DATE(o.OrderDate) as SaleDate, COUNT(DISTINCT o.OrderGroupID) as Orders, SUM(oi.Subtotal) as Revenue
    FROM `order` o
    JOIN order_items oi ON o.OrderGroupID = oi.OrderGroupID
    JOIN branches b ON o.BranchID = b.BranchID
    WHERE o.OrderDate >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) AND o.Status = 'Completed'
    GROUP BY b.BranchID, DATE(o.OrderDate)
    ORDER BY SaleDate DESC, Revenue DESC
");

$topProducts = $conn->query("
    SELECT p.ProductName, p.Size, SUM(oi.Quantity) as TotalSold, SUM(oi.Subtotal) as TotalRevenue
    FROM order_items oi
    JOIN `order` o ON oi.OrderGroupID = o.OrderGroupID AND o.Status = 'Completed'
    JOIN products p ON oi.ProductID = p.ProductID
    GROUP BY oi.ProductID
    ORDER BY TotalSold DESC
    LIMIT 5
");

$dailySales = $conn->query("
    SELECT DATE(o.OrderDate) as Date, SUM(oi.Subtotal) as Revenue, COUNT(DISTINCT o.OrderGroupID) as Orders
    FROM `order` o
    JOIN order_items oi ON o.OrderGroupID = oi.OrderGroupID
    WHERE o.OrderDate >= DATE_SUB(CURDATE(), INTERVAL 14 DAY) AND o.Status = 'Completed'
    GROUP BY DATE(o.OrderDate)
    ORDER BY Date ASC
");

$dates = [];
$revenues = [];
$orderCounts = [];
while ($row = $dailySales->fetch_assoc()) {
    $dates[] = date('M d', strtotime($row['Date']));
    $revenues[] = $row['Revenue'];
    $orderCounts[] = $row['Orders'];
}

$typeBreakdown = $conn->query("
    SELECT o.OrderType, COUNT(DISTINCT o.OrderGroupID) as Count, SUM(oi.Subtotal) as Revenue
    FROM `order` o
    JOIN order_items oi ON o.OrderGroupID = oi.OrderGroupID
    WHERE o.Status = 'Completed'
    GROUP BY o.OrderType
");

$conn->close();
?>

<style>
    .card-box h3 {
        font-size: 14px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .card-box p {
        font-size: 28px;
        margin: 10px 0 0;
        color: #FF6600;
        font-weight: bold;
    }

    .card-box small {
        color: #28a745;
        font-weight: 600;
    }
</style>

<div class="cards" style="margin-bottom: 20px;">
    <?php while ($t = $typeBreakdown->fetch_assoc()): ?>
        <div class="card-box">
            <h3><i class="bi bi-cart-check text-primary"></i> <?php echo $t['OrderType']; ?> Orders</h3>
            <p><?php echo $t['Count']; ?></p>
            <small>₱<?php echo number_format($t['Revenue'], 2); ?></small>
        </div>
    <?php endwhile; ?>
</div>

<div class="table-section">
    <div class="table-header">
        <h2><i class="bi bi-graph-up-arrow me-2"></i>Daily Sales (Last 14 Days)</h2>
    </div>
    <canvas id="salesChart" height="100"></canvas>
</div>

<div class="table-section">
    <div class="table-header">
        <h2><i class="bi bi-trophy me-2"></i>Top Selling Products</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Size</th>
                    <th>Total Sold</th>
                    <th>Total Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($p = $topProducts->fetch_assoc()): ?>
                    <tr>
                        <td class="fw-semibold"><?php echo htmlspecialchars($p['ProductName']); ?></td>
                        <td><?php echo htmlspecialchars($p['Size']); ?></td>
                        <td><span class="badge bg-primary"><?php echo $p['TotalSold']; ?></span></td>
                        <td class="fw-bold text-success">₱<?php echo number_format($p['TotalRevenue'], 2); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="table-section">
    <div class="table-header">
        <h2><i class="bi bi-shop me-2"></i>Branch Performance (Last 7 Days)</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Branch</th>
                    <th>Date</th>
                    <th>Orders</th>
                    <th>Revenue</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($bp = $branchPerformance->fetch_assoc()): ?>
                    <tr>
                        <td class="fw-semibold"><?php echo htmlspecialchars($bp['BranchName']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($bp['SaleDate'])); ?></td>
                        <td><span class="badge bg-info"><?php echo $bp['Orders']; ?></span></td>
                        <td class="fw-bold text-success">₱<?php echo number_format($bp['Revenue'], 2); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="../js/adminScript.js"></script>
<script>
    const ctx = document.getElementById('salesChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?php echo json_encode($dates); ?>,
            datasets: [{
                label: 'Revenue (₱)',
                data: <?php echo json_encode($revenues); ?>,
                borderColor: '#FF6600',
                backgroundColor: 'rgba(255,102,0,0.1)',
                fill: true,
                tension: 0.3
            }, {
                label: 'Orders',
                data: <?php echo json_encode($orderCounts); ?>,
                borderColor: '#28a745',
                backgroundColor: 'rgba(40,167,69,0.1)',
                fill: true,
                tension: 0.3,
                yAxisID: 'y1'
            }]
        },
        options: {
            responsive: true,
            interaction: {
                mode: 'index',
                intersect: false
            },
            scales: {
                y: {
                    beginAtZero: true,
                    position: 'left'
                },
                y1: {
                    beginAtZero: true,
                    position: 'right',
                    grid: {
                        drawOnChartArea: false
                    }
                }
            }
        }
    });
</script>