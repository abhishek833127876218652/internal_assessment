<?php
/**
 * Class Tests - Enter Marks
 * Faculty interface for entering class test marks
 */

require_once '../../includes/auth_check.php';

requireFaculty();

$pageTitle = 'Enter Class Test Marks';
$userId = getCurrentUserId();
$facultyCode = getFacultyCodeByUserId($conn, $userId);

// Flash messages
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_marks') {
    $subjectCode = sanitizeInput($_POST['subject_code'] ?? '', 'string');
    $testSequence = sanitizeInput($_POST['test_sequence'] ?? '', 'int');
    $marksData = $_POST['marks'] ?? [];
    
    if (empty($subjectCode) || empty($testSequence)) {
        $_SESSION['error'] = 'Please select subject and test number';
    } else {
        // Check faculty access
        if (!checkFacultyAccess($conn, $facultyCode, $subjectCode)) {
            $_SESSION['error'] = 'You do not have access to this subject';
        } else {
            $conn->begin_transaction();
            $processedCount = 0;
            try {
                // NOTE: This requires a UNIQUE key on (BOARD_ROLL_NO, SUBJECT_CODE, TEST_SEQUENCE) in the student_class_test table.
                $sql = "INSERT INTO student_class_test (BOARD_ROLL_NO, SUBJECT_CODE, TEST_SEQUENCE, MARKS_OBTAINED, TEST_DATE, FACULTY_CODE, TEST_NAME, MAX_MARKS, IS_BEST_COUNTED)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ON DUPLICATE KEY UPDATE
                        MARKS_OBTAINED = VALUES(MARKS_OBTAINED),
                        TEST_DATE = VALUES(TEST_DATE)";
                $stmt = $conn->prepare($sql);

                foreach ($marksData as $rollNo => $marks) {
                    $marks = ($marks !== '') ? floatval($marks) : null;

                    if ($marks === null) continue; // Skip empty inputs

                    if ($marks < 0 || $marks > 30) {
                        throw new Exception("Invalid marks for Roll No $rollNo. Must be between 0 and 30.");
                    }

                    $testName = "Class Test " . $testSequence;
                    $testDate = date('Y-m-d');
                    $maxMarks = 30;
                    $isBestCounted = 1;

                    $stmt->bind_param('ssidsdsii', $rollNo, $subjectCode, $testSequence, $marks, $testDate, $facultyCode, $testName, $maxMarks, $isBestCounted);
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
        }
    }
    header('Location: ' . $_SERVER['PHP_SELF'] . '?subject=' . urlencode($subjectCode) . '&test=' . $testSequence);
    exit();
}

// Get faculty subjects
$subjects = getFacultySubjects($conn, $facultyCode);

// Get selected subject data
$selectedSubject = $_GET['subject'] ?? null;
$selectedTest = $_GET['test'] ?? 1;
$students = [];
$classTestMarks = [];

if ($selectedSubject) {
    // Check access
    if (checkFacultyAccess($conn, $facultyCode, $selectedSubject)) {
        // Get subject name
        $subjectQuery = "SELECT * FROM subjects WHERE SUBJECT_CODE = ?";
        $subjectResult = executeQuery($conn, $subjectQuery, [$selectedSubject]);
        $selectedSubjectDetails = ($subjectResult && $subjectResult->num_rows > 0) ? $subjectResult->fetch_assoc() : null;
        
        // Get students
        $studentsQuery = "SELECT DISTINCT s.* FROM student s
                         JOIN faculty_subjects fs ON s.COURSE_CODE = fs.COURSE_CODE AND s.SEMESTER_NO = fs.SEMESTER_NO
                         WHERE fs.FACULTY_CODE = ? AND fs.SUBJECT_CODE = ?
                         ORDER BY s.STUDENT_NAME";
        $studentsResult = executeQuery($conn, $studentsQuery, [$facultyCode, $selectedSubject]);
        
        if ($studentsResult && $studentsResult->num_rows > 0) {
            while ($row = $studentsResult->fetch_assoc()) {
                $students[] = $row;
                
                // Get existing marks
                $marksQuery = "SELECT * FROM student_class_test 
                              WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ? AND TEST_SEQUENCE = ?";
                $marksResult = executeQuery($conn, $marksQuery, [$row['BOARD_ROLL_NO'], $selectedSubject, $selectedTest]);
                if ($marksResult && $marksResult->num_rows > 0) {
                    $classTestMarks[$row['BOARD_ROLL_NO']] = $marksResult->fetch_assoc()['MARKS_OBTAINED'];
                }
            }
        }
    }
}
?>

<?php include '../../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-pencil"></i> Enter Class Test Marks</h1>
            <p class="text-muted mt-2">Record student marks for class tests (max 30)</p>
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

    <div class="card">
        <div class="card-header">
            <i class="fas fa-filter"></i> Filter Options
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Select Subject *</label>
                    <select class="form-select" name="subject" id="subjectSelect" required onchange="this.form.submit()">
                        <option value="">-- Choose Subject --</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo htmlspecialchars($subject['SUBJECT_CODE']); ?>" 
                                    <?php echo ($selectedSubject === $subject['SUBJECT_CODE']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subject['SUBJECT_NAME']); ?> (<?php echo $subject['COURSE_NAME']; ?> - Sem <?php echo $subject['SEMESTER_NO']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
        </div>
    </div>

    <?php if ($selectedSubject && !empty($students) && $selectedSubjectDetails): ?>
        <div class="card mt-4">
            <div class="card-header">
                <i class="fas fa-table"></i> Class Test Details
            </div>
            <div class="card-body">
                <div class="alert alert-info mb-3">
                    <strong><?php echo htmlspecialchars($selectedSubjectDetails['SUBJECT_NAME']); ?></strong> - 
                    <?php echo htmlspecialchars($selectedSubjectDetails['SUBJECT_CODE']); ?>
                </div>

                <form method="POST">
                    <input type="hidden" name="action" value="save_marks">
                    <input type="hidden" name="subject_code" value="<?php echo htmlspecialchars($selectedSubject); ?>">

                    <ul class="nav nav-tabs mb-3">
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($selectedTest == 1) ? 'active' : ''; ?>"
                               href="?subject=<?php echo urlencode($selectedSubject); ?>&test=1">
                                Test 1
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo ($selectedTest == 2) ? 'active' : ''; ?>"
                               href="?subject=<?php echo urlencode($selectedSubject); ?>&test=2">
                                Test 2
                            </a>
                        </li>
                    </ul>

                    <input type="hidden" name="test_sequence" id="testSequence" value="<?php echo $selectedTest; ?>">

                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead>
                                <tr>
                                    <th style="width: 40%;">Student Name</th>
                                    <th style="width: 20%;" class="text-center">Roll No</th>
                                    <th style="width: 40%;" class="text-center">Marks (out of 30)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($students as $student): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($student['STUDENT_NAME']); ?></td>
                                        <td class="text-center"><?php echo htmlspecialchars($student['BOARD_ROLL_NO']); ?></td>
                                        <td class="text-center">
                                            <input type="number" 
                                                   name="marks[<?php echo htmlspecialchars($student['BOARD_ROLL_NO']); ?>]" 
                                                   class="form-control form-control-sm" 
                                                   min="0" max="30" step="0.5"
                                                   value="<?php echo isset($classTestMarks[$student['BOARD_ROLL_NO']]) ? $classTestMarks[$student['BOARD_ROLL_NO']] : ''; ?>"
                                                   placeholder="0">
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Marks
                        </button>
                        <a href="<?php echo BASE_URL; ?>faculty/dashboard.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    <?php elseif ($selectedSubject && empty($students)): ?>
        <div class="alert alert-warning mt-4">
            <i class="fas fa-info-circle"></i> No students found for this subject
        </div>
    <?php endif; ?>
</div>

<?php include '../../includes/footer.php'; ?>
