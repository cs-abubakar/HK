<?php
/**
 * Authentication Functions
 */

/**
 * Admin Login with password verification
 */
function adminLogin($username, $password) {
    $db = db();

    $admin = $db->fetchOne("SELECT * FROM admins WHERE username = ?", [$username]);

    if ($admin && password_verify($password, $admin['password'])) {
        Session::set('admin_id', $admin['id']);
        Session::set('admin_username', $admin['username']);
        Session::set('admin_name', $admin['name']);
        Session::set('admin_logged_in', true);
        return true;
    }

    return false;
}

/**
 * Student Login with username/password (no Widget ID)
 */
function studentLogin($username, $password) {
    $db = db();

    $student = $db->fetchOne("SELECT * FROM students WHERE username = ? AND status = 'active'", [$username]);

    if ($student && password_verify($password, $student['password'])) {
        Session::set('student_id', $student['id']);
        Session::set('student_name', $student['name']);
        Session::set('student_username', $student['username']);
        Session::set('student_logged_in', true);
        return true;
    }

    return false;
}

/**
 * Admin Logout - properly clear session and redirect
 */
function adminLogout() {
    session_start();
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

/**
 * Student Logout - properly clear session and redirect
 */
function studentLogout() {
    session_start();
    $_SESSION = array();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    session_destroy();
}

/**
 * Require Admin Login
 */
function requireAdminLogin() {
    if (!Session::isAdminLoggedIn()) {
        redirect('/admin/login.php?error=Please login first');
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
    return $db->fetchOne("SELECT s.*, p.name as package_name, p.price as package_price, p.duration_days, p.meals_per_day
                         FROM students s
                         LEFT JOIN packages p ON s.package_id = p.id
                         WHERE s.id = ?", [Session::getStudentId()]);
}

/**
 * Get days until package expiry
 */
function getDaysUntilExpiry($studentId) {
    $db = db();
    $student = $db->fetchOne("SELECT end_date FROM students WHERE id = ?", [$studentId]);

    if ($student && $student['end_date']) {
        $today = new DateTime();
        $expiry = new DateTime($student['end_date']);
        $diff = $today->diff($expiry);
        return $diff->days * ($diff->invert ? -1 : 1);
    }

    return null;
}

/**
 * Check if student has expiring package (within 7 days)
 */
function hasExpiringPackage($studentId) {
    $days = getDaysUntilExpiry($studentId);
    return $days !== null && $days >= 0 && $days <= 7;
}
