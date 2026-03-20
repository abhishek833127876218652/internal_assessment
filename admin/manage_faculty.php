<?php
declare(strict_types=1);
/**
 * Admin - Manage Faculty
 * Manage faculty members and their subject assignments
 */

require_once '../includes/auth_check.php';

requireAdmin();

$pageTitle = 'Manage Faculty';

// Flash messages
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);


// Handle add faculty
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add_faculty') {
        $facultyCode = sanitizeInput($_POST['faculty_code'] ?? '', 'string');
        $facultyName = sanitizeInput($_POST['faculty_name'] ?? '', 'string');
        $department = sanitizeInput($_POST['department'] ?? '', 'string');
        
        if (empty($facultyCode) || empty($facultyName) || empty($department)) {
            $_SESSION['error'] = 'Please fill all required fields';
        } else {
            // Check if faculty code already exists
            $checkQuery = "SELECT FACULTY_CODE FROM faculty WHERE FACULTY_CODE = ?";
            $checkResult = executeQuery($conn, $checkQuery, [$facultyCode]);
            if ($checkResult && $checkResult->num_rows > 0) {
                $error = 'Faculty code already exists. Please use a different code.';
            } else {
                $insertQuery = "INSERT INTO faculty (FACULTY_CODE, FACULTY_NAME, DEPARTMENT) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($insertQuery);
                
                if ($stmt) {
                    $stmt->bind_param('sss', $facultyCode, $facultyName, $department);
                    if ($stmt->execute()) {
                        $_SESSION['success'] = 'Faculty member added successfully';
                    } else {
                        $_SESSION['error'] = 'Error adding faculty member: ' . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $_SESSION['error'] = 'Database error: ' . $conn->error;
                }
            }
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    } elseif ($_POST['action'] === 'edit_faculty') {
        $facultyCode = sanitizeInput($_POST['faculty_code'] ?? '', 'string');
        $facultyName = sanitizeInput($_POST['faculty_name'] ?? '', 'string');
        $department = sanitizeInput($_POST['department'] ?? '', 'string');

        if (empty($facultyName) || empty($department)) {
            $error = 'Please fill all fields';
        } else {
            $updateQuery = "UPDATE faculty SET FACULTY_NAME=?, DEPARTMENT=? WHERE FACULTY_CODE=?";
            $stmt = $conn->prepare($updateQuery);
            $stmt->bind_param('sss', $facultyName, $department, $facultyCode);
            if ($stmt->execute()) {
                $_SESSION['success'] = 'Faculty updated successfully';
            } else {
                $_SESSION['error'] = 'Error updating faculty: ' . $stmt->error;
            }
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    } elseif ($_POST['action'] === 'delete_faculty') {
        $facultyCode = sanitizeInput($_POST['faculty_code'] ?? '', 'string');
        // Check assignments
        $check = executeQuery($conn, "SELECT COUNT(*) as c FROM faculty_subjects WHERE FACULTY_CODE=?", [$facultyCode])->fetch_assoc();
        if ($check['c'] > 0) {
            $_SESSION['error'] = "Cannot delete faculty: Assigned to {$check['c']} subjects.";
        } else {
            $conn->begin_transaction();
            try {
                // Delete from user_info first due to potential foreign key constraints
                $stmtUser = $conn->prepare("DELETE FROM user_info WHERE USER_ID = ?");
                $stmtUser->bind_param('s', $facultyCode);
                $stmtUser->execute();
                $stmtUser->close();

                // Then delete from faculty
                $stmtFaculty = $conn->prepare("DELETE FROM faculty WHERE FACULTY_CODE = ?");
                $stmtFaculty->bind_param('s', $facultyCode);
                $stmtFaculty->execute();
                $stmtFaculty->close();

                $conn->commit();
                $_SESSION['success'] = 'Faculty deleted successfully';
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['error'] = 'Error deleting faculty: ' . $e->getMessage();
            }
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    } elseif ($_POST['action'] === 'assign_subject') {
        $facultyCode = sanitizeInput($_POST['faculty_code'] ?? '', 'string');
        $subjectCode = sanitizeInput($_POST['subject_code'] ?? '', 'string');
        $courseCode = sanitizeInput($_POST['course_code'] ?? '', 'int'); // Assuming COURSE_CODE is int
        $semesterNo = sanitizeInput($_POST['semester_no'] ?? '', 'int'); // Assuming SEMESTER_NO is int
        
        if (empty($facultyCode) || empty($subjectCode)) {
            $_SESSION['error'] = 'Please select faculty and subject';
        } else {
            // Check if already assigned
            $checkQuery = "SELECT * FROM faculty_subjects WHERE FACULTY_CODE = ? AND SUBJECT_CODE = ? AND COURSE_CODE = ? AND SEMESTER_NO = ?";
            $checkResult = executeQuery($conn, $checkQuery, [$facultyCode, $subjectCode, $courseCode, $semesterNo]);
            
            if ($checkResult && $checkResult->num_rows > 0) {
                $error = 'This subject is already assigned to this faculty member';
            } else {
                $insertQuery = "INSERT INTO faculty_subjects (FACULTY_CODE, SUBJECT_CODE, COURSE_CODE, SEMESTER_NO) VALUES (?, ?, ?, ?)";
                $stmt = $conn->prepare($insertQuery);
                
                if ($stmt) {
                    $stmt->bind_param('ssii', $facultyCode, $subjectCode, $courseCode, $semesterNo);
                    if ($stmt->execute()) {
                        $_SESSION['success'] = 'Subject assigned successfully';
                    } else {
                        $_SESSION['error'] = 'Error assigning subject: ' . $stmt->error;
                    }
                    $stmt->close();
                } else {
                    $_SESSION['error'] = 'Database error: ' . $conn->error;
                }
            }
        }
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Get all faculty with their subjects
$query = "SELECT f.*, u.USERNAME, COUNT(fs.SUBJECT_CODE) as subject_count
         FROM faculty f
         LEFT JOIN user_info u ON f.USER_ID = u.USER_ID
         LEFT JOIN faculty_subjects fs ON f.FACULTY_CODE = fs.FACULTY_CODE
         GROUP BY f.FACULTY_CODE
         ORDER BY f.FACULTY_NAME";
$result = $conn->query($query);
$faculty = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $faculty[] = $row;
    }
}

// Get courses and subjects
$courses = getAllCourses($conn);
$subjects = [];
$subjectsQuery = "SELECT * FROM subjects ORDER BY SUBJECT_NAME";
$subjectsResult = $conn->query($subjectsQuery);
if ($subjectsResult && $subjectsResult->num_rows > 0) {
    while ($row = $subjectsResult->fetch_assoc()) {
        $subjects[] = $row;
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-chalkboard-user"></i> Manage Faculty</h1>
            <p class="text-muted mt-2">Add faculty members and assign subjects</p>
        </div>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addFacultyModal">
            <i class="fas fa-plus"></i> Add Faculty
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

    <!-- Faculty Table -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-list"></i> All Faculty Members
        </div>
        <div class="card-body p-0">
            <?php if (!empty($faculty)): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Faculty Name</th>
                                <th>Department</th>
                                <th style="width: 100px;" class="text-center">Subjects</th>
                                <th style="width: 150px;" class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($faculty as $fac): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($fac['FACULTY_NAME']); ?></strong>
                                        <br>
                                        <small class="text-muted"><?php echo htmlspecialchars($fac['FACULTY_CODE']); ?></small>
                                    </td>
                                    <td><?php echo htmlspecialchars($fac['DEPARTMENT']); ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-primary"><?php echo $fac['subject_count']; ?></span>
                                    </td>
                                    <td class="text-center">
                                        <button class="btn btn-sm btn-outline-secondary me-1 edit-faculty-btn"
                                                data-bs-toggle="modal"
                                                data-bs-target="#editFacultyModal"
                                                data-code="<?php echo htmlspecialchars($fac['FACULTY_CODE']); ?>"
                                                data-name="<?php echo htmlspecialchars($fac['FACULTY_NAME']); ?>"
                                                data-department="<?php echo htmlspecialchars($fac['DEPARTMENT']); ?>"
                                                title="Edit Faculty">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        </button>
                                        <form method="POST" class="d-inline" onsubmit="return confirm('Delete this faculty member?');">
                                            <input type="hidden" name="action" value="delete_faculty">
                                            <input type="hidden" name="faculty_code" value="<?php echo $fac['FACULTY_CODE']; ?>">
                                            <button class="btn btn-sm btn-outline-danger me-1"><i class="fas fa-trash"></i></button>
                                        </form>
                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                data-bs-toggle="modal" data-bs-target="#assignSubjectModal"
                                                onclick="setFacultyCode('<?php echo htmlspecialchars($fac['FACULTY_CODE']); ?>', '<?php echo htmlspecialchars($fac['FACULTY_NAME']); ?>')"
                                                title="Assign Subject">
                                            <i class="fas fa-link"></i> Assign
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted p-4">
                    <i class="fas fa-inbox fa-2x mb-3"></i>
                    <p>No faculty members found</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Subject Assignments -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-link"></i> Subject Assignments
        </div>
        <div class="card-body p-0">
            <?php 
            $assignQuery = "SELECT fs.*, f.FACULTY_NAME, s.SUBJECT_NAME, c.COURSE_NAME 
                           FROM faculty_subjects fs
                           JOIN faculty f ON fs.FACULTY_CODE = f.FACULTY_CODE
                           JOIN subjects s ON fs.SUBJECT_CODE = s.SUBJECT_CODE
                           JOIN course c ON fs.COURSE_CODE = c.COURSE_CODE
                           ORDER BY f.FACULTY_NAME, s.SUBJECT_NAME";
            $assignResult = $conn->query($assignQuery);
            $assignments = [];
            if ($assignResult && $assignResult->num_rows > 0) {
                while ($row = $assignResult->fetch_assoc()) {
                    $assignments[] = $row;
                }
            }
            ?>
            <?php if (!empty($assignments)): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Faculty</th>
                                <th>Subject</th>
                                <th>Course</th>
                                <th>Semester</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignments as $assign): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($assign['FACULTY_NAME']); ?></td>
                                    <td><?php echo htmlspecialchars($assign['SUBJECT_NAME']); ?></td>
                                    <td><?php echo htmlspecialchars($assign['COURSE_NAME']); ?></td>
                                    <td>
                                        <span class="badge bg-info">Sem <?php echo $assign['SEMESTER_NO']; ?></span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted p-4">
                    <p>No subject assignments yet</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Add Faculty Modal -->
<div class="modal fade" id="addFacultyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> Add Faculty Member</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="add_faculty">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Faculty Code *</label>
                        <input type="text" class="form-control" name="faculty_code" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Faculty Name *</label>
                        <input type="text" class="form-control" name="faculty_name" required>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Department *</label>
                        <input type="text" class="form-control" name="department" required>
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

<!-- Edit Faculty Modal -->
<div class="modal fade" id="editFacultyModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <input type="hidden" name="action" value="edit_faculty">
            <input type="hidden" name="faculty_code" id="edit_fac_code">
            <div class="modal-header">
                <h5 class="modal-title">Edit Faculty</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label>Name</label>
                    <input type="text" name="faculty_name" id="edit_fac_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label>Department</label>
                    <input type="text" name="department" id="edit_fac_dept" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-primary">Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Assign Subject Modal -->
<div class="modal fade" id="assignSubjectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-link"></i> Assign Subject to <span id="facultyName"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="action" value="assign_subject">
                <input type="hidden" name="faculty_code" id="modalFacultyCode">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Course *</label>
                        <select class="form-select" name="course_code" id="modalCourse" required onchange="filterSubjects()">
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
                        <select class="form-select" name="semester_no" id="modalSemester" required onchange="filterSubjects()">
                            <option value="">-- Select Semester --</option>
                            <?php foreach (getAllSemesters($conn) as $sem): ?>
                                <option value="<?php echo $sem['SEMESTER_NO']; ?>">
                                    Semester <?php echo $sem['SEMESTER_NO']; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Subject *</label>
                        <select class="form-select" name="subject_code" id="modalSubject" required>
                            <option value="">-- Select Subject --</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Assign</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    const allSubjects = <?php echo json_encode($subjects); ?>;
    
    document.addEventListener('DOMContentLoaded', function () {
        const editFacultyModalEl = document.getElementById('editFacultyModal');
        if (editFacultyModalEl) {
            editFacultyModalEl.addEventListener('show.bs.modal', function (event) {
                const button = event.relatedTarget;
                document.getElementById('edit_fac_code').value = button.dataset.code;
                document.getElementById('edit_fac_name').value = button.dataset.name;
                document.getElementById('edit_fac_dept').value = button.dataset.department;
            });
        }
    });

    // Used by the "Assign" button to populate the assignment modal
    function setFacultyCode(code, name) {
        document.getElementById('modalFacultyCode').value = code;
        document.getElementById('facultyName').textContent = name;
    }
    
    function filterSubjects() {
        const courseCode = document.getElementById('modalCourse').value;
        const semesterNo = document.getElementById('modalSemester').value;
        const subjectSelect = document.getElementById('modalSubject');
        
        subjectSelect.innerHTML = '<option value="">-- Select Subject --</option>';
        
        const filtered = allSubjects.filter(s => 
            s.COURSE_CODE == courseCode && s.SEMESTER_NO == semesterNo
        );
        
        filtered.forEach(subject => {
            const option = document.createElement('option');
            option.value = subject.SUBJECT_CODE;
            option.textContent = subject.SUBJECT_NAME;
            subjectSelect.appendChild(option);
        });
    }
</script>

<?php include '../includes/footer.php'; ?>
