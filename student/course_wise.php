<?php
require_once '../includes/auth_check.php';
requireAdmin();

header('Location: ' . BASE_URL . 'reports/course_wise.php');
exit;

