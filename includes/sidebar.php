<?php
// includes/sidebar.php
$current = basename($_SERVER['PHP_SELF']);
$isAdmin = ($_SESSION['role'] ?? '') === 'admin';

function nav_link($file, $icon, $label, $current) {
    $active = ($current === $file) ? 'active' : '';
    echo "<a href=\"$file\" class=\"$active\"><span class=\"icon\"><i class=\"fa fa-$icon\"></i></span> $label</a>";
}
?>
<aside class="sidebar">
    <div class="brand">
        <i class="fa fa-futbol"></i> Futsal System
    </div>
    <?php
    nav_link('dashboard.php', 'gauge-high', 'Dashboard', $current);
    nav_link('bookings.php', 'calendar-check', 'Bookings', $current);
    if ($isAdmin) {
        nav_link('courts.php', 'building', 'Courts', $current);
        nav_link('payments.php', 'money-bill-wave', 'Payments', $current);
        nav_link('users.php', 'users', 'Users', $current);
        nav_link('reports.php', 'chart-line', 'Reports', $current);
    } else {
        nav_link('payments.php', 'money-bill-wave', 'Payments', $current);
    }
    nav_link('settings.php', 'gear', 'Settings', $current);
    ?>
    <div style="margin-top:auto;padding-top:1rem;border-top:1px solid rgba(255,255,255,.08);">
        <a href="logout.php"><span class="icon"><i class="fa fa-right-from-bracket"></i></span> Logout</a>
    </div>
</aside>
