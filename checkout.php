<?php
require_once 'includes/functions.php';
require_login();
require_once 'includes/db_connect.php';

$userId = $_SESSION['user_id'];
$bookingId = (int)($_GET['booking_id'] ?? 0);

$stmt = $conn->prepare("SELECT b.*, c.court_name,
                                (SELECT COUNT(*) FROM payments p WHERE p.booking_id = b.booking_id) AS paid_count
                         FROM bookings b JOIN courts c ON b.court_id = c.court_id
                         WHERE b.booking_id = ? AND b.user_id = ?");
$stmt->bind_param("ii", $bookingId, $userId);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) {
    flash("That booking wasn't found.", "danger");
    redirect('bookings.php');
}
if ($booking['paid_count'] > 0) {
    flash("This booking is already paid for.", "info");
    redirect('bookings.php');
}

$flash = get_flash();
$pageTitle = "Checkout";
include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="main">
    <div class="topbar"><h2>Checkout</h2></div>
    <div class="content" style="max-width:640px;">

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>" data-autohide><?php echo h($flash['message']); ?></div>
        <?php endif; ?>

        <div class="alert alert-info">
            <i class="fa fa-flask"></i> <strong>Demo / sandbox mode</strong> — no real money moves here. This
            simulates what a real eSewa / Khalti / Stripe checkout would do, so you can test the full booking → pay
            → confirmed flow before wiring up a live payment gateway.
        </div>

        <div class="card mb-1">
            <div class="card-header"><span><i class="fa fa-receipt"></i> Booking Summary</span></div>
            <div class="card-body">
                <table>
                    <tr><td class="text-muted">Booking ID</td><td>#<?php echo (int)$booking['booking_id']; ?></td></tr>
                    <tr><td class="text-muted">Court</td><td><?php echo h($booking['court_name']); ?></td></tr>
                    <tr><td class="text-muted">Date</td><td><?php echo h($booking['booking_date']); ?></td></tr>
                    <tr><td class="text-muted">Time Slot</td><td><?php echo h($booking['time_slot']); ?></td></tr>
                    <tr><td class="text-muted"><strong>Amount Due</strong></td><td><strong>₹<?php echo number_format($booking['amount'], 2); ?></strong></td></tr>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><span><i class="fa fa-wallet"></i> Choose a Payment Method</span></div>
            <div class="card-body">
                <div style="display:grid; gap:.8rem;">
                    <a href="mock_gateway.php?booking_id=<?php echo (int)$booking['booking_id']; ?>&provider=esewa"
                       class="btn btn-block" style="background:#60bb46;color:#fff;">
                        <i class="fa fa-mobile-screen"></i> Pay with eSewa (Demo)
                    </a>
                    <a href="mock_gateway.php?booking_id=<?php echo (int)$booking['booking_id']; ?>&provider=khalti"
                       class="btn btn-block" style="background:#5c2d91;color:#fff;">
                        <i class="fa fa-wallet"></i> Pay with Khalti (Demo)
                    </a>
                    <a href="mock_gateway.php?booking_id=<?php echo (int)$booking['booking_id']; ?>&provider=card"
                       class="btn btn-block btn-dark">
                        <i class="fa fa-credit-card"></i> Pay with Card (Demo)
                    </a>
                    <form method="POST" action="pay_cash.php">
                        <?php csrf_field(); ?>
                        <input type="hidden" name="booking_id" value="<?php echo (int)$booking['booking_id']; ?>">
                        <button type="submit" class="btn btn-block btn-outline" style="border-color:var(--border);color:var(--text);">
                            <i class="fa fa-money-bill"></i> Pay Cash at Venue
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>
<?php include 'includes/footer.php'; ?>
