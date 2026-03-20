<?php
declare(strict_types=1);
/**
 * Admin - Manage Courses
 * CRUD operations for courses
 */

require_once '../includes/auth_check.php';

requireAdmin();

$pageTitle = 'Manage Courses';

$error = '';
$success = '';

// Handle add/update course
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_course') {
        $courseCode = sanitizeInput($_POST['course_code'] ?? '', 'int'); // Assuming COURSE_CODE is int
        $courseName = sanitizeInput($_POST['course_name'] ?? '', 'string');
        
        if (empty($courseName) || !$courseCode) {
            $error = 'Please fill all fields';
        } else {
            // Check if course code already exists
            $checkQuery = "SELECT COURSE_CODE FROM course WHERE COURSE_CODE = ?";
            $checkResult = executeQuery($conn, $checkQuery, [$courseCode]);
            if ($checkResult && $checkResult->num_rows > 0) {
                $error = 'Course code already exists. Please use a different code.';
            } else {
                $insertQuery = "INSERT INTO course (COURSE_CODE, COURSE_NAME) VALUES (?, ?)";
                $stmt = $conn->prepare($insertQuery);
                
                if (!$stmt) {
                    $error = 'Database error: ' . $conn->error;
                } else {
                    $stmt->bind_param('is', $courseCode, $courseName);
                    
                    if ($stmt->execute()) {
                        if ($stmt->affected_rows > 0) {
                            $success = 'Course added successfully';
                            header('Refresh: 1');
                        } else {
                            $error = 'No rows affected. Course may already exist.';
                        }
                    } else {
                        $error = 'Error adding course: ' . $stmt->error;
                    }
                    $stmt->close();
                }
            }
        }
    } elseif ($_POST['action'] === 'edit_course') {
        $courseCode = sanitizeInput($_POST['course_code'] ?? '', 'int');
        $courseName = sanitizeInput($_POST['course_name'] ?? '', 'string');
        
        if (empty($courseName)) {
            $error = 'Course name cannot be empty';
        } else {
            $updateQuery = "UPDATE course SET COURSE_NAME = ? WHERE COURSE_CODE = ?";
            $stmt = $conn->prepare($updateQuery);
            $stmt->bind_param('si', $courseName, $courseCode);
            if ($stmt->execute()) { // safeQuery handles closing
                $success = 'Course updated successfully';
                header('Location: ' . $_SERVER['PHP_SELF'] . '?success=' . urlencode($success)); // PRG pattern
            } else {
                $error = 'Error updating course: ' . $stmt->error;
            }
            $stmt->close();
        }
        $_SESSION['error'] = $error; // Store error in session for redirect
        $_SESSION['success'] = $success; // Store success in session for redirect
        header('Location: ' . $_SERVER['PHP_SELF']); // Redirect to prevent re-submission
        exit();
    } elseif ($_POST['action'] === 'delete_course') {
        $courseCode = sanitizeInput($_POST['course_code'] ?? '', 'int'); // Assuming COURSE_CODE is int
        
        // Check if course has students or subjects
        $checkStudents = "SELECT COUNT(*) as count FROM student WHERE COURSE_CODE = ?";
        $studentResult = executeQuery($conn, $checkStudents, [$courseCode]);
        $studentData = $studentResult ? $studentResult->fetch_assoc() : ['count' => 0];
        
        $checkSubjects = "SELECT COUNT(*) as count FROM subjects WHERE COURSE_CODE = ?";
        $subjectResult = executeQuery($conn, $checkSubjects, [$courseCode]);
        $subjectData = $subjectResult ? $subjectResult->fetch_assoc() : ['count' => 0];
        
        if ($studentData['count'] > 0 || $subjectData['count'] > 0) {
            $error = 'Cannot delete course: It has ' . $studentData['count'] . ' student(s) and ' . $subjectData['count'] . ' subject(s) assigned';
        } else {
            $deleteQuery = "DELETE FROM course WHERE COURSE_CODE = ?";
            $stmt = $conn->prepare($deleteQuery);
            
            if (!$stmt) {
                $error = 'Database error: ' . $conn->error;
            } else {
                $stmt->bind_param('i', $courseCode);
                
                if ($stmt->execute()) {
                    if ($stmt->affected_rows > 0) {
                        $success = 'Course deleted successfully';
                        header('Location: ' . $_SERVER['PHP_SELF'] . '?success=' . urlencode($success)); // PRG pattern
                    } else {
                        $error = 'Course not found or already deleted';
                    }
                } else {
                    $error = 'Error deleting course: ' . $stmt->error;
                }
                $stmt->close();
            }
        }
        $_SESSION['error'] = $error; // Store error in session for redirect
        $_SESSION['success'] = $success; // Store success in session for redirect
        header('Location: ' . $_SERVER['PHP_SELF']); // Redirect to prevent re-submission
        exit();
        }
}

// Get all courses
$query = "SELECT * FROM course ORDER BY COURSE_NAME";
$result = $conn->query($query);
$courses = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $courses[] = $row;
    }
}
?>
<?php
// Flash messages from session
$error = $_SESSION['error'] ?? ''; unset($_SESSION['error']);
$success = $_SESSION['success'] ?? ''; unset($_SESSION['success']);
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-book"></i> Manage Courses</h1>
            <p class="text-muted mt-2">Add, edit, or delete engineering courses</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCourseModal">
            <i class="fas fa-plus"></i> Add Course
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

    <!-- Courses Table -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-list"></i> All Courses
        </div>
        <div class="card-body p-0">
            <?php if (!empty($courses)): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Course Code</th>
                                <th>Course Name</th>
                                <th style="width: 200px;" class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($courses as $course): ?>
                                <tr>
                                    <td><strong><?php echo $course['COURSE_CODE']; ?></strong></td>
                                    <td><?php echo htmlspecialchars($course['COURSE_NAME']); ?></td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-primary me-1" 
                                                onclick="editCourse('<?php echo $course['COURSE_CODE']; ?>', '<?php echo htmlspecialchars(addslashes($course['COURSE_NAME'])); ?>')">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        </button>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete_course">
                                            <input type="hidden" name="course_code" value="<?php echo $course['COURSE_CODE']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('Delete this course?')" data-confirm-delete>
                                                <i class="fas fa-trash"></i> Delete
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
                    <p>No courses found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Course Modal -->
<div class="modal fade" id="addCourseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> Add New Course</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_course">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Course Code *</label>
                        <input type="number" class="form-control" name="course_code" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Course Name *</label>
                        <input type="text" class="form-control" name="course_name" required>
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

<!-- Edit Course Modal -->
<div class="modal fade" id="editCourseModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Course</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="edit_course">
                <input type="hidden" name="course_code" id="edit_course_code_val">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Course Name *</label>
                        <input type="text" class="form-control" name="course_name" id="edit_course_name" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editCourse(code, name) {
    document.getElementById('edit_course_code_val').value = code;
    document.getElementById('edit_course_name').value = name;
    new bootstrap.Modal(document.getElementById('editCourseModal')).show();
}
</script>

<?php include '../includes/footer.php'; ?>
