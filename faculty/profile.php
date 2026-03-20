<?php
declare(strict_types=1);
/**
 * Faculty Profile
 * View and manage faculty profile information
 */

require_once '../includes/auth_check.php';

requireTeacher();

$pageTitle = 'My Profile';
$facultyCode = getFacultyCodeByUserId($conn, $_SESSION['user_id']);

// Initialize default data
$faculty = null;
$subjectStats = ['total_subjects' => 0];
$marksStats = ['class_test_entries' => 0, 'house_test_entries' => 0, 'attendance_entries' => 0];

// Get faculty details
$facultyQuery = "SELECT f.*, u.USERNAME 
                 FROM faculty f
                 LEFT JOIN user_info u ON f.USER_ID = u.USER_ID
                 WHERE f.FACULTY_CODE = ?";
$facultyResult = executeQuery($conn, $facultyQuery, [$facultyCode]);
if ($facultyResult) {
    $faculty = $facultyResult->fetch_assoc();
}

// Get assigned subjects count
$subjectsQuery = "SELECT COUNT(*) as total_subjects FROM faculty_subjects WHERE FACULTY_CODE = ?";
$subjectsResult = executeQuery($conn, $subjectsQuery, [$facultyCode]);
if ($subjectsResult) {
    $subjectStats = $subjectsResult->fetch_assoc();
}
// Get marks entered statistics - simplified query
$marksQuery = "SELECT 
              COUNT(DISTINCT BOARD_ROLL_NO) as class_test_entries
              FROM student_class_test WHERE FACULTY_CODE = ?";
$marksResult = executeQuery($conn, $marksQuery, [$facultyCode]);
if ($marksResult) {
    $marksStats = $marksResult->fetch_assoc();
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="mb-4">
        <h1 class="h3 mb-0"><i class="fas fa-user-circle"></i> My Profile</h1>
        <p class="text-muted mt-2">View your personal and professional information</p>
    </div>

    <!-- Faculty Information Card -->
    <div class="row mb-4">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-address-card"></i> Personal Information
                </div>
                <div class="card-body">
                    <?php if ($faculty): ?>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Faculty Code</label>
                            <p class="h6"><?php echo htmlspecialchars($faculty['FACULTY_CODE']); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Full Name</label>
                            <p class="h6"><?php echo htmlspecialchars($faculty['FACULTY_NAME']); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Department</label>
                            <p class="h6"><?php echo htmlspecialchars($faculty['DEPARTMENT']); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Username</label>
                            <p class="h6"><?php echo htmlspecialchars($faculty['USERNAME']); ?></p>
                        </div>
                    </div>
                    <?php else: ?>
                    <p class="text-muted">Faculty information not found.</p>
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
                            <h6 class="card-title text-muted">Subjects Assigned</h6>
                            <h3><?php echo $subjectStats['total_subjects'] ?? 0; ?></h3>
                            <small class="text-muted">active subjects</small>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-12">
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <h6 class="card-title text-muted">Class Tests</h6>
                            <h3><?php echo $marksStats['class_test_entries'] ?? 0; ?></h3>
                            <small class="text-muted">entries made</small>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-12">
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <h6 class="card-title text-muted">Recent Activity</h6>
                            <h3>Active</h3>
                            <small class="text-muted">status</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="row">
        <div class="col-12 col-md-4 mb-3">
            <a href="<?php echo BASE_URL; ?>faculty/dashboard.php" class="btn btn-outline-primary w-100 py-3">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>
        </div>
        <div class="col-12 col-md-4 mb-3">
            <a href="<?php echo BASE_URL; ?>marks/class_test/enter.php" class="btn btn-outline-success w-100 py-3">
                <i class="fas fa-pencil"></i> Enter Marks
            </a>
        </div>
        <div class="col-12 col-md-4 mb-3">
            <a href="<?php echo BASE_URL; ?>marks/calculate/auto_calculate.php" class="btn btn-outline-info w-100 py-3">
                <i class="fas fa-calculator"></i> Calculate IA
            </a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
