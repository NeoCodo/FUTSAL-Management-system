<?php
require_once 'includes/functions.php';
require_login();
require_once 'includes/db_connect.php';

$userId = $_SESSION['user_id'];
$isAdmin = $_SESSION['role'] === 'admin';

// ---------------- Change password ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['changePassword'])) {
    verify_csrf();
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];

    $stmt = $conn->prepare("SELECT password FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();

    if (!$row || !password_verify($current, $row['password'])) {
        flash("Current password is incorrect.", "danger");
    } elseif (strlen($new) < 6) {
        flash("New password must be at least 6 characters.", "danger");
    } elseif ($new !== $confirm) {
        flash("New passwords do not match.", "danger");
    } else {
        $hashed = password_hash($new, PASSWORD_DEFAULT);
        $update = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
        $update->bind_param("si", $hashed, $userId);
        $update->execute();
        flash("Password updated successfully.", "success");
    }
    redirect('settings.php');
}

// ---------------- Notification prefs ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['saveNotifications'])) {
    verify_csrf();
    $emailNotif = isset($_POST['email_notif']) ? 1 : 0;
    $smsNotif = isset($_POST['sms_notif']) ? 1 : 0;

    $stmt = $conn->prepare("UPDATE users SET email_notif = ?, sms_notif = ? WHERE user_id = ?");
    $stmt->bind_param("iii", $emailNotif, $smsNotif, $userId);
    $stmt->execute();
    flash("Notification preferences saved.", "success");
    redirect('settings.php');
}

// ---------------- Court pricing (admin) ----------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['updateCourt']) && $isAdmin) {
    verify_csrf();
    $courtId = (int)$_POST['court_id'];
    $price = (float)$_POST['price'];
    $stmt = $conn->prepare("UPDATE courts SET price_per_hour = ? WHERE court_id = ?");
    $stmt->bind_param("di", $price, $courtId);
    $stmt->execute();
    flash("Court pricing updated.", "success");
    redirect('settings.php');
}

$stmt = $conn->prepare("SELECT email_notif, sms_notif FROM users WHERE user_id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$prefs = $stmt->get_result()->fetch_assoc();

if ($isAdmin) {
    $courts = $conn->query("SELECT * FROM courts ORDER BY court_name ASC");
}

$flash = get_flash();
$pageTitle = "Settings";
include 'includes/header.php';
include 'includes/sidebar.php';
?>
<div class="main">
    <div class="topbar"><h2>Settings</h2></div>
    <div class="content">

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>" data-autohide><?php echo h($flash['message']); ?></div>
        <?php endif; ?>

        <div class="card mb-1">
            <div class="card-header"><span><i class="fa fa-key"></i> Change Password</span></div>
            <div class="card-body">
                <form method="POST">
                    <?php csrf_field(); ?>
                    <div class="form-group"><label>Current Password</label><input type="password" name="current_password" required></div>
                    <div class="form-row">
                        <div class="form-group"><label>New Password</label><input type="password" name="new_password" minlength="6" required></div>
                        <div class="form-group"><label>Confirm New Password</label><input type="password" name="confirm_password" minlength="6" required></div>
                    </div>
                    <button type="submit" name="changePassword" class="btn btn-primary"><i class="fa fa-save"></i> Save Changes</button>
                </form>
            </div>
        </div>

        <div class="card mb-1">
            <div class="card-header"><span><i class="fa fa-bell"></i> Notification Settings</span></div>
            <div class="card-body">
                <form method="POST">
                    <?php csrf_field(); ?>
                    <div class="form-group" style="display:flex;align-items:center;gap:.5rem;">
                        <input type="checkbox" name="email_notif" id="emailNotif" style="width:auto;" <?php echo $prefs['email_notif'] ? 'checked' : ''; ?>>
                        <label for="emailNotif" style="margin:0;">Email Notifications</label>
                    </div>
                    <div class="form-group" style="display:flex;align-items:center;gap:.5rem;">
                        <input type="checkbox" name="sms_notif" id="smsNotif" style="width:auto;" <?php echo $prefs['sms_notif'] ? 'checked' : ''; ?>>
                        <label for="smsNotif" style="margin:0;">SMS Notifications</label>
                    </div>
                    <button type="submit" name="saveNotifications" class="btn btn-primary mt-1"><i class="fa fa-save"></i> Save Preferences</button>
                </form>
            </div>
        </div>

        <?php if ($isAdmin): ?>
        <div class="card">
            <div class="card-header"><span><i class="fa fa-futbol"></i> Update Court Pricing</span></div>
            <div class="card-body">
                <form method="POST" onsubmit="return confirm('Update this court\'s price?');">
                    <?php csrf_field(); ?>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Court</label>
                            <select name="court_id" required>
                                <?php while ($row = $courts->fetch_assoc()): ?>
                                    <option value="<?php echo (int)$row['court_id']; ?>"><?php echo h($row['court_name']); ?> (₹<?php echo number_format($row['price_per_hour'], 2); ?>/hr)</option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="form-group"><label>New Price (₹)</label><input type="number" step="0.01" min="0" name="price" required></div>
                    </div>
                    <button type="submit" name="updateCourt" class="btn btn-primary"><i class="fa fa-edit"></i> Update</button>
                </form>
            </div>
        </div>
        <?php endif; ?>

    </div>
</div>
<?php include 'includes/footer.php'; ?>
