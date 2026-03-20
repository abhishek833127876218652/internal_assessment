<?php
/**
 * Backwards-compatible redirect.
 * This page moved to `students/list.php`.
 */

require_once '../includes/auth_check.php';
requireRole([ROLE_ADMIN, ROLE_FACULTY]);

header('Location: ' . BASE_URL . 'students/list.php' . (!empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : ''));
exit;
