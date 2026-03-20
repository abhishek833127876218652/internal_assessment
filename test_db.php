<?php
/**
 * Database Connection Test
 * Simple test to verify database connectivity
 */

// Test database connection
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'internal_assessment_db';

echo "<h2>Database Connection Test</h2>";

try {
    $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
    
    if ($conn->connect_error) {
        echo "<p style='color: red;'>❌ Connection failed: " . $conn->connect_error . "</p>";
        echo "<p><strong>Possible solutions:</strong></p>";
        echo "<ul>";
        echo "<li>Make sure XAMPP/WAMP is running</li>";
        echo "<li>Check if MySQL service is started</li>";
        echo "<li>Verify database name 'internal_assessment_db' exists</li>";
        echo "<li>Check database credentials in config/database.php</li>";
        echo "</ul>";
    } else {
        echo "<p style='color: green;'>✅ Database connected successfully!</p>";
        echo "<p>Server info: " . $conn->server_info . "</p>";
        
        // Test if main tables exist
        $tables = ['user_info', 'student', 'faculty', 'course', 'subjects'];
        echo "<h3>Table Check:</h3>";
        
        foreach ($tables as $table) {
            $result = $conn->query("SHOW TABLES LIKE '$table'");
            if ($result && $result->num_rows > 0) {
                echo "<p style='color: green;'>✅ Table '$table' exists</p>";
            } else {
                echo "<p style='color: red;'>❌ Table '$table' missing</p>";
            }
        }
        
        $conn->close();
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<h3>PHP Configuration:</h3>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>MySQL Extension: " . (extension_loaded('mysqli') ? '✅ Loaded' : '❌ Not loaded') . "</p>";

echo "<hr>";
echo "<p><a href='index.php'>← Back to Home</a></p>";
?>