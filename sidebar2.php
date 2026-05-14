<?php
/**
 * Sidebar Navigation
 */
$current_page = basename($_SERVER['PHP_SELF']);
?>
<ul class="nav-menu">
    <li class="<?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>">
        <a href="dashboard.php"> Dashboard</a>
    </li>
    
    <li class="<?php echo $current_page === 'products.php' ? 'active' : ''; ?>">
        <a href="products.php"> Products</a>
    </li>
    
    <li class="<?php echo $current_page === 'stock.php' ? 'active' : ''; ?>">
        <a href="stock.php"> Stock</a>
    </li>
    
    <li class="<?php echo $current_page === 'sales.php' ? 'active' : ''; ?>">
        <a href="sales.php"> Sales</a>
    </li>
    
    <li class="<?php echo $current_page === 'expensesmgt.php' ? 'active' : ''; ?>">
        <a href="expensesmgt.php">Expenses</a>
    </li>
    
    <li class="<?php echo $current_page === 'reportandanalysis.php' ? 'active' : ''; ?>">
        <a href="reportandanalysis.php">Reports</a>
    </li>
    
    <?php if (isAdmin()): ?>
        <li class="<?php echo $current_page === 'financialyearmgt.php' ? 'active' : ''; ?>">
            <a href="financialyearmgt.php">Financial Years</a>
        </li>
    <?php endif; ?>
    
    <hr style="margin: 20px 0; border: none; border-top: 1px solid #ddd;">
    
    <li>
        <a href="logout.php" style="color: #FF6B6B;">🚪 Logout</a>
    </li>
</ul>