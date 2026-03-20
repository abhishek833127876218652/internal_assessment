<?php
/**
 * Calculate Internal Assessment
 * Manual calculation option for IA marks
 */

require_once '../includes/auth_check.php';

requireRole([ROLE_ADMIN, ROLE_FACULTY]);

$pageTitle = 'Calculate IA';

$facultyCode = null;
if (checkRole(ROLE_FACULTY)) {
    $facultyCode = getFacultyCodeByUserId($conn, $_SESSION['user_id']);
}

$selectedSubject = $_GET['subject'] ?? $_POST['subject_code'] ?? '';
$selectedCourse = $_GET['course'] ?? $_POST['course_code'] ?? '';
$selectedSemester = $_GET['semester'] ?? $_POST['semester_no'] ?? '';

$success = '';
$error = '';
$calculationResults = [];

// Get subjects based on role
if (checkRole(ROLE_FACULTY) && $facultyCode) {
    $subjects = getFacultySubjects($conn, $facultyCode);
} else {
    // Admin can see all subjects
    $subjectsQuery = "SELECT s.*, c.COURSE_NAME 
                     FROM subjects s
                     LEFT JOIN course c ON s.COURSE_CODE = c.COURSE_CODE
                     ORDER BY c.COURSE_NAME, s.SUBJECT_NAME";
    $subjectsResult = executeQuery($conn, $subjectsQuery, []);
    $subjects = [];
    if ($subjectsResult && $subjectsResult->num_rows > 0) {
        while ($row = $subjectsResult->fetch_assoc()) {
            $subjects[] = $row;
        }
    }
}

// Get courses
$courses = getAllCourses($conn);

