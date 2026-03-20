<?php
/**
 * Profile Router
 * Redirects to role-specific profile page
 */

require_once 'includes/auth_check.php';

if (!isLoggedIn()) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

// Redirect based on user role
if (checkRole(ROLE_ADMIN)) {
    header('Location: ' . BASE_URL . 'admin/profile.php');
} elseif (checkRole(ROLE_FACULTY)) {
    header('Location: ' . BASE_URL . 'faculty/profile.php');
} elseif (checkRole(ROLE_STUDENT)) {
    header('Location: ' . BASE_URL . 'student/profile.php');
} else {
    header('Location: ' . BASE_URL . 'login.php');
}
exit;
