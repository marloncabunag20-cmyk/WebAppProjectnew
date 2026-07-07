<?php
session_start();
require_once '../php/db_connect.php';

$sidebarContentFile = '../asset/cashierContent/sidebar.php';
$mainContentFile = '../asset/cashierContent/cashier.php';

$branchId = $_SESSION['branch_id'] ?? null;
$branchName = $_SESSION['branch_name'] ?? 'Unknown Branch';

if (!$branchId) {
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JC Gas - Cashier POS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/cashierPage.css">
</head>

<body class="body">
    <header class="cashier-header">
        <div class="brand"><i class="bi bi-fire"></i> JC Gas</div>
        <div class="user-info">
            <i class="bi bi-shop me-1"></i><?php echo htmlspecialchars($branchName); ?> |
            <i class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($_SESSION['username']); ?> |
            <a href="../php/logout.php" class="btn btn-sm btn-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>
    </header>

    <aside>
        <?php include $sidebarContentFile; ?>
    </aside>
    <main>
        <?php include $mainContentFile; ?>
    </main>

    <footer class="cashier-footer">
        <p>&copy; <?php echo date('Y'); ?> JC Gas. All rights reserved.</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/cashierScript.js"></script>
</body>

</html>