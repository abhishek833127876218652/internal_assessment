<?php
/**
 * Admin - Manage Students
 * CRUD operations for students
 */

require_once '../includes/auth_check.php';

requireAdmin();

$pageTitle = 'Manage Students';
$error = '';
$success = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // ADD STUDENT
    if ($_POST['action'] === 'add_student') {
        $rollNo = sanitizeInput($_POST['roll_no'] ?? '', 'string');
        $name = sanitizeInput($_POST['student_name'] ?? '', 'string');
        $courseCode = sanitizeInput($_POST['course_code'] ?? '', 'int');
        $semesterNo = sanitizeInput($_POST['semester_no'] ?? '', 'int');
        $username = sanitizeInput($_POST['username'] ?? '', 'string');
        $password = $_POST['password'] ?? '';

        if (empty($rollNo) || empty($name) || empty($username) || empty($password)) {
            $error = 'Please fill all required fields';
        } else {
            $conn->begin_transaction();
            try {
                // 1. Create User Account
                $hashedPwd = password_hash($password, PASSWORD_DEFAULT);
                $userStmt = $conn->prepare("INSERT INTO user_info (USER_ID, USERNAME, PASSWORD, USER_TYPE) VALUES (?, ?, ?, ?)");
                $userType = ROLE_STUDENT;
                $userStmt->bind_param('ssss', $rollNo, $username, $hashedPwd, $userType);
                $userStmt->execute();

                // 2. Create Student Profile
                $stuStmt = $conn->prepare("INSERT INTO student (BOARD_ROLL_NO, STUDENT_NAME, COURSE_CODE, SEMESTER_NO, USER_ID, STATUS) VALUES (?, ?, ?, ?, ?, 'ACTIVE')");
                $stuStmt->bind_param('ssiis', $rollNo, $name, $courseCode, $semesterNo, $rollNo);
                $stuStmt->execute();

                $conn->commit();
                $success = 'Student added successfully';
                header('Refresh: 1');
            } catch (Exception $e) {
                $conn->rollback();
                $error = 'Error adding student: ' . $e->getMessage();
            }
        }
    }
    // EDIT STUDENT
    elseif ($_POST['action'] === 'edit_student') {
        $rollNo = sanitizeInput($_POST['roll_no'] ?? '', 'string');
        $name = sanitizeInput($_POST['student_name'] ?? '', 'string');
        $courseCode = sanitizeInput($_POST['course_code'] ?? '', 'int');
        $semesterNo = sanitizeInput($_POST['semester_no'] ?? '', 'int');
        $status = sanitizeInput($_POST['status'] ?? 'ACTIVE', 'string');

        $updateQuery = "UPDATE student SET STUDENT_NAME=?, COURSE_CODE=?, SEMESTER_NO=?, STATUS=? WHERE BOARD_ROLL_NO=?";
        $stmt = $conn->prepare($updateQuery);
        $stmt->bind_param('siiss', $name, $courseCode, $semesterNo, $status, $rollNo);
        
        if ($stmt->execute()) {
            $success = 'Student updated successfully';
            header('Refresh: 1');
        } else {
            $error = 'Error updating student: ' . $conn->error;
        }
    }
    // DELETE STUDENT
    elseif ($_POST['action'] === 'delete_student') {
        $rollNo = sanitizeInput($_POST['roll_no'] ?? '', 'string');
        
        $conn->begin_transaction();
        try {
            // Delete from student table
            $delStu = $conn->prepare("DELETE FROM student WHERE BOARD_ROLL_NO = ?");
            $delStu->bind_param('s', $rollNo);
            $delStu->execute();

            // Delete from user_info
            $delUser = $conn->prepare("DELETE FROM user_info WHERE USER_ID = ?");
            $delUser->bind_param('s', $rollNo);
            $delUser->execute();

            $conn->commit();
            $success = 'Student deleted successfully';
            header('Refresh: 1');
        } catch (Exception $e) {
            $conn->rollback();
            $error = 'Error deleting student: ' . $e->getMessage();
        }
    }
}

