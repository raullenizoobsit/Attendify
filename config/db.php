<?php
/**
 * Database Configuration and Connection
 * 
 * Connects to MySQL database with error handling
 * Uses mysqli extension for secure prepared statements
 */

// Database credentials (modify as needed for your environment)
$db_host = getenv('DB_HOST') ?: 'localhost';
$db_user = getenv('DB_USER') ?: 'root';
$db_pass = getenv('DB_PASS') ?: '';
$db_name = getenv('DB_NAME') ?: 'attendify';

// Create connection
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

// Check connection
if ($conn->connect_error) {
    error_log("Database Connection Error: " . $conn->connect_error);
    die(json_encode(['error' => 'Database connection failed. Please contact administrator.']));
}

// Set charset to utf8mb4 for full Unicode support
$conn->set_charset("utf8mb4");

// Enable error reporting for development (disable in production)
// mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Close gracefully on fatal error
register_shutdown_function(function () {
    global $conn;
    if ($conn) {
        $conn->close();
    }
});
