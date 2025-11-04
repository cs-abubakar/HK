<?php
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

$pageTitle = 'Packages Management';
$db = db();

// Handle actions
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_package'])) {
        $name = sanitize($_POST['name']);
        $duration_days = (int)$_POST['duration_days'];
        $price = (float)$_POST['price'];
        $meals_per_day = (int)$_POST['meals_per_day'];
        $status = $_POST['status'] ?? 'active';

        try {
            $db->insert("INSERT INTO packages (name, duration_days, price, meals_per_day, status)
                        VALUES (?, ?, ?, ?, ?)",
                        [$name, $duration_days, $price, $meals_per_day, $status]);

            Session::setFlash('success', 'Package added successfully');
            redirect('packages.php');
        } catch (Exception $e) {
            $error = 'Error adding package: ' . $e->getMessage();
        }
    } elseif (isset($_POST['update_package'])) {
        $id = $_POST['id'];
        $name = sanitize($_POST['name']);
        $duration_days = (int)$_POST['duration_days'];
        $price = (float)$_POST['price'];
        $meals_per_day = (int)$_POST['meals_per_day'];
        $status = $_POST['status'];

        try {
            $db->update("UPDATE packages SET
                        name = ?,
                        duration_days = ?,
                        price = ?,
                        meals_per_day = ?,
                        status = ?
                        WHERE id = ?",
                        [$name, $duration_days, $price, $meals_per_day, $status, $id]);

            Session::setFlash('success', 'Package updated successfully');
            redirect('packages.php');
        } catch (Exception $e) {
            $error = 'Error updating package: ' . $e->getMessage();
        }
    }
}

// Handle delete
if ($action === 'delete' && $id) {
    try {
        $db->delete("DELETE FROM packages WHERE id = ?", [$id]);
        Session::setFlash('success', 'Package deleted successfully');
        redirect('packages.php');
    } catch (Exception $e) {
        Session::setFlash('error', 'Error deleting package: ' . $e->getMessage());
        redirect('packages.php');
    }
}

// Get package for edit
$package = null;
if ($action === 'edit' && $id) {
    $package = $db->fetchOne("SELECT * FROM packages WHERE id = ?", [$id]);
    if (!$package) {
        redirect('packages.php');
    }
}

// Get all packages with student count
$packages = $db->fetchAll("
    SELECT p.*,
           COUNT(u.id) as student_count
    FROM packages p
    LEFT JOIN users u ON p.id = u.package_id AND u.status = 'active'
    GROUP BY p.id
    ORDER BY p.created_at DESC
");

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
    <!-- Packages List -->
    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-box"></i> All Packages</h5>
            <a href="?action=add" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Add Package
            </a>
        </div>
        <div class="card-body">
            <div class="row g-4">
                <?php foreach ($packages as $pkg): ?>
                <div class="col-md-4">
                    <div class="card stat-card h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start mb-3">
                                <h5 class="card-title"><?php echo htmlspecialchars($pkg['name']); ?></h5>
                                <?php if ($pkg['status'] === 'active'): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </div>

                            <div class="mb-3">
                                <h3 class="text-primary mb-0"><?php echo formatCurrency($pkg['price']); ?></h3>
                                <small class="text-muted">for <?php echo $pkg['duration_days']; ?> days</small>
                            </div>

                            <ul class="list-unstyled mb-3">
                                <li><i class="bi bi-check-circle text-success"></i> <?php echo $pkg['meals_per_day']; ?> meals per day</li>
                                <li><i class="bi bi-people text-info"></i> <?php echo $pkg['student_count']; ?> active students</li>
                                <li><i class="bi bi-calendar text-warning"></i> <?php echo $pkg['duration_days']; ?> days duration</li>
                            </ul>

                            <div class="d-flex gap-2">
                                <a href="?action=edit&id=<?php echo $pkg['id']; ?>" class="btn btn-sm btn-warning flex-fill">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>
                                <a href="?action=delete&id=<?php echo $pkg['id']; ?>" class="btn btn-sm btn-danger delete-confirm">
                                    <i class="bi bi-trash"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

<?php elseif ($action === 'add'): ?>
    <!-- Add Package Form -->
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-box-seam"></i> Add New Package</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Package Name *</label>
                        <input type="text" name="name" class="form-control" placeholder="e.g., Monthly Package - 2 Meals" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Duration (Days) *</label>
                        <input type="number" name="duration_days" class="form-control" min="1" value="30" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Price (¥) *</label>
                        <input type="number" name="price" class="form-control" min="0" step="0.01" placeholder="600.00" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Meals Per Day *</label>
                        <select name="meals_per_day" class="form-select" required>
                            <option value="1">1 Meal (Lunch or Dinner)</option>
                            <option value="2" selected>2 Meals (Lunch & Dinner)</option>
                            <option value="3">3 Meals (Breakfast, Lunch & Dinner)</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" selected>Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex justify-content-between">
                    <a href="packages.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" name="add_package" class="btn btn-primary">
                        <i class="bi bi-save"></i> Add Package
                    </button>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($action === 'edit' && $package): ?>
    <!-- Edit Package Form -->
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-pencil"></i> Edit Package</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="id" value="<?php echo $package['id']; ?>">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Package Name *</label>
                        <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($package['name']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Duration (Days) *</label>
                        <input type="number" name="duration_days" class="form-control" min="1" value="<?php echo $package['duration_days']; ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Price (¥) *</label>
                        <input type="number" name="price" class="form-control" min="0" step="0.01" value="<?php echo $package['price']; ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Meals Per Day *</label>
                        <select name="meals_per_day" class="form-select" required>
                            <option value="1" <?php echo $package['meals_per_day'] == 1 ? 'selected' : ''; ?>>1 Meal</option>
                            <option value="2" <?php echo $package['meals_per_day'] == 2 ? 'selected' : ''; ?>>2 Meals</option>
                            <option value="3" <?php echo $package['meals_per_day'] == 3 ? 'selected' : ''; ?>>3 Meals</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?php echo $package['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $package['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="d-flex justify-content-between">
                    <a href="packages.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" name="update_package" class="btn btn-primary">
                        <i class="bi bi-save"></i> Update Package
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