// Filters
$filterSearch = sanitizeInput($_GET['filter_search'] ?? '', 'string');
$filterCourse = sanitizeInput($_GET['filter_course'] ?? '', 'int');
$filterSem = sanitizeInput($_GET['filter_sem'] ?? '', 'int');
$filterStatus = sanitizeInput($_GET['filter_status'] ?? '', 'string');

$students = [];
$whereClauses = [];
$params = [];
$types = '';

if ($filterSearch) {
    $whereClauses[] = "(s.BOARD_ROLL_NO LIKE ? OR s.STUDENT_NAME LIKE ? OR u.USERNAME LIKE ?)";
    $like = "%{$filterSearch}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}
if ($filterCourse) {
    $whereClauses[] = "s.COURSE_CODE = ?";
    $params[] = $filterCourse;
    $types .= 'i';
}
if ($filterSem) {
    $whereClauses[] = "s.SEMESTER_NO = ?";
    $params[] = $filterSem;
    $types .= 'i';
}
if ($filterStatus) {
    $whereClauses[] = "s.STATUS = ?";
    $params[] = $filterStatus;
    $types .= 's';
}

$where = '';
if (!empty($whereClauses)) {
    $where = 'WHERE ' . implode(' AND ', $whereClauses);
}

$sql = "SELECT s.*, c.COURSE_NAME, u.USERNAME FROM student s LEFT JOIN course c ON s.COURSE_CODE = c.COURSE_CODE LEFT JOIN user_info u ON s.USER_ID = u.USER_ID $where ORDER BY s.BOARD_ROLL_NO DESC LIMIT 100";
$stmt = $conn->prepare($sql);
if ($stmt) {
    if (!empty($params)) {
        $bindParams = array_merge([$types], $params);
        // mysqli::bind_param requires references
        $refs = [];
        foreach ($bindParams as $key => $value) {
            $refs[$key] = &$bindParams[$key];
        }
        call_user_func_array([$stmt, 'bind_param'], $refs);
    }
    if ($stmt->execute()) {
        $res = $stmt->get_result();
        if ($res) {
            $students = $res->fetch_all(MYSQLI_ASSOC);
        }
    }
}

$courses = [];
$cRes = $conn->query("SELECT * FROM course ORDER BY COURSE_NAME");
if ($cRes) $courses = $cRes->fetch_all(MYSQLI_ASSOC);
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0"><i class="fas fa-user-graduate"></i> Manage Students</h1>
        <div>
            <button class="btn btn-primary me-2" type="button" data-bs-toggle="collapse" data-bs-target="#filterCollapse" aria-expanded="false" aria-controls="filterCollapse">
                <i class="fas fa-filter"></i> Filter
            </button>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
                <i class="fas fa-plus"></i> Add Student
            </button>
        </div>
    </div>

    <div class="collapse mb-4 <?php echo ($filterSearch || $filterCourse || $filterSem || $filterStatus) ? 'show' : ''; ?>" id="filterCollapse">
        <div class="card card-body">
            <form method="GET" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Search</label>
                    <input type="text" name="filter_search" class="form-control" placeholder="Roll No / Name / Username" value="<?php echo htmlspecialchars($filterSearch); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Course</label>
                    <select name="filter_course" class="form-select">
                        <option value="">All Courses</option>
                        <?php foreach($courses as $c): ?>
                            <option value="<?php echo $c['COURSE_CODE']; ?>" <?php echo ($filterCourse == $c['COURSE_CODE']) ? 'selected' : ''; ?>><?php echo $c['COURSE_NAME']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Semester</label>
                    <select name="filter_sem" class="form-select">
                        <option value="">All</option>
                        <?php for($i=1; $i<=8; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo ($filterSem == $i) ? 'selected' : ''; ?>><?php echo $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="filter_status" class="form-select">
                        <option value="">All</option>
                        <option value="ACTIVE" <?php echo ($filterStatus === 'ACTIVE') ? 'selected' : ''; ?>>Active</option>
                        <option value="INACTIVE" <?php echo ($filterStatus === 'INACTIVE') ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary">Apply</button>
                    <a href="manage_students.php" class="btn btn-outline-secondary">Clear</a>
                </div>
            </form>
        </div>
    </div>

    <?php if ($error): ?><div class="alert alert-danger"><?php echo $error; ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th>Roll No</th>
                            <th>Name</th>
                            <th>Course</th>
                            <th>Sem</th>
                            <th>Status</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $s): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($s['BOARD_ROLL_NO']); ?></td>
                            <td>
                                <strong><?php echo htmlspecialchars($s['STUDENT_NAME']); ?></strong><br>
                                <small class="text-muted">@<?php echo htmlspecialchars($s['USERNAME']); ?></small>
                            </td>
                            <td><?php echo htmlspecialchars($s['COURSE_NAME']); ?></td>
                            <td><?php echo $s['SEMESTER_NO']; ?></td>
                            <td><span class="badge bg-<?php echo $s['STATUS'] == 'ACTIVE' ? 'success' : 'secondary'; ?>"><?php echo $s['STATUS']; ?></span></td>
                            <td class="text-end">
                                <button class="btn btn-sm btn-outline-primary me-1" 
                                        onclick='editStudent(<?php echo json_encode($s); ?>)'>
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form method="POST" class="d-inline" onsubmit="return confirm('Delete this student?');">
                                    <input type="hidden" name="action" value="delete_student">
                                    <input type="hidden" name="roll_no" value="<?php echo $s['BOARD_ROLL_NO']; ?>">
                                    <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addStudentModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <form class="modal-content" method="POST">
            <input type="hidden" name="action" value="add_student">
            <div class="modal-header">
                <h5 class="modal-title">Add New Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row">
                <div class="col-md-6 mb-3">
                    <label>Roll No *</label>
                    <input type="text" name="roll_no" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Full Name *</label>
                    <input type="text" name="student_name" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Course *</label>
                    <select name="course_code" class="form-select" required>
                        <?php foreach($courses as $c): ?>
                            <option value="<?php echo $c['COURSE_CODE']; ?>"><?php echo $c['COURSE_NAME']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Semester *</label>
                    <select name="semester_no" class="form-select" required>
                        <?php for($i=1; $i<=8; $i++): echo "<option value='$i'>$i</option>"; endfor; ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Username *</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="col-md-6 mb-3">
                    <label>Password *</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-primary">Save Student</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editStudentModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <input type="hidden" name="action" value="edit_student">
            <input type="hidden" name="roll_no" id="edit_roll_no">
            <div class="modal-header">
                <h5 class="modal-title">Edit Student</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3"><label>Name</label><input type="text" name="student_name" id="edit_name" class="form-control" required></div>
                <div class="mb-3"><label>Course</label>
                    <select name="course_code" id="edit_course" class="form-select" required>
                        <?php foreach($courses as $c): ?><option value="<?php echo $c['COURSE_CODE']; ?>"><?php echo $c['COURSE_NAME']; ?></option><?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3"><label>Semester</label>
                    <select name="semester_no" id="edit_sem" class="form-select" required><?php for($i=1; $i<=8; $i++): echo "<option value='$i'>$i</option>"; endfor; ?></select>
                </div>
                <div class="mb-3"><label>Status</label><select name="status" id="edit_status" class="form-select"><option value="ACTIVE">Active</option><option value="INACTIVE">Inactive</option></select></div>
            </div>
            <div class="modal-footer"><button class="btn btn-primary">Update</button></div>
        </form>
    </div>
</div>

<script>
function editStudent(data) {
    document.getElementById('edit_roll_no').value = data.BOARD_ROLL_NO;
    document.getElementById('edit_name').value = data.STUDENT_NAME;
    document.getElementById('edit_course').value = data.COURSE_CODE;
    document.getElementById('edit_sem').value = data.SEMESTER_NO;
    document.getElementById('edit_status').value = data.STATUS;
    new bootstrap.Modal(document.getElementById('editStudentModal')).show();
}
</script>
<?php include '../includes/footer.php'; ?>