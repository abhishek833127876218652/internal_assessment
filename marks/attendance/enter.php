<?php
/**
 * Attendance Entry
 * Manage student attendance for each subject
 */

require_once '../../includes/auth_check.php';

requireFaculty();

$pageTitle = 'Enter Attendance';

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
$totalLectures = 40; // HP Board standard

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
                // Get existing attendance
                $attendanceQuery = "SELECT LECTURES_ATTENDED, TOTAL_LECTURES_SCHEDULED FROM student_attendance 
                                  WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ?";
                $attendanceResult = executeQuery($conn, $attendanceQuery, [$row['BOARD_ROLL_NO'], $selectedSubject]);
                
                if ($attendanceResult && $attendanceResult->num_rows > 0) {
                    $attendance = $attendanceResult->fetch_assoc();
                    $attended = $attendance['LECTURES_ATTENDED'];
                    $total = $attendance['TOTAL_LECTURES_SCHEDULED'];
                } else {
                    $attended = '';
                    $total = $totalLectures;
                }
                
                $students[] = [
                    'ROLL_NO' => $row['BOARD_ROLL_NO'],
                    'STUDENT_NAME' => $row['STUDENT_NAME'],
                    'COURSE_NAME' => $row['COURSE_NAME'],
                    'ATTENDED' => $attended,
                    'TOTAL' => $total
                ];
            }
        }
    } else {
        $error = 'You do not have permission to enter attendance for this subject';
    }
}

