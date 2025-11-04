<?php
/**
 * Session Management
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    session_start();
}

class Session {

    public static function set($key, $value) {
        $_SESSION[$key] = $value;
    }

    public static function get($key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }

    public static function has($key) {
        return isset($_SESSION[$key]);
    }

    public static function delete($key) {
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }

    public static function destroy() {
        session_destroy();
        $_SESSION = [];
    }

    public static function isAdminLoggedIn() {
        return self::has('admin_id') && self::has('admin_logged_in');
    }

    public static function isStudentLoggedIn() {
        return self::has('student_id') && self::has('student_logged_in');
    }

    public static function getAdminId() {
        return self::get('admin_id');
    }

    public static function getStudentId() {
        return self::get('student_id');
    }

    public static function setFlash($type, $message) {
        self::set('flash_' . $type, $message);
    }

    public static function getFlash($type) {
        $message = self::get('flash_' . $type);
        self::delete('flash_' . $type);
        return $message;
    }

    public static function hasFlash($type) {
        return self::has('flash_' . $type);
    }
}
