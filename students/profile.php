<?php
/**
 * Student Profile Page (Admin/Faculty)
 * View any student's profile by roll number.
 */

require_once '../includes/auth_check.php';

requireRole([ROLE_ADMIN, ROLE_FACULTY]);

$pageTitle = 'Student Profile';

$rollNo = $_GET['roll'] ?? '';

if (empty($rollNo)) {
    header('Location: ' . BASE_URL . 'students/list.php?error=no_roll');
    exit;
}

// Get student details
$student = getStudentDetails($conn, $rollNo);

if (!$student) {
    header('Location: ' . BASE_URL . 'students/list.php?error=student_not_found');
    exit;
}

// Get all assessments for this student
$assessmentsQuery = "SELECT sia.*, s.SUBJECT_NAME, s.SUBJECT_CODE
                    FROM student_internal_assessment sia
                    JOIN subjects s ON sia.SUBJECT_CODE = s.SUBJECT_CODE
                    WHERE sia.BOARD_ROLL_NO = ?
                    ORDER BY s.SUBJECT_NAME";
$assessmentsResult = executeQuery($conn, $assessmentsQuery, [$rollNo]);
$assessments = [];
if ($assessmentsResult && $assessmentsResult->num_rows > 0) {
    while ($row = $assessmentsResult->fetch_assoc()) {
        $assessments[] = $row;
    }
}

// Get class test marks
$classTestsQuery = "SELECT sct.*, s.SUBJECT_NAME
                   FROM student_class_test sct
                   JOIN subjects s ON sct.SUBJECT_CODE = s.SUBJECT_CODE
                   WHERE sct.BOARD_ROLL_NO = ?
                   ORDER BY s.SUBJECT_NAME, sct.TEST_SEQUENCE";
$classTestsResult = executeQuery($conn, $classTestsQuery, [$rollNo]);
$classTests = [];
if ($classTestsResult && $classTestsResult->num_rows > 0) {
    while ($row = $classTestsResult->fetch_assoc()) {
        $classTests[] = $row;
    }
}

// Get house test marks
$houseTestsQuery = "SELECT ht.*, s.SUBJECT_NAME
                   FROM house_test ht
                   JOIN subjects s ON ht.SUBJECT_CODE = s.SUBJECT_CODE
                   WHERE ht.BOARD_ROLL_NO = ?
                   ORDER BY s.SUBJECT_NAME";
$houseTestsResult = executeQuery($conn, $houseTestsQuery, [$rollNo]);
$houseTests = [];
if ($houseTestsResult && $houseTestsResult->num_rows > 0) {
    while ($row = $houseTestsResult->fetch_assoc()) {
        $houseTests[] = $row;
    }
}

// Get assignment marks
$assignmentsQuery = "SELECT sa.*, s.SUBJECT_NAME
                    FROM student_assignments sa
                    JOIN subjects s ON sa.SUBJECT_CODE = s.SUBJECT_CODE
                    WHERE sa.BOARD_ROLL_NO = ?
                    ORDER BY s.SUBJECT_NAME, sa.ASSIGNMENT_SEQUENCE";
$assignmentsResult = executeQuery($conn, $assignmentsQuery, [$rollNo]);
$assignments = [];
if ($assignmentsResult && $assignmentsResult->num_rows > 0) {
    while ($row = $assignmentsResult->fetch_assoc()) {
        $assignments[] = $row;
    }
}

// Get attendance
$attendanceQuery = "SELECT sa.*, s.SUBJECT_NAME
                   FROM student_attendance sa
                   JOIN subjects s ON sa.SUBJECT_CODE = s.SUBJECT_CODE
                   WHERE sa.BOARD_ROLL_NO = ?
                   ORDER BY s.SUBJECT_NAME";
$attendanceResult = executeQuery($conn, $attendanceQuery, [$rollNo]);
$attendance = [];
if ($attendanceResult && $attendanceResult->num_rows > 0) {
    while ($row = $attendanceResult->fetch_assoc()) {
        $attendance[] = $row;
    }
}

