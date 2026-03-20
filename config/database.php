<?php
/**
 * Database Configuration
 * Connects to the Internal Assessment Database
 */

// Database credentials
$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'internal_assessment_db';

// Create connection
$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

// Check connection
if ($conn->connect_error) {
    die('Database Connection Error: ' . $conn->connect_error);
}

// Set charset to utf8
$conn->set_charset('utf8mb4');

// Define error handling function
function handleError($message) {
    error_log($message);
    return false;
}

// Define success response
function successResponse($data = null, $message = 'Success') {
    return [
        'status' => 'success',
        'message' => $message,
        'data' => $data
    ];
}

// Define error response
function errorResponse($message = 'Error', $code = 400) {
    http_response_code($code);
    return [
        'status' => 'error',
        'message' => $message,
        'code' => $code
    ];
}
?>
