<?php
require_once 'includes/functions.php';
require_login();
require_once 'includes/db_connect.php';

$userId = $_SESSION['user_id'];
$isAdmin = $_SESSION['role'] === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['addPayment']) && $isAdmin) {
    verify_csrf();
    $bookingId = (int)$_POST['booking_id'];
    $amount = (float)$_POST['amount'];
    $method = $_POST['method'] === 'online' ? 'online' : 'cash';
    $date = $_POST['payment_date'];

    $stmt = $conn->prepare("INSERT INTO payments (booking_id, amount, method, payment_date) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("idss", $bookingId, $amount, $method, $date);
    if ($stmt->execute()) {
        flash("Payment recorded.", "success");
    } else {
        flash("Error: that booking ID may not exist.", "danger");
    }
    redirect('payments.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deletePayment']) && $isAdmin) {
    verify_csrf();
    $id = (int)$_POST['payment_id'];
    $stmt = $conn->prepare("DELETE FROM payments WHERE payment_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    flash("Payment deleted.", "success");
    redirect('payments.php');
}

if ($isAdmin) {
    $payments = $conn->query("SELECT p.*, b.user_id FROM payments p JOIN bookings b ON p.booking_id = b.booking_id ORDER BY p.payment_date DESC");
    $totalRevenue = $conn->query("SELECT COALESCE(SUM(amount),0) s FROM payments")->fetch_assoc()['s'];
    $bookingOptions = $conn->query("SELECT b.booking_id, c.court_name, b.booking_date FROM bookings b JOIN courts c ON b.court_id = c.court_id ORDER BY b.booking_id DESC");
} else {
    $stmt = $conn->prepare("SELECT p.* FROM payments p JOIN bookings b ON p.booking_id = b.booking_id WHERE b.user_id = ? ORDER BY p.payment_date DESC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $payments = $stmt->get_result();
}

$flash = get_flash();
$pageTitle = "Payments";
include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="main">
    <div class="topbar"><h2>Payments</h2></div>
    <div class="content">

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>" data-autohide><?php echo h($flash['message']); ?></div>
        <?php endif; ?>

        <?php if ($isAdmin): ?>
        <div class="card mb-1">
            <div class="card-header"><span><i class="fa fa-plus"></i> Record Payment</span></div>
            <div class="card-body">
                <form method="POST">
                    <?php csrf_field(); ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Booking</label>
                            <select name="booking_id" required>
                                <?php while ($b = $bookingOptions->fetch_assoc()): ?>
                                    <option value="<?php echo (int)$b['booking_id']; ?>">#<?php echo (int)$b['booking_id']; ?> — <?php echo h($b['court_name']); ?> (<?php echo h($b['booking_date']); ?>)</option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Amount (₹)</label>
                            <input type="number" step="0.01" min="0" name="amount" required>
                        </div>
                        <div class="form-group">
                            <label>Method</label>
                            <select name="method" required>
                                <option value="cash">Cash</option>
                                <option value="online">Online</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Date</label>
                            <input type="date" name="payment_date" value="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    <button type="submit" name="addPayment" class="btn btn-primary"><i class="fa fa-plus"></i> Add Payment</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header"><span><i class="fa fa-receipt"></i> Payment History</span></div>
            <table>
                <thead>
                    <tr><th>Booking ID</th><th>Amount</th><th>Method</th><th>Date</th><?php if ($isAdmin) echo "<th>Actions</th>"; ?></tr>
                </thead>
                <tbody>
                <?php if ($payments->num_rows === 0): ?>
                    <tr><td colspan="<?php echo $isAdmin ? 5 : 4; ?>" class="text-muted">No payments found.</td></tr>
                <?php endif; ?>
                <?php while ($row = $payments->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo (int)$row['booking_id']; ?></td>
                        <td>₹<?php echo number_format($row['amount'], 2); ?></td>
                        <td><?php echo h(ucfirst($row['method'])); ?></td>
                        <td><?php echo h($row['payment_date']); ?></td>
                        <?php if ($isAdmin): ?>
                        <td>
                            <form method="POST" onsubmit="return confirm('Delete this payment?');" style="display:inline;">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="payment_id" value="<?php echo (int)$row['payment_id']; ?>">
                                <button type="submit" name="deletePayment" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <?php if ($isAdmin): ?>
            <div class="card mt-1"><div class="card-body"><h4 style="margin:0;">Total Revenue: ₹<?php echo number_format($totalRevenue, 2); ?></h4></div></div>
        <?php endif; ?>

    </div>
</div>
<?php include 'includes/footer.php'; ?>
