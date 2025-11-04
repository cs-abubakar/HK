<?php
/**
 * Login Page - Entry point for admin and student login
 */
require_once 'config/config.php';
require_once 'config/session.php';
require_once 'config/database.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

// Redirect if already logged in
if (Session::isAdminLoggedIn()) {
    redirect('/dashboard/index.php');
}

if (Session::isStudentLoggedIn()) {
    redirect('/student/dashboard.php');
}

// Handle login
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['admin_login'])) {
        $username = sanitize($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (adminLogin($username, $password)) {
            redirect('/dashboard/index.php');
        } else {
            $error = 'Invalid username or password';
        }
    } elseif (isset($_POST['student_login'])) {
        $widgetId = strtoupper(sanitize($_POST['widget_id'] ?? ''));

        if (studentLogin($widgetId)) {
            redirect('/student/dashboard.php');
        } else {
            $error = 'Invalid Widget ID or inactive account';
        }
    }
}

if (isset($_GET['error'])) {
    $error = sanitize($_GET['error']);
}

if (isset($_GET['success'])) {
    $success = sanitize($_GET['success']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
        }
        .login-container {
            max-width: 900px;
            margin: 0 auto;
        }
        .login-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }
        .nav-tabs .nav-link {
            color: #667eea;
            font-weight: 600;
        }
        .nav-tabs .nav-link.active {
            color: #764ba2;
            border-bottom: 3px solid #764ba2;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .btn-primary:hover {
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="login-container">
            <div class="login-card">
                <div class="login-header">
                    <h1 class="mb-2">🏠 HomeKitchen</h1>
                    <p class="mb-0">Yangtze University Canteen Management System</p>
                </div>

                <div class="card-body p-4">
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <?php echo $success; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <ul class="nav nav-tabs mb-4" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#admin-login" type="button">
                                Admin Login
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#student-login" type="button">
                                Student Login
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Admin Login Tab -->
                        <div class="tab-pane fade show active" id="admin-login">
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label class="form-label">Username</label>
                                    <input type="text" name="username" class="form-control" required autofocus>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Password</label>
                                    <input type="password" name="password" class="form-control" required>
                                </div>
                                <button type="submit" name="admin_login" class="btn btn-primary w-100 py-2">
                                    Login as Admin
                                </button>
                                <div class="mt-3 text-muted small">
                                    Default: admin / admin123
                                </div>
                            </form>
                        </div>

                        <!-- Student Login Tab -->
                        <div class="tab-pane fade" id="student-login">
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label class="form-label">Widget ID</label>
                                    <input type="text" name="widget_id" class="form-control" placeholder="Enter your Widget ID (e.g., WID001)" required>
                                    <div class="form-text">Use your assigned Widget ID to login</div>
                                </div>
                                <button type="submit" name="student_login" class="btn btn-primary w-100 py-2">
                                    Login as Student
                                </button>
                                <div class="mt-3 text-muted small">
                                    Contact admin if you forgot your Widget ID
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="card-footer text-center text-muted">
                    <small>HomeKitchen v<?php echo APP_VERSION; ?> &copy; 2025 Yangtze University</small>
                </div>
            </div>

            <div class="text-center mt-4 text-white">
                <p>Server: <strong>http://localhost:8000</strong></p>
                <p class="mb-0 small">Running offline on macOS - <?php echo date('Y-m-d H:i:s'); ?></p>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
