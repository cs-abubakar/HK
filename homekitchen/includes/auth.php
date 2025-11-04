<?php
/**
 * Authentication Functions
 */

/**
 * Admin Login
 */
function adminLogin($username, $password) {
    $db = db();

    $admin = $db->fetchOne("SELECT * FROM admins WHERE username = ?", [$username]);

    if ($admin && $admin['password'] === $password) {
        Session::set('admin_id', $admin['id']);
        Session::set('admin_username', $admin['username']);
        Session::set('admin_name', $admin['full_name']);
        Session::set('admin_logged_in', true);
        return true;
    }

    return false;
}

/**
 * Student Login via Widget ID
 */
function studentLogin($widgetId) {
    $db = db();

    $student = $db->fetchOne("SELECT * FROM users WHERE widget_id = ? AND status = 'active'", [$widgetId]);

    if ($student) {
        Session::set('student_id', $student['id']);
        Session::set('student_name', $student['full_name']);
        Session::set('student_widget_id', $student['widget_id']);
        Session::set('student_logged_in', true);
        return true;
    }

    return false;
}

/**
 * Admin Logout
 */
function adminLogout() {
    Session::delete('admin_id');
    Session::delete('admin_username');
    Session::delete('admin_name');
    Session::delete('admin_logged_in');
    Session::destroy();
}

/**
 * Student Logout
 */
function studentLogout() {
    Session::delete('student_id');
    Session::delete('student_name');
    Session::delete('student_widget_id');
    Session::delete('student_logged_in');
    Session::destroy();
}

/**
 * Require Admin Login
 */
function requireAdminLogin() {
    if (!Session::isAdminLoggedIn()) {
        redirect('/index.php?error=Please login first');
    }
}

/**
 * Require Student Login
 */
function requireStudentLogin() {
    if (!Session::isStudentLoggedIn()) {
        redirect('/student/login.php?error=Please login first');
    }
}

/**
 * Get current admin
 */
function getCurrentAdmin() {
    if (!Session::isAdminLoggedIn()) {
        return null;
    }

    $db = db();
    return $db->fetchOne("SELECT * FROM admins WHERE id = ?", [Session::getAdminId()]);
}

/**
 * Get current student
 */
function getCurrentStudent() {
    if (!Session::isStudentLoggedIn()) {
        return null;
    }

    $db = db();
    return $db->fetchOne("SELECT u.*, p.name as package_name, p.price as package_price, p.duration_days, p.meals_per_day
                         FROM users u
                         LEFT JOIN packages p ON u.package_id = p.id
                         WHERE u.id = ?", [Session::getStudentId()]);
}
