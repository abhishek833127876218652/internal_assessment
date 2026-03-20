<?php
/**
 * Student Dashboard
 * Main student interface showing:
 * - Student personal information
 * - Subject-wise IA assessments
 * - Overall marks and grades
 * - Attendance summary
 * - Quick action links
 * 
 * Access: Student role only
 */

require_once '../includes/auth_check.php';
requireStudent();
$pageTitle = 'Student Dashboard';

/**
 * Get current student's roll number from logged-in user ID
 * Maps the user session to their student record
 */
$userId = getCurrentUserId();
$rollNo = getStudentRollByUserId($conn, $userId);

if (!$rollNo) {
    header('Location: ' . BASE_URL . 'profile.php');
    exit;
}

/**
 * Fetch student personal details
 * Includes name, father's name, course, semester
 */
$student = getStudentDetails($conn, $rollNo);

/**
 * Get all Internal Assessment (IA) records for this student
 * Shows subject-wise marks breakdown
 * 
 * Note: TOTAL_MARKS contains the final IA score (out of 40)
 * Components: Class Test (4) + House Test (16) + Attendance (8) + Assignment (8) + Practical (4)
 */
$assessmentQuery = "SELECT 
                        sia.ASSESSMENT_ID,
                        sia.BOARD_ROLL_NO,
                        sia.SUBJECT_CODE,
                        sia.TOTAL_MARKS,
                        sia.CLASS_TEST_MARKS,
                        sia.HOUSE_TEST_MARKS,
                        sia.ATTENDANCE_MARKS,
                        sia.ASSIGNMENT_MARKS,
                        sia.UPDATED_AT,
                        sub.SUBJECT_NAME,
                        c.COURSE_NAME
                    FROM student_internal_assessment sia
                    JOIN subjects sub ON sia.SUBJECT_CODE = sub.SUBJECT_CODE
                    JOIN course c ON sub.COURSE_CODE = c.COURSE_CODE
                    WHERE sia.BOARD_ROLL_NO = ?
                    ORDER BY sia.UPDATED_AT DESC";

$assessmentResult = executeQuery($conn, $assessmentQuery, [$rollNo]);
$assessments = [];
$totalIAMarks = 0;
$assessmentCount = 0;

if ($assessmentResult && $assessmentResult->num_rows > 0) {
    while ($row = $assessmentResult->fetch_assoc()) {
        $assessments[] = $row;
        $totalIAMarks += $row['TOTAL_MARKS']; // Correct column name
        $assessmentCount++;
    }
}

/**
 * Calculate average IA marks across all subjects
 * Helps identify overall academic performance
 */
$averageIA = $assessmentCount > 0 ? $totalIAMarks / $assessmentCount : 0;

/**
 * Get attendance summary
 * Fetches total lectures attended vs total scheduled
 * Used to verify minimum attendance eligibility (30/40)
 */
$attendanceQuery = "SELECT 
                        COUNT(*) as total_records, 
                        SUM(LECTURES_ATTENDED) as attended,
                        MAX(TOTAL_LECTURES_SCHEDULED) as total_lectures
                    FROM student_attendance
                    WHERE BOARD_ROLL_NO = ?";

