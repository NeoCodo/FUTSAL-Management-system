<?php
require_once 'includes/functions.php';
require_login();
require_once 'includes/db_connect.php';

$isAdmin = $_SESSION['role'] === 'admin';
$userId = $_SESSION['user_id'];

if ($isAdmin) {
    $totalCourts = $conn->query("SELECT COUNT(*) c FROM courts")->fetch_assoc()['c'];
    $totalBookings = $conn->query("SELECT COUNT(*) c FROM bookings")->fetch_assoc()['c'];
    $totalRevenue = $conn->query("SELECT COALESCE(SUM(amount),0) s FROM payments")->fetch_assoc()['s'];

    $upcoming = $conn->query("SELECT b.booking_date, b.time_slot, b.status, c.court_name
                               FROM bookings b JOIN courts c ON b.court_id = c.court_id
                               ORDER BY b.booking_date ASC LIMIT 5");
    $recentPayments = $conn->query("SELECT * FROM payments ORDER BY payment_date DESC LIMIT 5");
} else {
    $totalCourts = $conn->query("SELECT COUNT(*) c FROM courts")->fetch_assoc()['c'];

    $stmt = $conn->prepare("SELECT COUNT(*) c FROM bookings WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $totalBookings = $stmt->get_result()->fetch_assoc()['c'];

    $stmt = $conn->prepare("SELECT COALESCE(SUM(p.amount),0) s FROM payments p JOIN bookings b ON p.booking_id = b.booking_id WHERE b.user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $totalRevenue = $stmt->get_result()->fetch_assoc()['s'];

    $stmt = $conn->prepare("SELECT b.booking_date, b.time_slot, b.status, c.court_name
                             FROM bookings b JOIN courts c ON b.court_id = c.court_id
                             WHERE b.user_id = ? ORDER BY b.booking_date ASC LIMIT 5");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $upcoming = $stmt->get_result();

    $stmt = $conn->prepare("SELECT p.* FROM payments p JOIN bookings b ON p.booking_id = b.booking_id
                             WHERE b.user_id = ? ORDER BY p.payment_date DESC LIMIT 5");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $recentPayments = $stmt->get_result();
}

$pageTitle = "Dashboard";
include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="main">
    <div class="topbar">
        <h2>Dashboard</h2>
        <div class="text-muted">Welcome back, <strong><?php echo h($_SESSION['name']); ?></strong> (<?php echo h(ucfirst($_SESSION['role'])); ?>)</div>
    </div>
    <div class="content">

        <div class="stat-grid">
            <div class="stat-card stat-green">
                <div class="icon"><i class="fa fa-building"></i></div>
                <div><h5>Total Courts</h5><p><?php echo (int)$totalCourts; ?></p></div>
            </div>
            <div class="stat-card stat-navy">
                <div class="icon"><i class="fa fa-calendar-check"></i></div>
                <div><h5><?php echo $isAdmin ? 'Total Bookings' : 'Your Bookings'; ?></h5><p><?php echo (int)$totalBookings; ?></p></div>
            </div>
            <div class="stat-card stat-gold">
                <div class="icon"><i class="fa fa-coins"></i></div>
                <div><h5><?php echo $isAdmin ? 'Total Revenue' : 'You Paid'; ?></h5><p>₹<?php echo number_format($totalRevenue, 2); ?></p></div>
            </div>
        </div>

        <div class="card mb-1">
            <div class="card-header"><span><i class="fa fa-calendar-days"></i> Upcoming Bookings</span></div>
            <table>
                <thead><tr><th>Date</th><th>Time Slot</th><th>Court</th><th>Status</th></tr></thead>
                <tbody>
                <?php if ($upcoming->num_rows === 0): ?>
                    <tr><td colspan="4" class="text-muted">No bookings yet.</td></tr>
                <?php endif; ?>
                <?php while ($row = $upcoming->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo h($row['booking_date']); ?></td>
                        <td><?php echo h($row['time_slot']); ?></td>
                        <td><?php echo h($row['court_name']); ?></td>
                        <td><span class="badge badge-<?php echo h($row['status']); ?>"><?php echo h(ucfirst($row['status'])); ?></span></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <div class="card-header"><span><i class="fa fa-receipt"></i> Recent Payments</span></div>
            <table>
                <thead><tr><th>Booking ID</th><th>Amount</th><th>Method</th><th>Date</th></tr></thead>
                <tbody>
                <?php if ($recentPayments->num_rows === 0): ?>
                    <tr><td colspan="4" class="text-muted">No payments yet.</td></tr>
                <?php endif; ?>
                <?php while ($row = $recentPayments->fetch_assoc()): ?>
                    <tr>
                        <td>#<?php echo (int)$row['booking_id']; ?></td>
                        <td>₹<?php echo number_format($row['amount'], 2); ?></td>
                        <td><?php echo h(ucfirst($row['method'])); ?></td>
                        <td><?php echo h($row['payment_date']); ?></td>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>
<?php include 'includes/footer.php'; ?>
