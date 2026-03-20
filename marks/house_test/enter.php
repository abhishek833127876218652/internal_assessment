<?php
/**
 * House Tests - Enter Marks
 * Faculty interface for entering house test marks
 */

require_once '../../includes/auth_check.php';

requireFaculty();

$pageTitle = 'Enter House Test Marks';

// Flash messages
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);

$facultyCode = getFacultyCodeByUserId($conn, $_SESSION['user_id']);

// Get faculty's subjects
$subjectsQuery = "SELECT DISTINCT s.SUBJECT_CODE, s.SUBJECT_NAME, c.COURSE_NAME, s.SEMESTER_NO
                 FROM faculty_subjects fs
                 JOIN subjects s ON fs.SUBJECT_CODE = s.SUBJECT_CODE
                 JOIN course c ON fs.COURSE_CODE = c.COURSE_CODE
                 WHERE fs.FACULTY_CODE = ?
                 ORDER BY c.COURSE_NAME, s.SEMESTER_NO, s.SUBJECT_NAME";
$subjectsResult = executeQuery($conn, $subjectsQuery, [$facultyCode]);
$subjects = [];
if ($subjectsResult && $subjectsResult->num_rows > 0) {
    while ($row = $subjectsResult->fetch_assoc()) {
        $subjects[] = $row;
    }
}

$students = [];
$selectedSubject = $_POST['subject_code'] ?? $_GET['subject_code'] ?? '';

if (!empty($selectedSubject)) {
    // Verify faculty access
    $accessQuery = "SELECT * FROM faculty_subjects WHERE FACULTY_CODE = ? AND SUBJECT_CODE = ?";
    $accessResult = executeQuery($conn, $accessQuery, [$facultyCode, $selectedSubject]);
    
    if ($accessResult && $accessResult->num_rows > 0) {
        // Get students enrolled in this subject
        $studentsQuery = "SELECT s.BOARD_ROLL_NO, s.STUDENT_NAME, c.COURSE_NAME
                         FROM student s
                         JOIN course c ON s.COURSE_CODE = c.COURSE_CODE
                         WHERE s.COURSE_CODE = (SELECT COURSE_CODE FROM subjects WHERE SUBJECT_CODE = ?)
                         AND s.SEMESTER_NO = (SELECT SEMESTER_NO FROM subjects WHERE SUBJECT_CODE = ?)
                         ORDER BY s.BOARD_ROLL_NO";
        $studentsResult = executeQuery($conn, $studentsQuery, [$selectedSubject, $selectedSubject]);
        
        if ($studentsResult && $studentsResult->num_rows > 0) {
            while ($row = $studentsResult->fetch_assoc()) {
                // Get existing marks
                $marksQuery = "SELECT * FROM house_test WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ?";
                $marksResult = executeQuery($conn, $marksQuery, [$row['BOARD_ROLL_NO'], $selectedSubject]);
                $marks = ($marksResult && $marksResult->num_rows > 0) ? $marksResult->fetch_assoc()['MARKS_OBTAINED'] : '';
                
                $students[] = [
                    'ROLL_NO' => $row['BOARD_ROLL_NO'],
                    'STUDENT_NAME' => $row['STUDENT_NAME'],
                    'COURSE_NAME' => $row['COURSE_NAME'],
                    'MARKS' => $marks
                ];
            }
        }
    } else {
        $error = 'You do not have permission to enter marks for this subject';
    }
}

