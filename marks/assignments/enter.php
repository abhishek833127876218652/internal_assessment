<?php
/**
 * Assignment Entry
 * Manage student assignment marks for each subject
 */

require_once '../../includes/auth_check.php';

requireFaculty();

$pageTitle = 'Enter Assignment Marks';

$error = '';
$facultyCode = getFacultyCodeByUserId($conn, $_SESSION['user_id']);

// Flash messages
$success = $_SESSION['success'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['success'], $_SESSION['error']);

// Get faculty's subjects
$subjects = getFacultySubjects($conn, $facultyCode);

$students = [];
$selectedSubject = $_POST['subject_code'] ?? $_GET['subject_code'] ?? '';

if (!empty($selectedSubject)) {
    // Verify faculty access
    if (checkFacultyAccess($conn, $facultyCode, $selectedSubject)) {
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
                // Get existing assignments for this student
                $assignmentsQuery = "SELECT * FROM student_assignments 
                                   WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ?
                                   ORDER BY ASSIGNMENT_SEQUENCE";
                $assignmentsResult = executeQuery($conn, $assignmentsQuery, [$row['BOARD_ROLL_NO'], $selectedSubject]);
                
                $assignments = [];
                if ($assignmentsResult && $assignmentsResult->num_rows > 0) {
                    while ($assign = $assignmentsResult->fetch_assoc()) {
                        $assignments[] = $assign;
                    }
                }
                
                // Ensure at least 2 assignment slots
                while (count($assignments) < 2) {
                    $assignments[] = [
                        'ASSIGNMENT_SEQUENCE' => count($assignments) + 1,
                        'MARKS_OBTAINED' => '',
                        'MAX_MARKS' => ''
                    ];
                }
                
                $students[] = [
                    'ROLL_NO' => $row['BOARD_ROLL_NO'],
                    'STUDENT_NAME' => $row['STUDENT_NAME'],
                    'COURSE_NAME' => $row['COURSE_NAME'],
                    'ASSIGNMENTS' => $assignments
                ];
            }
        }
    } else {
        $error = 'You do not have permission to enter marks for this subject';
    }
}

// Handle marks submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_assignments'])) {
    $subjectCode = sanitizeInput($_POST['subject_code'] ?? '', 'string');
    $assignmentsData = $_POST['assignments'] ?? [];
    
    if (checkFacultyAccess($conn, $facultyCode, $subjectCode)) {
        $conn->begin_transaction();
        try {
            // NOTE: This requires a UNIQUE key on (BOARD_ROLL_NO, SUBJECT_CODE, ASSIGNMENT_SEQUENCE) in the student_assignments table.
            $sql = "INSERT INTO student_assignments (BOARD_ROLL_NO, SUBJECT_CODE, ASSIGNMENT_SEQUENCE, MARKS_OBTAINED, MAX_MARKS) 
                    VALUES (?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE 
                    MARKS_OBTAINED = VALUES(MARKS_OBTAINED), 
                    MAX_MARKS = VALUES(MAX_MARKS)";
            $stmt = $conn->prepare($sql);

            $processedCount = 0;
            foreach ($assignmentsData as $rollNo => $assignmentsBySeq) {
                foreach ($assignmentsBySeq as $seq => $data) {
                    $obtained = $data['obtained'] !== '' ? floatval($data['obtained']) : null;
                    $max = $data['max'] !== '' ? floatval($data['max']) : null;
                    
                    // Only process if both marks are entered
                    if ($obtained === null || $max === null) {
                        continue;
                    }

                    if ($obtained < 0 || $max <= 0 || $obtained > $max) {
                        throw new Exception("Invalid marks for Roll No $rollNo, Assignment $seq. Obtained marks cannot be greater than max marks.");
                    }

                    $stmt->bind_param('ssidd', $rollNo, $subjectCode, $seq, $obtained, $max);
                    $stmt->execute();
                    $processedCount++;
                }
            }
            $stmt->close();
            $conn->commit();
            $_SESSION['success'] = "Assignment marks saved successfully! ($processedCount records processed)";
            header("Location: " . $_SERVER['PHP_SELF'] . "?subject_code=" . urlencode($subjectCode));
            exit;
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error'] = 'Error saving assignment marks: ' . $e->getMessage();
            header("Location: " . $_SERVER['PHP_SELF'] . "?subject_code=" . urlencode($subjectCode));
            exit;
        }
    } else {
        $error = 'Unauthorized access attempt';
    }
}
?>

