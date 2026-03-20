<?php
/**
 * Login Page
 * Portal to select user role for login
 */

require_once 'config/database.php';
require_once 'config/constants.php';
require_once 'config/functions.php';
require_once 'includes/auth_check.php';

// Redirect if already logged in
if (isLoggedIn()) {
    if (checkRole(ROLE_ADMIN)) {
        header('Location: ' . BASE_URL . 'admin/dashboard.php');
    } elseif (checkRole(ROLE_FACULTY)) {
        header('Location: ' . BASE_URL . 'faculty/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . 'student/dashboard.php');
    }
    exit;
}

// Get error message from query string
$error = '';
if (isset($_GET['error'])) {
    if ($_GET['error'] === 'login_required') {
        $error = 'Please login to continue';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body bg-gradient-main">
    <div class="auth-container" style="max-width: 900px;">
        <div class="text-center mb-5">
            <h1 class="h2 fw-bold text-primary">
                <i class="fas fa-graduation-cap"></i> Internal Assessment Management System
            </h1>
            <p class="mt-4 mb-0 fw-bold text-dark">Select your role to login</p>
        </div>
        
        <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php endif; ?>
        
        <div class="row g-4 justify-content-center">
            <!-- Admin -->
            <div class="col-sm-6 col-md-4">
                <a href="admin/login.php" class="role-card role-admin text-center p-4">
                    <div class="role-icon">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h4>Admin</h4>
                    <p>System Administrators</p>
                </a>
            </div>
            
            <!-- Faculty -->
            <div class="col-sm-6 col-md-4">
                <a href="faculty/login.php" class="role-card role-faculty text-center p-4">
                    <div class="role-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <h4>Faculty</h4>
                    <p>Teachers & Staff</p>
                </a>
            </div>
            
            <!-- Student -->
            <div class="col-sm-6 col-md-4">
                <a href="student/login.php" class="role-card role-student text-center p-4">
                    <div class="role-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <h4>Student</h4>
                    <p>Students</p>
                </a>
            </div>
        </div>
        
        <div class="text-center mt-4">
            <p class="text-muted mb-0">
                <small>&copy; <?php echo date('Y'); ?> Internal Assessment Management System. All rights reserved.</small>
            </p>
        </div>
    </div>

    <!-- Bootstrap JS for alert dismissal -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Auto-dismiss alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alert = document.querySelector('.alert');
            if (alert) {
                setTimeout(function() {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            }
        });
    </script>
</body>
</html>