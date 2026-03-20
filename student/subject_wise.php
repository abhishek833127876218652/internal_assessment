<?php
/**
 * Subject-wise Report
 * Shows IA data summarized by subject with detailed analysis
 */

require_once '../includes/auth_check.php';

requireAdmin();

header('Location: ' . BASE_URL . 'reports/subject_wise.php' . (!empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : ''));
exit;

$pageTitle = 'Subject-wise Report';

// Get all subjects with statistics
$subjectsQuery = "SELECT 
                    s.SUBJECT_CODE,
                    s.SUBJECT_NAME,
                    c.COURSE_NAME,
                    se.SEMESTER_NO,
                    COUNT(DISTINCT st.BOARD_ROLL_NO) as total_students,
                    AVG(sia.TOTAL_IA_MARKS) as avg_ia_marks,
                    AVG(sia.CLASS_TEST_IA) as avg_class_test,
                    AVG(sia.HOUSE_TEST_IA) as avg_house_test,
                    AVG(sia.ATTENDANCE_IA) as avg_attendance,
                    AVG(sia.ASSIGNMENT_IA) as avg_assignment,
                    MIN(sia.TOTAL_IA_MARKS) as min_ia_marks,
                    MAX(sia.TOTAL_IA_MARKS) as max_ia_marks
                 FROM subjects s
                 JOIN course c ON s.COURSE_CODE = c.COURSE_CODE
                 LEFT JOIN student st ON s.COURSE_CODE = st.COURSE_CODE AND s.SEMESTER_NO = st.SEMESTER_NO
                 LEFT JOIN student_internal_assessment sia ON st.BOARD_ROLL_NO = sia.STUDENT_ROLL_NO AND s.SUBJECT_CODE = sia.SUBJECT_CODE
                 GROUP BY s.SUBJECT_CODE, s.SUBJECT_NAME, c.COURSE_NAME, s.SEMESTER_NO
                 ORDER BY c.COURSE_NAME, s.SEMESTER_NO, s.SUBJECT_NAME";

$subjectsResult = $conn->query($subjectsQuery);
$subjects = [];
if ($subjectsResult && $subjectsResult->num_rows > 0) {
    while ($row = $subjectsResult->fetch_assoc()) {
        $subjects[] = $row;
    }
}

$selectedSubject = $_GET['subject_code'] ?? '';
$subjectDetails = null;
$subjectStudents = [];

