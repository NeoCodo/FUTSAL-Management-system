<?php
// includes/functions.php
// Must be included FIRST, before any HTML output, on every protected page.

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** Redirect helper that only works before any output has been sent. */
function redirect($path) {
    header("Location: $path");
    exit();
}

/** Require the user to be logged in. Call at the very top of a page, before any HTML. */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        redirect('login.php');
    }
}

/** Require the user to be an admin. */
function require_admin() {
    require_login();
    if ($_SESSION['role'] !== 'admin') {
        redirect('dashboard.php');
    }
}

/** Escape output for safe HTML rendering. */
function h($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Generate (once per session) and return the CSRF token. */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Print a hidden CSRF input for a <form>. */
function csrf_field() {
    echo '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

/** Verify a submitted CSRF token; kills the request on mismatch. */
function verify_csrf() {
    $submitted = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $submitted)) {
        http_response_code(403);
        die("Invalid or expired request (CSRF check failed). Please go back and try again.");
    }
}

/** Set a one-time flash message shown on the next page load. */
function flash($message, $type = 'info') {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

/** Pull and clear the flash message, if any. */
function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
