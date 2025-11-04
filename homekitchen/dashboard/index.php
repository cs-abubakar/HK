<?php
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

$pageTitle = 'Dashboard Overview';

// Get dashboard statistics
$stats = getDashboardStats();
$topDishes = getTopDishes(5);
$recentActivities = getRecentActivities(10);

// Get today's menu
$todayMenu = getMenuForDate(getCurrentDate());
$tomorrowMenu = getMenuForDate(getTomorrowDate());

// Get today's order breakdown
$brunchBreakdown = getOrdersBreakdown(getCurrentDate(), 'brunch');
$dinnerBreakdown = getOrdersBreakdown(getCurrentDate(), 'dinner');

require_once '../includes/header.php';
?>

<!-- Statistics Cards -->
<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card stat-card">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">Total Students</h6>
                        <h3 class="mb-0"><?php echo $stats['total_students']; ?></h3>
                    </div>
                    <div class="stat-icon bg-gradient-primary text-white">
                        <i class="bi bi-people"></i>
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
                        <h6 class="text-muted mb-2">Active Packages</h6>
                        <h3 class="mb-0"><?php echo $stats['active_packages']; ?></h3>
                    </div>
                    <div class="stat-icon bg-gradient-success text-white">
                        <i class="bi bi-box"></i>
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
                        <h6 class="text-muted mb-2">Today's Orders</h6>
                        <h3 class="mb-0"><?php echo $stats['today_orders_total']; ?></h3>
                        <small class="text-muted">
                            Brunch: <?php echo $stats['today_orders_brunch']; ?> |
                            Dinner: <?php echo $stats['today_orders_dinner']; ?>
                        </small>
                    </div>
                    <div class="stat-icon bg-gradient-warning text-white">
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
                        <h6 class="text-muted mb-2">Monthly Revenue</h6>
                        <h3 class="mb-0"><?php echo formatCurrency($stats['monthly_revenue']); ?></h3>
                        <small class="text-muted">Pending: <?php echo formatCurrency($stats['pending_balance']); ?></small>
                    </div>
                    <div class="stat-icon bg-gradient-info text-white">
                        <i class="bi bi-currency-yen"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Quick Actions -->
    <div class="col-md-12">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
            </div>
            <div class="card-body">
                <div class="row g-2">
                    <div class="col-md-3">
                        <a href="students.php?action=add" class="btn btn-primary w-100">
                            <i class="bi bi-person-plus"></i> Add Student
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="packages.php?action=add" class="btn btn-success w-100">
                            <i class="bi bi-box-seam"></i> Add Package
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="menus.php?action=add" class="btn btn-warning w-100">
                            <i class="bi bi-card-list"></i> Add Menu
                        </a>
                    </div>
                    <div class="col-md-3">
                        <a href="payments.php?action=add" class="btn btn-info w-100">
                            <i class="bi bi-cash-stack"></i> Add Payment
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Today's Menu -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-calendar-check"></i> Today's Menu</h5>
                <span class="badge bg-primary"><?php echo date('F d, Y'); ?></span>
            </div>
            <div class="card-body">
                <?php if ($todayMenu): ?>
                    <div class="mb-3">
                        <h6 class="text-primary"><i class="bi bi-sunrise"></i> Brunch</h6>
                        <p class="mb-0"><?php echo htmlspecialchars($todayMenu['brunch_items']); ?></p>
                    </div>
                    <div>
                        <h6 class="text-warning"><i class="bi bi-sunset"></i> Dinner</h6>
                        <p class="mb-0"><?php echo htmlspecialchars($todayMenu['dinner_items']); ?></p>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No menu set for today</p>
                    <a href="menus.php?action=add" class="btn btn-sm btn-primary">Add Today's Menu</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tomorrow's Menu -->
        <div class="card mt-3">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-calendar-plus"></i> Tomorrow's Menu</h5>
                <span class="badge bg-secondary"><?php echo date('F d, Y', strtotime('+1 day')); ?></span>
            </div>
            <div class="card-body">
                <?php if ($tomorrowMenu): ?>
                    <div class="mb-3">
                        <h6 class="text-primary"><i class="bi bi-sunrise"></i> Brunch</h6>
                        <p class="mb-0"><?php echo htmlspecialchars($tomorrowMenu['brunch_items']); ?></p>
                    </div>
                    <div>
                        <h6 class="text-warning"><i class="bi bi-sunset"></i> Dinner</h6>
                        <p class="mb-0"><?php echo htmlspecialchars($tomorrowMenu['dinner_items']); ?></p>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No menu set for tomorrow</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Today's Order Breakdown -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-pie-chart"></i> Today's Order Breakdown</h5>
            </div>
            <div class="card-body">
                <h6 class="text-primary mb-3"><i class="bi bi-sunrise"></i> Brunch Orders (<?php echo $stats['today_orders_brunch']; ?>)</h6>
                <?php if (!empty($brunchBreakdown)): ?>
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Base</th>
                                <th>Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($brunchBreakdown as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['selected_item']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo strtoupper($item['base']); ?></span></td>
                                <td><strong><?php echo $item['count']; ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-muted">No brunch orders yet</p>
                <?php endif; ?>

                <h6 class="text-warning mb-3 mt-4"><i class="bi bi-sunset"></i> Dinner Orders (<?php echo $stats['today_orders_dinner']; ?>)</h6>
                <?php if (!empty($dinnerBreakdown)): ?>
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Item</th>
                                <th>Base</th>
                                <th>Count</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dinnerBreakdown as $item): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['selected_item']); ?></td>
                                <td><span class="badge bg-secondary"><?php echo strtoupper($item['base']); ?></span></td>
                                <td><strong><?php echo $item['count']; ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-muted">No dinner orders yet</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Top Dishes -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-star"></i> Top Dishes (Last 30 Days)</h5>
            </div>
            <div class="card-body">
                <?php if (!empty($topDishes)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($topDishes as $index => $dish): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <div>
                                    <span class="badge bg-primary me-2">#<?php echo $index + 1; ?></span>
                                    <?php echo htmlspecialchars($dish['selected_item']); ?>
                                </div>
                                <span class="badge bg-success"><?php echo $dish['order_count']; ?> orders</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No order data available</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="col-md-6">
        <div class="card">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Recent Activity</h5>
            </div>
            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                <?php if (!empty($recentActivities)): ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($recentActivities as $activity): ?>
                            <div class="list-group-item px-0 py-2">
                                <?php if ($activity['type'] == 'order'): ?>
                                    <i class="bi bi-cart text-primary"></i>
                                    <strong><?php echo htmlspecialchars($activity['full_name']); ?></strong>
                                    ordered <?php echo htmlspecialchars($activity['selected_item']); ?>
                                    for <?php echo ucfirst($activity['meal_type']); ?>
                                <?php else: ?>
                                    <i class="bi bi-credit-card text-success"></i>
                                    <strong><?php echo htmlspecialchars($activity['full_name']); ?></strong>
                                    paid <?php echo formatCurrency($activity['amount']); ?>
                                    via <?php echo ucfirst(str_replace('_', ' ', $activity['meal_type'])); ?>
                                <?php endif; ?>
                                <br>
                                <small class="text-muted"><?php echo date('M d, Y H:i', strtotime($activity['created_at'])); ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-muted">No recent activity</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
