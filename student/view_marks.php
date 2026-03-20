<?php
/**
 * Student - View Marks
 * View all marks and IA details
 */

require_once '../includes/auth_check.php';

requireStudent();

$pageTitle = 'My Marks';
$userId = getCurrentUserId();
$rollNo = getStudentRollByUserId($conn, $userId);

if (!$rollNo) {
    header('Location: ' . BASE_URL . 'login.php?error=unauthorized');
    exit;
}

// Get student details
$student = getStudentDetails($conn, $rollNo);

// Get assessments
$assessmentQuery = "SELECT sia.*, sub.SUBJECT_NAME, sub.SUBJECT_CODE
                   FROM student_internal_assessment sia
                   JOIN subjects sub ON sia.SUBJECT_CODE = sub.SUBJECT_CODE
                   WHERE sia.BOARD_ROLL_NO = ?
                   ORDER BY sia.SUBJECT_CODE";
$assessmentResult = executeQuery($conn, $assessmentQuery, [$rollNo]);
$assessments = [];
if ($assessmentResult && $assessmentResult->num_rows > 0) {
    while ($row = $assessmentResult->fetch_assoc()) {
        $assessments[] = $row;
    }
}

// Get selected subject details if requested
$selectedSubject = $_GET['subject'] ?? null;
$subjectDetails = null;
$classTestMarks = null;
$houseTestMarks = null;
$assignmentMarks = null;

if ($selectedSubject) {
    // Get class test marks
    $classTestQuery = "SELECT * FROM student_class_test WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ? ORDER BY TEST_SEQUENCE";
    $classTestResult = executeQuery($conn, $classTestQuery, [$rollNo, $selectedSubject]);
    $classTestMarks = [];
    if ($classTestResult && $classTestResult->num_rows > 0) {
        while ($row = $classTestResult->fetch_assoc()) {
            $classTestMarks[] = $row;
        }
    }
    
    // Get house test marks
    $houseTestQuery = "SELECT * FROM house_test WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ?";
    $houseTestResult = executeQuery($conn, $houseTestQuery, [$rollNo, $selectedSubject]);
    $houseTestMarks = [];
    if ($houseTestResult && $houseTestResult->num_rows > 0) {
        while ($row = $houseTestResult->fetch_assoc()) {
            $houseTestMarks[] = $row;
        }
    }
    
    // Get assignments
    $assignmentQuery = "SELECT * FROM student_assignments WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ? ORDER BY ASSIGNMENT_SEQUENCE";
    $assignmentResult = executeQuery($conn, $assignmentQuery, [$rollNo, $selectedSubject]);
    $assignmentMarks = [];
    if ($assignmentResult && $assignmentResult->num_rows > 0) {
        while ($row = $assignmentResult->fetch_assoc()) {
            $assignmentMarks[] = $row;
        }
    }
    
    // Get subject details
    foreach ($assessments as $assessment) {
        if ($assessment['SUBJECT_CODE'] === $selectedSubject) {
            $subjectDetails = $assessment;
            break;
        }
    }
}
?>

<?php include '../includes/header.php'; ?>

<style>
    .marks-display {
        background: #fff;
        border-radius: 8px;
        padding: 15px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        border-left: 4px solid #3498db;
        height: 100%;
        transition: transform 0.2s;
    }
    .marks-display:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }
    .marks-label {
        color: #7f8c8d;
        font-size: 0.85rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 5px;
    }
    .marks-value {
        font-size: 1.8rem;
        font-weight: 700;
        color: #2c3e50;
        margin-bottom: 0;
    }
    .marks-max {
        font-size: 0.8rem;
        color: #95a5a6;
    }
    .card {
        box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
        border: none;
        margin-bottom: 1.5rem;
    }
    .card-header {
        background-color: #fff;
        border-bottom: 1px solid rgba(0,0,0,0.05);
        font-weight: 600;
    }
