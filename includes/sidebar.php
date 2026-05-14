<?php
/**
 * Sidebar Navigation
 */
$current_page = basename($_SERVER['PHP_SELF']);
$modulePages = ['dashboard.php', 'products.php', 'stock.php', 'sales.php', 'expensesmgt.php', 'reportandanalysis.php', 'financialyearmgt.php'];
$isModuleActive = in_array($current_page, $modulePages, true);
?>
<div class="sidebar-header">
    <h3>Modules</h3>
    <p>Hover to expand and choose a section.</p>
</div>
<ul class="nav-menu">
    <li class="menu-section <?php echo $isModuleActive ? 'open' : ''; ?>">
        <div class="menu-title">
            <span>Core Modules</span>
            <span class="menu-arrow">&#9654;</span>
        </div>
        <ul class="submenu">
            <li class="<?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
                <a href="dashboard.php">Dashboard</a>
            </li>
            <li class="<?php echo $current_page === 'products.php' ? 'active' : ''; ?>">
                <a href="products.php">Products</a>
            </li>
            <li class="<?php echo $current_page === 'stock.php' ? 'active' : ''; ?>">
                <a href="stock.php">Stock</a>
            </li>
            <li class="<?php echo $current_page === 'sales.php' ? 'active' : ''; ?>">
                <a href="sales.php">Sales</a>
            </li>
            <li class="<?php echo $current_page === 'expensesmgt.php' ? 'active' : ''; ?>">
                <a href="expensesmgt.php">Expenses</a>
            </li>
            <li class="<?php echo $current_page === 'reportandanalysis.php' ? 'active' : ''; ?>">
                <a href="reportandanalysis.php">Reports</a>
            </li>
            <li class="<?php echo $current_page === 'financialyearmgt.php' ? 'active' : ''; ?>">
                <a href="financialyearmgt.php">Financial Year</a>
            </li>
        </ul>
    </li>
</ul>
