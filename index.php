<?php
/**
 * Index Page - Redirect to Dashboard or Login
 */

include 'config.php';

if (isLoggedIn()) {
    header("Location: dashboard.php");
} else {
    header("Location: login.php");
}
exit;

?>