$attendanceResult = executeQuery($conn, $attendanceQuery, [$rollNo]);
$attendance = $attendanceResult->fetch_assoc();
$attendancePercentage = ($attendance['total'] > 0) ? ($attendance['attended'] / ($attendance['total'] * 40)) * 100 : 0;
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-tachometer-alt"></i> My Dashboard</h1>
            <p class="text-muted mt-2">Welcome <?php echo htmlspecialchars($student['STUDENT_NAME']); ?>! Track your academic progress.</p>
        </div>
    </div>

    <!-- Student Information -->
    <div class="row mb-4">
        <div class="col-lg-6 mb-3 mb-lg-0">
            <div class="card h-100">
                <div class="card-header">
                    <i class="fas fa-user"></i> My Information
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label text-muted">Roll Number</label>
                        <p class="h6"><?php echo htmlspecialchars($student['BOARD_ROLL_NO']); ?></p>
                    </div>
                    <div class="mb-3">
                        <label class="form-label text-muted">Full Name</label>
                        <p class="h6"><?php echo htmlspecialchars($student['STUDENT_NAME']); ?></p>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <label class="form-label text-muted">Course</label>
                            <p class="h6"><?php echo htmlspecialchars($student['COURSE_NAME']); ?></p>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label text-muted">Semester</label>
                            <p class="h6"><?php echo $student['SEMESTER_NO']; ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header">
                    <i class="fas fa-chart-line"></i> Academic Summary
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6">
                            <div class="text-center p-3">
                                <div class="text-muted small">Average IA</div>
                                <div class="h4 text-primary"><?php echo formatMarks($averageIA); ?>/40</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-center p-3">
                                <div class="text-muted small">Subjects</div>
                                <div class="h4 text-primary"><?php echo count($assessments); ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6">
                            <div class="text-center p-3">
                                <div class="text-muted small">Attendance</div>
                                <div class="h4 text-primary"><?php echo formatMarks($attendancePercentage); ?>%</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-center p-3">
                                <div class="text-muted small">Overall Grade</div>
                                <div class="h4 text-primary"><?php echo getGradeForIA($averageIA); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- IA Marks by Subject -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-star"></i> My IA Marks by Subject
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($assessments)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th class="text-center">Class Test</th>
                                        <th class="text-center">House Test</th>
                                        <th class="text-center">Attendance</th>
                                        <th class="text-center">Assignment</th>
                                        <th class="text-center">Total</th>
                                        <th class="text-center">Grade</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($assessments as $assessment): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($assessment['SUBJECT_NAME']); ?></strong>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-light text-dark"><?php echo formatMarks($assessment['CLASS_TEST_MARKS']); ?></span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-light text-dark"><?php echo formatMarks($assessment['HOUSE_TEST_MARKS']); ?></span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-light text-dark"><?php echo formatMarks($assessment['ATTENDANCE_MARKS']); ?></span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-light text-dark"><?php echo formatMarks($assessment['ASSIGNMENT_MARKS']); ?></span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge bg-primary"><?php echo formatMarks($assessment['TOTAL_MARKS']); ?>/40</span>
                                            </td>
                                            <td class="text-center">
                                                <?php 
                                                $grade = getGradeForIA($assessment['TOTAL_MARKS']);
                                                $gradeColor = ['A+' => 'success', 'A' => 'success', 'B+' => 'info', 'B' => 'info', 'C+' => 'warning', 'C' => 'warning', 'D' => 'danger', 'F' => 'danger'];
                                                ?>
                                                <span class="badge bg-<?php echo $gradeColor[$grade] ?? 'secondary'; ?>">
                                                    <?php echo $grade; ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <a href="<?php echo BASE_URL; ?>student/view_marks.php?subject=<?php echo urlencode($assessment['SUBJECT_CODE']); ?>" 
                                                   class="btn btn-sm btn-outline-primary" title="View Details">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted p-4">
                            <i class="fas fa-inbox fa-2x mb-3"></i>
                            <p>No IA marks recorded yet. Check back later.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-bolt"></i> Quick Links
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6 col-md-3 mb-3">
                            <a href="<?php echo BASE_URL; ?>student/view_marks.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-star"></i> View All Marks
                            </a>
                        </div>
                        <div class="col-6 col-md-3 mb-3">
                            <a href="<?php echo BASE_URL; ?>student/view_attendance.php" class="btn btn-outline-primary w-100">
                                <i class="fas fa-calendar-check"></i> My Attendance
                            </a>
                        </div>
                        <div class="col-6 col-md-3 mb-3">
                            <a href="<?php echo BASE_URL; ?>change_password.php" class="btn btn-outline-secondary w-100">
                                <i class="fas fa-key"></i> Change Password
                            </a>
                        </div>
                        <div class="col-6 col-md-3 mb-3">
                            <button type="button" class="btn btn-outline-primary w-100" onclick="printPage()">
                                <i class="fas fa-print"></i> Print Report
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
