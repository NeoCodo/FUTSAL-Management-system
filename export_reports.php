<?php
require_once 'includes/functions.php';
require_admin();
require_once 'includes/db_connect.php';

$type = ($_GET['type'] ?? 'csv') === 'pdf' ? 'pdf' : 'csv';
$payments = $conn->query("SELECT p.*, c.court_name FROM payments p
                           JOIN bookings b ON p.booking_id = b.booking_id
                           JOIN courts c ON b.court_id = c.court_id
                           ORDER BY p.payment_date DESC");

// ---------------- CSV export ----------------
if ($type === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename=futsal_report_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, ['Payment ID', 'Booking ID', 'Court', 'Amount', 'Method', 'Date']);
    while ($row = $payments->fetch_assoc()) {
        fputcsv($output, [$row['payment_id'], $row['booking_id'], $row['court_name'], $row['amount'], $row['method'], $row['payment_date']]);
    }
    fclose($output);
    exit();
}

// ---------------- "PDF" export ----------------
// No external PDF library (FPDF/TCPDF) is bundled with this project, so this renders a clean,
// print-ready HTML page instead — open it and use the browser's Print > Save as PDF.
// If you want a true server-generated PDF, install Dompdf via Composer and swap this block out.
$rows = [];
$total = 0;
while ($row = $payments->fetch_assoc()) { $rows[] = $row; $total += $row['amount']; }
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Futsal Revenue Report</title>
<style>
    body { font-family: Arial, sans-serif; padding: 2rem; color: #1f2d27; }
    h1 { color: #1e8e3e; margin-bottom: 0; }
    .muted { color: #6b7a74; margin-top: .2rem; }
    table { width: 100%; border-collapse: collapse; margin-top: 1.5rem; }
    th, td { border: 1px solid #ddd; padding: 8px 10px; text-align: left; font-size: 14px; }
    th { background: #16222e; color: #fff; }
    tfoot td { font-weight: bold; background: #f3f6f4; }
    .print-btn { margin-top: 1.5rem; padding: .6rem 1.2rem; background: #1e8e3e; color: #fff; border: none; border-radius: 6px; cursor: pointer; }
    @media print { .print-btn { display: none; } }
</style>
</head>
<body>
    <h1>Futsal Management System — Revenue Report</h1>
    <p class="muted">Generated on <?php echo date('F j, Y'); ?></p>

    <table>
        <thead><tr><th>Payment ID</th><th>Booking ID</th><th>Court</th><th>Amount</th><th>Method</th><th>Date</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $row): ?>
            <tr>
                <td><?php echo (int)$row['payment_id']; ?></td>
                <td><?php echo (int)$row['booking_id']; ?></td>
                <td><?php echo h($row['court_name']); ?></td>
                <td>₹<?php echo number_format($row['amount'], 2); ?></td>
                <td><?php echo h(ucfirst($row['method'])); ?></td>
                <td><?php echo h($row['payment_date']); ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="3">Total</td><td colspan="3">₹<?php echo number_format($total, 2); ?></td></tr></tfoot>
    </table>

    <button class="print-btn" onclick="window.print()">🖨️ Print / Save as PDF</button>
</body>
</html>
