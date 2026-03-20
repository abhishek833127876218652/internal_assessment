<?php
require_once '../../includes/auth_check.php';
requireFaculty();

$pageTitle = 'Enter Class Test Marks';
$userId = getCurrentUserId();
$facultyCode = getFacultyCodeByUserId($conn, $userId);

$error = '';
$success = '';

// Get selected subject & test (GET first, then POST fallback)
$selectedSubject = $_GET['subject'] ?? $_POST['subject_code'] ?? null;
$selectedTest = $_GET['test'] ?? $_POST['test_sequence'] ?? 1;

// =========================
// SAVE MARKS
// =========================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'save_marks') {

    $subjectCode = sanitizeInput($_POST['subject_code'], 'string');
    $testSequence = sanitizeInput($_POST['test_sequence'], 'int');
    $marksData = $_POST['marks'] ?? [];

    if (empty($subjectCode) || empty($testSequence)) {
        $error = "Please select subject and test.";
    } else {

        $studentsQuery = "SELECT DISTINCT s.BOARD_ROLL_NO FROM student s
                          JOIN faculty_subjects fs 
                          ON s.COURSE_CODE = fs.COURSE_CODE 
                          AND s.SEMESTER_NO = fs.SEMESTER_NO
                          WHERE fs.FACULTY_CODE = ? 
                          AND fs.SUBJECT_CODE = ?";

        $studentsResult = executeQuery($conn, $studentsQuery, [$facultyCode, $subjectCode]);

        $conn->begin_transaction();

        try {
            while ($student = $studentsResult->fetch_assoc()) {

                $rollNo = $student['BOARD_ROLL_NO'];
                $marks = isset($marksData[$rollNo]) ? floatval($marksData[$rollNo]) : null;

                // Skip if no marks entered for this student
                if ($marks === null || $marks === '') {
                    continue;
                }

                // Validate marks range
                if ($marks < 0 || $marks > 30) {
                    $error = "Invalid marks for student $rollNo. Marks must be between 0 and 30.";
                    throw new Exception($error);
                }

                // Check if record exists
                $checkQuery = "SELECT TEST_ID FROM student_class_test 
                               WHERE BOARD_ROLL_NO = ? 
                               AND SUBJECT_CODE = ? 
                               AND TEST_SEQUENCE = ?";

                $checkResult = executeQuery($conn, $checkQuery, [$rollNo, $subjectCode, $testSequence]);

                if ($checkResult->num_rows > 0) {

                    // UPDATE
                    $updateQuery = "UPDATE student_class_test 
                                    SET MARKS_OBTAINED = ?, TEST_DATE = ?
                                    WHERE BOARD_ROLL_NO = ? 
                                    AND SUBJECT_CODE = ? 
                                    AND TEST_SEQUENCE = ?";

                    $stmt = $conn->prepare($updateQuery);
                    $stmt->bind_param("dsssi", $marks, date('Y-m-d'), $rollNo, $subjectCode, $testSequence);
                    $stmt->execute();
                    $stmt->close();

                } else {

                    // INSERT
                    $insertQuery = "INSERT INTO student_class_test
                                   (BOARD_ROLL_NO, SUBJECT_CODE, FACULTY_CODE,
                                    TEST_NAME, MAX_MARKS, MARKS_OBTAINED,
                                    TEST_DATE, TEST_SEQUENCE, IS_BEST_COUNTED)
                                   VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";

                    $testName = "Class Test " . $testSequence;
                    $maxMarks = 30;
                    $isBest = 1;

                    $stmt = $conn->prepare($insertQuery);
                    $stmt->bind_param("ssssidsii",
                        $rollNo,
                        $subjectCode,
                        $facultyCode,
                        $testName,
                        $maxMarks,
                        $marks,
                        date('Y-m-d'),
                        $testSequence,
                        $isBest
                    );
                    $stmt->execute();
                    $stmt->close();
                }
            }

            $conn->commit();
            $success = "Marks saved successfully!";

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Error saving marks: " . $e->getMessage();
        }
    }
}

