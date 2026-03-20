<?php
/**
 * Admin Dashboard
 * Main Administrative Interface
 * 
 * This page displays:
 * - System statistics (total students, faculty, subjects, courses)
 * - Recent assessment activity
 * - Course distribution chart
 * - Quick action links to management pages
 * 
 * Access: Admin role only (protected by requireAdmin())
 */

require_once '../includes/auth_check.php';
requireAdmin(); // Protect admin page

$pageTitle = 'Admin Dashboard';

/* ==========================
   DASHBOARD STATISTICS
   Fetch counts from database for key metrics
========================== */

/**
 * 1. Total Active Students Count
 * Counts students with STATUS = 'ACTIVE'
 * This excludes inactive or graduated students
 */
$totalStudents = 0;
$studentsQuery = "SELECT COUNT(*) as count FROM student WHERE STATUS = ?";
if ($studentsResult = safeQuery($conn, $studentsQuery, [STATUS_ACTIVE])) {
    $row = $studentsResult->fetch_assoc();
    $totalStudents = $row['count'] ?? 0;
}

/**
 * 2. Total Faculty Members Count
 * Counts all faculty members in the system
 * These are teaching staff responsible for courses
 */
$totalFaculty = 0;
if ($facultyResult = safeQuery($conn, "SELECT COUNT(*) as count FROM faculty", [])) {
    $row = $facultyResult->fetch_assoc();
    $totalFaculty = $row['count'] ?? 0;
}

/**
 * 3. Total Subjects Count
 * Counts all subjects available in the institution
 * Subjects are courses with assessments
 */
$totalSubjects = 0;
if ($subjectsResult = safeQuery($conn, "SELECT COUNT(*) as count FROM subjects", [])) {
    $row = $subjectsResult->fetch_assoc();
    $totalSubjects = $row['count'] ?? 0;
}

/**
 * 4. Total Courses Count
 * Counts engineering course programs (CE, EE, ECE, ME, etc.)
 * Each course has multiple semesters and subjects
 */
$totalCourses = 0;
if ($coursesResult = safeQuery($conn, "SELECT COUNT(*) as count FROM course", [])) {
    $row = $coursesResult->fetch_assoc();
    $totalCourses = $row['count'] ?? 0;
}

/* ==========================
   RECENT ACTIVITY
   Fetch latest IA assessments (max 10)
   These represent the most recent marks entered into the system
========================== */

$recentActivities = [];
$recentActivityQuery = "
    SELECT 
        sia.ASSESSMENT_ID, 
        s.STUDENT_NAME, 
        sub.SUBJECT_NAME, 
        sia.TOTAL_MARKS, 
        sia.UPDATED_AT
    FROM student_internal_assessment sia
    JOIN student s ON sia.BOARD_ROLL_NO = s.BOARD_ROLL_NO
    JOIN subjects sub ON sia.SUBJECT_CODE = sub.SUBJECT_CODE
    ORDER BY sia.UPDATED_AT DESC
    LIMIT 10
";

if ($result = safeQuery($conn, $recentActivityQuery, [])) {
    while ($row = $result->fetch_assoc()) {
        $recentActivities[] = $row;
    }
}



?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-tachometer-alt"></i> Admin Dashboard</h1>
            <p class="text-muted mt-2">Welcome back! Here's your system overview.</p>
        </div>
    </div>

    <!-- ==========================
         STATISTICS CARDS
    ========================== -->

    <div class="row mb-4">

        <?php
        function statCard($color, $icon, $title, $value, $subtitle) {
            echo "
            <div class='col-md-6 col-lg-3 mb-3'>
                <div class='stat-card'>
                    <div>
                        <div class='stat-card-title'>$title</div>
                        <div class='stat-card-value'>$value</div>
                        <small class='text-muted'>$subtitle</small>
                    </div>
                    <div class='stat-card-icon' style='background-color: $color;'>
                        <i class='fas $icon'></i>
                    </div>
                </div>
            </div>";
        }

        statCard('#667eea', 'fa-users', 'Total Students', $totalStudents, 'Active students');
        statCard('#764ba2', 'fa-chalkboard-user', 'Faculty Members', $totalFaculty, 'Teaching staff');
        statCard('#27ae60', 'fa-book', 'Subjects', $totalSubjects, 'Total subjects');
        statCard('#f39c12', 'fa-graduation-cap', 'Courses', $totalCourses, 'Engineering courses');
        ?>

    </div>

    <!-- ==========================
         MAIN CONTENT
    ========================== -->

    <div class="row">

        <!-- Recent Activity -->
        <div class="col-lg-8 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <i class="fas fa-history"></i> Recent Activity
                </div>
                <div class="card-body p-0">

                    <?php if (!empty($recentActivities)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Student</th>
                                        <th>Subject</th>
                                        <th class="text-center">IA Marks</th>
                                        <th>Last Updated</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recentActivities as $activity): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($activity['STUDENT_NAME']) ?></td>
                                            <td><?= htmlspecialchars($activity['SUBJECT_NAME']) ?></td>
                                            <td class="text-center">
                                                <span class="badge bg-primary">
                                                    <?= formatMarks($activity['TOTAL_MARKS']) ?>/40
                                                </span>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?= date('M d, Y H:i', strtotime($activity['UPDATED_AT'])) ?>
                                                </small>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted p-5">
                            <i class="fas fa-inbox fa-2x mb-3"></i>
                            <p>No recent activity</p>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
        <!-- Quick Actions -->
        <div class="col-lg-12 mb-4">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-bolt"></i> Quick Actions
                </div>
                <div class="card-body">

                    <div class="row g-3">
                        <div class="col-6 col-md-4 col-lg-2">
                            <a href="<?= BASE_URL ?>admin/manage_students.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-users-cog d-block mb-2"></i>
                                <small>Manage Students</small>
                            </a>
                        </div>

                        <div class="col-6 col-md-4 col-lg-2">
                            <a href="<?= BASE_URL ?>admin/manage_courses.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-book d-block mb-2"></i>
                                <small>Manage Courses</small>
                            </a>
                        </div>

                        <div class="col-6 col-md-4 col-lg-2">
                            <a href="<?= BASE_URL ?>admin/manage_subjects.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-list d-block mb-2"></i>
                                <small>Manage Subjects</small>
                            </a>
                        </div>

                        <div class="col-6 col-md-4 col-lg-2">
                            <a href="<?= BASE_URL ?>admin/manage_faculty.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-chalkboard-user d-block mb-2"></i>
                                <small>Manage Faculty</small>
                            </a>
                        </div>

                        <div class="col-6 col-md-4 col-lg-2">
                            <a href="<?= BASE_URL ?>reports/index.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-file-pdf d-block mb-2"></i>
                                <small>Generate Reports</small>
                            </a>
                        </div>

                        <div class="col-6 col-md-4 col-lg-2">
                            <a href="<?= BASE_URL ?>admin/profile.php" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-user-cog d-block mb-2"></i>
                                <small>My Profile</small>
                            </a>
                        </div>
                    </div>

                </div>
            </div>
        </div>

    </div>

</div>



<?php include '../includes/footer.php'; ?>