<?php
/**
 * Authentication Check
 * Verifies user session and access control
 */

session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../config/functions.php';

/**
 * Check if user is logged in
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
}

/**
 * Check if the current session is valid (not timed out, fingerprint matches).
 * @return bool
 */
function isSessionValid() {
    if (!isLoggedIn()) {
        return false;
    }

    // 1. Check for session timeout
    if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > SESSION_TIMEOUT)) {
        session_unset();
        session_destroy();
        return false;
    }

    // 2. Check for session fingerprint
    if (SESSION_FINGERPRINT === true) {
        if (!isset($_SESSION['fingerprint'])) {
            session_unset();
            session_destroy();
            return false;
        }
        $currentFingerprint = hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . ($_SERVER['REMOTE_ADDR'] ?? ''));
        if (!hash_equals($_SESSION['fingerprint'], $currentFingerprint)) {
            session_unset();
            session_destroy();
            return false;
        }
    }

    // Refresh login time to extend the session
    $_SESSION['login_time'] = time();

    return true;
}

/**
 * Log login activity.
 * NOTE: Requires a `login_activity` table in the database.
 *
 * @param mysqli $conn
 * @param string $userId
 * @return void
 */
function logLoginActivity($conn, $userId) {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'UNKNOWN';
    $agent = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';

    // This query assumes you have a `login_activity` table.
    // CREATE TABLE login_activity (id INT AUTO_INCREMENT PRIMARY KEY, user_id VARCHAR(255), ip_address VARCHAR(45), user_agent TEXT, login_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
    safeQuery($conn,
        "INSERT INTO login_activity (user_id, ip_address, user_agent) VALUES (?, ?, ?)",
        [$userId, $ip, $agent]
    );
}

/**
 * Check user role
 * @param string $role Role to check
 * @return bool
 */
function checkRole($role) {
    return checkRoles([$role]);
}

/**
 * Check multiple roles (OR logic)
 * @param array $roles Roles to check
 * @return bool
 */
function checkRoles($roles = []) {
    if (!isLoggedIn()) return false;

    // Get stored role and normalize it
    $rawRole = $_SESSION['user_type'] ?? '';
    $userRole = trim(preg_replace('/\s+/u', ' ', $rawRole));
    
    // Convert to Title Case (e.g., 'student' -> 'Student') using multibyte support
    if (function_exists('mb_convert_case')) {
        $userRole = mb_convert_case($userRole, MB_CASE_TITLE, 'UTF-8');
    } else {
        $userRole = ucfirst(strtolower($userRole));
    }
    
    // DON'T modify session during checking - only normalize for comparison
    foreach ($roles as $role) {
        if (strcasecmp($userRole, trim($role)) === 0) {
            return true;
        }
    }

    // Log unexpected role mismatch to help debugging
    error_log("Authorization failed: user_role='" . ($rawRole) . "', normalized='" . $userRole . "', required='" . implode(',', (array)$roles) . "'");

    return false;
}

/**
 * Check faculty access to subject
 * @param string $facultyCode Faculty code
 * @param string $subjectCode Subject code
 * @return bool
 */
function checkFacultyAccess($conn, $facultyCode, $subjectCode) {
    $result = fetchOne($conn, "SELECT 1 FROM faculty_subjects WHERE FACULTY_CODE = ? AND SUBJECT_CODE = ?", [$facultyCode, $subjectCode]);
    return $result !== null;
}

/**
 * Require login - redirect if not logged in
 */
function requireLogin() {
    if (!isSessionValid()) {
        header('Location: ' . BASE_URL . 'login.php?error=login_required');
        exit;
    }
}

/**
 * Require specific role - redirect if unauthorized
 * @param string|array $role Role(s) required
 */
function requireRole($role) {
    requireLogin();
    
    $roles = is_array($role) ? $role : [$role];
    
    if (!checkRoles($roles)) {
        header('HTTP/1.0 403 Forbidden');
        exit('Access Denied');
    }
}

/**
 * Require admin role
 */
function requireAdmin() {
    requireRole(ROLE_ADMIN);
}

/**
 * Require teacher role
 */
function requireTeacher() {
    requireRole(ROLE_Teacher);
}

/**
 * Require faculty role
 */
function requireFaculty() {
    requireRole(ROLE_Teacher);
}

/**
 * Require student role
 */
function requireStudent() {
    requireRole(ROLE_STUDENT);
}
?>
