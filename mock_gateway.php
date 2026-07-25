<?php
require_once 'includes/functions.php';
require_login();
require_once 'includes/db_connect.php';

$userId = $_SESSION['user_id'];
$bookingId = (int)($_GET['booking_id'] ?? $_POST['booking_id'] ?? 0);
$provider = in_array($_GET['provider'] ?? $_POST['provider'] ?? '', ['esewa', 'khalti', 'card']) ? ($_GET['provider'] ?? $_POST['provider']) : 'card';

$stmt = $conn->prepare("SELECT b.*, (SELECT COUNT(*) FROM payments p WHERE p.booking_id = b.booking_id) AS paid_count
                         FROM bookings b WHERE b.booking_id = ? AND b.user_id = ?");
$stmt->bind_param("ii", $bookingId, $userId);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) { flash("Booking not found.", "danger"); redirect('bookings.php'); }
if ($booking['paid_count'] > 0) { flash("Already paid.", "info"); redirect('bookings.php'); }

$providerNames = ['esewa' => 'eSewa', 'khalti' => 'Khalti', 'card' => 'Card'];
$providerColors = ['esewa' => '#60bb46', 'khalti' => '#5c2d91', 'card' => '#16222e'];

// ---------------- Simulated payment submission ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simulatePay'])) {
    verify_csrf();

    // In a real integration, this is where you'd verify the gateway's callback/signature
    // instead of trusting the browser. This block stands in for that verification step.
    $method = $provider === 'card' ? 'online' : 'online';
    $refCode = strtoupper($provider) . '-DEMO-' . bin2hex(random_bytes(4));

    $insert = $conn->prepare("INSERT INTO payments (booking_id, amount, method, payment_date) VALUES (?, ?, ?, CURDATE())");
    $insert->bind_param("ids", $bookingId, $booking['amount'], $method);
    $insert->execute();

    $update = $conn->prepare("UPDATE bookings SET status = 'confirmed' WHERE booking_id = ?");
    $update->bind_param("i", $bookingId);
    $update->execute();

    redirect('payment_success.php?booking_id=' . $bookingId . '&ref=' . urlencode($refCode) . '&provider=' . $provider);
}

$pageTitle = "Payment - " . $providerNames[$provider];
include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="main">
    <div class="topbar"><h2>Payment</h2></div>
    <div class="content" style="max-width:480px;">

        <div class="alert alert-info"><i class="fa fa-flask"></i> Simulated <?php echo h($providerNames[$provider]); ?> checkout — demo only, no real transaction occurs.</div>

        <div class="card">
            <div class="card-header" style="background:<?php echo $providerColors[$provider]; ?>;color:#fff;border-radius: var(--radius) var(--radius) 0 0;">
                <span><i class="fa fa-lock"></i> <?php echo h($providerNames[$provider]); ?> Secure Checkout (Demo)</span>
            </div>
            <div class="card-body">
                <p class="text-muted">Booking #<?php echo (int)$booking['booking_id']; ?></p>
                <h2 style="margin-bottom:1.2rem;">₹<?php echo number_format($booking['amount'], 2); ?></h2>

                <?php if ($provider === 'card'): ?>
                <div class="form-group"><label>Card Number</label><input type="text" placeholder="4242 4242 4242 4242" maxlength="19"></div>
                <div class="form-row">
                    <div class="form-group"><label>Expiry</label><input type="text" placeholder="12/29"></div>
                    <div class="form-group"><label>CVC</label><input type="text" placeholder="123" maxlength="3"></div>
                </div>
                <?php else: ?>
                <div class="form-group"><label>Mobile / <?php echo h($providerNames[$provider]); ?> ID</label><input type="text" placeholder="98XXXXXXXX"></div>
                <div class="form-group"><label>MPIN</label><input type="password" placeholder="••••"></div>
                <?php endif; ?>

                <p class="text-muted" style="font-size:.8rem;">These fields are cosmetic — nothing typed here is validated or stored, since this is a sandbox demo.</p>

                <form method="POST">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="booking_id" value="<?php echo (int)$booking['booking_id']; ?>">
                    <input type="hidden" name="provider" value="<?php echo h($provider); ?>">
                    <button type="submit" name="simulatePay" class="btn btn-block" style="background:<?php echo $providerColors[$provider]; ?>;color:#fff;">
                        <i class="fa fa-check"></i> Pay ₹<?php echo number_format($booking['amount'], 2); ?> Now
                    </button>
                </form>
                <a href="checkout.php?booking_id=<?php echo (int)$booking['booking_id']; ?>" class="text-muted" style="display:block;text-align:center;margin-top:.8rem;font-size:.85rem;">← Choose a different method</a>
            </div>
        </div>

    </div>
</div>
<?php include 'includes/footer.php'; ?>
