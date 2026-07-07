<?php

$branchesResult = $conn->query("SELECT BranchID, BranchName FROM branches ORDER BY BranchID");
$branches = [];
while ($row = $branchesResult->fetch_assoc()) {
    $branches[] = $row;
}

$productsResult = $conn->query("SELECT * FROM products ORDER BY ProductID");
$products = [];
while ($row = $productsResult->fetch_assoc()) {
    $products[] = $row;
}

$inventory = [];
$invResult = $conn->query("SELECT BranchID, ProductID, Stock FROM branch_inventory");
while ($row = $invResult->fetch_assoc()) {
    $inventory[$row['BranchID']][$row['ProductID']] = $row['Stock'];
}

// Close connection after fetching all data
$conn->close();
?>

<style>
.add-stock-form {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}

.add-stock-form select,
.add-stock-form input {
    padding: 8px 12px;
    border-radius: 5px;
    border: 1px solid #ccc;
}

.low-stock {
    color: #dc3545;
    font-weight: bold;
}
</style>

<div class="table-section">
    <div class="table-header">
        <h2><i class="bi bi-plus-circle me-2"></i>Add Stock to Branch</h2>
    </div>
    <form action="../php/add_stock.php" method="POST" class="add-stock-form">
        <select name="branchId" required>
            <option value="">Select Branch</option>
            <?php foreach ($branches as $b): ?>
                <option value="<?php echo $b['BranchID']; ?>"><?php echo htmlspecialchars($b['BranchName']); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="productId" required>
            <option value="">Select Product</option>
            <?php foreach ($products as $p): ?>
                <option value="<?php echo $p['ProductID']; ?>"><?php echo htmlspecialchars($p['ProductName'] . ' - ' . $p['Size']); ?></option>
            <?php endforeach; ?>
        </select>
        <input type="number" name="quantity" placeholder="Qty" value="1" min="1" required style="width: 80px;">
        <button type="submit" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Add Stock</button>
    </form>
</div>

<div class="table-section">
    <div class="table-header">
        <h2><i class="bi bi-table me-2"></i>Stock Per Branch</h2>
    </div>
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Product</th>
                    <th>Size</th>
                    <th>Price</th>
                    <?php foreach ($branches as $b): ?>
                        <th><?php echo htmlspecialchars($b['BranchName']); ?></th>
                    <?php endforeach; ?>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($products as $p): $total = 0; ?>
                    <tr>
                        <td class="fw-semibold"><?php echo htmlspecialchars($p['ProductName']); ?></td>
                        <td><?php echo htmlspecialchars($p['Size']); ?></td>
                        <td>₱<?php echo number_format($p['Price'], 2); ?></td>
                        <?php foreach ($branches as $b):
                            $stock = $inventory[$b['BranchID']][$p['ProductID']] ?? 0;
                            $total += $stock;
                        ?>
                            <td class="<?php echo $stock < 10 ? 'low-stock' : ''; ?>"><?php echo $stock; ?></td>
                        <?php endforeach; ?>
                        <td><strong><?php echo $total; ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<script src="../js/adminScript.js"></script>
