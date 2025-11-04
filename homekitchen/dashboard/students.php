<?php
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

$pageTitle = 'Students Management';
$db = db();

// Handle actions
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$message = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_student'])) {
        $full_name = sanitize($_POST['full_name']);
        $student_id = sanitize($_POST['student_id']);
        $contact_number = sanitize($_POST['contact_number']);
        $wechat_id = sanitize($_POST['wechat_id']);
        $widget_id = strtoupper(sanitize($_POST['widget_id']));
        $package_id = $_POST['package_id'] ?? null;
        $start_date = $_POST['start_date'] ?? getCurrentDate();

        try {
            $db->insert("INSERT INTO users (full_name, student_id, contact_number, wechat_id, widget_id, package_id, start_date)
                        VALUES (?, ?, ?, ?, ?, ?, ?)",
                        [$full_name, $student_id, $contact_number, $wechat_id, $widget_id, $package_id, $start_date]);

            Session::setFlash('success', 'Student added successfully');
            redirect('students.php');
        } catch (Exception $e) {
            $error = 'Error adding student: ' . $e->getMessage();
        }
    } elseif (isset($_POST['update_student'])) {
        $id = $_POST['id'];
        $full_name = sanitize($_POST['full_name']);
        $student_id = sanitize($_POST['student_id']);
        $contact_number = sanitize($_POST['contact_number']);
        $wechat_id = sanitize($_POST['wechat_id']);
        $widget_id = strtoupper(sanitize($_POST['widget_id']));
        $package_id = $_POST['package_id'] ?? null;
        $start_date = $_POST['start_date'];
        $status = $_POST['status'];

        try {
            $db->update("UPDATE users SET
                        full_name = ?,
                        student_id = ?,
                        contact_number = ?,
                        wechat_id = ?,
                        widget_id = ?,
                        package_id = ?,
                        start_date = ?,
                        status = ?
                        WHERE id = ?",
                        [$full_name, $student_id, $contact_number, $wechat_id, $widget_id, $package_id, $start_date, $status, $id]);

            updateUserStats($id);

            Session::setFlash('success', 'Student updated successfully');
            redirect('students.php');
        } catch (Exception $e) {
            $error = 'Error updating student: ' . $e->getMessage();
        }
    }
}

// Handle delete
if ($action === 'delete' && $id) {
    try {
        $db->delete("DELETE FROM users WHERE id = ?", [$id]);
        Session::setFlash('success', 'Student deleted successfully');
        redirect('students.php');
    } catch (Exception $e) {
        Session::setFlash('error', 'Error deleting student: ' . $e->getMessage());
        redirect('students.php');
    }
}

// Get all packages for dropdown
$packages = $db->fetchAll("SELECT * FROM packages WHERE status = 'active' ORDER BY name");

// Get student for edit
$student = null;
if ($action === 'edit' && $id) {
    $student = $db->fetchOne("SELECT * FROM users WHERE id = ?", [$id]);
    if (!$student) {
        redirect('students.php');
    }
}

// Get all students with package info
$students = $db->fetchAll("
    SELECT u.*, p.name as package_name, p.price as package_price
    FROM users u
    LEFT JOIN packages p ON u.package_id = p.id
    ORDER BY u.created_at DESC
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
    <!-- Students List -->
    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-people"></i> All Students</h5>
            <a href="?action=add" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Add Student
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <th>Widget ID</th>
                            <th>Contact</th>
                            <th>Package</th>
                            <th>Paid / Balance</th>
                            <th>Meals Ordered</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $s): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($s['student_id']); ?></strong></td>
                            <td><?php echo htmlspecialchars($s['full_name']); ?></td>
                            <td><code><?php echo htmlspecialchars($s['widget_id']); ?></code></td>
                            <td>
                                <?php echo htmlspecialchars($s['contact_number']); ?><br>
                                <small class="text-muted"><?php echo htmlspecialchars($s['wechat_id']); ?></small>
                            </td>
                            <td>
                                <?php if ($s['package_name']): ?>
                                    <span class="badge bg-info"><?php echo htmlspecialchars($s['package_name']); ?></span>
                                <?php else: ?>
                                    <span class="text-muted">No package</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong><?php echo formatCurrency($s['total_paid']); ?></strong> /
                                <span class="text-danger"><?php echo formatCurrency($s['outstanding_balance']); ?></span>
                            </td>
                            <td><span class="badge bg-secondary"><?php echo $s['total_meals_ordered']; ?></span></td>
                            <td>
                                <?php if ($s['status'] === 'active'): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="?action=edit&id=<?php echo $s['id']; ?>" class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="?action=delete&id=<?php echo $s['id']; ?>" class="btn btn-sm btn-danger delete-confirm">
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
    <!-- Add Student Form -->
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-person-plus"></i> Add New Student</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="full_name" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Student ID *</label>
                        <input type="text" name="student_id" class="form-control" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="contact_number" class="form-control">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">WeChat ID</label>
                        <input type="text" name="wechat_id" class="form-control">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Widget ID *</label>
                        <input type="text" name="widget_id" class="form-control" placeholder="e.g., WID001" required>
                        <small class="text-muted">Unique ID for student login</small>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Package</label>
                        <select name="package_id" class="form-select">
                            <option value="">No package</option>
                            <?php foreach ($packages as $pkg): ?>
                                <option value="<?php echo $pkg['id']; ?>">
                                    <?php echo htmlspecialchars($pkg['name']); ?> - <?php echo formatCurrency($pkg['price']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control" value="<?php echo getCurrentDate(); ?>">
                    </div>
                </div>
                <div class="d-flex justify-content-between">
                    <a href="students.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" name="add_student" class="btn btn-primary">
                        <i class="bi bi-save"></i> Add Student
                    </button>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($action === 'edit' && $student): ?>
    <!-- Edit Student Form -->
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-pencil"></i> Edit Student</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="id" value="<?php echo $student['id']; ?>">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Full Name *</label>
                        <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($student['full_name']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Student ID *</label>
                        <input type="text" name="student_id" class="form-control" value="<?php echo htmlspecialchars($student['student_id']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Contact Number</label>
                        <input type="text" name="contact_number" class="form-control" value="<?php echo htmlspecialchars($student['contact_number']); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">WeChat ID</label>
                        <input type="text" name="wechat_id" class="form-control" value="<?php echo htmlspecialchars($student['wechat_id']); ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Widget ID *</label>
                        <input type="text" name="widget_id" class="form-control" value="<?php echo htmlspecialchars($student['widget_id']); ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Package</label>
                        <select name="package_id" class="form-select">
                            <option value="">No package</option>
                            <?php foreach ($packages as $pkg): ?>
                                <option value="<?php echo $pkg['id']; ?>" <?php echo $student['package_id'] == $pkg['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($pkg['name']); ?> - <?php echo formatCurrency($pkg['price']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Start Date</label>
                        <input type="date" name="start_date" class="form-control" value="<?php echo $student['start_date']; ?>">
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?php echo $student['status'] === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo $student['status'] === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>

                <div class="alert alert-info">
                    <strong>Statistics:</strong><br>
                    Total Paid: <?php echo formatCurrency($student['total_paid']); ?><br>
                    Outstanding Balance: <?php echo formatCurrency($student['outstanding_balance']); ?><br>
                    Total Meals Ordered: <?php echo $student['total_meals_ordered']; ?>
                </div>

                <div class="d-flex justify-content-between">
                    <a href="students.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" name="update_student" class="btn btn-primary">
                        <i class="bi bi-save"></i> Update Student
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
