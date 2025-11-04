<?php
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

$pageTitle = 'Reports & Analytics';
$db = db();

// Get revenue by month
$revenueByMonth = $db->fetchAll("
    SELECT
        DATE_FORMAT(payment_date, '%Y-%m') as month,
        SUM(amount) as total
    FROM payments
    WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(payment_date, '%Y-%m')
    ORDER BY month DESC
");

// Get revenue by student (top 10)
$revenueByStudent = $db->fetchAll("
    SELECT
        u.full_name,
        u.student_id,
        SUM(p.amount) as total_paid
    FROM payments p
    JOIN users u ON p.user_id = u.id
    GROUP BY p.user_id
    ORDER BY total_paid DESC
    LIMIT 10
");

// Get order statistics by month
$ordersByMonth = $db->fetchAll("
    SELECT
        DATE_FORMAT(order_date, '%Y-%m') as month,
        COUNT(*) as total_orders,
        SUM(CASE WHEN meal_type = 'brunch' THEN 1 ELSE 0 END) as brunch_count,
        SUM(CASE WHEN meal_type = 'dinner' THEN 1 ELSE 0 END) as dinner_count
    FROM orders
    WHERE order_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(order_date, '%Y-%m')
    ORDER BY month DESC
");

// Get payment method breakdown
$paymentMethods = $db->fetchAll("
    SELECT
        payment_method,
        COUNT(*) as count,
        SUM(amount) as total
    FROM payments
    GROUP BY payment_method
    ORDER BY total DESC
");

// Get students with outstanding balance
$outstandingBalances = $db->fetchAll("
    SELECT
        u.full_name,
        u.student_id,
        u.outstanding_balance,
        p.name as package_name
    FROM users u
    LEFT JOIN packages p ON u.package_id = p.id
    WHERE u.outstanding_balance > 0
    ORDER BY u.outstanding_balance DESC
");

require_once '../includes/header.php';
?>

<div class="row g-4 mb-4">
    <!-- Revenue by Month -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-graph-up"></i> Revenue by Month</h5>
            </div>
            <div class="card-body">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Total Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($revenueByMonth as $rev): ?>
                        <tr>
                            <td><?php echo date('F Y', strtotime($rev['month'] . '-01')); ?></td>
                            <td><strong><?php echo formatCurrency($rev['total']); ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top Students by Revenue -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-trophy"></i> Top 10 Students by Revenue</h5>
            </div>
            <div class="card-body">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Student</th>
                            <th>Total Paid</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($revenueByStudent as $index => $student): ?>
                        <tr>
                            <td>
                                <span class="badge bg-primary me-2">#<?php echo $index + 1; ?></span>
                                <?php echo htmlspecialchars($student['full_name']); ?>
                                <br><small class="text-muted"><?php echo htmlspecialchars($student['student_id']); ?></small>
                            </td>
                            <td><strong><?php echo formatCurrency($student['total_paid']); ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Orders by Month -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-cart-check"></i> Orders by Month</h5>
            </div>
            <div class="card-body">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Month</th>
                            <th>Total</th>
                            <th>Brunch</th>
                            <th>Dinner</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ordersByMonth as $order): ?>
                        <tr>
                            <td><?php echo date('F Y', strtotime($order['month'] . '-01')); ?></td>
                            <td><strong><?php echo $order['total_orders']; ?></strong></td>
                            <td><span class="badge bg-warning"><?php echo $order['brunch_count']; ?></span></td>
                            <td><span class="badge bg-info"><?php echo $order['dinner_count']; ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Payment Methods -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-wallet2"></i> Payment Methods</h5>
            </div>
            <div class="card-body">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Method</th>
                            <th>Count</th>
                            <th>Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($paymentMethods as $method): ?>
                        <tr>
                            <td><?php echo ucfirst(str_replace('_', ' ', $method['payment_method'])); ?></td>
                            <td><?php echo $method['count']; ?></td>
                            <td><strong><?php echo formatCurrency($method['total']); ?></strong></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Outstanding Balances -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Students with Outstanding Balance</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($outstandingBalances)): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Package</th>
                                <th>Outstanding Balance</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($outstandingBalances as $student): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($student['full_name']); ?></strong>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($student['student_id']); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($student['package_name'] ?? 'N/A'); ?></td>
                                <td><strong class="text-danger"><?php echo formatCurrency($student['outstanding_balance']); ?></strong></td>
                                <td>
                                    <a href="payments.php?action=add" class="btn btn-sm btn-primary">
                                        <i class="bi bi-plus"></i> Add Payment
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                    <p class="text-muted">No outstanding balances</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
