<?php
require_once dirname(__DIR__) . '/config/config.php';
if (isLoggedIn()) {
    logActivity('Logout', 'auth', $_SESSION['user_id'], 'User logged out');
}
session_unset();
session_destroy();
header('Location: ' . BASE_URL . '/auth/login.php');
exit;
