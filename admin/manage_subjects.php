<?php
declare(strict_types=1);
/**
 * Admin - Manage Subjects
 * CRUD operations for subjects
 */

require_once '../includes/auth_check.php';

requireAdmin();

$pageTitle = 'Manage Subjects';

// Flash messages
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);

// Get all subjects with course and semester info
$query = "SELECT s.*, c.COURSE_NAME
         FROM subjects s
         LEFT JOIN course c ON s.COURSE_CODE = c.COURSE_CODE
         ORDER BY c.COURSE_NAME, s.SEMESTER_NO, s.SUBJECT_NAME";
$result = $conn->query($query);
$subjects = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
}

// Get courses and semesters for filter
$courses = getAllCourses($conn);
$semesters = getAllSemesters($conn);

// Handle add/delete subject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_subject') {
        $subjectCode = sanitizeInput($_POST['subject_code'] ?? '', 'string');
        $subjectName = sanitizeInput($_POST['subject_name'] ?? '', 'string');
        $courseCode = sanitizeInput($_POST['course_code'] ?? '', 'int'); // Assuming COURSE_CODE is int
        $semesterNo = sanitizeInput($_POST['semester_no'] ?? '', 'int'); // Assuming SEMESTER_NO is int
        
        if (empty($subjectCode) || empty($subjectName) || !$courseCode || !$semesterNo) {
            $_SESSION['error'] = 'Please fill all fields';
        } else {
            // Check if subject code already exists
            $checkQuery = "SELECT SUBJECT_CODE FROM subjects WHERE SUBJECT_CODE = ?";
            $checkResult = executeQuery($conn, $checkQuery, [$subjectCode]);
            if ($checkResult && $checkResult->num_rows > 0) {
                $error = 'Subject code already exists. Please use a different code.';
            } else {
                $insertQuery = "INSERT INTO subjects (SUBJECT_CODE, SUBJECT_NAME, COURSE_CODE, SEMESTER_NO) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($insertQuery);
                
                if ($stmt) {
                    $stmt->bind_param('ssii', $subjectCode, $subjectName, $courseCode, $semesterNo);
                    if ($stmt->execute()) {
                        $_SESSION['success'] = 'Subject added successfully';
                    } else {
                        $_SESSION['error'] = 'Error adding subject: ' . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $_SESSION['error'] = 'Database error: ' . $conn->error;
                }
            }
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    } elseif ($_POST['action'] === 'edit_subject') {
        $subjectCode = sanitizeInput($_POST['subject_code'] ?? '', 'string');
        $subjectName = sanitizeInput($_POST['subject_name'] ?? '', 'string');
        $courseCode = sanitizeInput($_POST['course_code'] ?? '', 'int'); // Assuming COURSE_CODE is int
        $semesterNo = sanitizeInput($_POST['semester_no'] ?? '', 'int'); // Assuming SEMESTER_NO is int

        if (empty($subjectName) || !$courseCode || !$semesterNo) {
            $_SESSION['error'] = 'Please fill all fields';
        } else {
            $updateQuery = "UPDATE subjects SET SUBJECT_NAME=?, COURSE_CODE=?, SEMESTER_NO=? WHERE SUBJECT_CODE=?";
            $stmt = $conn->prepare($updateQuery);
            $stmt->bind_param('siis', $subjectName, $courseCode, $semesterNo, $subjectCode);
            if ($stmt->execute()) {
                $_SESSION['success'] = 'Subject updated successfully';
            } else {
                $_SESSION['error'] = 'Error updating subject: ' . $stmt->error;
            }
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    } elseif ($_POST['action'] === 'delete_subject') {
        $subjectCode = sanitizeInput($_POST['subject_code'] ?? '', 'string');
        
        // Check if subject has related records
        $checkFaculty = "SELECT COUNT(*) as count FROM faculty_subjects WHERE SUBJECT_CODE = ?";
        $facultyResult = executeQuery($conn, $checkFaculty, [$subjectCode]);
        $facultyData = $facultyResult ? $facultyResult->fetch_assoc() : ['count' => 0];
        
        $checkMarks = "SELECT COUNT(*) as count FROM student_internal_assessment WHERE SUBJECT_CODE = ?";
        $marksResult = executeQuery($conn, $checkMarks, [$subjectCode]);
        $marksData = $marksResult ? $marksResult->fetch_assoc() : ['count' => 0];
        
        if ($facultyData['count'] > 0 || $marksData['count'] > 0) {
            $_SESSION['error'] = 'Cannot delete subject: It has ' . $facultyData['count'] . ' faculty assignment(s) and ' . $marksData['count'] . ' marks record(s)';
        } else {
            $deleteQuery = "DELETE FROM subjects WHERE SUBJECT_CODE = ?";
            $stmt = $conn->prepare($deleteQuery);
            
            if ($stmt) {
                $stmt->bind_param('s', $subjectCode);
                if ($stmt->execute()) {
                    $_SESSION['success'] = 'Subject deleted successfully';
                } else {
                    $_SESSION['error'] = 'Error deleting subject: ' . $stmt->error;
                }
                $stmt->close();
            } else {
                $_SESSION['error'] = 'Database error: ' . $conn->error;
            }
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-list"></i> Manage Subjects</h1>
            <p class="text-muted mt-2">Add, edit, or delete subjects for courses</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
            <i class="fas fa-plus"></i> Add Subject
        </button>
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

    <!-- Subjects Table -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-list"></i> All Subjects
        </div>
        <div class="card-body p-0">
            <?php if (!empty($subjects)): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Subject Code</th>
                                <th>Subject Name</th>
                                <th>Course</th>
                                <th style="width: 100px;" class="text-center">Semester</th>
                                <th style="width: 150px;" class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subjects as $subject): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($subject['SUBJECT_CODE']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($subject['SUBJECT_NAME']); ?></td>
                                    <td><?php echo htmlspecialchars($subject['COURSE_NAME']); ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-info"><?php echo $subject['SEMESTER_NO']; ?></span>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-primary me-1" 
                                                data-bs-toggle="modal" data-bs-target="#editSubjectModal"
                                                data-code='<?php echo htmlspecialchars($subject['SUBJECT_CODE']); ?>'
                                                data-name='<?php echo htmlspecialchars($subject['SUBJECT_NAME']); ?>'
                                                data-course='<?php echo htmlspecialchars($subject['COURSE_CODE']); ?>'
                                                data-semester='<?php echo htmlspecialchars($subject['SEMESTER_NO']); ?>'>
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this subject? This action cannot be undone.');">
                                            <input type="hidden" name="action" value="delete_subject">
                                            <input type="hidden" name="subject_code" value="<?php echo htmlspecialchars($subject['SUBJECT_CODE']); ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted p-4">
                    <i class="fas fa-inbox fa-2x mb-3"></i>
                    <p>No subjects found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Subject Modal -->
<div class="modal fade" id="addSubjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST">
                <input type="hidden" name="action" value="add_subject">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-plus"></i> Add New Subject</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Subject Code *</label>
                        <input type="text" class="form-control" name="subject_code" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Subject Name *</label>
                        <input type="text" class="form-control" name="subject_name" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Course *</label>
                        <select class="form-select" name="course_code" required>
                            <option value="">-- Select Course --</option>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['COURSE_CODE']; ?>">
                                    <?php echo htmlspecialchars($course['COURSE_NAME']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Semester *</label>
                        <select class="form-select" name="semester_no" required>
                            <option value="">-- Select Semester --</option>
                            <?php foreach ($semesters as $semester): ?>
                                <option value="<?php echo $semester['SEMESTER_NO']; ?>">
                                    Semester <?php echo $semester['SEMESTER_NO']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Save</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Subject Modal -->
<div class="modal fade" id="editSubjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Subject</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit_subject">
                <input type="hidden" name="subject_code" id="edit_subject_code">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Subject Name *</label>
                        <input type="text" class="form-control" name="subject_name" id="edit_subject_name" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Course *</label>
                        <select class="form-select" name="course_code" id="edit_course_code" required>
                            <?php foreach ($courses as $course): ?>
                                <option value="<?php echo $course['COURSE_CODE']; ?>"><?php echo htmlspecialchars($course['COURSE_NAME']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Semester *</label>
                        <select class="form-select" name="semester_no" id="edit_semester_no" required>
                            <?php foreach ($semesters as $semester): ?><option value="<?php echo $semester['SEMESTER_NO']; ?>">Semester <?php echo $semester['SEMESTER_NO']; ?></option><?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-primary">Update</button></div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const editSubjectModalEl = document.getElementById('editSubjectModal');
    if (editSubjectModalEl) {
        editSubjectModalEl.addEventListener('show.bs.modal', function (event) {
            const button = event.relatedTarget;
            const code = button.dataset.code;
            const name = button.dataset.name;
            const course = button.dataset.course;
            const semester = button.dataset.semester;

            document.getElementById('edit_subject_code').value = code;
            document.getElementById('edit_subject_name').value = name;
            document.getElementById('edit_course_code').value = course;
            document.getElementById('edit_semester_no').value = semester;
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>
