<?php
/**
 * Database Configuration for XAMPP
 * Community Health Information and Analytics System
 */

// Database credentials for XAMPP default settings
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root');        // Default XAMPP username
define('DB_PASSWORD', '');            // Default XAMPP password (empty)
define('DB_NAME', 'health_system');

// Create database connection
function getConnection() {
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    
    // Set charset to utf8mb4
    $conn->set_charset("utf8mb4");
    
    return $conn;
}

// Close database connection
function closeConnection($conn) {
    $conn->close();
}

// Test connection function
function testConnection() {
    $conn = getConnection();
    if ($conn) {
        echo "<div style='color: green; font-weight: bold;'>✓ Database connection successful!</div>";
        closeConnection($conn);
        return true;
    }
    return false;
}
?>