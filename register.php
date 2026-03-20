<?php
/* ==============================================================
   ATTENDIFY — PUBLIC USER REGISTRATION PAGE
   ============================================================== */

// Include bootstrap for DB connection and security
require_once __DIR__ . '/bootstrap.php';

// Initialize variables
$register_success = false;
$register_error = '';
$register_message = '';

// Handle POST requests for user registration
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        $register_error = 'Security token validation failed. Please try again.';
    } else {
        // Get and sanitize input
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $id_number = trim($_POST['id_number'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $year_level = trim($_POST['year_level'] ?? '');
        $section = trim($_POST['section'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        // Validation
        if (empty($first_name) || empty($last_name) || empty($email) || empty($id_number) || empty($department) || empty($year_level) || empty($section) || empty($password)) {
            $register_error = 'All fields are required.';
        } elseif (strlen($first_name) > 100 || strlen($last_name) > 100) {
            $register_error = 'First name and last name must not exceed 100 characters.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $register_error = 'Invalid email address.';
        } elseif (strlen($password) < 6) {
            $register_error = 'Password must be at least 6 characters long.';
        } elseif ($password !== $password_confirm) {
            $register_error = 'Passwords do not match.';
        } elseif (!in_array($year_level, ['1', '2', '3', '4'])) {
            $register_error = 'Invalid year level selected.';
        } elseif (!in_array($department, ['BSIT', 'BSED', 'BSHM', 'BSTM', 'BSCRIM'])) {
            $register_error = 'Invalid department selected.';
        } else {
            // Check if email already exists using prepared statement
            $check_stmt = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            if (!$check_stmt) {
                $register_error = 'Database error: ' . htmlspecialchars($conn->error);
            } else {
                $check_stmt->bind_param("s", $email);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();

                if ($check_result->num_rows > 0) {
                    $register_error = 'Email address is already registered.';
                } else {
                    // Check if ID number already exists
                    $check_id_stmt = $conn->prepare("SELECT id FROM users WHERE id_number = ? LIMIT 1");
                    if (!$check_id_stmt) {
                        $register_error = 'Database error: ' . htmlspecialchars($conn->error);
                    } else {
                        $check_id_stmt->bind_param("s", $id_number);
                        $check_id_stmt->execute();
                        $check_id_result = $check_id_stmt->get_result();

                        if ($check_id_result->num_rows > 0) {
                            $register_error = 'ID number is already registered.';
                        } else {
                            // Hash password with bcrypt
                            $hashed_password = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                            
                            // Insert new user with prepared statement
                            $insert_stmt = $conn->prepare("
                                INSERT INTO users (first_name, last_name, email, id_number, department, year_level, section, password_hash, role, is_active, created_at)
                                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'student', 1, NOW())
                            ");

                            if (!$insert_stmt) {
                                $register_error = 'Database error: ' . htmlspecialchars($conn->error);
                            } else {
                                $role = 'student';
                                $insert_stmt->bind_param("ssssssss", $first_name, $last_name, $email, $id_number, $department, $year_level, $section, $hashed_password);

                                if ($insert_stmt->execute()) {
                                    $register_success = true;
                                    $register_message = 'Registration successful! You can now login with your credentials.';
                                    // Clear form data
                                    $first_name = $last_name = $email = $id_number = $department = $year_level = $section = '';
                                } else {
                                    $register_error = 'Registration failed. Please try again. Error: ' . htmlspecialchars($conn->error);
                                }
                                $insert_stmt->close();
                            }
                        }
                        $check_id_stmt->close();
                    }
                }
                $check_stmt->close();
            }
        }
    }
}

// Generate CSRF token if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - Attendify</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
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
    overflow-y: auto;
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

/* 2-column row */
.field-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    margin-bottom: 12px;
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
.field-group input,
.field-group select {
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

.field-group select option {
    background: #0f172a;
}

.field-group input:focus,
.field-group select:focus {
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

/* Footer link */
.footer-links {
    margin-top: 14px;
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
        max-width: 480px;
    }

    form {
        background: rgba(2, 6, 23, 0.75);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        padding: 24px;
        border-radius: 16px;
        border: 1px solid rgba(255,255,255,0.07);
    }

    /* Stack 2-col rows on small screens */
    .field-row {
        grid-template-columns: 1fr;
    }

    .field-group input,
    .field-group select {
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
        <p><strong>Track your attendance effortlessly.</strong><br>Create a student account to view your attendance records, receive class announcements, and stay on top of your academic standing.</p>
    </div>

    <!-- Right form panel -->
    <div class="right-side">
        <h2>Create Student Account</h2>
        <p class="form-subtitle">Fill in your details to register as a student.</p>

        <?php if ($register_error): ?>
            <div class="alert alert-error">
                <i class="fas fa-circle-exclamation"></i>
                <span><?php echo htmlspecialchars($register_error); ?></span>
            </div>
        <?php endif; ?>

        <?php if ($register_success): ?>
            <div class="alert alert-success">
                <i class="fas fa-circle-check"></i>
                <span><?php echo htmlspecialchars($register_message); ?></span>
            </div>
            <p style="text-align:center;margin-top:20px;font-size:14px;">
                <a href="<?php echo BASE_URL; ?>get-started.php"
                   style="color:#6366f1;text-decoration:none;font-weight:600;">
                    <i class="fas fa-arrow-left" style="margin-right:5px;"></i>Back to login
                </a>
            </p>
        <?php else: ?>

        <form method="POST" action="" novalidate>
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <!-- ── Personal Information ── -->
            <div class="field-section">
                <i class="fas fa-user"></i> Personal Information
            </div>

            <div class="field-row">
                <div class="field-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name"
                           placeholder="Juan"
                           value="<?php echo htmlspecialchars($first_name ?? ''); ?>"
                           maxlength="100" required>
                </div>
                <div class="field-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name"
                           placeholder="Dela Cruz"
                           value="<?php echo htmlspecialchars($last_name ?? ''); ?>"
                           maxlength="100" required>
                </div>
            </div>

            <div class="field-row">
                <div class="field-group">
                    <label for="id_number">Student ID Number</label>
                    <input type="text" id="id_number" name="id_number"
                           placeholder="1234567890"
                           value="<?php echo htmlspecialchars($id_number ?? ''); ?>"
                           required>
                </div>
                <div class="field-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email"
                           placeholder="you@example.com"
                           value="<?php echo htmlspecialchars($email ?? ''); ?>"
                           required>
                </div>
            </div>

            <!-- ── Academic Information ── -->
            <div class="field-section">
                <i class="fas fa-graduation-cap"></i> Academic Information
            </div>

            <div class="field-row">
                <div class="field-group">
                    <label for="department">Department</label>
                    <select id="department" name="department" required>
                        <option value="">Select Department</option>
                        <option value="BSIT"   <?php echo (($department ?? '') === 'BSIT'   ? 'selected' : ''); ?>>BSIT — Information Technology</option>
                        <option value="BSED"   <?php echo (($department ?? '') === 'BSED'   ? 'selected' : ''); ?>>BSED — Education</option>
                        <option value="BSHM"   <?php echo (($department ?? '') === 'BSHM'   ? 'selected' : ''); ?>>BSHM — Hotel Management</option>
                        <option value="BSTM"   <?php echo (($department ?? '') === 'BSTM'   ? 'selected' : ''); ?>>BSTM — Tourism Management</option>
                        <option value="BSCRIM" <?php echo (($department ?? '') === 'BSCRIM' ? 'selected' : ''); ?>>BSCRIM — Criminology</option>
                    </select>
                </div>
                <div class="field-group">
                    <label for="year_level">Year Level</label>
                    <select id="year_level" name="year_level" required>
                        <option value="">Select Year</option>
                        <option value="1" <?php echo (($year_level ?? '') === '1' ? 'selected' : ''); ?>>1st Year</option>
                        <option value="2" <?php echo (($year_level ?? '') === '2' ? 'selected' : ''); ?>>2nd Year</option>
                        <option value="3" <?php echo (($year_level ?? '') === '3' ? 'selected' : ''); ?>>3rd Year</option>
                        <option value="4" <?php echo (($year_level ?? '') === '4' ? 'selected' : ''); ?>>4th Year</option>
                    </select>
                </div>
            </div>

            <div class="field-full">
                <div class="field-group">
                    <label for="section">Section</label>
                    <select id="section" name="section" required>
                        <option value="">Select Section</option>
                        <option value="A" <?php echo (($_POST['section'] ?? '') === 'A' ? 'selected' : ''); ?>>Section A</option>
                        <option value="B" <?php echo (($_POST['section'] ?? '') === 'B' ? 'selected' : ''); ?>>Section B</option>
                    </select>
                </div>
            </div>

            <!-- ── Security ── -->
            <div class="field-section">
                <i class="fas fa-lock"></i> Security
            </div>

            <div class="field-row">
                <div class="field-group">
                    <label for="password">Password</label>
                    <div class="pw-wrapper">
                        <input type="password" id="password" name="password"
                               placeholder="Min. 6 characters"
                               minlength="6" required>
                        <button type="button" class="pw-toggle" onclick="togglePw('password', this)" tabindex="-1" title="Show/hide">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="field-group">
                    <label for="password_confirm">Confirm Password</label>
                    <div class="pw-wrapper">
                        <input type="password" id="password_confirm" name="password_confirm"
                               placeholder="Re-enter your password"
                               minlength="6" required>
                        <button type="button" class="pw-toggle" onclick="togglePw('password_confirm', this)" tabindex="-1" title="Show/hide">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-user-plus" style="margin-right:8px;"></i>Create Account
            </button>
        </form>

        <div class="footer-links">
            Already have an account? <a href="<?php echo BASE_URL; ?>get-started.php">Login here</a>
        </div>

        <?php endif; ?>
    </div>
</div>

<script src="<?php echo BASE_URL; ?>assets/js/main.js"></script>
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