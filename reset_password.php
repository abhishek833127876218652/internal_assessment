<?php
declare(strict_types=1);
/**
 * Reset Password Page
 * Allows user to set a new password using a token.
 */

require_once 'includes/auth_check.php';

$pageTitle = 'Set New Password';
$error = '';
$success = '';
// accept token from query string (GET) or form (hidden POST)
$token = sanitizeInput($_GET['token'] ?? $_POST['token'] ?? '', 'string');
$validToken = false;
$resetData = null; // will hold row when token is valid

// if no token provided we will show the request-reset form later
if (empty($token)) {
    // handle form submission for requesting a reset link
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request'])) {
        $usernameReq = sanitizeInput($_POST['username'] ?? '', 'string');
        if (empty($usernameReq)) {
            $error = "Please enter your username.";
        } else {
            // look up user
            $user = fetchOne($conn, "SELECT USER_ID FROM user_info WHERE USERNAME = ?", [$usernameReq]);
            if ($user) {
                // generate token and expiry
                $newToken = bin2hex(random_bytes(32));
                $expiry = date('Y-m-d H:i:s', strtotime('+1 hour'));
                $insertQuery = "INSERT INTO password_resets (USER_ID, TOKEN, EXPIRY) VALUES (?, ?, ?)";
                safeQuery($conn, $insertQuery, [$user['USER_ID'], $newToken, $expiry]);

                // build a link (in production you'd email this)
                $resetLink = (defined('BASE_URL') ? BASE_URL : '') . "reset_password.php?token=" . urlencode($newToken);
                $success = "A password reset link has been generated. <a href=\"$resetLink\">Click here to reset your password</a>";
            } else {
                $error = "Username not found.";
            }
        }
    }
} else {
    // Validate token against correct column names
    $query = "SELECT * FROM password_resets WHERE TOKEN = ? AND USED = 0 AND EXPIRY > NOW()";
    $result = executeQuery($conn, $query, [$token]);

    if ($result && $result->num_rows > 0) {
        $validToken = true;
        $resetData = $result->fetch_assoc();
    } else {
        $error = "This password reset link is invalid or has expired. Please request a new one.";
    }
}

// handle password update when there is a valid token
if ($validToken && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password']) && !isset($_POST['direct'])) {
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if (empty($password) || empty($passwordConfirm)) {
        $error = "Please enter and confirm your new password.";
    } elseif ($password !== $passwordConfirm) {
        $error = "Passwords do not match.";
    } elseif (strlen($password) < 8) {
        $error = "Password must be at least 8 characters long.";
    } else {
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $userId = $resetData['USER_ID'];

        $conn->begin_transaction();
        try {
            // Update user's password
            $updateUserQuery = "UPDATE user_info SET PASSWORD = ? WHERE USER_ID = ?";
            executeQuery($conn, $updateUserQuery, [$hashedPassword, $userId]);

            // Mark token as used
            $updateTokenQuery = "UPDATE password_resets SET USED = 1 WHERE ID = ?";
            executeQuery($conn, $updateTokenQuery, [$resetData['ID']]);

            $conn->commit();
            $success = "Your password has been reset successfully! You can now log in with your new password.";
            $validToken = false; // Hide form after successful reset
        } catch (Exception $e) {
            $conn->rollback();
            $error = "An error occurred while resetting your password. Please try again.";
        }
    }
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
<body class="auth-body bg-gradient-main">
    <div class="auth-container">
        <div class="text-center mb-4">
            <h1 class="h3 fw-bold"><i class="fas fa-key"></i> Set New Password</h1>
        </div>

        <?php if (!empty($error)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
        <?php if (!empty($success)): ?><div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div><?php endif; ?>
        
        <?php if (empty($token) && empty($success)): ?>
        <form method="POST" action="">
            <input type="hidden" name="request" value="1">
            <div class="mb-4">
                <label for="username" class="form-label">Username</label>
                <div class="input-group">
                    <span class="input-group-text ps-3"><i class="fas fa-user"></i></span>
                    <input type="text" class="form-control" id="username" name="username" placeholder="Enter your username" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm"><i class="fas fa-envelope"></i> Send Reset Link</button>
        </form>
        <?php endif; ?>

        <?php if ($validToken): ?>
        <form method="POST" action="">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
            <div class="mb-3">
                <label for="password" class="form-label">New Password</label>
                <div class="input-group">
                    <span class="input-group-text ps-3"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password" placeholder="Enter new password (min 8 chars)" required>
                </div>
            </div>
            <div class="mb-4">
                <label for="password_confirm" class="form-label">Confirm New Password</label>
                <div class="input-group">
                    <span class="input-group-text ps-3"><i class="fas fa-lock"></i></span>
                    <input type="password" class="form-control" id="password_confirm" name="password_confirm" placeholder="Confirm new password" required>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm"><i class="fas fa-save"></i> Update Password</button>
        </form>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
        <div class="text-center mt-3">
            <a href="login.php" class="btn btn-secondary"><i class="fas fa-sign-in-alt"></i> Proceed to Login</a> 
        </div>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>