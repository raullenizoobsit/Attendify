<?php
/* =============================================================
   UNIVERSAL PROJECT ROOT DETECTION (best method for your setup)
   ============================================================= */
$root = __DIR__;
while (!file_exists($root . '/config/db.php') && dirname($root) !== $root) {
    $root = dirname($root);
}
define('ROOT_PATH', $root);
define('BASE_URL', '/Attendify/public/');   // ← matches your current folder structure

/* =============================================================
   Include core files (secure session + DB)
   ============================================================= */
require_once ROOT_PATH . '/config/db.php';
require_once ROOT_PATH . '/includes/security.php';

/* -----------------------------
   Redirect if already logged in
------------------------------*/

if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {

    if ($_SESSION['role'] === 'admin') {
        header("Location: " . BASE_URL . "admin/admin-dashboard.php");
    }
    elseif ($_SESSION['role'] === 'teacher') {
        header("Location: " . BASE_URL . "teacher/teacher-dashboard.php");
    }
    else {
        header("Location: " . BASE_URL . "student/student-dashboard.php");
    }

    exit();
}

/* -----------------------------
   CSRF Token
------------------------------*/

// Ensure a CSRF token is available for forms
csrf_token();

/* -----------------------------
   Messages
------------------------------*/

$error_message = '';
$success_message = '';

if (isset($_GET['registered']) && $_GET['registered'] === '1') {
    $success_message = "Account created successfully! Please sign in.";
}

/* -----------------------------
   Login Processing
------------------------------*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Basic login rate limiting (per session)
    $max_login_attempts = 5;
    $login_window_seconds = 300; // 5 minutes

    if (!isset($_SESSION['login_attempts'])) {
        $_SESSION['login_attempts'] = [];
    }

    // Keep only recent attempts
    $_SESSION['login_attempts'] = array_filter(
        $_SESSION['login_attempts'],
        fn($ts) => $ts > (time() - $login_window_seconds)
    );

    if (count($_SESSION['login_attempts']) >= $max_login_attempts) {
        $wait = $login_window_seconds - (time() - min($_SESSION['login_attempts']));
        $error_message = "Too many login attempts. Please try again in " . ceil($wait / 60) . " minute(s).";
    } elseif (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {

        $error_message = "Security check failed. Please refresh and try again.";

    } else {

        $id_number = trim($_POST['id_number'] ?? '');
        $password  = trim($_POST['password'] ?? '');

        if ($id_number === '' || $password === '') {

            $error_message = "Please enter both ID number and password.";

        } else {

            $stmt = $conn->prepare("
                SELECT id, first_name, last_name, password_hash, role
                FROM users
                WHERE id_number = ?
                AND is_active = 1
                LIMIT 1
            ");

            if (!$stmt) {
                $error_message = "Server error. Please try again later.";
                error_log("Login prepare failed: " . $conn->error);
            } else {

                $stmt->bind_param("s", $id_number);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows === 1) {

                    $user = $result->fetch_assoc();

                    if (password_verify($password, $user['password_hash'])) {

                        // Reset login attempt counter on successful login
                        $_SESSION['login_attempts'] = [];

                        session_regenerate_id(true);

                        $_SESSION['user_id'] = $user['id'];
                        $_SESSION['user_name'] = $user['first_name'] . " " . $user['last_name'];
                        $_SESSION['user_id_number'] = $id_number;
                        $_SESSION['role'] = $user['role'];

                        /* Update last login */
                        $update = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
                        if ($update) {
                            $update->bind_param("i", $user['id']);
                            $update->execute();
                            $update->close();
                        }

                        /* New CSRF token */
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                        /* Redirect based on role */
                        switch ($user['role']) {
                            case 'admin':
                                header("Location: " . BASE_URL . "admin/admin-dashboard.php");
                                break;
                            case 'teacher':
                                header("Location: " . BASE_URL . "teacher/teacher-dashboard.php");
                                break;
                            default:
                                header("Location: " . BASE_URL . "student/student-dashboard.php");
                        }
                        exit();

                    } else {
                        $_SESSION['login_attempts'][] = time();
                        $error_message = "Invalid ID number or password.";
                    }
                } else {
                    $_SESSION['login_attempts'][] = time();
                    $error_message = "Invalid ID number or password.";
                }
                $stmt->close();
            }
        }
    }

    // Regenerate CSRF for next form submission
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$conn->close();
?>



