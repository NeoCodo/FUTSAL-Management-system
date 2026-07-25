<?php
require_once 'includes/functions.php';
require_login();
require_once 'includes/db_connect.php';

$userId = $_SESSION['user_id'];
$bookingId = (int)($_GET['booking_id'] ?? 0);
$ref = $_GET['ref'] ?? null;
$provider = $_GET['provider'] ?? 'cash';

$stmt = $conn->prepare("SELECT b.*, c.court_name FROM bookings b JOIN courts c ON b.court_id = c.court_id
                         WHERE b.booking_id = ? AND b.user_id = ?");
$stmt->bind_param("ii", $bookingId, $userId);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) { redirect('bookings.php'); }

$pageTitle = "Payment Successful";
include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="main">
    <div class="topbar"><h2>Payment Successful</h2></div>
    <div class="content" style="max-width:520px;">

        <div class="card">
            <div class="card-body" style="text-align:center;padding:2.4rem 1.4rem;">
                <div style="width:64px;height:64px;border-radius:50%;background:#e3f6e8;color:var(--green);display:flex;align-items:center;justify-content:center;font-size:1.8rem;margin:0 auto 1rem;">
                    <i class="fa fa-check"></i>
                </div>
                <h2>Payment Confirmed</h2>
                <p class="text-muted">Booking #<?php echo (int)$booking['booking_id']; ?> — <?php echo h($booking['court_name']); ?> on <?php echo h($booking['booking_date']); ?> at <?php echo h($booking['time_slot']); ?></p>
                <h3 style="color:var(--green-dark);">₹<?php echo number_format($booking['amount'], 2); ?></h3>
                <?php if ($ref): ?>
                    <p class="text-muted" style="font-size:.82rem;">Reference: <?php echo h($ref); ?> (<?php echo h(ucfirst($provider)); ?>, demo transaction)</p>
                <?php else: ?>
                    <p class="text-muted" style="font-size:.82rem;">Marked for cash payment at the venue.</p>
                <?php endif; ?>
                <a href="bookings.php" class="btn btn-primary mt-1"><i class="fa fa-arrow-left"></i> Back to Bookings</a>
            </div>
        </div>

    </div>
</div>
<?php include 'includes/footer.php'; ?>
