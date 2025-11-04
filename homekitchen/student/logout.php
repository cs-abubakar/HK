<?php
/**
 * Student Logout
 */
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../includes/auth.php';

studentLogout();
header("Location: /student/login.php?success=Logged out successfully");
exit;
