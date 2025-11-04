<?php
/**
 * Common Functions and Utilities
 */

/**
 * Sanitize input data
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Redirect to a URL
 */
function redirect($url) {
    header("Location: " . $url);
    exit;
}

/**
 * Format currency
 */
function formatCurrency($amount) {
    return '¥' . number_format($amount, 2);
}

/**
 * Format date
 */
function formatDate($date, $format = 'Y-m-d') {
    if (!$date) return '';
    return date($format, strtotime($date));
}

/**
 * Get current date
 */
function getCurrentDate() {
    return date('Y-m-d');
}

/**
 * Get tomorrow's date
 */
function getTomorrowDate() {
    return date('Y-m-d', strtotime('+1 day'));
}

/**
 * Check if today is Sunday
 */
function isSunday() {
    return date('w') == 0;
}

/**
 * Generate unique Widget ID
 */
function generateWidgetId() {
    $prefix = 'WID';
    $number = str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    return $prefix . $number;
}

/**
 * Calculate outstanding balance
 */
function calculateBalance($userId) {
    $db = db();

    // Get package price
    $user = $db->fetchOne("SELECT u.*, p.price FROM users u
                          LEFT JOIN packages p ON u.package_id = p.id
                          WHERE u.id = ?", [$userId]);

    if (!$user) return 0;

    $packagePrice = $user['price'] ?? 0;
    $totalPaid = $user['total_paid'] ?? 0;

    return $packagePrice - $totalPaid;
}

/**
 * Update user statistics
 */
function updateUserStats($userId) {
    $db = db();

    // Calculate total paid
    $totalPaid = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE user_id = ?", [$userId])['total'];

    // Calculate total meals ordered
    $totalMeals = $db->fetchOne("SELECT COUNT(*) as total FROM orders WHERE user_id = ?", [$userId])['total'];

    // Get package price for outstanding balance
    $user = $db->fetchOne("SELECT u.*, p.price FROM users u
                          LEFT JOIN packages p ON u.package_id = p.id
                          WHERE u.id = ?", [$userId]);

    $packagePrice = $user['price'] ?? 0;
    $outstanding = $packagePrice - $totalPaid;

    // Update user record
    $db->update("UPDATE users SET
                total_paid = ?,
                outstanding_balance = ?,
                total_meals_ordered = ?,
                total_revenue = ?
                WHERE id = ?",
                [$totalPaid, $outstanding, $totalMeals, $totalPaid, $userId]);
}

/**
 * Get dashboard statistics
 */
function getDashboardStats() {
    $db = db();

    $stats = [
        'total_students' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE status = 'active'")['count'],
        'active_packages' => $db->fetchOne("SELECT COUNT(*) as count FROM packages WHERE status = 'active'")['count'],
        'today_orders_brunch' => $db->fetchOne("SELECT COUNT(*) as count FROM orders WHERE order_date = CURDATE() AND meal_type = 'brunch'")['count'],
        'today_orders_dinner' => $db->fetchOne("SELECT COUNT(*) as count FROM orders WHERE order_date = CURDATE() AND meal_type = 'dinner'")['count'],
        'monthly_revenue' => $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())")['total'],
        'total_revenue' => $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM payments")['total'],
        'pending_balance' => $db->fetchOne("SELECT COALESCE(SUM(outstanding_balance), 0) as total FROM users WHERE status = 'active'")['total'],
    ];

    $stats['today_orders_total'] = $stats['today_orders_brunch'] + $stats['today_orders_dinner'];

    return $stats;
}

/**
 * Get top dishes
 */
function getTopDishes($limit = 5) {
    $db = db();
    return $db->fetchAll("SELECT selected_item, COUNT(*) as order_count
                         FROM orders
                         WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                         GROUP BY selected_item
                         ORDER BY order_count DESC
                         LIMIT ?", [$limit]);
}

/**
 * Get menu for specific date
 */
function getMenuForDate($date) {
    $db = db();
    $menu = $db->fetchOne("SELECT * FROM menus WHERE date = ?", [$date]);

    // Check if Sunday - override brunch
    if (!$menu && date('w', strtotime($date)) == 0) {
        return [
            'id' => 0,
            'date' => $date,
            'brunch_items' => 'Aloo Paratha only',
            'dinner_items' => ''
        ];
    }

    return $menu;
}

/**
 * Check if student already ordered
 */
function hasOrdered($userId, $date, $mealType) {
    $db = db();
    $order = $db->fetchOne("SELECT id FROM orders WHERE user_id = ? AND order_date = ? AND meal_type = ?",
                          [$userId, $date, $mealType]);
    return $order !== false;
}

/**
 * Parse menu items into array
 */
function parseMenuItems($menuString) {
    if (!$menuString) return [];
    return array_map('trim', explode(',', $menuString));
}

/**
 * Get recent activities
 */
function getRecentActivities($limit = 10) {
    $db = db();
    return $db->fetchAll("
        SELECT 'order' as type, o.created_at, u.full_name, o.meal_type, o.selected_item
        FROM orders o
        JOIN users u ON o.user_id = u.id
        UNION ALL
        SELECT 'payment' as type, p.created_at, u.full_name, p.payment_method, p.amount
        FROM payments p
        JOIN users u ON p.user_id = u.id
        ORDER BY created_at DESC
        LIMIT ?
    ", [$limit]);
}

/**
 * Export data to CSV
 */
function exportToCSV($filename, $headers, $data) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    fputcsv($output, $headers);

    foreach ($data as $row) {
        fputcsv($output, $row);
    }

    fclose($output);
    exit;
}

/**
 * Validate Widget ID
 */
function isValidWidgetId($widgetId) {
    return preg_match('/^WID\d{3,4}$/', $widgetId);
}

/**
 * Get orders breakdown by item
 */
function getOrdersBreakdown($date, $mealType) {
    $db = db();
    return $db->fetchAll("
        SELECT selected_item, base, COUNT(*) as count
        FROM orders
        WHERE order_date = ? AND meal_type = ?
        GROUP BY selected_item, base
        ORDER BY count DESC
    ", [$date, $mealType]);
}

/**
 * Success/Error message display
 */
function displayMessage($type, $message) {
    $alertClass = $type === 'success' ? 'alert-success' : 'alert-danger';
    return '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">
                ' . htmlspecialchars($message) . '
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>';
}
