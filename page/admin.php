<?php
session_start();
require_once '../php/db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'Admin') {
    header("Location: ../index.html");
    exit();
}

// Determine current page from URL parameter
$currentPage = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// Map page names to titles
$pageTitles = [
    'dashboard' => 'Dashboard',
    'inventory' => 'Inventory Management',
    'sales' => 'Sales Orders',
    'customers' => 'Customers & Staff',
    'reports' => 'Sales Reports'
];

$pageTitle = $pageTitles[$currentPage] ?? 'Dashboard';

// Include the corresponding content file
$contentFile = '../asset/adminContent/' . $currentPage . '.php';
if (!file_exists($contentFile)) {
    $contentFile = '../asset/adminContent/dashboard.php';
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>JC Gas - Admin <?php echo $pageTitle; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../css/adminPage.css">
</head>

<body>
    <div class="admin-container">
        <header class="admin-header">
            <div class="brand"><i class="bi bi-fire"></i> JC Gas Admin</div>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?>!</span>
                <a href="../php/logout.php" class="btn btn-sm btn-danger"><i class="bi bi-box-arrow-right"></i> Logout</a>
            </div>
        </header>

        <aside class="admin-sidebar" id="sidebar">
            <div class="sidebar-menu d-flex align-items-center">
                <button class="sidebar-toggle-btn" onclick="toggleSidebar()" title="Toggle Sidebar">
                    <i class="bi bi-list fs-5" id="sidebarToggleIcon"></i>
                </button>
                <h3 class="tex-center"><i class="bi bi-fire me-2 "></i>JC Gas</h3>
            </div>
            <ul>
                <li <?php echo $currentPage === 'dashboard' ? ' class="active"' : ''; ?>>
                    <a href="admin.php?page=dashboard">
                        <i class="bi bi-speedometer2 me-2"></i>
                        <span class="nav-text">Dashboard</span>
                    </a>
                </li>
                <li <?php echo $currentPage === 'inventory' ? ' class="active"' : ''; ?>>
                    <a href="admin.php?page=inventory">
                        <i class="bi bi-box-seam me-2"></i>
                        <span class="nav-text">Inventory</span>
                    </a>
                </li>
                <li <?php echo $currentPage === 'sales' ? ' class="active"' : ''; ?>>
                    <a href="admin.php?page=sales">
                        <i class="bi bi-cart-check me-2"></i>
                        <span class="nav-text">Sales</span>
                    </a>
                </li>
                <li <?php echo $currentPage === 'reports' ? ' class="active"' : ''; ?>>
                    <a href="admin.php?page=reports">
                        <i class="bi bi-graph-up me-2"></i>
                        <span class="nav-text">Reports</span>
                    </a>
                </li>
                <li <?php echo $currentPage === 'customers' ? ' class="active"' : ''; ?>>
                    <a href="admin.php?page=customers">
                        <i class="bi bi-people me-2"></i>
                        <span class="nav-text">Customers & Staff</span>
                    </a>
                </li>
            </ul>
        </aside>

        <main class="admin-content" id="mainContent">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h1><?php echo $pageTitle; ?></h1>
            </div>

            <?php include $contentFile; ?>
        </main>

        <!-- Footer -->
        <footer class="admin-footer">
            <p>&copy; <?php echo date('Y'); ?> JC Gas. All rights reserved.</p>
        </footer>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../js/adminScript.js"></script>
</body>

</html>