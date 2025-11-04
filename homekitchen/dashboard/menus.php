<?php
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

$pageTitle = 'Menu Management';
$db = db();

// Handle actions
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_menu'])) {
        $date = $_POST['date'];
        $brunch_items = sanitize($_POST['brunch_items']);
        $dinner_items = sanitize($_POST['dinner_items']);

        // Check if it's Sunday and override brunch
        if (date('w', strtotime($date)) == 0) {
            $brunch_items = 'Aloo Paratha only';
        }

        try {
            // Check if menu already exists for this date
            $existing = $db->fetchOne("SELECT id FROM menus WHERE date = ?", [$date]);

            if ($existing) {
                // Update existing menu
                $db->update("UPDATE menus SET brunch_items = ?, dinner_items = ? WHERE date = ?",
                           [$brunch_items, $dinner_items, $date]);
                Session::setFlash('success', 'Menu updated successfully');
            } else {
                // Insert new menu
                $db->insert("INSERT INTO menus (date, brunch_items, dinner_items) VALUES (?, ?, ?)",
                           [$date, $brunch_items, $dinner_items]);
                Session::setFlash('success', 'Menu added successfully');
            }

            redirect('menus.php');
        } catch (Exception $e) {
            $error = 'Error saving menu: ' . $e->getMessage();
        }
    } elseif (isset($_POST['update_menu'])) {
        $id = $_POST['id'];
        $date = $_POST['date'];
        $brunch_items = sanitize($_POST['brunch_items']);
        $dinner_items = sanitize($_POST['dinner_items']);

        // Check if it's Sunday and override brunch
        if (date('w', strtotime($date)) == 0) {
            $brunch_items = 'Aloo Paratha only';
        }

        try {
            $db->update("UPDATE menus SET date = ?, brunch_items = ?, dinner_items = ? WHERE id = ?",
                       [$date, $brunch_items, $dinner_items, $id]);

            Session::setFlash('success', 'Menu updated successfully');
            redirect('menus.php');
        } catch (Exception $e) {
            $error = 'Error updating menu: ' . $e->getMessage();
        }
    }
}

// Handle delete
if ($action === 'delete' && $id) {
    try {
        $db->delete("DELETE FROM menus WHERE id = ?", [$id]);
        Session::setFlash('success', 'Menu deleted successfully');
        redirect('menus.php');
    } catch (Exception $e) {
        Session::setFlash('error', 'Error deleting menu: ' . $e->getMessage());
        redirect('menus.php');
    }
}

// Get menu for edit
$menu = null;
if ($action === 'edit' && $id) {
    $menu = $db->fetchOne("SELECT * FROM menus WHERE id = ?", [$id]);
    if (!$menu) {
        redirect('menus.php');
    }
}

// Get all menus
$menus = $db->fetchAll("SELECT * FROM menus ORDER BY date DESC LIMIT 30");

// Get today's and tomorrow's menu
$todayMenu = getMenuForDate(getCurrentDate());
$tomorrowMenu = getMenuForDate(getTomorrowDate());

require_once '../includes/header.php';
?>

