<?php
/**
 * Navigation Bar
 */
?>
<nav class="navbar">
    <div class="navbar-container">
        <div class="navbar-brand">
            <h2> <?php echo APP_NAME; ?></h2>
        </div>
        
        <div class="navbar-right">
            <span class="user-info">👤 <?php echo htmlspecialchars($_SESSION['username']); ?></span>
            <a href="logout.php" class="btn-logout">Logout</a>
        </div>
    </div>
</nav>