// Handle attendance submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_attendance'])) {
    $subjectCode = sanitizeInput($_POST['subject_code'] ?? '', 'string');
    $attendanceData = $_POST['attendance'] ?? [];
    
    // Verify access again
    $accessQuery = "SELECT * FROM faculty_subjects WHERE FACULTY_CODE = ? AND SUBJECT_CODE = ?";
    $accessResult = executeQuery($conn, $accessQuery, [$facultyCode, $subjectCode]);
    
    if ($accessResult && $accessResult->num_rows > 0) {
        $conn->begin_transaction();
        
        try {
            // NOTE: This requires a UNIQUE key on (BOARD_ROLL_NO, SUBJECT_CODE) in the student_attendance table.
            // NOTE: IS_ELIGIBLE is a generated column - do not include it in INSERT or UPDATE
            $sql = "INSERT INTO student_attendance (BOARD_ROLL_NO, SUBJECT_CODE, FACULTY_CODE, LECTURES_ATTENDED, TOTAL_LECTURES_SCHEDULED, ATTENDANCE_DATE) 
                    VALUES (?, ?, ?, ?, ?, ?)
                    ON DUPLICATE KEY UPDATE 
                    LECTURES_ATTENDED = VALUES(LECTURES_ATTENDED), 
                    TOTAL_LECTURES_SCHEDULED = VALUES(TOTAL_LECTURES_SCHEDULED), 
                    ATTENDANCE_DATE = VALUES(ATTENDANCE_DATE)";
            $stmt = $conn->prepare($sql);

            $processedCount = 0;
            $attendanceDate = date('Y-m-d');
            
            foreach ($attendanceData as $rollNo => $data) {
                $attended = isset($data['attended']) && $data['attended'] !== '' ? intval($data['attended']) : null;
                $total = isset($data['total']) && $data['total'] !== '' ? intval($data['total']) : $totalLectures;
                
                if ($attended !== null) {
                    // Validate attendance range
                    if ($attended < 0 || $total < 0 || $attended > $total) {
                        throw new Exception("Invalid attendance for Roll No $rollNo: attended must be >= 0 and <= total");
                    }
                    
                    $stmt->bind_param('ssisss', $rollNo, $subjectCode, $facultyCode, $attended, $total, $attendanceDate);
                    $stmt->execute();
                    $processedCount++;
                }
            }
            $stmt->close();
            
            $conn->commit();
            $_SESSION['success'] = "Attendance saved successfully! ($processedCount records processed)";
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error'] = 'Error saving attendance: ' . $e->getMessage();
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
        <h1 class="h3 mb-0"><i class="fas fa-calendar-check"></i> Enter Attendance</h1>
        <p class="text-muted mt-2">Record student attendance (lectures attended vs total scheduled)</p>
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

    <!-- Info Alert -->
    <div class="alert alert-info">
        <i class="fas fa-info-circle"></i> <strong>Attendance Policy:</strong> 
        Minimum 75% attendance required to be eligible for IA marks. Contributes (attended/total) × 8 marks to final IA calculation.
    </div>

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

    <!-- Attendance Entry -->
    <?php if (!empty($selectedSubject) && !empty($students)): ?>
        <div class="card">
            <div class="card-header">
                <i class="fas fa-edit"></i> Enter Attendance
                <span class="badge bg-primary float-end"><?php echo count($students); ?> Students</span>
            </div>
            <form method="POST" class="card-body">
                <input type="hidden" name="subject_code" value="<?php echo htmlspecialchars($selectedSubject); ?>">
                <input type="hidden" name="save_attendance" value="1">

                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th style="width: 120px;">Roll No</th>
                                <th>Student Name</th>
                                <th style="width: 140px;">Course</th>
                                <th style="width: 150px;">Lectures Attended</th>
                                <th style="width: 150px;">Total Scheduled</th>
                                <th style="width: 110px;" class="text-center">Attendance %</th>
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
                                               name="attendance[<?php echo htmlspecialchars($student['ROLL_NO']); ?>][attended]"
                                               class="form-control form-control-sm attendance-input" 
                                               min="0" step="1"
                                               value="<?php echo ($student['ATTENDED'] !== '') ? htmlspecialchars($student['ATTENDED']) : ''; ?>"
                                               placeholder="0"
                                               onchange="updatePercentage(this)">
                                    </td>
                                    <td>
                                        <input type="number" 
                                               name="attendance[<?php echo htmlspecialchars($student['ROLL_NO']); ?>][total]"
                                               class="form-control form-control-sm attendance-total" 
                                               min="1" step="1"
                                               value="<?php echo htmlspecialchars($student['TOTAL']); ?>"
                                               placeholder="40"
                                               onchange="updatePercentage(this)">
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-info attendance-percent">-</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="mt-3">
                    <button type="submit" class="btn btn-success btn-lg">
                        <i class="fas fa-save"></i> Save Attendance
                    </button>
                    <p class="text-muted mt-2">
                        <i class="fas fa-check"></i> 75% attendance = <?php echo intval($totalLectures * 0.75); ?>/<?php echo $totalLectures; ?> lectures (standard HP Board requirement)
                    </p>
                </div>
            </form>
        </div>
    <?php elseif (!empty($selectedSubject) && empty($students)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> No students found for this subject
        </div>
    <?php endif; ?>

    <div class="mt-3">
        <a href="<?php echo BASE_URL; ?>faculty/dashboard.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

<link href="../../assets/css/attendance_styles.css" rel="stylesheet">

<script>
    function updatePercentage(element) {
        const row = element.closest('tr');
        const attendedInput = row.querySelector('.attendance-input');
        const totalInput = row.querySelector('.attendance-total');
        const percentBadge = row.querySelector('.attendance-percent');
        
        const attended = parseFloat(attendedInput.value) || 0;
        const total = parseFloat(totalInput.value) || 0;
        
        if (total > 0) {
            const percentage = (attended / total) * 100;
            percentBadge.textContent = percentage.toFixed(1) + '%';
            
            // Change color based on eligibility
            if (percentage >= 75) {
                percentBadge.className = 'badge bg-success attendance-percent';
            } else {
                percentBadge.className = 'badge bg-danger attendance-percent';
            }
        } else {
            percentBadge.textContent = '-';
            percentBadge.className = 'badge bg-info attendance-percent';
        }
    }
    
    // Calculate percentages on page load
    document.querySelectorAll('.attendance-input').forEach(input => {
        updatePercentage(input);
    });
</script>

<?php include '../../includes/footer.php'; ?>
