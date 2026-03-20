<?php
/**
 * Password Check Utility
 * Check how passwords are stored in the database
 * 
 * WARNING: This script shows sensitive information - delete after use
 */

require_once '../includes/auth_check.php';

requireAdmin();

$pageTitle = 'Check Passwords';
$users = [];

// Get all users
$query = "SELECT USER_ID, USERNAME, USER_TYPE, PASSWORD FROM user_info ORDER BY USERNAME";
$result = $conn->query($query);

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $storedPassword = $row['PASSWORD'];
        
        // Check if password is hashed
        $isHashed = (strlen($storedPassword) >= 60 && 
                    (substr($storedPassword, 0, 4) === '$2y$' || 
                     substr($storedPassword, 0, 4) === '$2a$' || 
                     substr($storedPassword, 0, 4) === '$2b$'));
        
        $users[] = [
            'user_id' => $row['USER_ID'],
            'username' => $row['USERNAME'],
            'user_type' => $row['USER_TYPE'],
            'password_length' => strlen($storedPassword),
            'is_hashed' => $isHashed,
            'password_preview' => $isHashed ? substr($storedPassword, 0, 20) . '...' : '***PLAIN TEXT***',
            'password_full' => $storedPassword
        ];
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-search"></i> Check Password Storage</h1>
            <p class="text-muted mt-2">View how passwords are stored in the database</p>
        </div>
        <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <div class="alert alert-danger">
        <i class="fas fa-exclamation-triangle"></i> 
        <strong>Security Warning:</strong> This page displays sensitive password information. 
        Delete this file after checking!
    </div>

    <div class="card">
        <div class="card-header">
            <i class="fas fa-list"></i> User Password Information
        </div>
        <div class="card-body p-0">
            <?php if (!empty($users)): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Username</th>
                                <th>User Type</th>
                                <th>Password Length</th>
                                <th>Storage Type</th>
                                <th>Password Preview</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $user): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($user['username']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($user['user_type']); ?></td>
                                    <td><?php echo $user['password_length']; ?></td>
                                    <td>
                                        <?php if ($user['is_hashed']): ?>
                                            <span class="badge bg-success">Hashed (Secure)</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Plain Text (Insecure)</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <code><?php echo htmlspecialchars($user['password_preview']); ?></code>
                                        <?php if (!$user['is_hashed']): ?>
                                            <br><small class="text-danger">Full password: <?php echo htmlspecialchars($user['password_full']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info m-3">
                    <i class="fas fa-info-circle"></i> No users found in the database.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="card mt-4">
        <div class="card-header">
            <i class="fas fa-info-circle"></i> Recommendations
        </div>
        <div class="card-body">
            <?php 
            $plainTextCount = 0;
            foreach ($users as $user) {
                if (!$user['is_hashed']) {
                    $plainTextCount++;
                }
            }
            ?>
            
            <?php if ($plainTextCount > 0): ?>
                <div class="alert alert-warning">
                    <strong><?php echo $plainTextCount; ?> user(s)</strong> have plain text passwords stored.
                    <br><br>
                    <a href="<?php echo BASE_URL; ?>admin/hash_passwords.php" class="btn btn-primary">
                        <i class="fas fa-key"></i> Hash All Passwords Now
                    </a>
                </div>
            <?php else: ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> All passwords are properly hashed!
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
