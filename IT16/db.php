<?php
/**
 * SECURE Database Configuration
 * 
 * Improvements:
 * - Better error handling
 * - Connection charset specification
 * - Configuration constants
 * - Error logging
 */

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'infosec_lab_secure');

// Create connection with mysqli (object-oriented for better security)
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    // Log the error securely (not visible to users)
    error_log("Database Connection Failed: " . $conn->connect_error);
    die("Database connection error. Please contact support.");
}

// Set charset to UTF-8 to prevent encoding attacks
$conn->set_charset("utf8mb4");

// Optional: Set strict SQL mode for better data integrity
$conn->query("SET SQL_MODE='STRICT_TRANS_TABLES'");

?>
