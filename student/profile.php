<?php
/**
 * Student Profile (Student)
 * Shows the logged-in student's personal details and IA summary.
 */

require_once '../includes/auth_check.php';
requireStudent();

$pageTitle = 'My Profile';

$userId = getCurrentUserId();
$rollNo = $userId ? getStudentRollByUserId($conn, $userId) : null;

if (!$rollNo) {
    header('Location: ' . BASE_URL . 'student/dashboard.php?error=no_student_record');
    exit;
}

$student = getStudentDetails($conn, $rollNo);

$assessments = fetchAll(
    $conn,
    "SELECT sia.SUBJECT_CODE,
            sub.SUBJECT_NAME,
            sia.CLASS_TEST_MARKS,
            sia.HOUSE_TEST_MARKS,
            sia.ATTENDANCE_MARKS,
            sia.ASSIGNMENT_MARKS,
            sia.TOTAL_MARKS,
            sia.UPDATED_AT
     FROM student_internal_assessment sia
     JOIN subjects sub ON sub.SUBJECT_CODE = sia.SUBJECT_CODE
     WHERE sia.BOARD_ROLL_NO = ?
     ORDER BY sub.SUBJECT_NAME",
    [$rollNo]
);

$subjectCount = count($assessments);
$totalIA = array_sum(array_map(static fn($a) => (float)($a['TOTAL_MARKS'] ?? 0), $assessments));
$avgIA = $subjectCount > 0 ? $totalIA / $subjectCount : 0;
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-user"></i> My Profile</h1>
            <p class="text-muted mt-2 mb-0">Your details and Internal Assessment summary</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?php echo BASE_URL; ?>student/dashboard.php" class="btn btn-outline-secondary">
                <i class="fas fa-arrow-left"></i> Dashboard
            </a>
            <a href="<?php echo BASE_URL; ?>student/view_marks.php" class="btn btn-outline-primary">
                <i class="fas fa-star"></i> My Marks
            </a>
            <a href="<?php echo BASE_URL; ?>student/view_attendance.php" class="btn btn-outline-info">
                <i class="fas fa-calendar-check"></i> Attendance
            </a>
            <a href="<?php echo BASE_URL; ?>change_password.php" class="btn btn-outline-dark">
                <i class="fas fa-key"></i> Change Password
            </a>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-lg-8 mb-3 mb-lg-0">
            <div class="card h-100">
                <div class="card-header">
                    <i class="fas fa-address-card"></i> Personal Information
                </div>
                <div class="card-body d-flex flex-column flex-md-row align-items-center gap-4">
                    <div class="text-center">
                        <div class="bg-light rounded-circle d-flex align-items-center justify-content-center" style="width: 100px; height: 100px;">
                            <i class="fas fa-user-graduate fa-3x text-primary"></i>
                        </div>
                    </div>
                    <div class="flex-grow-1 w-100">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Roll Number</label>
                                <p class="h5 fw-bold mb-0"><?php echo e($student['BOARD_ROLL_NO'] ?? $rollNo); ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Full Name</label>
                                <p class="h5 fw-bold mb-0"><?php echo e($student['STUDENT_NAME'] ?? ''); ?></p>
                            </div>
                            <?php if (!empty($student['FATHER_NAME'] ?? null)): ?>
                                <div class="col-md-6 mb-3">
                                    <label class="text-muted small">Father's Name</label>
                                    <p class="h6 mb-0"><?php echo e($student['FATHER_NAME']); ?></p>
                                </div>
                            <?php endif; ?>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Course</label>
                                <p class="h6 mb-0"><?php echo e($student['COURSE_NAME'] ?? 'N/A'); ?></p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="text-muted small">Semester</label>
                                <p class="h6 mb-0">Semester <?php echo (int)($student['SEMESTER_NO'] ?? 0); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="row">
                <div class="col-6 col-lg-12">
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <h6 class="card-title text-muted mb-1">Subjects with IA</h6>
                            <h3 class="mb-0"><?php echo $subjectCount; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-lg-12">
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <h6 class="card-title text-muted mb-1">Average IA Marks</h6>
                            <h3 class="mb-0"><?php echo number_format($avgIA, 2); ?></h3>
                            <small class="text-muted">out of 40</small>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-lg-12">
                    <div class="card mb-0">
                        <div class="card-body text-center">
                            <h6 class="card-title text-muted mb-1">Total IA Marks</h6>
                            <h3 class="mb-0"><?php echo number_format($totalIA, 2); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-star"></i> Internal Assessment Summary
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
                                <th class="text-center">Total IA</th>
                                <th class="text-center">Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assessments as $assess): ?>
                                <?php
                                $total = (float)($assess['TOTAL_MARKS'] ?? 0);
                                $grade = getGradeForIA($total);
                                $gradeClass = ($grade === 'A+' || $grade === 'A') ? 'success' : (($grade === 'F') ? 'danger' : 'warning');
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo e($assess['SUBJECT_NAME'] ?? ''); ?></strong><br>
                                        <small class="text-muted"><?php echo e($assess['SUBJECT_CODE'] ?? ''); ?></small>
                                    </td>
                                    <td class="text-center"><?php echo formatMarks($assess['CLASS_TEST_MARKS'] ?? 0); ?></td>
                                    <td class="text-center"><?php echo formatMarks($assess['HOUSE_TEST_MARKS'] ?? 0); ?></td>
                                    <td class="text-center"><?php echo formatMarks($assess['ATTENDANCE_MARKS'] ?? 0); ?></td>
                                    <td class="text-center"><?php echo formatMarks($assess['ASSIGNMENT_MARKS'] ?? 0); ?></td>
                                    <td class="text-center"><span class="badge bg-primary"><?php echo formatMarks($total); ?></span></td>
                                    <td class="text-center"><span class="badge bg-<?php echo $gradeClass; ?>"><?php echo $grade; ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info m-3 mb-0">
                    <i class="fas fa-info-circle"></i> No IA marks recorded yet.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