// Handle marks submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_marks'])) {
    $subjectCode = sanitizeInput($_POST['subject_code'] ?? '', 'string');
    $marksData = $_POST['marks'] ?? [];
    
    // Verify access again
    $accessQuery = "SELECT * FROM faculty_subjects WHERE FACULTY_CODE = ? AND SUBJECT_CODE = ?";
    $accessResult = executeQuery($conn, $accessQuery, [$facultyCode, $subjectCode]);
    
    if ($accessResult && $accessResult->num_rows > 0) {
        $conn->begin_transaction();
        
        try {
            // NOTE: This requires a UNIQUE key on (BOARD_ROLL_NO, SUBJECT_CODE) in the house_test table.
            $sql = "INSERT INTO house_test (BOARD_ROLL_NO, SUBJECT_CODE, MARKS_OBTAINED, TEST_NAME, MAX_MARKS, TEST_DATE, TEST_TYPE) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE 
                    MARKS_OBTAINED = VALUES(MARKS_OBTAINED)";
            $stmt = $conn->prepare($sql);

            $processedCount = 0;
            $maxMarks = 60;
            $testDate = date('Y-m-d');
            $testType = 'House Test';
            
            foreach ($marksData as $rollNo => $marks) {
                $marks = ($marks !== '' && $marks !== null) ? floatval($marks) : null;

                if ($marks === null) {
                    continue; // Skip empty inputs
                }
                
                // Validate marks range
                if ($marks < 0 || $marks > 60) {
                    throw new Exception("Invalid marks for Roll No $rollNo: must be between 0 and 60");
                }
                
                $testName = "House Test";
                $stmt->bind_param('ssdsiss', $rollNo, $subjectCode, $marks, $testName, $maxMarks, $testDate, $testType);
                $stmt->execute();
                $processedCount++;
            }
            $stmt->close();
            
            $conn->commit();
            $_SESSION['success'] = "Marks saved successfully! ($processedCount records processed)";
            
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error'] = 'Error saving marks: ' . $e->getMessage();
        }
        header("Location: " . $_SERVER['PHP_SELF'] . "?subject_code=" . urlencode($subjectCode));
        exit();
    } else {
        $error = 'Unauthorized access attempt';
    }
}
?>

<?php include '../../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="mb-4">
        <h1 class="h3 mb-0"><i class="fas fa-tests"></i> House Test Marks Entry</h1>
        <p class="text-muted mt-2">Enter house test marks (out of 60 marks)</p>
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

    <!-- Subject Selection -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-book"></i> Select Subject
        </div>
        <div class="card-body">
            <form method="POST" class="row">
                <div class="col-md-8">
                    <select class="form-select form-select-lg" name="subject_code" onchange="this.form.submit()" required>
                        <option value="">-- Select a subject --</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo htmlspecialchars($subject['SUBJECT_CODE']); ?>"
                                    <?php echo ($selectedSubject === $subject['SUBJECT_CODE']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subject['SUBJECT_NAME']); ?> 
                                (<?php echo htmlspecialchars($subject['COURSE_NAME']); ?>, Sem <?php echo $subject['SEMESTER_NO']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <!-- Marks Entry -->
    <?php if (!empty($selectedSubject) && !empty($students)): ?>
        <div class="card">
            <div class="card-header">
                <i class="fas fa-edit"></i> Enter House Test Marks
                <span class="badge bg-primary float-end"><?php echo count($students); ?> Students</span>
            </div>
            <form method="POST" class="card-body">
                <input type="hidden" name="subject_code" value="<?php echo htmlspecialchars($selectedSubject); ?>">
                <input type="hidden" name="save_marks" value="1">

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th style="width: 120px;">Roll No</th>
                                <th>Student Name</th>
                                <th style="width: 140px;">Course</th>
                                <th style="width: 160px;">House Test (0-60)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($student['ROLL_NO']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($student['STUDENT_NAME']); ?></td>
                                    <td><?php echo htmlspecialchars($student['COURSE_NAME']); ?></td>
                                    <td>
                                        <input type="number" 
                                               name="marks[<?php echo htmlspecialchars($student['ROLL_NO']); ?>]"
                                               class="form-control form-control-sm" 
                                               min="0" max="60" step="0.5"
                                               value="<?php echo ($student['MARKS'] !== '') ? htmlspecialchars($student['MARKS']) : ''; ?>"
                                               placeholder="0-60">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-save"></i> Save House Test Marks
                    </button>
                    <p class="text-muted mt-2">
                        <i class="fas fa-info-circle"></i> House Test contributes 16 marks to the final IA (marks/60 × 16)
                    </p>
                </div>
            </form>
        </div>
    <?php elseif (!empty($selectedSubject) && empty($students)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> No students found for this subject
        </div>
    <?php endif; ?>
</div>

<?php include '../../includes/footer.php'; ?>
