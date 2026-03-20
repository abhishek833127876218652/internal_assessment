<?php
/**
 * Student Login Page
 * Handles authentication for students using secure login function.
 */

require_once '../includes/auth_check.php';

// If user is already logged in, redirect them to their dashboard
if (isLoggedIn()) {
    // Redirect to the main index page which will handle routing to the correct dashboard
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Sanitize and retrieve inputs
    $username = sanitizeInput($_POST['username'] ?? '', 'string');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Please provide both username and password';
    } else {
       $user = fetchOne($conn, "SELECT * FROM user_info WHERE (USER_ID = ? OR USERNAME = ?) AND USER_TYPE = ?", [$username, $username, ROLE_STUDENT]);

        if (!$user) {
            $error = 'Invalid username or unauthorized access';
        } else {
            // Check if password is hashed or plain text
            $storedPassword = $user['PASSWORD'];
            $isHashed = (strlen($storedPassword) >= 60 && substr($storedPassword, 0, 4) === '$2y$');
            
            $passwordValid = false;
            if ($isHashed) {
                $passwordValid = password_verify($password, $storedPassword);
            } else {
                $passwordValid = ($password === $storedPassword);
            }
            
            if ($passwordValid) {
                // Upgrade plain text password to hashed version if needed
                if (!$isHashed) {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    safeQuery($conn, "UPDATE user_info SET PASSWORD = ? WHERE USER_ID = ?", [$hashedPassword, $user['USER_ID']]);
                }

                // Regenerate session ID to prevent fixation
                session_regenerate_id(true);

                // Set session variables
                $_SESSION['user_id'] = $user['USER_ID'];
                $_SESSION['username'] = $user['USERNAME'];
                $_SESSION['user_name'] = $user['USERNAME']; // Backwards-compatible
                $_SESSION['user_type'] = trim($user['USER_TYPE']);
                $_SESSION['login_time'] = time();
                
                // Set session fingerprint for security
                $_SESSION['fingerprint'] = hash('sha256', ($_SERVER['HTTP_USER_AGENT'] ?? '') . ($_SERVER['REMOTE_ADDR'] ?? ''));

                header('Location: dashboard.php');
                exit;
            } else {
                $error = 'Invalid password';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body class="auth-body bg-gradient-student">
    <div class="auth-container">
        <div class="text-center mb-4">
            <h1 class="h3 fw-bold"><i class="fas fa-user-graduate"></i> Student Login</h1>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle"></i> <?php echo e($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <div class="input-group">
                    <span class="input-group-text ps-3"><i class="fas fa-user"></i></span>
                    <input type="text" class="form-control" id="username" name="username" value="<?php echo isset($_POST['username']) ? eAttr($_POST['username']) : ''; ?>" placeholder="Enter username" required autofocus>
                </div>
            </div>
            
            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text ps-3"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter password" required>
                </div>
                <div class="text-end mt-2">
                    <a href="../reset_password.php" class="text-decoration-none text-muted small">Reset Password?</a>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm">
                <i class="fas fa-sign-in-alt"></i> Login
            </button>
        </form>

        <div class="text-center mt-3">
            <p class="text-muted small mb-2">
                <a href="../login.php" class="text-decoration-none text-muted">
                    <i class="fas fa-arrow-left"></i> Back to Portal
                </a>
            </p>
            <p class="text-muted small">
                Don't have an account? 
                <a href="../register.php" class="text-decoration-none text-primary fw-bold">Register here</a>
            </p>
        </div>
    </div>

    <!-- Bootstrap JS for alert dismissal (optional) -->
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