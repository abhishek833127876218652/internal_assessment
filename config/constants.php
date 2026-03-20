<?php
/**
 * Application Constants
 */

// App Settings
define('APP_NAME', 'Student Internal Assessment Management System');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/internal/');

// Session timeout (in seconds)
define('SESSION_TIMEOUT', 3600); // 1 hour

// Session security
define('SESSION_FINGERPRINT', true);

// IA Marks Weightage (Total = 40)
define('CLASS_TEST_MARKS', 4);        // Best of two tests (out of 30 each)
define('HOUSE_TEST_MARKS', 16);       // Out of 60
define('ATTENDANCE_MARKS', 8);        // Based on percentage (0-8)
define('ASSIGNMENT_MARKS', 8);        // Two assignments (4+4)

// IA Calculation Maximums
define('MAX_CLASS_TEST', 30);
define('MAX_HOUSE_TEST', 60);
define('MAX_ATTENDANCE', 100);         // Percentage
define('MAX_ASSIGNMENT', 100);         // Per assignment (varies)
define('TOTAL_IA_MARKS', 40);

// Attendance Requirements
define('MIN_ATTENDANCE_REQUIRED', 30); // Out of 40 lectures
define('TOTAL_LECTURES', 40);

// User Roles
define('ROLE_ADMIN', 'Admin');
define('ROLE_Teacher', 'Teacher');
define('ROLE_FACULTY', 'Teacher');
define('ROLE_STUDENT', 'Student');

// Status codes
define('STATUS_ACTIVE', 'ACTIVE');
define('STATUS_INACTIVE', 'INACTIVE');

// Assessment Types
define('ASSESSMENT_THEORY', 'THEORY');
define('ASSESSMENT_DRAWING', 'DRAWING');
define('ASSESSMENT_PRACTICAL', 'PRACTICAL');

// Test Schemes
define('SCHEME_BEST_OF_TESTS', 'BEST_OF_CLASS_TESTS');
define('SCHEME_AVERAGE_ALL', 'AVERAGE_OF_ALL');
define('SCHEME_HOUSE_ONLY', 'HOUSE_TEST_ONLY');

// Pagination
define('ITEMS_PER_PAGE', 10);
define('ITEMS_PER_PAGE_LARGE', 25);

// Messages
define('MSG_LOGIN_REQUIRED', 'Please login to continue');
define('MSG_UNAUTHORIZED', 'You are not authorized to perform this action');
define('MSG_SUCCESS', 'Operation completed successfully');
define('MSG_ERROR', 'An error occurred. Please try again');
define('MSG_INVALID_INPUT', 'Please provide valid input');

?>