if (!empty($selectedSubject)) {
    // Get detailed data for selected subject
    foreach ($subjects as $sub) {
        if ($sub['SUBJECT_CODE'] === $selectedSubject) {
            $subjectDetails = $sub;
            break;
        }
    }
    
    if ($subjectDetails) {
        // Get all students in this subject with their marks
        $studentsQuery = "SELECT 
                            st.BOARD_ROLL_NO,
                            st.STUDENT_NAME,
                            sia.TOTAL_IA_MARKS,
                            sia.CLASS_TEST_IA,
                            sia.HOUSE_TEST_IA,
                            sia.ATTENDANCE_IA,
                            sia.ASSIGNMENT_IA,
                            sia.GRADE
                         FROM student st
                         LEFT JOIN student_internal_assessment sia ON st.BOARD_ROLL_NO = sia.STUDENT_ROLL_NO AND sia.SUBJECT_CODE = ?
                         WHERE st.COURSE_CODE = ? AND st.SEMESTER_NO = ?
                         ORDER BY sia.TOTAL_IA_MARKS DESC";
        
        $studentsResult = executeQuery($conn, $studentsQuery, [$selectedSubject, $subjectDetails['COURSE_NAME'], $subjectDetails['SEMESTER_NO']]);
        
        if ($studentsResult && $studentsResult->num_rows > 0) {
            while ($row = $studentsResult->fetch_assoc()) {
                $subjectStudents[] = $row;
            }
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-book"></i> Subject-wise Report</h1>
            <p class="text-muted mt-2">Detailed analysis of IA marks by subject</p>
        </div>
        <div>
            <button class="btn btn-success" onclick="exportTableToCSV('subjectReport', 'Subject_Report.csv')">
                <i class="fas fa-file-csv"></i> Export CSV
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <!-- Subject Summary Table -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-table"></i> Subject Summary
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-sm mb-0" id="subjectReport">
                    <thead>
                        <tr>
                            <th style="width: 140px;">Subject Code</th>
                            <th>Subject Name</th>
                            <th style="width: 100px;" class="text-center">Sem</th>
                            <th style="width: 100px;" class="text-center">Count</th>
                            <th style="width: 90px;" class="text-center">Avg</th>
                            <th style="width: 90px;" class="text-center">Min</th>
                            <th style="width: 90px;" class="text-center">Max</th>
                            <th style="width: 80px;" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subjects as $subject): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($subject['SUBJECT_CODE']); ?></strong></td>
                                <td><?php echo htmlspecialchars($subject['SUBJECT_NAME']); ?></td>
                                <td class="text-center"><?php echo $subject['SEMESTER_NO']; ?></td>
                                <td class="text-center"><?php echo $subject['total_students']; ?></td>
                                <td class="text-center">
                                    <?php echo !is_null($subject['avg_ia_marks']) ? number_format($subject['avg_ia_marks'], 2) : '-'; ?>
                                </td>
                                <td class="text-center">
                                    <?php echo !is_null($subject['min_ia_marks']) ? number_format($subject['min_ia_marks'], 2) : '-'; ?>
                                </td>
                                <td class="text-center">
                                    <?php echo !is_null($subject['max_ia_marks']) ? number_format($subject['max_ia_marks'], 2) : '-'; ?>
                                </td>
                                <td class="text-center">
                                    <a href="?subject_code=<?php echo htmlspecialchars($subject['SUBJECT_CODE']); ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-expand"></i> Details
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if ($subjectDetails && !empty($subjectStudents)): ?>
        <!-- Subject Detail -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-chart-line"></i> 
                <?php echo htmlspecialchars($subjectDetails['SUBJECT_NAME']); ?> 
                (<?php echo htmlspecialchars($subjectDetails['SUBJECT_CODE']); ?>) - Semester <?php echo $subjectDetails['SEMESTER_NO']; ?>
            </div>
            <div class="card-body">
                <div class="row mb-3">
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h6 class="text-muted">Average IA</h6>
                            <h3><?php echo number_format($subjectDetails['avg_ia_marks'], 2); ?>/40</h3>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h6 class="text-muted">Avg Class Test</h6>
                            <h3><?php echo number_format($subjectDetails['avg_class_test'], 2); ?>/4</h3>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h6 class="text-muted">Avg House Test</h6>
                            <h3><?php echo number_format($subjectDetails['avg_house_test'], 2); ?>/16</h3>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stat-card">
                            <h6 class="text-muted">Avg Attendance</h6>
                            <h3><?php echo number_format($subjectDetails['avg_attendance'], 2); ?>/8</h3>
                        </div>
                    </div>
                </div>

                <!-- Students Table -->
                <h6 class="mt-4 mb-3">Student Performance</h6>
                <div class="table-responsive">
                    <table class="table table-hover table-sm">
                        <thead>
                            <tr>
                                <th style="width: 120px;">Roll No</th>
                                <th>Student Name</th>
                                <th style="width: 80px;" class="text-center">Class Test</th>
                                <th style="width: 80px;" class="text-center">House Test</th>
                                <th style="width: 80px;" class="text-center">Attendance</th>
                                <th style="width: 80px;" class="text-center">Assignment</th>
                                <th style="width: 80px;" class="text-center">Total</th>
                                <th style="width: 50px;" class="text-center">Grade</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjectStudents as $student): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($student['BOARD_ROLL_NO']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($student['STUDENT_NAME']); ?></td>
                                    <td class="text-center"><?php echo !is_null($student['CLASS_TEST_IA']) ? number_format($student['CLASS_TEST_IA'], 2) : '-'; ?></td>
                                    <td class="text-center"><?php echo !is_null($student['HOUSE_TEST_IA']) ? number_format($student['HOUSE_TEST_IA'], 2) : '-'; ?></td>
                                    <td class="text-center"><?php echo !is_null($student['ATTENDANCE_IA']) ? number_format($student['ATTENDANCE_IA'], 2) : '-'; ?></td>
                                    <td class="text-center"><?php echo !is_null($student['ASSIGNMENT_IA']) ? number_format($student['ASSIGNMENT_IA'], 2) : '-'; ?></td>
                                    <td class="text-center">
                                        <strong><?php echo !is_null($student['TOTAL_IA_MARKS']) ? number_format($student['TOTAL_IA_MARKS'], 2) : '-'; ?></strong>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($student['GRADE']): ?>
                                            <span class="badge badge-info"><?php echo htmlspecialchars($student['GRADE']); ?></span>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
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
