<?php
/**
 * Student-wise Report
 * Shows individual student performance across all subjects
 */

require_once '../includes/auth_check.php';

requireAdmin();

header('Location: ' . BASE_URL . 'reports/student_wise.php' . (!empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : ''));
exit;

$pageTitle = 'Student-wise Report';

// Get student selection from query
$selectedStudent = $_GET['student_roll'] ?? '';
$students = [];
$studentDetails = null;
$studentSubjects = [];

// Get all students
$allStudentsQuery = "SELECT s.BOARD_ROLL_NO, s.STUDENT_NAME, c.COURSE_NAME, s.SEMESTER_NO,
                           AVG(sia.TOTAL_IA_MARKS) as avg_ia_marks
                    FROM student s
                    JOIN course c ON s.COURSE_CODE = c.COURSE_CODE
                    LEFT JOIN student_internal_assessment sia ON s.BOARD_ROLL_NO = sia.STUDENT_ROLL_NO
                    GROUP BY s.BOARD_ROLL_NO, s.STUDENT_NAME, c.COURSE_NAME, s.SEMESTER_NO
                    ORDER BY c.COURSE_NAME, s.SEMESTER_NO, s.STUDENT_NAME";

$students = fetchAll($conn, $allStudentsQuery);
if (!empty($selectedStudent)) {
    foreach ($students as $student) {
        if ($student['BOARD_ROLL_NO'] === $selectedStudent) {
            $studentDetails = $student;
            break;
        }
    }
}

