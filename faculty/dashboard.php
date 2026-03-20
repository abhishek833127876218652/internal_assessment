<?php
/**
 * Faculty Dashboard
 * Dashboard for faculty members
 */

require_once '../includes/auth_check.php';

requireFaculty();

$pageTitle = 'Faculty Dashboard';
$userId = getCurrentUserId();
$facultyCode = getFacultyCodeByUserId($conn, $userId);

if (!$facultyCode) {
    header('Location: ' . BASE_URL . 'faculty/profile.php');
    exit;
}

// Get faculty details
$facultyQuery = "SELECT * FROM faculty WHERE FACULTY_CODE = ?";
$facultyResult = executeQuery($conn, $facultyQuery, [$facultyCode]);
$faculty = $facultyResult->fetch_assoc();

// Get assigned subjects
$subjects = getFacultySubjects($conn, $facultyCode);

// Get recent activities
$activityQuery = "SELECT sia.ASSESSMENT_ID, s.STUDENT_NAME, sub.SUBJECT_NAME, sia.TOTAL_MARKS, sia.UPDATED_AT
                 FROM student_internal_assessment sia
                 JOIN student s ON sia.BOARD_ROLL_NO = s.BOARD_ROLL_NO
                 JOIN subjects sub ON sia.SUBJECT_CODE = sub.SUBJECT_CODE
                 WHERE sia.SUBJECT_CODE IN (SELECT SUBJECT_CODE FROM faculty_subjects WHERE FACULTY_CODE = ?)
                 ORDER BY sia.UPDATED_AT DESC
                 LIMIT 10";
$activityResult = executeQuery($conn, $activityQuery, [$facultyCode]);
$recentActivities = [];
if ($activityResult && $activityResult->num_rows > 0) {
    while ($row = $activityResult->fetch_assoc()) {
        $recentActivities[] = $row;
    }
}

// Get pending marks entry tasks
$pendingQuery = "SELECT COUNT(*) as count FROM student_class_test WHERE SUBJECT_CODE IN (SELECT SUBJECT_CODE FROM faculty_subjects WHERE FACULTY_CODE = ?)";
$pendingResult = executeQuery($conn, $pendingQuery, [$facultyCode]);
$marksEntered = $pendingResult->fetch_assoc()['count'];
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-tachometer-alt"></i> Faculty Dashboard</h1>
            <p class="text-muted mt-2">Welcome <?php echo htmlspecialchars($faculty['FACULTY_NAME']); ?>! Manage your subjects and mark entries here.</p>
        </div>
    </div>

    <!-- Statistics -->
    <div class="row mb-4">
        <div class="col-md-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-card-icon" style="background-color: #667eea;">
                    <i class="fas fa-book"></i>
                </div>
                <div class="stat-card-title">Assigned Subjects</div>
                <div class="stat-card-value"><?php echo count($subjects); ?></div>
                <div class="stat-card-subtitle">Total subjects</div>
            </div>
        </div>

        <div class="col-md-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-card-icon" style="background-color: #764ba2;">
                    <i class="fas fa-pencil"></i>
                </div>
                <div class="stat-card-title">Marks Entered</div>
                <div class="stat-card-value"><?php echo $marksEntered; ?></div>
                <div class="stat-card-subtitle">Total entries</div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <div class="row">
        <!-- Assigned Subjects -->
        <div class="col-lg-8 mb-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-list"></i> Assigned Subjects
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($subjects)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th>Course</th>
                                        <th>Semester</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($subjects as $subject): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($subject['SUBJECT_NAME']); ?></strong>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($subject['SUBJECT_CODE']); ?></small>
                                            </td>
                                            <td><?php echo htmlspecialchars($subject['COURSE_NAME']); ?></td>
                                            <td><?php echo $subject['SEMESTER_NO']; ?></td>
                                            <td class="text-center">
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="<?php echo BASE_URL; ?>marks/class_test/enter.php?subject=<?php echo urlencode($subject['SUBJECT_CODE']); ?>" 
                                                       class="btn btn-outline-primary" title="Enter Class Tests">
                                                        <i class="fas fa-pencil"></i>
                                                    </a>
                                                    <a href="<?php echo BASE_URL; ?>marks/calculate/auto_calculate.php?subject=<?php echo urlencode($subject['SUBJECT_CODE']); ?>" 
                                                       class="btn btn-outline-success" title="Calculate IA">
                                                        <i class="fas fa-calculator"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted p-4">
                            <i class="fas fa-inbox fa-2x mb-3"></i>
                            <p>No subjects assigned</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="col-lg-4 mb-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-bolt"></i> Quick Links
                </div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="<?php echo BASE_URL; ?>marks/class_test/enter.php" class="btn btn-outline-primary">
                            <i class="fas fa-pencil-square"></i> Enter Class Tests
                        </a>
                        <a href="<?php echo BASE_URL; ?>marks/house_test/enter.php" class="btn btn-outline-primary">
                            <i class="fas fa-file-alt"></i> Enter House Tests
                        </a>
                        <a href="<?php echo BASE_URL; ?>marks/assignments/enter.php" class="btn btn-outline-primary">
                            <i class="fas fa-tasks"></i> Enter Assignments
                        </a>
                        <a href="<?php echo BASE_URL; ?>marks/attendance/enter.php" class="btn btn-outline-primary">
                            <i class="fas fa-calendar-check"></i> Enter Attendance
                        </a>
                        <a href="<?php echo BASE_URL; ?>marks/calculate/auto_calculate.php" class="btn btn-outline-primary">
                            <i class="fas fa-calculator"></i> Calculate IA
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-history"></i> Recent IA Calculations
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($recentActivities)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Subject</th>
                                        <th>IA Marks</th>
                                        <th>Grade</th>
                                        <th>Last Updated</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentActivities as $activity): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($activity['STUDENT_NAME']); ?></td>
                                            <td><?php echo htmlspecialchars($activity['SUBJECT_NAME']); ?></td>
                                            <td>
                                                <span class="badge bg-primary">
                                                    <?php echo formatMarks($activity['TOTAL_MARKS']); ?>/40
                                                </span>
                                            </td>
                                            <td>
                                                <?php 
                                                $grade = getGradeForIA($activity['TOTAL_MARKS']);
                                                $gradeColor = ['A+' => 'success', 'A' => 'success', 'B+' => 'info', 'B' => 'info', 'C+' => 'warning', 'C' => 'warning', 'D' => 'danger', 'F' => 'danger'];
                                                ?>
                                                <span class="badge bg-<?php echo $gradeColor[$grade] ?? 'secondary'; ?>">
                                                    <?php echo $grade; ?>
                                                </span>
                                            </td>
                                            <td><?php echo formatDate($activity['UPDATED_AT']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted p-4">
                            <i class="fas fa-inbox fa-2x mb-3"></i>
                            <p>No recent calculations</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