<?php include '../../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="mb-4">
        <h1 class="h3 mb-0"><i class="fas fa-tasks"></i> Assignment Marks Entry</h1>
        <p class="text-muted mt-2">Enter student marks for assignments per subject</p>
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
            <form method="GET">
                <div class="input-group">
                    <label for="subject_code" class="input-group-text">Subject:</label>
                    <select name="subject_code" id="subject_code" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Choose a Subject to Load Students --</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo htmlspecialchars($subject['SUBJECT_CODE']); ?>" <?php echo ($subject['SUBJECT_CODE'] === $selectedSubject) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subject['SUBJECT_NAME']); ?> 
                                (<?php echo htmlspecialchars($subject['COURSE_NAME']); ?>, Sem <?php echo $subject['SEMESTER_NO']; ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-primary">Load</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Assignment Entry -->
    <?php if (!empty($selectedSubject) && !empty($students)): ?>
        <div class="card">
            <div class="card-header">
                <i class="fas fa-edit"></i> Enter Assignment Marks
                <span class="badge bg-primary float-end"><?php echo count($students); ?> Students</span>
            </div>
            <form method="POST" class="card-body">
                <input type="hidden" name="subject_code" value="<?php echo htmlspecialchars($selectedSubject); ?>">
                <input type="hidden" name="save_assignments" value="1">

                <div class="table-responsive">
                    <table class="table table-hover table-bordered">
                        <thead>
                            <tr>
                                <th style="width: 120px;">Roll No</th>
                                <th>Student Name</th>
                                <th style="width: 140px;">Course</th>
                                <th colspan="2" class="text-center">Assignment 1</th>
                                <th colspan="2" class="text-center">Assignment 2</th>
                            </tr>
                            <tr>
                                <th colspan="3"></th>
                                <th style="width: 100px;"><small>Obtained</small></th>
                                <th style="width: 100px;"><small>Max</small></th>
                                <th style="width: 100px;"><small>Obtained</small></th>
                                <th style="width: 100px;"><small>Max</small></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($student['ROLL_NO']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($student['STUDENT_NAME']); ?></td>
                                    <td><?php echo htmlspecialchars($student['COURSE_NAME']); ?></td>
                                    
                                    <?php foreach ($student['ASSIGNMENTS'] as $assign): ?>
                                        <td>
                                            <input type="number" 
                                                   name="assignments[<?php echo htmlspecialchars($student['ROLL_NO']); ?>][<?php echo $assign['ASSIGNMENT_SEQUENCE']; ?>][obtained]"
                                                   class="form-control form-control-sm" 
                                                   min="0" step="0.5"
                                                   value="<?php echo ($assign['MARKS_OBTAINED'] !== '') ? htmlspecialchars($assign['MARKS_OBTAINED']) : ''; ?>"
                                                   placeholder="0">
                                        </td>
                                        <td>
                                            <input type="number" 
                                                   name="assignments[<?php echo htmlspecialchars($student['ROLL_NO']); ?>][<?php echo $assign['ASSIGNMENT_SEQUENCE']; ?>][max]"
                                                   class="form-control form-control-sm" 
                                                   min="0" step="0.5"
                                                   value="<?php echo ($assign['MAX_MARKS'] !== '') ? htmlspecialchars($assign['MAX_MARKS']) : ''; ?>"
                                                   placeholder="20">
                                        </td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-save"></i> Save Assignment Marks
                    </button>
                    <p class="text-muted mt-2">
                        <i class="fas fa-info-circle"></i> Enter marks obtained and maximum marks for each assignment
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
