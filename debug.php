<?php
/**
 * Debug Information
 * Helps identify the cause of HTTP 500 errors
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔍 Debug Information</h2>";

echo "<h3>1. PHP Configuration</h3>";
echo "<p>PHP Version: " . phpversion() . "</p>";
echo "<p>Error Reporting: " . (error_reporting() ? 'Enabled' : 'Disabled') . "</p>";
echo "<p>Display Errors: " . (ini_get('display_errors') ? 'On' : 'Off') . "</p>";

echo "<h3>2. File Paths</h3>";
echo "<p>Current Directory: " . __DIR__ . "</p>";
echo "<p>Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
echo "<p>Script Name: " . $_SERVER['SCRIPT_NAME'] . "</p>";

echo "<h3>3. Required Files Check</h3>";
$files = [
    'config/constants.php',
    'config/database.php', 
    'config/functions.php',
    'includes/auth_check.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        echo "<p style='color: green;'>✅ $file exists</p>";
    } else {
        echo "<p style='color: red;'>❌ $file missing</p>";
    }
}

echo "<h3>4. Testing Constants Loading</h3>";
try {
    require_once 'config/constants.php';
    echo "<p style='color: green;'>✅ Constants loaded successfully</p>";
    echo "<p>APP_NAME: " . (defined('APP_NAME') ? APP_NAME : 'Not defined') . "</p>";
    echo "<p>BASE_URL: " . (defined('BASE_URL') ? BASE_URL : 'Not defined') . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error loading constants: " . $e->getMessage() . "</p>";
}

echo "<h3>5. Testing Database Connection</h3>";
try {
    require_once 'config/database.php';
    echo "<p style='color: green;'>✅ Database config loaded</p>";
    if (isset($conn) && $conn instanceof mysqli) {
        if ($conn->connect_error) {
            echo "<p style='color: red;'>❌ Database connection failed: " . $conn->connect_error . "</p>";
        } else {
            echo "<p style='color: green;'>✅ Database connected successfully</p>";
        }
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error with database: " . $e->getMessage() . "</p>";
}

echo "<h3>6. Testing Functions Loading</h3>";
try {
    require_once 'config/functions.php';
    echo "<p style='color: green;'>✅ Functions loaded successfully</p>";
    echo "<p>Function 'sanitizeInput' exists: " . (function_exists('sanitizeInput') ? 'Yes' : 'No') . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error loading functions: " . $e->getMessage() . "</p>";
}

echo "<h3>7. Testing Auth Check</h3>";
try {
    require_once 'includes/auth_check.php';
    echo "<p style='color: green;'>✅ Auth check loaded successfully</p>";
    echo "<p>Function 'isLoggedIn' exists: " . (function_exists('isLoggedIn') ? 'Yes' : 'No') . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error loading auth check: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><strong>If you see any red ❌ errors above, those need to be fixed first.</strong></p>";
echo "<p><a href='index.php'>← Try Index Page</a> | <a href='test_db.php'>Database Test</a></p>";
?>