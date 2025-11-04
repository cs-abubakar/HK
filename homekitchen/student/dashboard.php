<?php
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

requireStudentLogin();

$db = db();
$student = getCurrentStudent();
$todayDate = getCurrentDate();
$tomorrowDate = getTomorrowDate();

// Get today's menu
$todayMenu = getMenuForDate($todayDate);
$tomorrowMenu = getMenuForDate($tomorrowDate);

// Handle order submission
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $meal_type = $_POST['meal_type'];
    $selected_item = sanitize($_POST['selected_item']);
    $base = $_POST['base'];
    $order_date = $_POST['order_date'];

    // Check if already ordered
    if (hasOrdered($student['id'], $order_date, $meal_type)) {
        $error = 'You have already placed an order for this meal';
    } else {
        // Get menu_id
        $menu = $db->fetchOne("SELECT id FROM menus WHERE date = ?", [$order_date]);

        if ($menu) {
            try {
                $db->insert("INSERT INTO orders (user_id, menu_id, meal_type, selected_item, base, order_date)
                            VALUES (?, ?, ?, ?, ?, ?)",
                            [$student['id'], $menu['id'], $meal_type, $selected_item, $base, $order_date]);

                // Update user stats
                $db->update("UPDATE users SET total_meals_ordered = total_meals_ordered + 1 WHERE id = ?", [$student['id']]);

                $message = 'Order placed successfully!';
                $student = getCurrentStudent(); // Refresh student data
            } catch (Exception $e) {
                $error = 'Error placing order: ' . $e->getMessage();
            }
        } else {
            $error = 'No menu available for this date';
        }
    }
}

