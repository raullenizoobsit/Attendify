<?php
/**
 * Security Functions and Session Management
 * 
 * Handles CSRF protection, session initialization, and security helpers
 */

// Start secure session before any output
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'secure'   => (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on'),
        'samesite' => 'Strict',
        'lifetime' => 3600
    ]);
    session_start();
}

/**
 * Generate or retrieve CSRF token
 * @return string CSRF token
 */
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Output hidden CSRF input field for forms
 */
function csrf_input_field() {
    echo '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

/**
 * Verify CSRF token from POST request
 * @param string $token Token to verify
 * @return bool True if token is valid
 */
function verify_csrf_token($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Set user session after login
 * @param int $user_id User ID
 * @param string $role User role (admin, teacher, student)
 */
function set_user_session($user_id, $role) {
    $_SESSION['user_id'] = (int)$user_id;
    $_SESSION['role'] = $role;
    $_SESSION['login_time'] = time();
}

/**
 * Check if user is authenticated
 * @return bool True if user is logged in
 */
function is_authenticated() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

/**
 * Check if user has specific role
 * @param string $required_role Role to check
 * @return bool True if user has the role
 */
function has_role($required_role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $required_role;
}

/**
 * Redirect to login if not authenticated
 * @param string $redirect_to URL to redirect to after login (optional)
 */
function require_auth($redirect_to = null) {
    if (!is_authenticated()) {
        if ($redirect_to) {
            $_SESSION['redirect_after_login'] = $redirect_to;
        }
        header('Location: /Attendify/get-started.php');
        exit();
    }
}

/**
 * Redirect to login if not admin
 */
function require_admin() {
    require_auth();
    if (!has_role('admin')) {
        http_response_code(403);
        die('Access denied. Administrator privileges required.');
    }
}

/**
 * Redirect to login if not teacher
 */
function require_teacher() {
    require_auth();
    if (!has_role('teacher')) {
        http_response_code(403);
        die('Access denied. Teacher privileges required.');
    }
}

/**
 * Redirect to login if not student
 */
function require_student() {
    require_auth();
    if (!has_role('student')) {
        http_response_code(403);
        die('Access denied. Student privileges required.');
    }
}

/**
 * Safely output data to prevent XSS
 * @param mixed $data Data to escape
 * @return string Escaped data
 */
function esc_html($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Safely output HTML attributes
 * @param mixed $data Data to escape
 * @return string Escaped data
 */
function esc_attr($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * Log user out and clear session
 */
function logout() {
    session_destroy();
    session_start();
    $_SESSION = [];
    setcookie(session_name(), '', time() - 3600);
}

/**
 * Generate secure random token (for password reset, etc.)
 * @param int $length Token length in bytes
 * @return string Hex-encoded random token
 */
function generate_secure_token($length = 32) {
    return bin2hex(random_bytes($length));
}

/**
 * Rate limiting helper (for login attempts)
 * @param string $key Unique key for rate limit
 * @param int $max_attempts Maximum attempts
 * @param int $window_seconds Time window in seconds
 * @return bool True if limit exceeded
 */
function is_rate_limited($key, $max_attempts = 5, $window_seconds = 300) {
    if (!isset($_SESSION['rate_limit'])) {
        $_SESSION['rate_limit'] = [];
    }
    
    if (!isset($_SESSION['rate_limit'][$key])) {
        $_SESSION['rate_limit'][$key] = [];
    }
    
    // Remove old attempts outside the window
    $_SESSION['rate_limit'][$key] = array_filter(
        $_SESSION['rate_limit'][$key],
        fn($ts) => $ts > (time() - $window_seconds)
    );
    
    return count($_SESSION['rate_limit'][$key]) >= $max_attempts;
}

/**
 * Record attempt for rate limiting
 * @param string $key Unique key for rate limit
 */
function record_attempt($key) {
    if (!isset($_SESSION['rate_limit'])) {
        $_SESSION['rate_limit'] = [];
    }
    if (!isset($_SESSION['rate_limit'][$key])) {
        $_SESSION['rate_limit'][$key] = [];
    }
    $_SESSION['rate_limit'][$key][] = time();
}

/**
 * Reset rate limiting for a key
 * @param string $key Unique key to reset
 */
function reset_rate_limit($key) {
    if (isset($_SESSION['rate_limit'][$key])) {
        unset($_SESSION['rate_limit'][$key]);
    }
}

/**
 * Add CORS headers for API endpoints (if needed)
 */
function add_cors_headers() {
    header('Access-Control-Allow-Origin: ' . $_SERVER['HTTP_ORIGIN'] ?? '*');
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
    header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');
}

/**
 * Return JSON response for API
 * @param bool $success Whether operation succeeded
 * @param string $message Response message
 * @param mixed $data Additional data (optional)
 */
function json_response($success, $message = '', $data = null) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => $success,
        'message' => $message,
        'data'    => $data
    ]);
    exit();
}
