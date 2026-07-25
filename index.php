<?php
require_once 'includes/functions.php';
require_once 'includes/db_connect.php';

$loggedIn = isset($_SESSION['user_id']);
$courts = $conn->query("SELECT * FROM courts ORDER BY court_id ASC LIMIT 6");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Futsal Management System</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<div class="navbar">
    <div class="brand"><i class="fa fa-futbol"></i> Futsal Management System</div>
    <nav>
        <a href="index.php" class="active">Home</a>
        <?php if ($loggedIn): ?>
            <a href="bookings.php">Bookings</a>
            <a href="dashboard.php">Dashboard</a>
        <?php else: ?>
            <a href="login.php">Login</a>
            <a href="register.php">Register</a>
        <?php endif; ?>
        <?php if ($loggedIn): ?>
            <div class="avatar" title="<?php echo h($_SESSION['name']); ?>"><?php echo strtoupper(substr($_SESSION['name'], 0, 1)); ?></div>
        <?php endif; ?>
    </nav>
</div>

<section class="hero">
    <div class="hero-content">
        <h1>Book Your Game, Right Now.</h1>
        <p>Reserve a futsal court in seconds, track your bookings, and pay online — all in one place.</p>
        <div class="hero-actions">
            <?php if ($loggedIn): ?>
                <a href="bookings.php" class="btn btn-dark"><i class="fa fa-calendar-check"></i> Book Now</a>
            <?php else: ?>
                <a href="register.php" class="btn btn-dark"><i class="fa fa-calendar-check"></i> Book Now</a>
                <a href="login.php" class="btn btn-outline">Login</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="hero-art">
        <svg width="260" height="200" viewBox="0 0 260 200" fill="none" xmlns="http://www.w3.org/2000/svg">
            <rect x="10" y="150" width="240" height="10" rx="2" fill="#ffffff" opacity="0.85"/>
            <rect x="40" y="40" width="130" height="110" fill="none" stroke="#ffffff" stroke-width="4" opacity="0.9"/>
            <rect x="40" y="70" width="35" height="50" fill="none" stroke="#ffffff" stroke-width="3" opacity="0.7"/>
            <line x1="105" y1="40" x2="105" y2="150" stroke="#ffffff" stroke-width="2" opacity="0.4" stroke-dasharray="4 4"/>
            <circle cx="105" cy="95" r="4" fill="#ffffff"/>
            <circle cx="190" cy="120" r="16" fill="#ffffff"/>
            <path d="M190 108 l4 8 -4 4 -4 -4z" fill="#1e8e3e"/>
        </svg>
    </div>
</section>

<div class="content" style="max-width:1100px;margin:0 auto;">
    <div class="section-title">
        <h2>Featured Courts</h2>
    </div>
    <div class="court-grid">
        <?php while ($row = $courts->fetch_assoc()):
            $hue = 140 + ($row['court_id'] * 17) % 40; ?>
            <div class="court-card">
                <div class="thumb" style="background: linear-gradient(135deg, hsl(<?php echo $hue; ?>,55%,38%), hsl(<?php echo $hue+10; ?>,60%,28%)); display:flex; align-items:center; justify-content:center;">
                    <i class="fa fa-futbol" style="font-size:2.2rem; color:rgba(255,255,255,.85);"></i>
                </div>
                <div class="body">
                    <h4><?php echo h($row['court_name']); ?></h4>
                    <div class="loc"><i class="fa fa-location-dot"></i> <?php echo h($row['location']); ?></div>
                    <div class="row">
                        <span class="price">₹<?php echo number_format($row['price_per_hour'], 2); ?> / hr</span>
                        <a href="<?php echo $loggedIn ? 'bookings.php' : 'login.php'; ?>" class="btn btn-primary btn-sm">Book Now</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
</div>

<footer class="site-footer">&copy; <?php echo date('Y'); ?> Futsal Management System</footer>
</body>
</html>