// Get today's orders
$todayOrders = $db->fetchAll("
    SELECT o.*, m.date
    FROM orders o
    JOIN menus m ON o.menu_id = m.id
    WHERE o.user_id = ? AND o.order_date = ?
    ORDER BY o.created_at DESC
", [$student['id'], $todayDate]);

// Get order history (last 30 days)
$orderHistory = $db->fetchAll("
    SELECT o.*, m.date
    FROM orders o
    JOIN menus m ON o.menu_id = m.id
    WHERE o.user_id = ? AND o.order_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    ORDER BY o.order_date DESC, o.created_at DESC
    LIMIT 20
", [$student['id']]);

// Check if already ordered today
$hasBrunchOrder = hasOrdered($student['id'], $todayDate, 'brunch');
$hasDinnerOrder = hasOrdered($student['id'], $todayDate, 'dinner');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px 0;
        }
        .main-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .card {
            border-radius: 15px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            border: none;
            margin-bottom: 20px;
        }
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px 15px 0 0 !important;
            padding: 20px;
        }
        .stat-box {
            background: white;
            border-radius: 10px;
            padding: 15px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .menu-item {
            padding: 15px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            margin-bottom: 10px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .menu-item:hover {
            border-color: #667eea;
            background: #f8f9ff;
        }
        .menu-item input[type="radio"] {
            margin-right: 10px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
        }
        .order-placed {
            background: #d4edda;
            border-color: #c3e6cb;
        }
    </style>
</head>
<body>
    <div class="container main-container">
        <!-- Header -->
        <div class="card">
            <div class="card-header">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="mb-0">Welcome, <?php echo htmlspecialchars($student['full_name']); ?>!</h4>
                        <small><?php echo htmlspecialchars($student['student_id']); ?> | Widget ID: <?php echo htmlspecialchars($student['widget_id']); ?></small>
                    </div>
                    <a href="logout.php" class="btn btn-light btn-sm">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                </div>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <div class="stat-box">
                            <h6 class="text-muted">Package</h6>
                            <strong><?php echo htmlspecialchars($student['package_name'] ?? 'None'); ?></strong>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <h6 class="text-muted">Total Paid</h6>
                            <strong class="text-success"><?php echo formatCurrency($student['total_paid']); ?></strong>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <h6 class="text-muted">Balance</h6>
                            <strong class="text-danger"><?php echo formatCurrency($student['outstanding_balance']); ?></strong>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-box">
                            <h6 class="text-muted">Meals Ordered</h6>
                            <strong class="text-primary"><?php echo $student['total_meals_ordered']; ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="bi bi-check-circle"></i> <?php echo $message; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Today's Menu -->
        <div class="row g-4">
            <!-- Brunch -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-sunrise"></i> Today's Brunch</h5>
                        <small><?php echo date('l, F d, Y'); ?></small>
                    </div>
                    <div class="card-body">
                        <?php if ($hasBrunchOrder): ?>
                            <div class="alert alert-success">
                                <i class="bi bi-check-circle"></i> You have already ordered brunch for today!
                            </div>
                        <?php elseif ($todayMenu): ?>
                            <form method="POST" action="">
                                <input type="hidden" name="meal_type" value="brunch">
                                <input type="hidden" name="order_date" value="<?php echo $todayDate; ?>">

                                <h6 class="mb-3">Select Your Dish:</h6>
                                <?php
                                $brunchItems = parseMenuItems($todayMenu['brunch_items']);
                                foreach ($brunchItems as $item):
                                ?>
                                <label class="menu-item">
                                    <input type="radio" name="selected_item" value="<?php echo htmlspecialchars($item); ?>" required>
                                    <strong><?php echo htmlspecialchars($item); ?></strong>
                                </label>
                                <?php endforeach; ?>

                                <h6 class="mt-3 mb-3">Choose Base:</h6>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="menu-item">
                                            <input type="radio" name="base" value="rice" required>
                                            Rice
                                        </label>
                                    </div>
                                    <div class="col-6">
                                        <label class="menu-item">
                                            <input type="radio" name="base" value="roti" required>
                                            Roti
                                        </label>
                                    </div>
                                </div>

                                <button type="submit" name="place_order" class="btn btn-primary w-100 mt-3">
                                    <i class="bi bi-cart-check"></i> Place Brunch Order
                                </button>
                            </form>
                        <?php else: ?>
                            <p class="text-muted">No brunch menu available for today</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Dinner -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-sunset"></i> Today's Dinner</h5>
                        <small><?php echo date('l, F d, Y'); ?></small>
                    </div>
                    <div class="card-body">
                        <?php if ($hasDinnerOrder): ?>
                            <div class="alert alert-success">
                                <i class="bi bi-check-circle"></i> You have already ordered dinner for today!
                            </div>
                        <?php elseif ($todayMenu): ?>
                            <form method="POST" action="">
                                <input type="hidden" name="meal_type" value="dinner">
                                <input type="hidden" name="order_date" value="<?php echo $todayDate; ?>">

                                <h6 class="mb-3">Select Your Dish:</h6>
                                <?php
                                $dinnerItems = parseMenuItems($todayMenu['dinner_items']);
                                foreach ($dinnerItems as $item):
                                ?>
                                <label class="menu-item">
                                    <input type="radio" name="selected_item" value="<?php echo htmlspecialchars($item); ?>" required>
                                    <strong><?php echo htmlspecialchars($item); ?></strong>
                                </label>
                                <?php endforeach; ?>

                                <h6 class="mt-3 mb-3">Choose Base:</h6>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <label class="menu-item">
                                            <input type="radio" name="base" value="rice" required>
                                            Rice
                                        </label>
                                    </div>
                                    <div class="col-6">
                                        <label class="menu-item">
                                            <input type="radio" name="base" value="roti" required>
                                            Roti
                                        </label>
                                    </div>
                                </div>

                                <button type="submit" name="place_order" class="btn btn-primary w-100 mt-3">
                                    <i class="bi bi-cart-check"></i> Place Dinner Order
                                </button>
                            </form>
                        <?php else: ?>
                            <p class="text-muted">No dinner menu available for today</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Order History -->
        <div class="card mt-4">
            <div class="card-header">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Orders</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($orderHistory)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Meal</th>
                                <th>Item</th>
                                <th>Base</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orderHistory as $order): ?>
                            <tr>
                                <td><?php echo formatDate($order['order_date'], 'M d, Y'); ?></td>
                                <td>
                                    <?php if ($order['meal_type'] === 'brunch'): ?>
                                        <span class="badge bg-warning"><i class="bi bi-sunrise"></i> Brunch</span>
                                    <?php else: ?>
                                        <span class="badge bg-info"><i class="bi bi-sunset"></i> Dinner</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($order['selected_item']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo strtoupper($order['base']); ?></span></td>
                                <td><small><?php echo formatDate($order['created_at'], 'H:i'); ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <p class="text-muted">No order history yet. Place your first order!</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="text-center mt-4 text-white">
            <p class="mb-0">HomeKitchen v<?php echo APP_VERSION; ?> - Yangtze University</p>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