</style>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-star"></i> My Marks</h1>
            <p class="text-muted mt-2">View your IA marks and subject-wise details</p>
        </div>
        <button class="btn btn-primary" onclick="exportTableToCSV('marksTable', 'my-marks.csv')">
            <i class="fas fa-download"></i> Export CSV
        </button>
    </div>

    <!-- Main Content -->
    <div class="row">
        <?php if ($selectedSubject && $subjectDetails): ?>
            <!-- Subject Details View -->
            <div class="col-12">
                <div class="card mb-4">
                    <div class="card-header">
                        <a href="<?php echo BASE_URL; ?>student/view_marks.php" class="btn btn-sm btn-outline-secondary float-end">
                            <i class="fas fa-arrow-left"></i> Back
                        </a>
                        <i class="fas fa-book"></i> Subject: <?php echo htmlspecialchars($subjectDetails['SUBJECT_NAME']); ?>
                    </div>
                    <div class="card-body">
                        <!-- IA Summary -->
                        <div class="row mb-4">
                            <div class="col-6 col-lg-3 mb-3 mb-lg-0">
                                <div class="marks-display">
                                    <div class="marks-label">Class Tests</div>
                                    <div class="marks-value"><?php echo formatMarks($subjectDetails['CLASS_TEST_MARKS']); ?></div>
                                    <div class="marks-max">out of 4</div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3 mb-3 mb-lg-0">
                                <div class="marks-display">
                                    <div class="marks-label">House Test</div>
                                    <div class="marks-value"><?php echo formatMarks($subjectDetails['HOUSE_TEST_MARKS']); ?></div>
                                    <div class="marks-max">out of 16</div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3 mb-3 mb-lg-0">
                                <div class="marks-display">
                                    <div class="marks-label">Attendance</div>
                                    <div class="marks-value"><?php echo formatMarks($subjectDetails['ATTENDANCE_MARKS']); ?></div>
                                    <div class="marks-max">out of 8</div>
                                </div>
                            </div>
                            <div class="col-6 col-lg-3">
                                <div class="marks-display" style="border-left-color: var(--success-color);">
                                    <div class="marks-label">Total IA</div>
                                    <div class="marks-value text-success"><?php echo formatMarks($subjectDetails['TOTAL_MARKS']); ?></div>
                                    <div class="marks-max">out of 40</div>
                                    <div class="text-center mt-2">
                                        <span class="badge badge-success"><?php echo getGradeForIA($subjectDetails['TOTAL_MARKS']); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Class Tests -->
                        <?php if (!empty($classTestMarks)): ?>
                            <div class="card mt-4">
                                <div class="card-header bg-light">
                                    <i class="fas fa-pencil"></i> Class Tests
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Test</th>
                                                    <th>Max Marks</th>
                                                    <th>Obtained</th>
                                                    <th>Percentage</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($classTestMarks as $test): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($test['TEST_NAME'] ?? ('Test ' . $test['TEST_SEQUENCE'])); ?></td>
                                                        <td><?php echo $test['MAX_MARKS'] ?? 30; ?></td>
                                                        <td><?php echo formatMarks($test['MARKS_OBTAINED']); ?></td>
                                                        <td><?php echo formatMarks(($test['MARKS_OBTAINED'] / ($test['MAX_MARKS'] ?? 30)) * 100); ?>%</td>
                                                        <td><?php echo formatDate($test['TEST_DATE'] ?? ''); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- House Tests -->
                        <?php if (!empty($houseTestMarks)): ?>
                            <div class="card mt-4">
                                <div class="card-header bg-light">
                                    <i class="fas fa-file-alt"></i> House Tests
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Test Name</th>
                                                    <th>Max Marks</th>
                                                    <th>Obtained</th>
                                                    <th>Percentage</th>
                                                    <th>Date</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($houseTestMarks as $test): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($test['TEST_NAME'] ?? ('Test ' . $test['TEST_SEQUENCE'])); ?></td>
                                                        <td><?php echo $test['MAX_MARKS'] ?? 30; ?></td>
                                                        <td><?php echo formatMarks($test['MARKS_OBTAINED']); ?></td>
                                                        <td><?php echo formatMarks(($test['MARKS_OBTAINED'] / ($test['MAX_MARKS'] ?? 30)) * 100); ?>%</td>
                                                        <td><?php echo formatDate($test['TEST_DATE'] ?? ''); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Assignments -->
                        <?php if (!empty($assignmentMarks)): ?>
                            <div class="card mt-4">
                                <div class="card-header bg-light">
                                    <i class="fas fa-tasks"></i> Assignments
                                </div>
                                <div class="card-body">
                                    <div class="table-responsive">
                                        <table class="table table-sm">
                                            <thead>
                                                <tr>
                                                    <th>Assignment</th>
                                                    <th>Type</th>
                                                    <th>Max Marks</th>
                                                    <th>Obtained</th>
                                                    <th>Percentage</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($assignmentMarks as $assignment): ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($assignment['ASSIGNMENT_NAME'] ?? ('Assignment ' . $assignment['ASSIGNMENT_SEQUENCE'])); ?></td>
                                                        <td><span class="badge bg-info"><?php echo $assignment['ASSIGNMENT_TYPE'] ?? 'General'; ?></span></td>
                                                        <td><?php echo $assignment['MAX_MARKS'] ?? 10; ?></td>
                                                        <td><?php echo formatMarks($assignment['MARKS_OBTAINED']); ?></td>
                                                        <td><?php echo formatMarks(($assignment['MARKS_OBTAINED'] / ($assignment['MAX_MARKS'] ?? 10)) * 100); ?>%</td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- All Subjects View -->
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <i class="fas fa-list"></i> All Subjects - IA Marks
                    </div>
                    <div class="card-body p-0">
                        <?php if (!empty($assessments)): ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0" id="marksTable">
                                    <thead>
                                        <tr>
                                            <th>Subject</th>
                                            <th class="text-center">Class Test</th>
                                            <th class="text-center">House Test</th>
                                            <th class="text-center">Attendance</th>
                                            <th class="text-center">Assignment</th>
                                            <th class="text-center">Total Marks</th>
                                            <th class="text-center">Grade</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($assessments as $assessment): ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($assessment['SUBJECT_NAME']); ?></strong>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-light text-dark"><?php echo formatMarks($assessment['CLASS_TEST_MARKS']); ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-light text-dark"><?php echo formatMarks($assessment['HOUSE_TEST_MARKS']); ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-light text-dark"><?php echo formatMarks($assessment['ATTENDANCE_MARKS']); ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-light text-dark"><?php echo formatMarks($assessment['ASSIGNMENT_MARKS']); ?></span>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge bg-primary"><?php echo formatMarks($assessment['TOTAL_MARKS']); ?>/40</span>
                                                </td>
                                                <td class="text-center">
                                                    <?php 
                                                    $grade = getGradeForIA($assessment['TOTAL_MARKS']);
                                                    $gradeColor = ['A+' => 'success', 'A' => 'success', 'B+' => 'info', 'B' => 'info', 'C+' => 'warning', 'C' => 'warning', 'D' => 'danger', 'F' => 'danger'];
                                                    ?>
                                                    <span class="badge bg-<?php echo $gradeColor[$grade] ?? 'secondary'; ?>">
                                                        <?php echo $grade; ?>
                                                    </span>
                                                </td>
                                                <td class="text-center">
                                                    <a href="?subject=<?php echo urlencode($assessment['SUBJECT_CODE']); ?>" 
                                                       class="btn btn-sm btn-outline-primary" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted p-4">
                                <i class="fas fa-inbox fa-2x mb-3"></i>
                                <p>No marks recorded yet. Check back later.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function exportTableToCSV(tableId, filename) {
    var csv = [];
    var rows = document.querySelectorAll('#' + tableId + ' tr');
    
    for (var i = 0; i < rows.length; i++) {
        var row = [], cols = rows[i].querySelectorAll("td, th");
        
        for (var j = 0; j < cols.length; j++) 
            row.push('"' + cols[j].innerText.replace(/"/g, '""') + '"');
        
        csv.push(row.join(","));        
    }

    var csvFile = new Blob([csv.join("\n")], {type: "text/csv"});
    var downloadLink = document.createElement("a");
    downloadLink.download = filename;
    downloadLink.href = window.URL.createObjectURL(csvFile);
    downloadLink.style.display = "none";
    document.body.appendChild(downloadLink);
    downloadLink.click();
}
</script>

<?php include '../includes/footer.php'; ?>
