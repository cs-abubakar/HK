<?php
require_once '../config/config.php';
require_once '../config/session.php';
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

$pageTitle = 'Payments Management';
$db = db();

// Handle actions
$action = $_GET['action'] ?? 'list';
$id = $_GET['id'] ?? null;
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_payment'])) {
        $user_id = $_POST['user_id'];
        $amount = (float)$_POST['amount'];
        $payment_method = $_POST['payment_method'];
        $payment_date = $_POST['payment_date'];
        $remarks = sanitize($_POST['remarks'] ?? '');

        try {
            $db->insert("INSERT INTO payments (user_id, amount, payment_method, payment_date, remarks)
                        VALUES (?, ?, ?, ?, ?)",
                        [$user_id, $amount, $payment_method, $payment_date, $remarks]);

            // Update user statistics
            updateUserStats($user_id);

            Session::setFlash('success', 'Payment added successfully');
            redirect('payments.php');
        } catch (Exception $e) {
            $error = 'Error adding payment: ' . $e->getMessage();
        }
    } elseif (isset($_POST['update_payment'])) {
        $id = $_POST['id'];
        $user_id = $_POST['user_id'];
        $amount = (float)$_POST['amount'];
        $payment_method = $_POST['payment_method'];
        $payment_date = $_POST['payment_date'];
        $remarks = sanitize($_POST['remarks'] ?? '');

        try {
            $db->update("UPDATE payments SET
                        user_id = ?,
                        amount = ?,
                        payment_method = ?,
                        payment_date = ?,
                        remarks = ?
                        WHERE id = ?",
                        [$user_id, $amount, $payment_method, $payment_date, $remarks, $id]);

            // Update user statistics
            updateUserStats($user_id);

            Session::setFlash('success', 'Payment updated successfully');
            redirect('payments.php');
        } catch (Exception $e) {
            $error = 'Error updating payment: ' . $e->getMessage();
        }
    }
}

// Handle delete
if ($action === 'delete' && $id) {
    try {
        $payment = $db->fetchOne("SELECT user_id FROM payments WHERE id = ?", [$id]);
        $db->delete("DELETE FROM payments WHERE id = ?", [$id]);

        // Update user statistics
        if ($payment) {
            updateUserStats($payment['user_id']);
        }

        Session::setFlash('success', 'Payment deleted successfully');
        redirect('payments.php');
    } catch (Exception $e) {
        Session::setFlash('error', 'Error deleting payment: ' . $e->getMessage());
        redirect('payments.php');
    }
}

// Get all students for dropdown
$students = $db->fetchAll("SELECT id, full_name, student_id FROM users WHERE status = 'active' ORDER BY full_name");

// Get payment for edit
$payment = null;
if ($action === 'edit' && $id) {
    $payment = $db->fetchOne("SELECT * FROM payments WHERE id = ?", [$id]);
    if (!$payment) {
        redirect('payments.php');
    }
}