// Calculate statistics
$totalIA = 0;
$subjectCount = count($assessments);
foreach ($assessments as $assess) {
    $totalIA += floatval($assess['TOTAL_MARKS'] ?? 0);
}
$avgIA = $subjectCount > 0 ? $totalIA / $subjectCount : 0;
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-user-circle"></i> Student Profile</h1>
            <p class="text-muted mt-2">View student details and IA marks</p>
        </div>
        <a href="<?php echo BASE_URL; ?>students/list.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to List
        </a>
    </div>

    <!-- Student Information Card -->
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
                            <p class="h5 fw-bold"><?php echo htmlspecialchars($student['BOARD_ROLL_NO']); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Full Name</label>
                            <p class="h5 fw-bold"><?php echo htmlspecialchars($student['STUDENT_NAME']); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Course</label>
                            <p class="h6"><?php echo htmlspecialchars($student['COURSE_NAME'] ?? 'N/A'); ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="text-muted small">Semester</label>
                            <p class="h6">Semester <?php echo $student['SEMESTER_NO']; ?></p>
                        </div>
                    </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="col-lg-4">
            <div class="row">
                <div class="col-6 col-md-12">
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <h6 class="card-title text-muted">Subjects with IA</h6>
                            <h3><?php echo $subjectCount; ?></h3>
                        </div>
                    </div>
                </div>
                <div class="col-6 col-md-12">
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <h6 class="card-title text-muted">Average IA Marks</h6>
                            <h3><?php echo number_format($avgIA, 2); ?></h3>
                            <small class="text-muted">out of 40</small>
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-12">
                    <div class="card mb-3">
                        <div class="card-body text-center">
                            <h6 class="card-title text-muted">Total IA Marks</h6>
                            <h3><?php echo number_format($totalIA, 2); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Internal Assessment Summary -->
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
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($assess['SUBJECT_NAME']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($assess['SUBJECT_CODE']); ?></small>
                                    </td>
                                    <td class="text-center"><?php echo formatMarks($assess['CLASS_TEST_MARKS'] ?? 0); ?></td>
                                    <td class="text-center"><?php echo formatMarks($assess['HOUSE_TEST_MARKS'] ?? 0); ?></td>
                                    <td class="text-center"><?php echo formatMarks($assess['ATTENDANCE_MARKS'] ?? 0); ?></td>
                                    <td class="text-center"><?php echo formatMarks($assess['ASSIGNMENT_MARKS'] ?? 0); ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-primary"><?php echo formatMarks($assess['TOTAL_MARKS'] ?? 0); ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php
                                        $grade = getGradeForIA($assess['TOTAL_MARKS'] ?? 0);
                                        $gradeClass = ($grade == 'A+' || $grade == 'A') ? 'success' : (($grade == 'F') ? 'danger' : 'warning');
                                        ?>
                                        <span class="badge bg-<?php echo $gradeClass; ?>"><?php echo $grade; ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info m-3">
                    <i class="fas fa-info-circle"></i> No IA marks recorded for this student yet.
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Detailed Marks Breakdown -->
    <div class="row">
        <!-- Class Tests -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <i class="fas fa-pencil"></i> Class Test Marks
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($classTests)): ?>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th class="text-center">Test</th>
                                        <th class="text-center">Marks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($classTests as $ct): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($ct['SUBJECT_NAME']); ?></td>
                                            <td class="text-center">Test <?php echo $ct['TEST_SEQUENCE']; ?></td>
                                            <td class="text-center"><?php echo formatMarks($ct['MARKS_OBTAINED'] ?? 0); ?> / 30</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info m-3 mb-0">
                            <small>No class test marks recorded</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- House Tests -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <i class="fas fa-file-alt"></i> House Test Marks
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($houseTests)): ?>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th class="text-center">Marks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($houseTests as $ht): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($ht['SUBJECT_NAME']); ?></td>
                                            <td class="text-center"><?php echo formatMarks($ht['MARKS_OBTAINED'] ?? 0); ?> / 60</td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info m-3 mb-0">
                            <small>No house test marks recorded</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Assignments -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <i class="fas fa-tasks"></i> Assignment Marks
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($assignments)): ?>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th class="text-center">Assignment</th>
                                        <th class="text-center">Marks</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($assignments as $assign): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($assign['SUBJECT_NAME']); ?></td>
                                            <td class="text-center">Assignment <?php echo $assign['ASSIGNMENT_SEQUENCE']; ?></td>
                                            <td class="text-center">
                                                <?php echo formatMarks($assign['MARKS_OBTAINED'] ?? 0); ?> /
                                                <?php echo formatMarks($assign['MAX_MARKS'] ?? 0); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info m-3 mb-0">
                            <small>No assignment marks recorded</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Attendance -->
        <div class="col-lg-6 mb-4">
            <div class="card h-100">
                <div class="card-header">
                    <i class="fas fa-calendar-check"></i> Attendance
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($attendance)): ?>
                        <div class="table-responsive">
                            <table class="table table-sm mb-0">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th class="text-center">Attended</th>
                                        <th class="text-center">Total</th>
                                        <th class="text-center">%</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attendance as $att): ?>
                                        <?php
                                        $attended = floatval($att['LECTURES_ATTENDED'] ?? 0);
                                        $total = floatval($att['TOTAL_LECTURES_SCHEDULED'] ?? 40);
                                        $percentage = $total > 0 ? ($attended / $total) * 100 : 0;
                                        ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($att['SUBJECT_NAME']); ?></td>
                                            <td class="text-center"><?php echo $attended; ?></td>
                                            <td class="text-center"><?php echo $total; ?></td>
                                            <td class="text-center">
                                                <span class="badge bg-<?php echo $percentage >= 75 ? 'success' : 'danger'; ?>">
                                                    <?php echo number_format($percentage, 1); ?>%
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info m-3 mb-0">
                            <small>No attendance records</small>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

