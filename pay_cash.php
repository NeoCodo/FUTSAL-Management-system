<?php
require_once 'includes/functions.php';
require_login();
require_once 'includes/db_connect.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('bookings.php');
}
verify_csrf();

$userId = $_SESSION['user_id'];
$bookingId = (int)$_POST['booking_id'];

$stmt = $conn->prepare("SELECT b.*, (SELECT COUNT(*) FROM payments p WHERE p.booking_id = b.booking_id) AS paid_count
                         FROM bookings b WHERE b.booking_id = ? AND b.user_id = ?");
$stmt->bind_param("ii", $bookingId, $userId);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();

if (!$booking) { flash("Booking not found.", "danger"); redirect('bookings.php'); }
if ($booking['paid_count'] > 0) { flash("Already paid.", "info"); redirect('bookings.php'); }

$insert = $conn->prepare("INSERT INTO payments (booking_id, amount, method, payment_date) VALUES (?, ?, 'cash', CURDATE())");
$insert->bind_param("id", $bookingId, $booking['amount']);
$insert->execute();

$update = $conn->prepare("UPDATE bookings SET status = 'confirmed' WHERE booking_id = ?");
$update->bind_param("i", $bookingId);
$update->execute();

redirect('payment_success.php?booking_id=' . $bookingId . '&provider=cash');