// Get all payments with student info
$payments = $db->fetchAll("
    SELECT p.*, u.full_name, u.student_id
    FROM payments p
    JOIN users u ON p.user_id = u.id
    ORDER BY p.payment_date DESC, p.created_at DESC
    LIMIT 100
");

// Calculate totals
$totalRevenue = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM payments")['total'];
$monthlyRevenue = $db->fetchOne("SELECT COALESCE(SUM(amount), 0) as total FROM payments WHERE MONTH(payment_date) = MONTH(CURDATE()) AND YEAR(payment_date) = YEAR(CURDATE())")['total'];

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

    <!-- Revenue Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-6">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">Total Revenue</h6>
                            <h3 class="mb-0"><?php echo formatCurrency($totalRevenue); ?></h3>
                        </div>
                        <div class="stat-icon bg-gradient-success text-white">
                            <i class="bi bi-cash-stack"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-2">This Month</h6>
                            <h3 class="mb-0"><?php echo formatCurrency($monthlyRevenue); ?></h3>
                        </div>
                        <div class="stat-icon bg-gradient-primary text-white">
                            <i class="bi bi-calendar-month"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payments List -->
    <div class="card">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-credit-card"></i> All Payments</h5>
            <a href="?action=add" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Add Payment
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Student</th>
                            <th>Amount</th>
                            <th>Payment Method</th>
                            <th>Remarks</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments as $p): ?>
                        <tr>
                            <td><?php echo formatDate($p['payment_date'], 'M d, Y'); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($p['full_name']); ?></strong><br>
                                <small class="text-muted"><?php echo htmlspecialchars($p['student_id']); ?></small>
                            </td>
                            <td><strong class="text-success"><?php echo formatCurrency($p['amount']); ?></strong></td>
                            <td>
                                <?php
                                $methodIcons = [
                                    'cash' => 'bi-cash',
                                    'wechat' => 'bi-chat-dots',
                                    'alipay' => 'bi-wallet2',
                                    'bank_transfer' => 'bi-bank'
                                ];
                                $icon = $methodIcons[$p['payment_method']] ?? 'bi-cash';
                                ?>
                                <i class="bi <?php echo $icon; ?>"></i>
                                <?php echo ucfirst(str_replace('_', ' ', $p['payment_method'])); ?>
                            </td>
                            <td><?php echo htmlspecialchars($p['remarks']); ?></td>
                            <td>
                                <a href="?action=edit&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="?action=delete&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-danger delete-confirm">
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
    <!-- Add Payment Form -->
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Add New Payment</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Student *</label>
                        <select name="user_id" class="form-select" required id="studentSelect">
                            <option value="">Select Student</option>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>">
                                    <?php echo htmlspecialchars($student['full_name']); ?> (<?php echo htmlspecialchars($student['student_id']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Amount (¥) *</label>
                        <input type="number" name="amount" class="form-control" min="0" step="0.01" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Payment Method *</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="cash">Cash</option>
                            <option value="wechat">WeChat Pay</option>
                            <option value="alipay">Alipay</option>
                            <option value="bank_transfer">Bank Transfer</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Payment Date *</label>
                        <input type="date" name="payment_date" class="form-control" value="<?php echo getCurrentDate(); ?>" required>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="3" placeholder="Optional notes about this payment"></textarea>
                    </div>
                </div>
                <div class="d-flex justify-content-between">
                    <a href="payments.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" name="add_payment" class="btn btn-primary">
                        <i class="bi bi-save"></i> Add Payment
                    </button>
                </div>
            </form>
        </div>
    </div>

<?php elseif ($action === 'edit' && $payment): ?>
    <!-- Edit Payment Form -->
    <div class="card">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="bi bi-pencil"></i> Edit Payment</h5>
        </div>
        <div class="card-body">
            <form method="POST" action="">
                <input type="hidden" name="id" value="<?php echo $payment['id']; ?>">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Student *</label>
                        <select name="user_id" class="form-select" required>
                            <?php foreach ($students as $student): ?>
                                <option value="<?php echo $student['id']; ?>" <?php echo $payment['user_id'] == $student['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($student['full_name']); ?> (<?php echo htmlspecialchars($student['student_id']); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Amount (¥) *</label>
                        <input type="number" name="amount" class="form-control" min="0" step="0.01" value="<?php echo $payment['amount']; ?>" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Payment Method *</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="cash" <?php echo $payment['payment_method'] === 'cash' ? 'selected' : ''; ?>>Cash</option>
                            <option value="wechat" <?php echo $payment['payment_method'] === 'wechat' ? 'selected' : ''; ?>>WeChat Pay</option>
                            <option value="alipay" <?php echo $payment['payment_method'] === 'alipay' ? 'selected' : ''; ?>>Alipay</option>
                            <option value="bank_transfer" <?php echo $payment['payment_method'] === 'bank_transfer' ? 'selected' : ''; ?>>Bank Transfer</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Payment Date *</label>
                        <input type="date" name="payment_date" class="form-control" value="<?php echo $payment['payment_date']; ?>" required>
                    </div>
                    <div class="col-md-12 mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="3"><?php echo htmlspecialchars($payment['remarks']); ?></textarea>
                    </div>
                </div>
                <div class="d-flex justify-content-between">
                    <a href="payments.php" class="btn btn-secondary">Cancel</a>
                    <button type="submit" name="update_payment" class="btn btn-primary">
                        <i class="bi bi-save"></i> Update Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>
