<?php
// legacy landing page: redirect users to the token-based reset form
// some login screens still pointed to forgot_password.php; forward
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Location: reset_password.php');
    exit;
}

require_once 'includes/auth_check.php';

$pageTitle = 'Reset Password';
$error = '';
$success = '';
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
<body class="auth-body bg-gradient-main">
    <div class="auth-container">
        <div class="text-center mb-4">
            <h1 class="h3 fw-bold"><i class="fas fa-key"></i> Reset Password</h1>
        </div>

        <?php if (!empty($error)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if (!empty($success)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>

        <?php if (!empty($success)): ?>
        <div class="text-center mt-3">
            <a href="login.php" class="btn btn-secondary"><i class="fas fa-sign-in-alt"></i> Go to Login</a>
        </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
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