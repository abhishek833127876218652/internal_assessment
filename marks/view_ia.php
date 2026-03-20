<?php
declare(strict_types=1);
/**
 * View Internal Assessment
 * Display calculated internal marks with breakdown
 */

require_once '../includes/auth_check.php';

requireRole([ROLE_ADMIN, ROLE_FACULTY]);

$pageTitle = 'View Internal Assessment';

// Get filter parameters
$courseCode = sanitizeInput($_GET['course'] ?? '', 'int'); // Assuming COURSE_CODE is int
$semesterNo = $_GET['semester'] ?? '';
$subjectCode = $_GET['subject'] ?? '';

// Get all courses
$courses = getAllCourses($conn);

// Get subjects
$subjectsQuery = "SELECT DISTINCT SUBJECT_CODE, SUBJECT_NAME FROM subjects ORDER BY SUBJECT_NAME";
$subjectsResult = executeQuery($conn, $subjectsQuery, []);
$subjects = [];
if ($subjectsResult && $subjectsResult->num_rows > 0) {
    while ($row = $subjectsResult->fetch_assoc()) {
        $subjects[] = $row;
    }
}

// Build query to get IA data
$whereConditions = [];
$params = [];
$types = '';

if (!empty($courseCode)) {
    $whereConditions[] = "s.COURSE_CODE = ?"; // This parameter is already an int from sanitizeInput
    $params[] = $courseCode;
    $types .= 'i';
}

if (!empty($semesterNo)) {
    $whereConditions[] = "sia.SEMESTER_NO = ?";
    $params[] = $semesterNo;
    $types .= 'i';
}