// Get subject-wise details for selected student
if ($studentDetails) {
    $subjectsQuery = "SELECT 
                        s.SUBJECT_CODE,
                        s.SUBJECT_NAME,
                        sia.CLASS_TEST_IA,
                        sia.HOUSE_TEST_IA,
                        sia.ATTENDANCE_IA,
                        sia.ASSIGNMENT_IA,
                        sia.TOTAL_IA_MARKS,
                        sia.GRADE
                     FROM subjects s
                     LEFT JOIN student_internal_assessment sia ON sia.SUBJECT_CODE = s.SUBJECT_CODE AND sia.STUDENT_ROLL_NO = ?
                     WHERE s.COURSE_CODE = (SELECT COURSE_CODE FROM student WHERE BOARD_ROLL_NO = ?)
                     AND s.SEMESTER_NO = (SELECT SEMESTER_NO FROM student WHERE BOARD_ROLL_NO = ?)
                     ORDER BY s.SUBJECT_NAME";
    
    $studentSubjects = fetchAll($conn, $subjectsQuery, [$selectedStudent, $selectedStudent, $selectedStudent]);
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-user-graduate"></i> Student-wise Report</h1>
            <p class="text-muted mt-2">Individual student performance across all subjects</p>
        </div>
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back
        </a>
    </div>

    <!-- Student Selection -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-search"></i> Select Student
        </div>
        <div class="card-body">
            <form method="GET" class="row">
                <div class="col-md-6">
                    <select class="form-select form-select-lg" name="student_roll" onchange="this.form.submit()" required title="Select a student to view their report">
                        <option value="">-- Select a student --</option>
                        <?php foreach ($students as $student): ?>
                            <option value="<?php echo eAttr($student['BOARD_ROLL_NO']); ?>"
                                <?php echo ($selectedStudent === $student['BOARD_ROLL_NO']) ? 'selected' : ''; ?>>
                                <?php echo e($student['STUDENT_NAME']); ?> 
                                (<?php echo e($student['BOARD_ROLL_NO']); ?>) - 
                                <?php echo e($student['COURSE_NAME']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <?php if ($studentDetails): ?>
        <!-- Student Profile -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-address-card"></i> Student Profile
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>Roll No:</strong> <?php echo e($studentDetails['BOARD_ROLL_NO']); ?></p>
                        <p><strong>Name:</strong> <?php echo e($studentDetails['STUDENT_NAME']); ?></p>
                        <p><strong>Course:</strong> <?php echo e($studentDetails['COURSE_NAME']); ?></p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Semester:</strong> <?php echo $studentDetails['SEMESTER_NO']; ?></p>
                        <p><strong>Avg IA Marks:</strong> <span class="badge badge-info"><?php echo number_format($studentDetails['avg_ia_marks'], 2); ?>/40</span></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Subject-wise Performance -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-chart-bar"></i> Performance by Subject
                <button class="btn btn-success btn-sm float-end" onclick="exportTableToCSV('studentReport', 'Student_<?php echo eAttr($studentDetails['BOARD_ROLL_NO']); ?>_Report.csv')">
                    <i class="fas fa-file-csv"></i> Export CSV
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" id="studentReport">
                        <thead>
                            <tr>
                                <th style="width: 140px;">Subject Code</th>
                                <th>Subject Name</th>
                                <th style="width: 90px;" class="text-center">Class Test</th>
                                <th style="width: 90px;" class="text-center">House Test</th>
                                <th style="width: 90px;" class="text-center">Attendance</th>
                                <th style="width: 90px;" class="text-center">Assignment</th>
                                <th style="width: 100px;" class="text-center">Total IA</th>
                                <th style="width: 60px;" class="text-center">Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $totalIASum = 0; $subjectCount = 0; ?>
                            <?php foreach ($studentSubjects as $subject): ?>
                                <tr>
                                    <td><strong><?php echo e($subject['SUBJECT_CODE']); ?></strong></td>
                                    <td><?php echo e($subject['SUBJECT_NAME']); ?></td>
                                    <td class="text-center">
                                        <?php echo !is_null($subject['CLASS_TEST_IA']) ? number_format($subject['CLASS_TEST_IA'], 2) : '-'; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php echo !is_null($subject['HOUSE_TEST_IA']) ? number_format($subject['HOUSE_TEST_IA'], 2) : '-'; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php echo !is_null($subject['ATTENDANCE_IA']) ? number_format($subject['ATTENDANCE_IA'], 2) : '-'; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php echo !is_null($subject['ASSIGNMENT_IA']) ? number_format($subject['ASSIGNMENT_IA'], 2) : '-'; ?>
                                    </td>
                                    <td class="text-center">
                                        <strong>
                                            <?php 
                                            if (!is_null($subject['TOTAL_IA_MARKS'])) {
                                                echo number_format($subject['TOTAL_IA_MARKS'], 2);
                                                $totalIASum += $subject['TOTAL_IA_MARKS'];
                                                $subjectCount++;
                                            } else {
                                                echo '-';
                                            }
                                            ?>
                                        </strong>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($subject['GRADE']): ?>
                                            <span class="badge badge-info"><?php echo e($subject['GRADE']); ?></span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($subjectCount > 0): ?>
                                <tr class="table-info">
                                    <td colspan="6" class="text-right"><strong>Average IA Marks:</strong></td>
                                    <td class="text-center"><strong><?php echo number_format($totalIASum / $subjectCount, 2); ?>/40</strong></td>
                                    <td></td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Summary Stats -->
        <div class="row mt-4">
            <?php if ($subjectCount > 0): ?>
                <div class="col-md-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title text-muted">Average IA</h6>
                            <h3><?php echo number_format($totalIASum / $subjectCount, 2); ?></h3>
                            <small>Across <?php echo $subjectCount; ?> subject(s)</small>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title text-muted">Subject Count</h6>
                            <h3><?php echo $subjectCount; ?></h3>
                            <small>Subjects completed</small>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title text-muted">Min IA</h6>
                            <h3><?php 
                                $minIA = min(array_filter(array_map(function($s) { return $s['TOTAL_IA_MARKS']; }, $studentSubjects), function($m) { return !is_null($m); }));
                                echo !is_null($minIA) ? number_format($minIA, 2) : '-'; 
                            ?></h3>
                            <small>Lowest score</small>
                        </div>
                    </div>
                </div>

                <div class="col-md-3 mb-3">
                    <div class="card">
                        <div class="card-body">
                            <h6 class="card-title text-muted">Max IA</h6>
                            <h3><?php 
                                $maxIA = max(array_filter(array_map(function($s) { return $s['TOTAL_IA_MARKS']; }, $studentSubjects), function($m) { return !is_null($m); }));
                                echo !is_null($maxIA) ? number_format($maxIA, 2) : '-'; 
                            ?></h3>
                            <small>Highest score</small>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
