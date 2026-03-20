<?php
/**
 * Change Password Page
 * Allows logged-in users to change their own password.
 */

require_once 'includes/auth_check.php';

requireLogin(); // Ensure user is logged in

$pageTitle = 'Change Password';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $currentPassword = $_POST['current_password'] ?? '';
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $userId = getCurrentUserId();

    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        $error = 'All fields are required.';
    } elseif ($newPassword !== $confirmPassword) {
        $error = 'New passwords do not match.';
    } elseif (strlen($newPassword) < 8) {
        $error = 'New password must be at least 8 characters long.';
    } else {
        // Get current user's hashed password
        $query = "SELECT PASSWORD FROM user_info WHERE USER_ID = ?";
        $result = executeQuery($conn, $query, [$userId]);
        
        if ($result && $result->num_rows > 0) {
            $user = $result->fetch_assoc();
            $storedPassword = $user['PASSWORD'];

            // Verify current password
            if (password_verify($currentPassword, $storedPassword)) {
                // Hash the new password
                $newHashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

                // Update the password in the database
                $updateQuery = "UPDATE user_info SET PASSWORD = ? WHERE USER_ID = ?";
                if (executeQuery($conn, $updateQuery, [$newHashedPassword, $userId])) {
                    $success = 'Your password has been changed successfully.';
                } else {
                    $error = 'An error occurred while updating your password. Please try again.';
                }
            } else {
                $error = 'Incorrect current password.';
            }
        } else {
            $error = 'Could not find user information.';
        }
    }
}

// Determine which dashboard to link back to
$dashboardUrl = BASE_URL . 'login.php';
if (checkRole(ROLE_ADMIN)) {
    $dashboardUrl = BASE_URL . 'admin/dashboard.php';
} elseif (checkRole(ROLE_FACULTY)) {
    $dashboardUrl = BASE_URL . 'faculty/dashboard.php';
} elseif (checkRole(ROLE_STUDENT)) {
    $dashboardUrl = BASE_URL . 'student/dashboard.php';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo APP_NAME; ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>