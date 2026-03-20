<?php
/**
 * Password Hashing Utility
 * Converts plain text passwords to hashed passwords in the database
 * 
 * WARNING: This script should be run once and then deleted for security
 */

require_once '../includes/auth_check.php';

requireAdmin();

$pageTitle = 'Hash Passwords';
$error = '';
$success = '';
$results = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hash_all'])) {
    // Get all users with plain text passwords
    $query = "SELECT USER_ID, USERNAME, PASSWORD FROM user_info";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $updated = 0;
        $skipped = 0;
        
        while ($row = $result->fetch_assoc()) {
            $storedPassword = $row['PASSWORD'];
            
            // Check if already hashed using password_get_info()
            $isHashed = password_get_info($storedPassword)['algo'] !== 0;
            
            if (!$isHashed && !empty($storedPassword)) {
                // Hash the password
                $hashedPassword = password_hash($storedPassword, PASSWORD_DEFAULT);
                
                // Update in database
                $updateQuery = "UPDATE user_info SET PASSWORD = ? WHERE USER_ID = ?";
                $stmt = $conn->prepare($updateQuery);
                
                if ($stmt) {
                    $stmt->bind_param('ss', $hashedPassword, $row['USER_ID']);
                    if ($stmt->execute()) {
                        $updated++;
                        $results[] = [
                            'username' => $row['USERNAME'],
                            'status' => 'Updated',
                            'type' => 'success'
                        ];
                    } else {
                        $results[] = [
                            'username' => $row['USERNAME'],
                            'status' => 'Error: ' . $stmt->error,
                            'type' => 'danger'
                        ];
                    }
                    $stmt->close();
                }
            } else {
                $skipped++;
                $results[] = [
                    'username' => $row['USERNAME'],
                    'status' => 'Already hashed',
                    'type' => 'info'
                ];
            }
        }
        
        $success = "Password hashing completed! Updated: $updated, Skipped: $skipped";
    } else {
        $error = 'No users found';
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-key"></i> Hash Passwords</h1>
            <p class="text-muted mt-2">Convert plain text passwords to secure hashed passwords</p>
        </div>
        <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <div class="alert alert-warning">
        <i class="fas fa-exclamation-triangle"></i> 
        <strong>Warning:</strong> This utility will convert all plain text passwords to hashed passwords. 
        Make sure you have a backup of your database before proceeding.
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header">
            <i class="fas fa-info-circle"></i> Password Hashing Information
        </div>
        <div class="card-body">
            <p>This utility will:</p>
            <ul>
                <li>Check all user passwords in the database</li>
                <li>Identify passwords stored as plain text</li>
                <li>Convert them to secure bcrypt hashes</li>
                <li>Skip passwords that are already hashed</li>
            </ul>
            
            <form method="POST" class="mt-4">
                <button type="submit" name="hash_all" value="1" class="btn btn-primary" 
                        onclick="return confirm('Are you sure you want to hash all plain text passwords? This action cannot be undone.')">
                    <i class="fas fa-key"></i> Hash All Plain Text Passwords
                </button>
            </form>
        </div>
    </div>

    <?php if (!empty($results)): ?>
        <div class="card mt-4">
            <div class="card-header">
                <i class="fas fa-list"></i> Results
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($results as $result): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($result['username']); ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo $result['type']; ?>">
                                            <?php echo htmlspecialchars($result['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
