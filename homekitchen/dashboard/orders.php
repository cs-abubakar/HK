<?php
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

$pageTitle = 'Orders Management';
$db = db();

// Get filter parameters
$filterDate = $_GET['date'] ?? getCurrentDate();
$filterMealType = $_GET['meal_type'] ?? 'all';

// Get orders based on filters
$sql = "SELECT o.*, u.full_name, u.student_id, m.date as menu_date
        FROM orders o
        JOIN users u ON o.user_id = u.id
        JOIN menus m ON o.menu_id = m.id
        WHERE o.order_date = ?";

$params = [$filterDate];

if ($filterMealType !== 'all') {
    $sql .= " AND o.meal_type = ?";
    $params[] = $filterMealType;
}

$sql .= " ORDER BY o.created_at DESC";

$orders = $db->fetchAll($sql, $params);

// Get order statistics for the selected date
$brunchCount = $db->fetchOne("SELECT COUNT(*) as count FROM orders WHERE order_date = ? AND meal_type = 'brunch'", [$filterDate])['count'];
$dinnerCount = $db->fetchOne("SELECT COUNT(*) as count FROM orders WHERE order_date = ? AND meal_type = 'dinner'", [$filterDate])['count'];

// Get breakdown by item
$brunchBreakdown = getOrdersBreakdown($filterDate, 'brunch');
$dinnerBreakdown = getOrdersBreakdown($filterDate, 'dinner');

require_once '../includes/header.php';
?>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Total Orders</h6>
                        <h3 class="mb-0"><?php echo $brunchCount + $dinnerCount; ?></h3>
                    </div>
                    <div class="stat-icon bg-gradient-primary text-white">
                        <i class="bi bi-cart"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Brunch Orders</h6>
                        <h3 class="mb-0"><?php echo $brunchCount; ?></h3>
                    </div>
                    <div class="stat-icon bg-gradient-warning text-white">
                        <i class="bi bi-sunrise"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Dinner Orders</h6>
                        <h3 class="mb-0"><?php echo $dinnerCount; ?></h3>
                    </div>
                    <div class="stat-icon bg-gradient-info text-white">
                        <i class="bi bi-sunset"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Date</h6>
                        <h6 class="mb-0"><?php echo formatDate($filterDate, 'M d, Y'); ?></h6>
                    </div>
                    <div class="stat-icon bg-gradient-success text-white">
                        <i class="bi bi-calendar"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="" class="row g-3">
            <div class="col-md-5">
                <label class="form-label">Filter by Date</label>
                <input type="date" name="date" class="form-control" value="<?php echo $filterDate; ?>">
            </div>
            <div class="col-md-5">
                <label class="form-label">Filter by Meal Type</label>
                <select name="meal_type" class="form-select">
                    <option value="all" <?php echo $filterMealType === 'all' ? 'selected' : ''; ?>>All Meals</option>
                    <option value="brunch" <?php echo $filterMealType === 'brunch' ? 'selected' : ''; ?>>Brunch Only</option>
                    <option value="dinner" <?php echo $filterMealType === 'dinner' ? 'selected' : ''; ?>>Dinner Only</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label">&nbsp;</label>
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-filter"></i> Apply
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Order Breakdown -->
<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-sunrise"></i> Brunch Breakdown (<?php echo $brunchCount; ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($brunchBreakdown)): ?>
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Base</th>
                                <th>Count</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($brunchBreakdown as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['selected_item']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo strtoupper($item['base']); ?></span></td>
                                <td><strong><?php echo $item['count']; ?></strong></td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar" style="width: <?php echo ($item['count'] / $brunchCount * 100); ?>%">
                                            <?php echo round($item['count'] / $brunchCount * 100); ?>%
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-muted">No brunch orders for this date</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-sunset"></i> Dinner Breakdown (<?php echo $dinnerCount; ?>)</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($dinnerBreakdown)): ?>
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Base</th>
                                <th>Count</th>
                                <th>Percentage</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dinnerBreakdown as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['selected_item']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo strtoupper($item['base']); ?></span></td>
                                <td><strong><?php echo $item['count']; ?></strong></td>
                                <td>
                                    <div class="progress" style="height: 20px;">
                                        <div class="progress-bar bg-warning" style="width: <?php echo ($item['count'] / $dinnerCount * 100); ?>%">
                                            <?php echo round($item['count'] / $dinnerCount * 100); ?>%
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-muted">No dinner orders for this date</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- All Orders List -->
<div class="card">
    <div class="card-header bg-white">
        <h5 class="mb-0"><i class="bi bi-list"></i> All Orders</h5>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Order Time</th>
                        <th>Student</th>
                        <th>Meal Type</th>
                        <th>Selected Item</th>
                        <th>Base</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($orders)): ?>
                        <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><?php echo formatDate($order['created_at'], 'H:i:s'); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($order['full_name']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($order['student_id']); ?></small>
                            </td>
                            <td>
                                <?php if ($order['meal_type'] === 'brunch'): ?>
                                    <span class="badge bg-warning"><i class="bi bi-sunrise"></i> Brunch</span>
                                <?php else: ?>
                                    <span class="badge bg-info"><i class="bi bi-sunset"></i> Dinner</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($order['selected_item']); ?></td>
                            <td><span class="badge bg-secondary"><?php echo strtoupper($order['base']); ?></span></td>
                            <td><?php echo formatDate($order['order_date'], 'M d, Y'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No orders found for selected filters</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
