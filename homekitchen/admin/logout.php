<?php
/**
 * Admin Logout
 */
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../includes/auth.php';

adminLogout();
header("Location: /admin/login.php?success=Logged out successfully");
exit;
