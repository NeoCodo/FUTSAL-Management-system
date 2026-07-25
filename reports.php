<?php
require_once 'includes/functions.php';
require_admin();
require_once 'includes/db_connect.php';

$totalRevenue = $conn->query("SELECT COALESCE(SUM(amount),0) s FROM payments")->fetch_assoc()['s'];
$totalBookings = $conn->query("SELECT COUNT(*) c FROM bookings")->fetch_assoc()['c'];

$topPlayers = $conn->query("SELECT u.name, COUNT(b.booking_id) AS total
                             FROM bookings b JOIN users u ON b.user_id = u.user_id
                             GROUP BY u.user_id ORDER BY total DESC LIMIT 5");

// Monthly bookings for the last 6 months
$monthlyBookings = $conn->query("SELECT DATE_FORMAT(booking_date, '%Y-%m') ym, COUNT(*) c
                                  FROM bookings
                                  WHERE booking_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                                  GROUP BY ym ORDER BY ym ASC");
$bookingLabels = []; $bookingData = [];
while ($row = $monthlyBookings->fetch_assoc()) { $bookingLabels[] = $row['ym']; $bookingData[] = (int)$row['c']; }

// Revenue trend for the last 6 months
$monthlyRevenue = $conn->query("SELECT DATE_FORMAT(payment_date, '%Y-%m') ym, COALESCE(SUM(amount),0) s
                                 FROM payments
                                 WHERE payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                                 GROUP BY ym ORDER BY ym ASC");
$revenueLabels = []; $revenueData = [];
while ($row = $monthlyRevenue->fetch_assoc()) { $revenueLabels[] = $row['ym']; $revenueData[] = (float)$row['s']; }

$pageTitle = "Reports";
include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="main">
    <div class="topbar">
        <h2>Reports</h2>
        <div class="d-flex gap-1">
            <a href="export_reports.php?type=csv" class="btn btn-dark btn-sm"><i class="fa fa-file-csv"></i> Export CSV</a>
            <a href="export_reports.php?type=pdf" class="btn btn-danger btn-sm"><i class="fa fa-file-pdf"></i> Export PDF</a>
        </div>
    </div>
    <div class="content">

        <div class="stat-grid">
            <div class="stat-card stat-gold">
                <div class="icon"><i class="fa fa-coins"></i></div>
                <div><h5>Total Revenue</h5><p>₹<?php echo number_format($totalRevenue, 2); ?></p></div>
            </div>
            <div class="stat-card stat-navy">
                <div class="icon"><i class="fa fa-calendar-check"></i></div>
                <div><h5>Total Bookings</h5><p><?php echo (int)$totalBookings; ?></p></div>
            </div>
        </div>

        <div class="form-row mb-1">
            <div class="card">
                <div class="card-header"><span><i class="fa fa-chart-column"></i> Monthly Bookings</span></div>
                <div class="card-body"><canvas id="bookingsChart" height="180"></canvas></div>
            </div>
            <div class="card">
                <div class="card-header"><span><i class="fa fa-chart-line"></i> Revenue Trend</span></div>
                <div class="card-body"><canvas id="revenueChart" height="180"></canvas></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><span><i class="fa fa-users"></i> Top Players (by bookings)</span></div>
            <table>
                <thead><tr><th>Player</th><th>Total Bookings</th></tr></thead>
                <tbody>
                <?php if ($topPlayers->num_rows === 0): ?>
                    <tr><td colspan="2" class="text-muted">No bookings yet.</td></tr>
                <?php endif; ?>
                <?php while ($row = $topPlayers->fetch_assoc()): ?>
                    <tr><td><?php echo h($row['name']); ?></td><td><?php echo (int)$row['total']; ?></td></tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
new Chart(document.getElementById('bookingsChart'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($bookingLabels); ?>,
        datasets: [{ label: 'Bookings', data: <?php echo json_encode($bookingData); ?>, backgroundColor: '#1e8e3e', borderRadius: 6 }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } }
});
new Chart(document.getElementById('revenueChart'), {
    type: 'line',
    data: {
        labels: <?php echo json_encode($revenueLabels); ?>,
        datasets: [{ label: 'Revenue (₹)', data: <?php echo json_encode($revenueData); ?>, borderColor: '#f5a623', backgroundColor: 'rgba(245,166,35,.15)', fill: true, tension: .35 }]
    },
    options: { plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
</script>

<?php include 'includes/footer.php'; ?>