// Handle Calculation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['calculate']) && !empty($selectedSubject)) {
    
    // Verify access for faculty
    if (checkRole(ROLE_FACULTY)) {
        if (!checkFacultyAccess($conn, $facultyCode, $selectedSubject)) {
            $error = 'You do not have permission for this subject.';
        }
    }
    
    if (empty($error)) {
        // Get subject details
        $subjectQuery = "SELECT * FROM subjects WHERE SUBJECT_CODE = ?";
        $subjectResult = executeQuery($conn, $subjectQuery, [$selectedSubject]);
        
        if ($subjectResult && $subjectResult->num_rows > 0) {
            $subjectData = $subjectResult->fetch_assoc();
            $semesterNo = $subjectData['SEMESTER_NO'];
            $courseCode = $subjectData['COURSE_CODE'];
            
            // Get students
            $students = getCourseStudents($conn, $courseCode, $semesterNo);
            
            $count = 0;
            $conn->begin_transaction();
            
            try {
                foreach ($students as $student) {
                    $rollNo = $student['BOARD_ROLL_NO'];
                    
                    // 1. Class Test Marks (Best of two tests)
                    $ctQuery = "SELECT MARKS_OBTAINED FROM student_class_test 
                               WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ? 
                               ORDER BY MARKS_OBTAINED DESC LIMIT 2";
                    $ctResult = executeQuery($conn, $ctQuery, [$rollNo, $selectedSubject]);
                    
                    $test1 = 0;
                    $test2 = 0;
                    if ($ctResult && $ctResult->num_rows > 0) {
                        $marks = [];
                        while ($row = $ctResult->fetch_assoc()) {
                            $marks[] = floatval($row['MARKS_OBTAINED']);
                        }
                        $test1 = $marks[0] ?? 0;
                        $test2 = $marks[1] ?? 0;
                    }
                    $ctIA = calculateClassTestIA($test1, $test2);
                    
                    // 2. House Test Marks
                    $htQuery = "SELECT MARKS_OBTAINED FROM house_test 
                               WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ?";
                    $htResult = executeQuery($conn, $htQuery, [$rollNo, $selectedSubject]);
                    $htMarks = 0;
                    if ($htResult && $htResult->num_rows > 0) {
                        $htRow = $htResult->fetch_assoc();
                        $htMarks = floatval($htRow['MARKS_OBTAINED']);
                    }
                    $htIA = calculateHouseTestIA($htMarks);
                    
                    // 3. Attendance Marks
                    $attQuery = "SELECT LECTURES_ATTENDED, TOTAL_LECTURES_SCHEDULED FROM student_attendance 
                                WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ?";
                    $attResult = executeQuery($conn, $attQuery, [$rollNo, $selectedSubject]);
                    $attended = 0;
                    $totalLectures = 40; // Default
                    if ($attResult && $attResult->num_rows > 0) {
                        $attRow = $attResult->fetch_assoc();
                        $attended = floatval($attRow['LECTURES_ATTENDED']);
                        $totalLectures = floatval($attRow['TOTAL_LECTURES_SCHEDULED']) ?: 40;
                    }
                    $attIA = calculateAttendanceIA($attended, $totalLectures);
                    
                    // 4. Assignment Marks
                    $assignQuery = "SELECT MARKS_OBTAINED, MAX_MARKS FROM student_assignments 
                                   WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ? 
                                   ORDER BY ASSIGNMENT_SEQUENCE ASC LIMIT 2";
                    $assignResult = executeQuery($conn, $assignQuery, [$rollNo, $selectedSubject]);
                    
                    $assign1 = 0;
                    $assign2 = 0;
                    $assignMax1 = 10;
                    $assignMax2 = 10;
                    
                    if ($assignResult && $assignResult->num_rows > 0) {
                        $assignMarks = [];
                        while ($row = $assignResult->fetch_assoc()) {
                            $assignMarks[] = $row;
                        }
                        
                        if (isset($assignMarks[0])) {
                            $assign1 = floatval($assignMarks[0]['MARKS_OBTAINED']);
                            $assignMax1 = floatval($assignMarks[0]['MAX_MARKS']) ?: 10;
                        }
                        if (isset($assignMarks[1])) {
                            $assign2 = floatval($assignMarks[1]['MARKS_OBTAINED']);
                            $assignMax2 = floatval($assignMarks[1]['MAX_MARKS']) ?: 10;
                        }
                    }
                    $assignIA = calculateAssignmentIA($assign1, $assignMax1, $assign2, $assignMax2);
                    
                    // Calculate Total
                    $totalIA = calculateTotalIA($ctIA, $htIA, $attIA, $assignIA);
                    
                    // Prepare data for save
                    $saveData = [
                        'board_roll_no' => $rollNo,
                        'subject_code' => $selectedSubject,
                        'semester_no' => $semesterNo,
                        'class_test_marks' => $ctIA,
                        'house_test_marks' => $htIA,
                        'attendance_marks' => $attIA,
                        'assignment_marks' => $assignIA,
                        'internal_type' => 'THEORY',
                        'test_scheme' => 'BEST_OF_CLASS_TESTS'
                    ];
                    
                    if (saveAssessment($conn, $saveData)) {
                        $count++;
                    } else {
                        throw new Exception("Failed to save assessment for " . $rollNo);
                    }
                    
                    $calculationResults[] = [
                        'student_name' => $student['STUDENT_NAME'],
                        'roll_no' => $rollNo,
                        'ct_ia' => $ctIA,
                        'ht_ia' => $htIA,
                        'att_ia' => $attIA,
                        'assign_ia' => $assignIA,
                        'total_ia' => $totalIA
                    ];
                }
                
                $conn->commit();
                $success = "Successfully calculated and saved IA for " . count($calculationResults) . " students.";
                
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Error during calculation: " . $e->getMessage();
            }
        } else {
            $error = "Subject not found.";
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-calculator"></i> Calculate Internal Assessment</h1>
            <p class="text-muted mt-2">Calculate and save IA marks based on entered components</p>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Calculation Info -->
    <div class="alert alert-info mb-4">
        <h6><i class="fas fa-info-circle"></i> IA Calculation Formula:</h6>
        <ul class="mb-0">
            <li><strong>Class Test:</strong> Best of two tests: (marks/30) × 4 = <strong>4 marks max</strong></li>
            <li><strong>House Test:</strong> (marks/60) × 16 = <strong>16 marks max</strong></li>
            <li><strong>Attendance:</strong> (attended/total) × 8 = <strong>8 marks max</strong></li>
            <li><strong>Assignments:</strong> (assign1/max1) × 4 + (assign2/max2) × 4 = <strong>8 marks max</strong></li>
            <li><strong>Total IA:</strong> Sum of all components = <strong>40 marks max</strong></li>
        </ul>
    </div>

    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-filter"></i> Select Subject to Calculate
        </div>
        <div class="card-body">
            <form method="POST" class="row g-3 align-items-end">
                <div class="col-md-8">
                    <label class="form-label">Subject</label>
                    <select class="form-select" name="subject_code" required>
                        <option value="">-- Choose Subject --</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo htmlspecialchars($subject['SUBJECT_CODE']); ?>" 
                                    <?php echo ($selectedSubject === $subject['SUBJECT_CODE']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subject['SUBJECT_NAME']); ?> 
                                (<?php echo $subject['COURSE_NAME'] ?? 'N/A'; ?> - Sem <?php echo $subject['SEMESTER_NO']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" name="calculate" value="1" class="btn btn-primary w-100">
                        <i class="fas fa-calculator"></i> Calculate & Save IA
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!empty($calculationResults)): ?>
        <div class="card">
            <div class="card-header">
                <i class="fas fa-list"></i> Calculation Results
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th class="text-center">Class Test (4)</th>
                                <th class="text-center">House Test (16)</th>
                                <th class="text-center">Attendance (8)</th>
                                <th class="text-center">Assignment (8)</th>
                                <th class="text-center">Total IA (40)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($calculationResults as $res): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($res['student_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo htmlspecialchars($res['roll_no']); ?></small>
                                    </td>
                                    <td class="text-center"><?php echo number_format($res['ct_ia'], 2); ?></td>
                                    <td class="text-center"><?php echo number_format($res['ht_ia'], 2); ?></td>
                                    <td class="text-center"><?php echo number_format($res['att_ia'], 2); ?></td>
                                    <td class="text-center"><?php echo number_format($res['assign_ia'], 2); ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-primary" style="font-size: 0.9rem;">
                                            <?php echo number_format($res['total_ia'], 2); ?>
                                        </span>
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
