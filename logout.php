<?php
/**
 * Logout Handler
 */

include 'config.php';

logAction('Logout', 'User logged out');

session_destroy();

header("Location: login.php?logout=1");
exit;

?>