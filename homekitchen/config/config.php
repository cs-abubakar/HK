<?php
/**
 * HomeKitchen Configuration File
 * Main configuration settings for the application
 */

// Application Settings
define('APP_NAME', 'HomeKitchen');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost:8000');

// Database Configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'homekitchen');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Paths
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_PATH', BASE_PATH . '/uploads');
define('ASSET_PATH', BASE_PATH . '/assets');

// Session Configuration
define('SESSION_LIFETIME', 86400); // 24 hours
define('SESSION_NAME', 'homekitchen_session');

// Timezone
date_default_timezone_set('Asia/Shanghai');

// Error Reporting (Development mode)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Auto-create required directories
$required_dirs = [
    UPLOAD_PATH,
    BASE_PATH . '/uploads/students',
    BASE_PATH . '/logs',
    BASE_PATH . '/sessions'
];

foreach ($required_dirs as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// Session save path
if (is_dir(BASE_PATH . '/sessions')) {
    session_save_path(BASE_PATH . '/sessions');
}
