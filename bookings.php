<?php
require_once 'includes/functions.php';
require_login();
require_once 'includes/db_connect.php';

$userId = $_SESSION['user_id'];
$isAdmin = $_SESSION['role'] === 'admin';

// ---------------- Create booking ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bookCourt'])) {
    verify_csrf();

    $courtId = (int)$_POST['court_id'];
    $date = $_POST['booking_date'];
    $timeSlot = $_POST['time_slot'];

    // Look up the court's price so the amount is calculated server-side, not trusted from the client.
    $stmt = $conn->prepare("SELECT price_per_hour FROM courts WHERE court_id = ?");
    $stmt->bind_param("i", $courtId);
    $stmt->execute();
    $court = $stmt->get_result()->fetch_assoc();

    if (!$court) {
        flash("Please choose a valid court.", "danger");
    } else {
        // Conflict check
        $check = $conn->prepare("SELECT booking_id FROM bookings WHERE court_id = ? AND booking_date = ? AND time_slot = ? AND status != 'cancelled'");
        $check->bind_param("iss", $courtId, $date, $timeSlot);
        $check->execute();

        if ($check->get_result()->num_rows > 0) {
            flash("Sorry, that slot is already booked. Please pick another time.", "danger");
        } else {
            $amount = $court['price_per_hour'];
            $insert = $conn->prepare("INSERT INTO bookings (user_id, court_id, booking_date, time_slot, amount) VALUES (?, ?, ?, ?, ?)");
            $insert->bind_param("iissd", $userId, $courtId, $date, $timeSlot, $amount);
            if ($insert->execute()) {
                $newBookingId = $insert->insert_id;
                flash("Booking confirmed! Complete payment below to finish up.", "success");
                redirect('checkout.php?booking_id=' . $newBookingId);
            } else {
                flash("Could not complete the booking. Please try again.", "danger");
            }
        }
    }
    redirect('bookings.php');
}

// ---------------- Delete booking ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['deleteBooking'])) {
    verify_csrf();
    $id = (int)$_POST['booking_id'];

    if (!$isAdmin) {
        // Players may only delete their own booking.
        $stmt = $conn->prepare("DELETE FROM bookings WHERE booking_id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $userId);
    } else {
        $stmt = $conn->prepare("DELETE FROM bookings WHERE booking_id = ?");
        $stmt->bind_param("i", $id);
    }
    $stmt->execute();
    flash("Booking deleted.", "success");
    redirect('bookings.php');
}

// ---------------- Data for the page ----------------
$courts = $conn->query("SELECT * FROM courts ORDER BY court_name ASC");

$paidSubquery = "(SELECT COUNT(*) FROM payments p WHERE p.booking_id = b.booking_id) AS paid_count";

if ($isAdmin) {
    $bookings = $conn->query("SELECT b.*, c.court_name, u.name AS user_name, $paidSubquery
                               FROM bookings b
                               JOIN courts c ON b.court_id = c.court_id
                               JOIN users u ON b.user_id = u.user_id
                               ORDER BY b.booking_date DESC, b.booking_id DESC");
} else {
    $stmt = $conn->prepare("SELECT b.*, c.court_name, u.name AS user_name, $paidSubquery
                             FROM bookings b
                             JOIN courts c ON b.court_id = c.court_id
                             JOIN users u ON b.user_id = u.user_id
                             WHERE b.user_id = ?
                             ORDER BY b.booking_date DESC, b.booking_id DESC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $bookings = $stmt->get_result();
}

$flash = get_flash();
$pageTitle = "Book a Court";
include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="main">
    <div class="topbar"><h2>Book a Court</h2></div>
    <div class="content">

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'danger' ? 'danger' : 'info'); ?>" data-autohide>
                <?php echo h($flash['message']); ?>
            </div>
        <?php endif; ?>

        <div class="card mb-1">
            <div class="card-header"><span><i class="fa fa-plus"></i> New Booking</span></div>
            <div class="card-body">
                <form method="POST">
                    <?php csrf_field(); ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Select Date</label>
                            <input type="date" name="booking_date" min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Select Time Slot</label>
                            <select name="time_slot" required>
                                <option value="6:00 PM">6:00 PM</option>
                                <option value="7:00 PM">7:00 PM</option>
                                <option value="8:00 PM">8:00 PM</option>
                                <option value="9:00 PM">9:00 PM</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Choose Court</label>
                            <select name="court_id" id="court_id" required>
                                <?php while ($row = $courts->fetch_assoc()): ?>
                                    <option value="<?php echo (int)$row['court_id']; ?>" data-price="<?php echo h($row['price_per_hour']); ?>">
                                        <?php echo h($row['court_name']); ?> — ₹<?php echo number_format($row['price_per_hour'], 2); ?>/hr
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>
                    <p class="text-muted">Price: ₹<span id="courtPriceOut">0</span> per hour</p>
                    <button type="submit" name="bookCourt" class="btn btn-primary"><i class="fa fa-check"></i> Confirm Booking</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><span><i class="fa fa-list"></i> <?php echo $isAdmin ? 'All Bookings' : 'Your Bookings'; ?></span></div>
            <table>
                <thead>
                    <tr><th>ID</th><th>Court</th><th>Date</th><th>Time Slot</th><th>User</th><th>Amount</th><th>Status</th><th>Payment</th><th>Actions</th></tr>
                </thead>
                <tbody>
                <?php if ($bookings->num_rows === 0): ?>
                    <tr><td colspan="9" class="text-muted">No bookings found.</td></tr>
                <?php endif; ?>
                <?php while ($row = $bookings->fetch_assoc()):
                    $isPaid = (int)$row['paid_count'] > 0;
                    $isOwn = (int)$row['user_id'] === (int)$userId;
                ?>
                    <tr>
                        <td>#<?php echo (int)$row['booking_id']; ?></td>
                        <td><?php echo h($row['court_name']); ?></td>
                        <td><?php echo h($row['booking_date']); ?></td>
                        <td><?php echo h($row['time_slot']); ?></td>
                        <td><?php echo h($row['user_name']); ?></td>
                        <td>₹<?php echo number_format($row['amount'], 2); ?></td>
                        <td><span class="badge badge-<?php echo h($row['status']); ?>"><?php echo h(ucfirst($row['status'])); ?></span></td>
                        <td>
                            <?php if ($isPaid): ?>
                                <span class="badge badge-confirmed"><i class="fa fa-check"></i> Paid</span>
                            <?php elseif (!$isAdmin && $isOwn): ?>
                                <a href="checkout.php?booking_id=<?php echo (int)$row['booking_id']; ?>" class="btn btn-primary btn-sm"><i class="fa fa-credit-card"></i> Pay Now</a>
                            <?php else: ?>
                                <span class="badge badge-pending">Unpaid</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" onsubmit="return confirm('Delete this booking?');" style="display:inline;">
                                <?php csrf_field(); ?>
                                <input type="hidden" name="booking_id" value="<?php echo (int)$row['booking_id']; ?>">
                                <button type="submit" name="deleteBooking" class="btn btn-danger btn-sm"><i class="fa fa-trash"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>
<?php include 'includes/footer.php'; ?>
