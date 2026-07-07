<?php

$navItems = [
    'dashboard' => ['href' => '../page/admin.php?page=dashboard', 'icon' => 'bi-speedometer2', 'label' => 'Dashboard'],
    'inventory' => ['href' => '../page/admin.php?page=inventory', 'icon' => 'bi-box-seam', 'label' => 'Inventory'],
    'sales' => ['href' => '../page/admin.php?page=sales', 'icon' => 'bi-cart-check', 'label' => 'Sales'],
    'reports' => ['href' => '../page/admin.php?page=reports', 'icon' => 'bi-graph-up', 'label' => 'Reports'],
    'customers' => ['href' => '../page/admin.php?page=customers', 'icon' => 'bi-people', 'label' => 'Customers & Staff'],
    'logout' => ['href' => '../php/logout.php', 'icon' => 'bi-box-arrow-right', 'label' => 'Logout']
];
?>

<!-- Desktop Sidebar -->
<aside class="sidebar d-none d-lg-block" id="sidebar">
    <button class="sidebar-toggle-btn" onclick="toggleSidebar()" title="Toggle Sidebar">
        <i class="bi bi-list fs-5" id="sidebarToggleIcon"></i>
    </button>
    <h2><i class="bi bi-fire me-2"></i>JC Gas</h2>
    <ul>
        <?php foreach ($navItems as $key => $item): ?>
            <li<?php echo ($currentPage === $key) ? ' class="active"' : ''; ?>>
                <a href="<?php echo $item['href']; ?>">
                    <i class="bi <?php echo $item['icon']; ?> me-2"></i>
                    <span class="nav-text"><?php echo $item['label']; ?></span>
                </a>
                </li>
            <?php endforeach; ?>
    </ul>
</aside>