<?php
/* =============================================================
   BOOTSTRAP INCLUDE — that's all you need now!
   ============================================================= */
require_once __DIR__ . '/bootstrap.php';

$errors = [];
$success_message = '';

// Generate CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF token validation
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $errors[] = 'Invalid CSRF token. Please try again.';
    } else {
        // Input sanitization and validation
        $first_name = trim($_POST['first_name']);
        $last_name = trim($_POST['last_name']);
        $id_number = trim($_POST['id_number']);
        $email = strtolower(trim($_POST['email']));
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $role = $_POST['role'];
        $department = trim($_POST['department'] ?? '');
        $message = trim($_POST['message']);

        // Validate empty inputs
        if (empty($first_name)) { $errors[] = 'First Name is required.'; }
        if (empty($last_name)) { $errors[] = 'Last Name is required.'; }
        if (empty($id_number)) { $errors[] = 'ID Number is required.'; }
        if (empty($email)) { $errors[] = 'Email is required.'; }
        if (empty($password)) { $errors[] = 'Password is required.'; }
        if (empty($confirm_password)) { $errors[] = 'Confirm Password is required.'; }
        if (empty($role)) { $errors[] = 'Role Request is required.'; }

        // Validate email format
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Invalid email format.';
        }

        // Validate password strength
        if (strlen($password) < 8) {
            $errors[] = 'Password must be at least 8 characters long.';
        }

        // Validate password match
        if ($password !== $confirm_password) {
            $errors[] = 'Passwords do not match.';
        }

        // Validate department
        if (empty($department)) { $errors[] = 'Department is required.'; }

        // Validate role
        $allowed_roles = ['teacher', 'admin'];
        if (!in_array($role, $allowed_roles)) {
            $errors[] = 'Invalid role selected.';
        }

        // Check if email or ID number already exists
        if (empty($errors)) {
            $stmt_check = $conn->prepare("SELECT id FROM users WHERE email = ? OR id_number = ?");
            $stmt_check->bind_param("ss", $email, $id_number);
            $stmt_check->execute();
            $stmt_check->store_result();
            if ($stmt_check->num_rows > 0) {
                $errors[] = 'Email or ID Number already registered.';
            }
            $stmt_check->close();
        }

        // If no validation errors, proceed with insertion
        if (empty($errors)) {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $is_active = 0; // Pending approval
            $created_at = date('Y-m-d H:i:s');

            $stmt = $conn->prepare("INSERT INTO users (first_name, last_name, id_number, email, password_hash, role, department, is_active, created_at, message) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssiss", $first_name, $last_name, $id_number, $email, $hashed_password, $role, $department, $is_active, $created_at, $message);

            if ($stmt->execute()) {
                $success_message = 'Your access request has been submitted and is awaiting admin approval.';
                $_POST = [];
                unset($_SESSION['csrf_token']);
            } else {
                $errors[] = 'Something went wrong. Please try again later.';
            }
            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Request Access - Attendify</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="shortcut icon" href="../assets/img/logo.jpg">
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

.right-side .form-subtitle {
    font-size: 13px;
    color: #64748b;
    margin-bottom: 28px;
}

/* ── Alerts ── */
.error {
    background: rgba(239,68,68,0.1);
    padding: 10px 14px;
    border-radius: 6px;
    color: #ef4444;
    margin-bottom: 16px;
    font-size: 13px;
    border-left: 3px solid #ef4444;
}

.success {
    background: rgba(34,197,94,0.1);
    padding: 10px 14px;
    border-radius: 6px;
    color: #22c55e;
    margin-bottom: 16px;
    font-size: 13px;
    border-left: 3px solid #22c55e;
}

/* ── Form ── */
form {
    display: flex;
    flex-direction: column;
    gap: 0;
}

/* Section divider label */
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
.field-group select,
.field-group textarea {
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

.field-group textarea {
    resize: none;
}

.field-group input::placeholder,
.field-group select::placeholder,
.field-group textarea::placeholder {
    color: #334155;
}

.field-group select option {
    background: #0f172a;
}

.field-group input:focus,
.field-group select:focus,
.field-group textarea:focus {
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

/* Footer */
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
    .field-group select,
    .field-group textarea {
        font-size: 16px; /* prevent zoom on iOS */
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
        <p><strong>Streamline your classroom.</strong><br>Request elevated access to manage student attendance and generate reports with ease.</p>
    </div>

    <!-- Right form panel -->
    <div class="right-side">
        <h2>Request Access</h2>
        <p class="form-subtitle">Fill in your details below to apply for teacher or admin access.</p>

        <?php if (!empty($errors)): ?>
            <?php foreach ($errors as $error): ?>
                <div class="error"><i class="fas fa-circle-exclamation" style="margin-right:6px;"></i><?= htmlspecialchars($error) ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (!empty($success_message)): ?>
            <div class="success"><i class="fas fa-circle-check" style="margin-right:6px;"></i><?= htmlspecialchars($success_message) ?></div>
        <?php endif; ?>

        <form action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>" method="POST">
            <?php csrf_input_field(); ?>

            <!-- ── Personal Information ── -->
            <div class="field-section">
                <i class="fas fa-user"></i> Personal Information
            </div>

            <div class="field-row">
                <div class="field-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name"
                           placeholder="Juan"
                           value="<?php echo htmlspecialchars($_POST['first_name'] ?? ''); ?>"
                           required>
                </div>
                <div class="field-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name"
                           placeholder="Dela Cruz"
                           value="<?php echo htmlspecialchars($_POST['last_name'] ?? ''); ?>"
                           required>
                </div>
            </div>

            <div class="field-row">
                <div class="field-group">
                    <label for="id_number">ID Number</label>
                    <input type="text" id="id_number" name="id_number"
                           placeholder="1234567890"
                           value="<?php echo htmlspecialchars($_POST['id_number'] ?? ''); ?>"
                           required>
                </div>
                <div class="field-group">
                    <label for="email">Email Address</label>
                    <input type="email" id="email" name="email"
                           placeholder="you@example.com"
                           value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                           required>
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
                               placeholder="Enter a strong password" required>
                        <button type="button" class="pw-toggle" onclick="togglePw('password', this)" tabindex="-1" title="Show/hide">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
                <div class="field-group">
                    <label for="confirm_password">Confirm Password</label>
                    <div class="pw-wrapper">
                        <input type="password" id="confirm_password" name="confirm_password"
                               placeholder="Re-enter your password" required>
                        <button type="button" class="pw-toggle" onclick="togglePw('confirm_password', this)" tabindex="-1" title="Show/hide">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- ── Access Request ── -->
            <div class="field-section">
                <i class="fas fa-id-badge"></i> Access Request
            </div>

            <div class="field-row">
                <div class="field-group">
                    <label for="department">Department</label>
                    <select name="department" id="department" required>
                        <option value="">Select Department</option>
                        <option value="BSIT"   <?php echo (($_POST['department'] ?? '') === 'BSIT'   ? 'selected' : ''); ?>>BSIT — Information Technology</option>
                        <option value="BSED"   <?php echo (($_POST['department'] ?? '') === 'BSED'   ? 'selected' : ''); ?>>BSED — Education</option>
                        <option value="BSHM"   <?php echo (($_POST['department'] ?? '') === 'BSHM'   ? 'selected' : ''); ?>>BSHM — Hotel Management</option>
                        <option value="BSTM"   <?php echo (($_POST['department'] ?? '') === 'BSTM'   ? 'selected' : ''); ?>>BSTM — Tourism Management</option>
                        <option value="BSCRIM" <?php echo (($_POST['department'] ?? '') === 'BSCRIM' ? 'selected' : ''); ?>>BSCRIM — Criminology</option>
                    </select>
                </div>
                <div class="field-group">
                    <label for="role">Requesting Role</label>
                    <select name="role" id="role" required>
                        <option value="">Select Role</option>
                        <option value="teacher" <?php echo (($_POST['role'] ?? '') === 'teacher' ? 'selected' : ''); ?>>Teacher</option>
                        <option value="admin"   <?php echo (($_POST['role'] ?? '') === 'admin'   ? 'selected' : ''); ?>>Administrator</option>
                    </select>
                </div>
            </div>

            <!-- ── Message (full width) ── -->
            <div class="field-full">
                <div class="field-group">
                    <label for="message">Reason for Access <span style="color:#475569;font-weight:400;">(optional)</span></label>
                    <textarea name="message" id="message" rows="3"
                              placeholder="e.g., I need teacher access to manage attendance for my classes."><?php echo htmlspecialchars($_POST['message'] ?? ''); ?></textarea>
                </div>
            </div>

            <button type="submit" class="btn-submit">
                <i class="fas fa-paper-plane" style="margin-right:8px;"></i>Submit Request
            </button>

            <div class="footer-links">
                Already have an account? <a href="get-started.php">Sign in here</a>
            </div>
        </form>
    </div>
</div>

<script>
function togglePw(fieldId, btn) {
    const input = document.getElementById(fieldId);
    const icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type  = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type  = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}
</script>
</html>
<?php
$conn->close();
?>