if (!empty($subjectCode)) {
    $whereConditions[] = "sia.SUBJECT_CODE = ?";
    $params[] = $subjectCode;
    $types .= 's';
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$iaQuery = "SELECT sia.*, s.STUDENT_NAME, s.BOARD_ROLL_NO, sub.SUBJECT_NAME, sub.SUBJECT_CODE, c.COURSE_NAME
           FROM student_internal_assessment sia
           JOIN student s ON sia.BOARD_ROLL_NO = s.BOARD_ROLL_NO
           JOIN subjects sub ON sia.SUBJECT_CODE = sub.SUBJECT_CODE
           LEFT JOIN course c ON s.COURSE_CODE = c.COURSE_CODE
           $whereClause
           ORDER BY sub.SUBJECT_NAME, s.STUDENT_NAME
           LIMIT 500";

$iaResult = executeQuery($conn, $iaQuery, $params);
$iaRecords = [];
if ($iaResult && $iaResult->num_rows > 0) {
    while ($row = $iaResult->fetch_assoc()) {
        $iaRecords[] = $row;
    }
}

// Group by subject for better display
$groupedBySubject = [];
foreach ($iaRecords as $record) {
    $subjectCode = $record['SUBJECT_CODE'];
    if (!isset($groupedBySubject[$subjectCode])) {
        $groupedBySubject[$subjectCode] = [
            'subject_name' => $record['SUBJECT_NAME'],
            'subject_code' => $subjectCode,
            'students' => []
        ];
    }
    $groupedBySubject[$subjectCode]['students'][] = $record;
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-chart-bar"></i> View Internal Assessment</h1>
            <p class="text-muted mt-2">View calculated IA marks with detailed breakdown</p>
        </div>
        <div>
            <a href="<?php echo BASE_URL; ?>reports/export_excel.php" class="btn btn-success">
                <i class="fas fa-file-excel"></i> Export Excel
            </a>
            <a href="<?php echo BASE_URL; ?>reports/export_pdf.php" class="btn btn-danger">
                <i class="fas fa-file-pdf"></i> Export PDF
            </a>
        </div>
    </div>

    <!-- Filters Card -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-filter"></i> Filter Options
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Course</label>
                    <select class="form-select" name="course">
                        <option value="">All Courses</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course['COURSE_CODE']; ?>" 
                                    <?php echo ($courseCode == $course['COURSE_CODE']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($course['COURSE_NAME']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label class="form-label">Semester</label>
                    <select class="form-select" name="semester">
                        <option value="">All Semesters</option>
                        <?php for ($i = 1; $i <= 8; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo ($semesterNo == $i) ? 'selected' : ''; ?>>
                                Semester <?php echo $i; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="col-md-3">
                    <label class="form-label">Subject</label>
                    <select class="form-select" name="subject">
                        <option value="">All Subjects</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo htmlspecialchars($subject['SUBJECT_CODE']); ?>" 
                                    <?php echo ($subjectCode == $subject['SUBJECT_CODE']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subject['SUBJECT_NAME']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </div>
                
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-outline-secondary w-100">
                        <i class="fas fa-times"></i> Clear
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- IA Marks Display -->
    <?php if (!empty($groupedBySubject)): ?>
        <?php foreach ($groupedBySubject as $subjectData): ?>
            <div class="card mb-4">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-book"></i> <?php echo htmlspecialchars($subjectData['subject_name']); ?>
                        <small class="text-muted">(<?php echo htmlspecialchars($subjectData['subject_code']); ?>)</small>
                        <span class="badge bg-primary float-end"><?php echo count($subjectData['students']); ?> Students</span>
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Roll No</th>
                                    <th>Student Name</th>
                                    <th class="text-center">Class Test<br><small>(4 marks)</small></th>
                                    <th class="text-center">House Test<br><small>(16 marks)</small></th>
                                    <th class="text-center">Attendance<br><small>(8 marks)</small></th>
                                    <th class="text-center">Assignment<br><small>(8 marks)</small></th>
                                    <th class="text-center">Total IA<br><small>(40 marks)</small></th>
                                    <th class="text-center">Grade</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subjectData['students'] as $student): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($student['BOARD_ROLL_NO']); ?></strong></td>
                                        <td><?php echo htmlspecialchars($student['STUDENT_NAME']); ?></td>
                                        <td class="text-center"><?php echo formatMarks($student['CLASS_TEST_MARKS'] ?? 0); ?></td>
                                    <td class="text-center"><?php echo formatMarks($student['HOUSE_TEST_MARKS'] ?? 0); ?></td> 
                                    <td class="text-center"><?php echo formatMarks($student['ATTENDANCE_MARKS'] ?? 0); ?></td> 
                                    <td class="text-center"><?php echo formatMarks($student['ASSIGNMENT_MARKS'] ?? 0); ?></td> 
                                        <td class="text-center">
                                            <span class="badge bg-primary" style="font-size: 0.9rem;">
                                                <?php echo formatMarks($student['TOTAL_MARKS'] ?? 0); ?>
                                            </span>
                                        </td>
                                        <td class="text-center">
                                            <?php 
                                            $grade = getGradeForIA($student['TOTAL_MARKS'] ?? 0);
                                            $gradeClass = ($grade == 'A+' || $grade == 'A') ? 'success' : (($grade == 'F') ? 'danger' : 'warning');
                                            ?>
                                            <span class="badge bg-<?php echo $gradeClass; ?>"><?php echo $grade; ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="table-info">
                                    <td colspan="2"><strong>Average</strong></td>
                                    <td class="text-center">
                                        <strong><?php 
                                        $avgCT = array_sum(array_column($subjectData['students'], 'CLASS_TEST_MARKS')) / count($subjectData['students']);
                                        echo formatMarks($avgCT);
                                        ?></strong>
                                    </td>
                                    <td class="text-center">
                                        <strong><?php 
                                        $avgHT = array_sum(array_column($subjectData['students'], 'HOUSE_TEST_MARKS')) / count($subjectData['students']);
                                        echo formatMarks($avgHT);
                                        ?></strong>
                                    </td>
                                    <td class="text-center">
                                        <strong><?php 
                                        $avgAtt = array_sum(array_column($subjectData['students'], 'ATTENDANCE_MARKS')) / count($subjectData['students']);
                                        echo formatMarks($avgAtt);
                                        ?></strong>
                                    </td>
                                    <td class="text-center">
                                        <strong><?php 
                                        $avgAssign = array_sum(array_column($subjectData['students'], 'ASSIGNMENT_MARKS')) / count($subjectData['students']);
                                        echo formatMarks($avgAssign);
                                        ?></strong>
                                    </td>
                                    <td class="text-center">
                                        <strong><?php 
                                        $avgTotal = array_sum(array_column($subjectData['students'], 'TOTAL_MARKS')) / count($subjectData['students']);
                                        echo formatMarks($avgTotal);
                                        ?></strong>
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> No IA marks found matching the criteria.
        </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
