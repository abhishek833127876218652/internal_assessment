<?php
/**
 * Admin Profile
 * View and manage admin profile information
 */

require_once '../includes/auth_check.php';

requireAdmin();

$pageTitle = 'My Profile';

// Initialize default data
$admin = null;
$stats = ['total_students' => 0, 'total_faculty' => 0, 'total_courses' => 0, 'total_subjects' => 0, 'total_ia_records' => 0];

// Get admin details from user_info
$adminQuery = "SELECT u.* 
               FROM user_info u
               WHERE u.USER_ID = ? AND u.USER_TYPE = ?";
$adminResult = executeQuery($conn, $adminQuery, [$_SESSION['user_id'], ROLE_ADMIN]);
if ($adminResult) {
    $admin = $adminResult->fetch_assoc();
}

// Get system statistics
$statsQuery = "SELECT 
              (SELECT COUNT(*) FROM student) as total_students,
              (SELECT COUNT(*) FROM faculty) as total_faculty,
              (SELECT COUNT(*) FROM course) as total_courses,
              (SELECT COUNT(*) FROM subjects) as total_subjects,
              (SELECT COUNT(*) FROM student_internal_assessment) as total_ia_records";
$statsResult = executeQuery($conn, $statsQuery);
if ($statsResult) {
    $stats = $statsResult->fetch_assoc();
}

// Get recent activity
$activityQuery = "SELECT 
                 sia.BOARD_ROLL_NO,
                 s.STUDENT_NAME,
                 sub.SUBJECT_NAME,
                 sia.TOTAL_MARKS,
                 sia.UPDATED_AT
                 FROM student_internal_assessment sia
                 JOIN student s ON sia.BOARD_ROLL_NO = s.BOARD_ROLL_NO
                 JOIN subjects sub ON sia.SUBJECT_CODE = sub.SUBJECT_CODE
                 ORDER BY sia.UPDATED_AT DESC
                 LIMIT 5";
$activityResult = executeQuery($conn, $activityQuery);
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="mb-4">
        <h1 class="h3 mb-0"><i class="fas fa-user-shield"></i> Administrator Profile</h1>
        <p class="text-muted mt-2">System administration and monitoring</p>
    </div>

    <!-- Admin Information Card -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-address-card"></i> Account Information
                </div>
                <div class="card-body">
                    <?php if ($admin): ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Username</label>
                            <p class="h6"><?php echo htmlspecialchars($admin['USERNAME']); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Role</label>
                            <p class="h6">
                                <span class="badge bg-danger"><?php echo htmlspecialchars($admin['USER_TYPE']); ?></span>
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Account Status</label>
                            <p class="h6">
                                <span class="badge bg-success">Active</span>
                            </p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Last Login</label>
                            <p class="h6">Today at <?php echo date('H:i:s'); ?></p>
                        </div>
                        <div class="col-12 mb-3">
                            <label class="text-muted small">Permissions</label>
                            <p class="h6">
                                <span class="badge bg-primary me-2">Manage Users</span>
                                <span class="badge bg-primary me-2">View Reports</span>
                                <span class="badge bg-primary me-2">System Configuration</span>
                            </p>
                        </div>
                    </div>
                    <div class="mt-3">
                        <a href="<?php echo BASE_URL; ?>change_password.php" class="btn btn-outline-secondary"><i class="fas fa-key"></i> Change Password</a>
                    </div>
                    <?php else: ?>
                    <p class="text-muted">Admin information not found.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="col-md-4">
            <div class="row">
                <div class="col-6 col-md-12">
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <h6 class="card-title text-muted">Total Students</h6>
                            <h3><?php echo $stats['total_students'] ?? 0; ?></h3>
                            <small class="text-muted">in system</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-12">
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <h6 class="card-title text-muted">Total Faculty</h6>
                            <h3><?php echo $stats['total_faculty'] ?? 0; ?></h3>
                            <small class="text-muted">members</small>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-12">
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <h6 class="card-title text-muted">IA Records</h6>
                            <h3><?php echo $stats['total_ia_records'] ?? 0; ?></h3>
                            <small class="text-muted">calculated</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- System Overview -->
    <div class="row mb-4">
        <div class="col-6 col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-primary">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-content">
                    <p class="stat-label">Courses</p>
                    <p class="stat-value"><?php echo $stats['total_courses'] ?? 0; ?></p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-success">
                    <i class="fas fa-graduation-cap"></i>
                </div>
                <div class="stat-content">
                    <p class="stat-label">Subjects</p>
                    <p class="stat-value"><?php echo $stats['total_subjects'] ?? 0; ?></p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-info">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <p class="stat-label">Faculty</p>
                    <p class="stat-value"><?php echo $stats['total_faculty'] ?? 0; ?></p>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3 mb-3">
            <div class="stat-card">
                <div class="stat-icon bg-warning">
                    <i class="fas fa-chart-bar"></i>
                </div>
                <div class="stat-content">
                    <p class="stat-label">IA Entries</p>
                    <p class="stat-value"><?php echo $stats['total_ia_records'] ?? 0; ?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-history"></i> Recent IA Calculations
                </div>
                <div class="card-body">
                    <?php if ($activityResult && $activityResult->num_rows > 0): ?>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Roll No</th>
                                    <th>Student Name</th>
                                    <th>Subject</th>
                                    <th>Total IA</th>
                                    <th>Grade</th>
                                    <th>Updated</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $activityResult->fetch_assoc()): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($row['BOARD_ROLL_NO']); ?></td>
                                    <td><?php echo htmlspecialchars($row['STUDENT_NAME']); ?></td>
                                    <td><?php echo htmlspecialchars($row['SUBJECT_NAME']); ?></td>
                                    <td>
                                        <strong><?php echo number_format($row['TOTAL_MARKS'], 1); ?>/40</strong>
                                    </td>
                                    <td>
                                        <span class="badge bg-info"><?php echo getGradeForIA($row['TOTAL_MARKS']); ?></span>
                                    </td>
                                    <td>
                                        <small class="text-muted"><?php echo htmlspecialchars($row['UPDATED_AT']); ?></small>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else: ?>
                    <p class="text-muted text-center py-3">No recent activity</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="row">
        <div class="col-6 col-md-3 mb-3">
            <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="btn btn-outline-primary w-100 py-3">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>
        </div>
        <div class="col-6 col-md-3 mb-3">
            <a href="<?php echo BASE_URL; ?>admin/manage_courses.php" class="btn btn-outline-success w-100 py-3">
                <i class="fas fa-book"></i> Manage Courses
            </a>
        </div>
        <div class="col-6 col-md-3 mb-3">
            <a href="<?php echo BASE_URL; ?>admin/manage_faculty.php" class="btn btn-outline-info w-100 py-3">
                <i class="fas fa-users"></i> Manage Faculty
            </a>
        </div>
        <div class="col-6 col-md-3 mb-3">
            <a href="<?php echo BASE_URL; ?>reports/index.php" class="btn btn-outline-warning w-100 py-3">
                <i class="fas fa-file-alt"></i> Reports
            </a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
