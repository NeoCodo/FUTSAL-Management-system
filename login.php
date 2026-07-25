<?php
require_once 'includes/functions.php';
require_once 'includes/db_connect.php';

// Already logged in? go straight to dashboard.
if (isset($_SESSION['user_id'])) {
    redirect('dashboard.php');
}

$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Please enter both email and password.";
    } else {
        $stmt = $conn->prepare("SELECT user_id, name, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['role'] = $user['role'];
                redirect('dashboard.php');
            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "No account found with that email.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login - Futsal Management System</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="head"><i class="fa fa-futbol"></i> <strong>Futsal Management System</strong></div>
        <div class="body">
            <h2 style="margin-bottom:.2rem;">Welcome back</h2>
            <p class="text-muted" style="margin-bottom:1.3rem;">Log in to book a court or manage your venue.</p>

            <?php if ($error): ?>
                <div class="alert alert-danger"><?php echo h($error); ?></div>
            <?php endif; ?>

            <form method="POST" novalidate>
                <?php csrf_field(); ?>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" required autofocus value="<?php echo h($_POST['email'] ?? ''); ?>">
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block"><i class="fa fa-right-to-bracket"></i> Login</button>
            </form>

            <p class="auth-switch">Don't have an account? <a href="register.php">Register here</a></p>
            <p class="auth-switch" style="margin-top:.6rem;font-size:.78rem;">
                Demo — Admin: admin@futsal.com / admin123 &nbsp;•&nbsp; Player: ravi@futsal.com / player123
            </p>
        </div>
    </div>
</div>
</body>
</html>