<?php if (Session::hasFlash('success')): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php echo Session::getFlash('success'); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (Session::hasFlash('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo Session::getFlash('error'); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($error): ?>
    <div class="alert alert-danger alert-dismissible fade show">
        <?php echo $error; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($action === 'list'): ?>

    <!-- Current Menus -->
    <div class="row g-4 mb-4">
        <!-- Today's Menu -->
        <div class="col-md-6">
            <div class="card stat-card">
                <div class="card-header bg-gradient-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-calendar-check"></i> Today's Menu</h5>
                    <small><?php echo date('l, F d, Y'); ?></small>
                </div>
                <div class="card-body">
                    <?php if ($todayMenu): ?>
                        <div class="mb-3">
                            <h6 class="text-primary"><i class="bi bi-sunrise"></i> Brunch</h6>
                            <p><?php echo nl2br(htmlspecialchars($todayMenu['brunch_items'])); ?></p>
                        </div>
                        <div class="mb-3">
                            <h6 class="text-warning"><i class="bi bi-sunset"></i> Dinner</h6>
                            <p><?php echo nl2br(htmlspecialchars($todayMenu['dinner_items'])); ?></p>
                        </div>
                        <a href="?action=edit&id=<?php echo $todayMenu['id']; ?>" class="btn btn-sm btn-warning">
                            <i class="bi bi-pencil"></i> Edit Today's Menu
                        </a>
                    <?php else: ?>
                        <p class="text-muted">No menu set for today</p>
                        <a href="?action=add&date=<?php echo getCurrentDate(); ?>" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus"></i> Add Today's Menu
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Tomorrow's Menu -->
        <div class="col-md-6">
            <div class="card stat-card">
                <div class="card-header bg-gradient-success text-white">
                    <h5 class="mb-0"><i class="bi bi-calendar-plus"></i> Tomorrow's Menu</h5>
                    <small><?php echo date('l, F d, Y', strtotime('+1 day')); ?></small>
                </div>
                <div class="card-body">
                    <?php if ($tomorrowMenu): ?>
                        <div class="mb-3">
                            <h6 class="text-primary"><i class="bi bi-sunrise"></i> Brunch</h6>
                            <p><?php echo nl2br(htmlspecialchars($tomorrowMenu['brunch_items'])); ?></p>
                        </div>
                        <div class="mb-3">
                            <h6 class="text-warning"><i class="bi bi-sunset"></i> Dinner</h6>
                            <p><?php echo nl2br(htmlspecialchars($tomorrowMenu['dinner_items'])); ?></p>
                        </div>
                        <a href="?action=edit&id=<?php echo $tomorrowMenu['id']; ?>" class="btn btn-sm btn-warning">
                            <i class="bi bi-pencil"></i> Edit Tomorrow's Menu
                        </a>
                    <?php else: ?>
                        <p class="text-muted">No menu set for tomorrow</p>
                        <a href="?action=add&date=<?php echo getTomorrowDate(); ?>" class="btn btn-sm btn-primary">
                            <i class="bi bi-plus"></i> Add Tomorrow's Menu
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Menu List -->
    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-card-list"></i> All Menus</h5>
            <a href="?action=add" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Add Menu
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Day</th>
                            <th>Brunch Items</th>
                            <th>Dinner Items</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($menus as $m): ?>
                        <tr>
                            <td>
                                <strong><?php echo formatDate($m['date'], 'M d, Y'); ?></strong>
                                <?php if ($m['date'] === getCurrentDate()): ?>
                                    <span class="badge bg-success">Today</span>
                                <?php elseif ($m['date'] === getTomorrowDate()): ?>
                                    <span class="badge bg-info">Tomorrow</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php
                                $dayOfWeek = date('l', strtotime($m['date']));
                                if ($dayOfWeek === 'Sunday') {
                                    echo '<span class="badge bg-warning">Sunday</span>';
                                } else {
                                    echo $dayOfWeek;
                                }
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars(substr($m['brunch_items'], 0, 50)) . '...'; ?></td>
                            <td><?php echo htmlspecialchars(substr($m['dinner_items'], 0, 50)) . '...'; ?></td>
                            <td>
                                <a href="?action=edit&id=<?php echo $m['id']; ?>" class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="?action=delete&id=<?php echo $m['id']; ?>" class="btn btn-sm btn-danger delete-confirm">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

<?php elseif ($action === 'add'): ?>
    <!-- Add Menu Form -->
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Add New Menu</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label">Date *</label>
                    <input type="date" name="date" class="form-control" value="<?php echo $_GET['date'] ?? getCurrentDate(); ?>" required>
                    <small class="text-muted">Note: Brunch on Sundays is automatically set to "Aloo Paratha only"</small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Brunch Items *</label>
                    <textarea name="brunch_items" class="form-control" rows="4" placeholder="Enter brunch items (comma separated)" required></textarea>
                    <small class="text-muted">Example: Chicken Curry with Rice/Roti, Veg Mix Rice/Roti, Egg Fried Rice</small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Dinner Items *</label>
                    <textarea name="dinner_items" class="form-control" rows="4" placeholder="Enter dinner items (comma separated)" required></textarea>
                    <small class="text-muted">Example: Beef Stir Fry with Rice/Roti, Fish Curry Rice/Roti, Veg Noodles</small>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="menus.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" name="add_menu" class="btn btn-primary">
                        <i class="bi bi-save"></i> Add Menu
                    </button>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($action === 'edit' && $menu): ?>
    <!-- Edit Menu Form -->
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-pencil"></i> Edit Menu - <?php echo formatDate($menu['date'], 'M d, Y'); ?></h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="id" value="<?php echo $menu['id']; ?>">

                <div class="mb-3">
                    <label class="form-label">Date *</label>
                    <input type="date" name="date" class="form-control" value="<?php echo $menu['date']; ?>" required>
                    <?php if (date('w', strtotime($menu['date'])) == 0): ?>
                        <small class="text-warning"><i class="bi bi-exclamation-triangle"></i> This is a Sunday. Brunch will automatically be "Aloo Paratha only"</small>
                    <?php endif; ?>
                </div>

                <div class="mb-3">
                    <label class="form-label">Brunch Items *</label>
                    <textarea name="brunch_items" class="form-control" rows="4" required><?php echo htmlspecialchars($menu['brunch_items']); ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Dinner Items *</label>
                    <textarea name="dinner_items" class="form-control" rows="4" required><?php echo htmlspecialchars($menu['dinner_items']); ?></textarea>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="menus.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" name="update_menu" class="btn btn-primary">
                        <i class="bi bi-save"></i> Update Menu
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