// =========================
// LOAD SUBJECTS
// =========================
$subjects = getFacultySubjects($conn, $facultyCode);
$students = [];
$classTestMarks = [];

if ($selectedSubject) {

    $studentsQuery = "SELECT DISTINCT s.* FROM student s
                      JOIN faculty_subjects fs 
                      ON s.COURSE_CODE = fs.COURSE_CODE 
                      AND s.SEMESTER_NO = fs.SEMESTER_NO
                      WHERE fs.FACULTY_CODE = ? 
                      AND fs.SUBJECT_CODE = ?
                      ORDER BY s.STUDENT_NAME";

    $studentsResult = executeQuery($conn, $studentsQuery, [$facultyCode, $selectedSubject]);

    while ($row = $studentsResult->fetch_assoc()) {
        $students[] = $row;

        $marksQuery = "SELECT MARKS_OBTAINED FROM student_class_test
                       WHERE BOARD_ROLL_NO = ?
                       AND SUBJECT_CODE = ?
                       AND TEST_SEQUENCE = ?";

        $marksResult = executeQuery($conn, $marksQuery, [
            $row['BOARD_ROLL_NO'],
            $selectedSubject,
            $selectedTest
        ]);

        if ($marksResult->num_rows > 0) {
            $classTestMarks[$row['BOARD_ROLL_NO']] =
                $marksResult->fetch_assoc()['MARKS_OBTAINED'];
        }
    }
}
?>

<?php include '../../includes/header.php'; ?>

<div class="container mt-4">

    <h3>Enter Class Test Marks</h3>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <!-- SUBJECT FILTER -->
    <form method="GET" class="mb-3">
        <select name="subject" onchange="this.form.submit()" required>
            <option value="">-- Select Subject --</option>
            <?php foreach ($subjects as $subject): ?>
                <option value="<?php echo $subject['SUBJECT_CODE']; ?>"
                    <?php echo ($selectedSubject == $subject['SUBJECT_CODE']) ? 'selected' : ''; ?>>
                    <?php echo $subject['SUBJECT_NAME']; ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if ($selectedSubject && !empty($students)): ?>

        <!-- TEST SWITCH -->
        <div class="mb-3">
            <button class="btn <?php echo ($selectedTest == 1) ? 'btn-primary' : 'btn-secondary'; ?>"
                onclick="switchTest(1)">Test 1</button>

            <button class="btn <?php echo ($selectedTest == 2) ? 'btn-primary' : 'btn-secondary'; ?>"
                onclick="switchTest(2)">Test 2</button>
        </div>

        <!-- MARKS FORM -->
        <form method="POST" id="marksForm">
            <input type="hidden" name="action" value="save_marks">
            <input type="hidden" name="subject_code" value="<?php echo $selectedSubject; ?>">
            <input type="hidden" name="test_sequence" value="<?php echo $selectedTest; ?>">

            <table class="table table-bordered">
                <tr>
                    <th>Student Name</th>
                    <th>Roll</th>
                    <th>Marks (30)</th>
                </tr>

                <?php foreach ($students as $student): ?>
                    <tr>
                        <td><?php echo $student['STUDENT_NAME']; ?></td>
                        <td><?php echo $student['BOARD_ROLL_NO']; ?></td>
                        <td>
                            <input type="number"
                                   name="marks[<?php echo $student['BOARD_ROLL_NO']; ?>]"
                                   value="<?php echo $classTestMarks[$student['BOARD_ROLL_NO']] ?? ''; ?>"
                                   min="0" max="30" step="0.5">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>

            <button type="submit" class="btn btn-success">Save Marks</button>
        </form>

    <?php endif; ?>
</div>

<script>
function switchTest(testNum) {
    const subject = "<?php echo $selectedSubject; ?>";
    window.location.href = "?subject=" + subject + "&test=" + testNum;
}
</script>

<?php include '../../includes/footer.php'; ?>