<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Attendify - Sign In</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">

<link rel="shortcut icon" href="../assets/img/logo.jpg">
<?php
// Top of file — your existing PHP logic goes here
?>
<style>
/* Reset */
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Inter', sans-serif;
    min-height: 100vh;
    background-color: #0f172a;
    color: #e5e7eb;
    overflow: hidden;
}

/* Grid Background */
body::before {
    content: "";
    position: fixed;
    inset: 0;
    background-image:
        linear-gradient(rgba(255,255,255,0.05) 1px, transparent 1px),
        linear-gradient(90deg, rgba(255,255,255,0.05) 1px, transparent 1px);
    background-size: 40px 40px;
    z-index: -2;
}

/* Glow */
body::after {
    content: "";
    position: fixed;
    width: 600px;
    height: 600px;
    background: rgba(99, 102, 241, 0.15);
    border-radius: 50%;
    filter: blur(120px);
    top: -100px;
    left: -100px;
    z-index: -1;
}

/* Layout */
.container {
    display: flex;
    min-height: 100vh;
}

/* Left Side */
.left-side {
    flex: 1;
    padding: 60px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.left-side h1 {
    font-size: 48px;
    margin-bottom: 20px;
}

.left-side p {
    max-width: 400px;
    color: #9ca3af;
    line-height: 1.6;
}

/* Right Side */
.right-side {
    flex: 1;
    background: #111827;
    display: flex;
    flex-direction: column;
    justify-content: center;
    padding: 60px;
}

.right-side h2 {
    margin-bottom: 6px;
    font-size: 22px;
    font-weight: 700;
    color: #f1f5f9;
}

.form-subtitle {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 28px;
}

/* ── Alerts ── */
.alert {
    padding: 10px 14px;
    border-radius: 6px;
    margin-bottom: 16px;
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 8px;
}

.alert-error {
    background: rgba(239,68,68,0.1);
    color: #ef4444;
    border-left: 3px solid #ef4444;
}

.alert-success {
    background: rgba(34,197,94,0.1);
    color: #22c55e;
    border-left: 3px solid #22c55e;
}

/* ── Form ── */
form {
    display: flex;
    flex-direction: column;
    gap: 0;
}

/* Section divider */
.field-section {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    color: #475569;
    margin: 20px 0 10px;
    padding-bottom: 6px;
    border-bottom: 1px solid #1e293b;
    display: flex;
    align-items: center;
    gap: 7px;
}

.field-section:first-of-type {
    margin-top: 0;
}

.field-section i {
    color: #6366f1;
    font-size: 11px;
}

/* Full-width field */
.field-full {
    margin-bottom: 12px;
}

/* Field group */
.field-group {
    display: flex;
    flex-direction: column;
    gap: 5px;
}

/* Labels */
.field-group label {
    font-size: 12px;
    font-weight: 500;
    color: #94a3b8;
    letter-spacing: 0.02em;
}

/* Inputs */
.field-group input {
    padding: 10px 13px;
    border-radius: 8px;
    border: 1px solid #1e293b;
    background: #020617;
    color: #e5e7eb;
    font-size: 14px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
    width: 100%;
}

.field-group input::placeholder {
    color: #334155;
}

.field-group input:focus {
    border-color: #6366f1;
    box-shadow: 0 0 0 3px rgba(99,102,241,0.12);
}

/* Password wrapper with toggle */
.pw-wrapper {
    position: relative;
}

.pw-wrapper input {
    padding-right: 42px;
}

.pw-toggle {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #475569;
    cursor: pointer;
    padding: 4px;
    margin: 0;
    display: flex;
    align-items: center;
    font-size: 14px;
    transition: color 0.2s;
}

.pw-toggle:hover {
    background: none;
    color: #94a3b8;
}

/* Submit button */
.btn-submit {
    margin-top: 22px;
    padding: 13px;
    border-radius: 10px;
    border: none;
    background: linear-gradient(135deg, #6366f1, #8b5cf6);
    color: white;
    font-weight: 600;
    font-size: 15px;
    cursor: pointer;
    transition: opacity 0.2s, transform 0.15s;
    letter-spacing: 0.01em;
}

.btn-submit:hover {
    opacity: 0.9;
    transform: translateY(-1px);
}

.btn-submit:active {
    transform: translateY(0);
}

/* Footer links */
.footer-links {
    margin-top: 18px;
    display: flex;
    flex-direction: column;
    gap: 6px;
    font-size: 13px;
    color: #64748b;
    text-align: center;
}

.footer-links a {
    color: #6366f1;
    text-decoration: none;
    font-weight: 500;
}

.footer-links a:hover {
    text-decoration: underline;
}

/* Divider between footer links */
.footer-links .divider {
    border: none;
    border-top: 1px solid #1e293b;
    margin: 4px 0;
}

/* ── Mobile ── */
@media (max-width: 900px) {
    body { overflow: auto; }

    .container { flex-direction: column; }

    .left-side { display: none; }

    .right-side {
        width: 100%;
        min-height: 100vh;
        padding: 30px 20px;
        justify-content: center;
        align-items: center;
        background: transparent;
    }

    .right-side > * {
        width: 100%;
        max-width: 400px;
    }

    form {
        background: rgba(2, 6, 23, 0.75);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        padding: 24px;
        border-radius: 16px;
        border: 1px solid rgba(255,255,255,0.07);
    }

    .field-group input {
        font-size: 16px;
        padding: 13px;
    }

    .btn-submit {
        font-size: 16px;
    }
}
</style>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="container">
    <!-- Left branding panel -->
    <div class="left-side">
        <h1>Attendify</h1>
        <p><strong>Streamline your classroom.</strong><br>Track attendance effortlessly and get real-time insights — made for students, teachers, and administrators.</p>
    </div>

    <!-- Right form panel -->
    <div class="right-side">
        <h2>Welcome back!</h2>
        <p class="form-subtitle">Sign in to continue to your dashboard.</p>

        <?php if ($success_message): ?>
            <div class="alert alert-success">
                <i class="fas fa-circle-check"></i>
                <span><?= htmlspecialchars($success_message) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="alert alert-error">
                <i class="fas fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($error_message) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <?php csrf_input_field(); ?>

            <!-- ── Credentials ── -->
            <div class="field-section">
                <i class="fas fa-key"></i> Credentials
            </div>

            <div class="field-full">
                <div class="field-group">
                    <label for="id_number">ID Number</label>
                    <input
                        type="text"
                        id="id_number"
                        name="id_number"
                        placeholder="1234567890"
                        required
                        autofocus>
                </div>
            </div>

            <div class="field-full">
                <div class="field-group">
                    <label for="password">Password</label>
                    <div class="pw-wrapper">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            required>
                        <button type="button" class="pw-toggle" onclick="togglePw('password', this)" tabindex="-1" title="Show/hide">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-right-to-bracket" style="margin-right:8px;"></i>Sign In
            </button>

            <div class="footer-links">
                <p>Don't have an account? <a href="/Attendify/public/register.php">Create one</a></p>
                <hr class="divider">
                <p>New teacher or admin? <a href="/Attendify/public/request-access.php">Request access</a></p>
            </div>
        </form>
    </div>
</div>

<script>
function togglePw(fieldId, btn) {
    const input = document.getElementById(fieldId);
    const icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
</html>