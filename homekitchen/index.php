<?php
/**
 * HomeKitchen v2 - Root Index
 * Redirects to appropriate login page
 */
require_once 'config/config.php';
require_once 'config/session.php';

// Check if already logged in and redirect accordingly
if (Session::isAdminLoggedIn()) {
    header("Location: /admin/dashboard.php");
    exit;
}

if (Session::isStudentLoggedIn()) {
    header("Location: /student/dashboard.php");
    exit;
}

// Default: redirect to admin login
header("Location: /admin/login.php");
exit;
