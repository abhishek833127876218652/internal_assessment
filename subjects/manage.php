<?php
/**
 * Subject Management
 * View subjects and assign faculty (for Admin)
 * View assigned subjects (for Faculty)
 */

require_once '../includes/auth_check.php';

requireRole([ROLE_ADMIN, ROLE_FACULTY]);

$pageTitle = 'Manage Subjects';

$facultyCode = null;
if (checkRole(ROLE_FACULTY)) {
    $facultyCode = getFacultyCodeByUserId($conn, $_SESSION['user_id']);
}

// Flash messages
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);

// Get subjects based on role
if (checkRole(ROLE_FACULTY) && $facultyCode) {
    // Faculty sees only their assigned subjects
    $subjects = getFacultySubjects($conn, $facultyCode);
} else {
    // Admin sees all subjects, with student counts included efficiently
    $subjectsQuery = "SELECT s.*, c.COURSE_NAME,
                        (SELECT COUNT(DISTINCT st.BOARD_ROLL_NO) 
                         FROM student st 
                         WHERE st.COURSE_CODE = s.COURSE_CODE 
                         AND st.SEMESTER_NO = s.SEMESTER_NO 
                         AND st.STATUS = ?) as student_count
                      FROM subjects s 
                      LEFT JOIN course c ON s.COURSE_CODE = c.COURSE_CODE
                      ORDER BY c.COURSE_NAME, s.SEMESTER_NO, s.SUBJECT_NAME";
    $subjects = fetchAll($conn, $subjectsQuery, [STATUS_ACTIVE]);
}

// Get all faculty for admin
$facultyList = [];
if (checkRole(ROLE_ADMIN)) {
    $facultyQuery = "SELECT FACULTY_CODE, FACULTY_NAME FROM faculty ORDER BY FACULTY_NAME";
    $facultyList = fetchAll($conn, $facultyQuery);
}

// Handle assign faculty to subject (Admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_faculty']) && checkRole(ROLE_ADMIN)) {
    $subjectCode = sanitizeInput($_POST['subject_code'] ?? '', 'string');
    $facultyCodeAssign = sanitizeInput($_POST['faculty_code'] ?? '', 'string');
    $courseCode = sanitizeInput($_POST['course_code'] ?? '', 'int');
    $semesterNo = sanitizeInput($_POST['semester_no'] ?? '', 'int');
    
    if (empty($subjectCode) || empty($facultyCodeAssign) || !$courseCode || !$semesterNo) {
        $_SESSION['error'] = 'Please fill all fields';
    } else {
        // Check if assignment already exists
        $checkResult = fetchOne($conn, "SELECT 1 FROM faculty_subjects WHERE FACULTY_CODE = ? AND SUBJECT_CODE = ? AND COURSE_CODE = ? AND SEMESTER_NO = ?", [$facultyCodeAssign, $subjectCode, $courseCode, $semesterNo]);
        
        if ($checkResult) {
            $_SESSION['error'] = 'Faculty is already assigned to this subject';
        } else {
            $insertQuery = "INSERT INTO faculty_subjects (FACULTY_CODE, SUBJECT_CODE, COURSE_CODE, SEMESTER_NO) 
                           VALUES (?, ?, ?, ?)";
            if (safeQuery($conn, $insertQuery, [$facultyCodeAssign, $subjectCode, $courseCode, $semesterNo])) {
                $_SESSION['success'] = 'Faculty assigned successfully';
            } else {
                $_SESSION['error'] = 'Error assigning faculty: ' . $conn->error;
            }
        }
    }
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0">
                <i class="fas fa-book"></i> 
                <?php echo checkRole(ROLE_FACULTY) ? 'My Subjects' : 'Manage Subjects'; ?>
            </h1>
            <p class="text-muted mt-2">
                <?php echo checkRole(ROLE_FACULTY) 
                    ? 'View your assigned subjects and student lists' 
                    : 'View subjects and assign faculty'; ?>
            </p>
        </div>
        <?php if (checkRole(ROLE_ADMIN)): ?>
            <a href="<?php echo BASE_URL; ?>admin/manage_subjects.php" class="btn btn-primary">
                <i class="fas fa-cog"></i> Add/Edit Subjects
            </a>
        <?php endif; ?>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="fas fa-exclamation-circle"></i> <?php echo e($error); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="fas fa-check-circle"></i> <?php echo e($success); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Subjects List -->
    <div class="row">
        <?php foreach ($subjects as $subject): ?>
            <div class="col-md-6 col-lg-4 mb-4">
                <div class="card h-100">
                    <div class="card-header">
                        <h6 class="mb-0">
                            <i class="fas fa-book"></i> <?php echo e($subject['SUBJECT_NAME']); ?>
                        </h6>
                    </div>
                    <div class="card-body">
                        <p class="mb-2">
                            <strong>Code:</strong> <?php echo e($subject['SUBJECT_CODE']); ?>
                        </p>
                        <p class="mb-2">
                            <strong>Course:</strong> <?php echo e($subject['COURSE_NAME'] ?? 'N/A'); ?>
                        </p>
                        <p class="mb-2">
                            <strong>Semester:</strong> <?php echo $subject['SEMESTER_NO']; ?>
                        </p>
                        <p class="mb-3">
                            <strong>Students:</strong> 
                            <span class="badge bg-primary"><?php echo (int)($subject['student_count'] ?? 0); ?></span>
                        </p>
                        
                        <?php if (checkRole(ROLE_FACULTY)): ?>
                            <div class="d-grid gap-2">
                                <a href="<?php echo BASE_URL; ?>marks/class_test/enter.php?subject=<?php echo urlencode($subject['SUBJECT_CODE']); ?>&course=<?php echo urlencode($subject['COURSE_CODE']); ?>&semester=<?php echo urlencode($subject['SEMESTER_NO']); ?>"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-pencil"></i> Enter Marks
                                </a>
                                <a href="<?php echo BASE_URL; ?>marks/calculate/auto_calculate.php?subject=<?php echo urlencode($subject['SUBJECT_CODE']); ?>" 
                                   class="btn btn-sm btn-outline-success">
                                    <i class="fas fa-calculator"></i> Calculate IA
                                </a>
                                <a href="<?php echo BASE_URL; ?>students/list.php?course=<?php echo urlencode($subject['COURSE_CODE']); ?>&semester=<?php echo urlencode($subject['SEMESTER_NO']); ?>&subject=<?php echo urlencode($subject['SUBJECT_CODE']); ?>"
                                   class="btn btn-sm btn-outline-info">
                                    <i class="fas fa-users"></i> View Students
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (empty($subjects)): ?>
        <div class="alert alert-info">
            <i class="fas fa-info-circle"></i> 
            <?php echo checkRole(ROLE_FACULTY) 
                ? 'No subjects assigned to you yet.' 
                : 'No subjects found.'; ?>
        </div>
    <?php endif; ?>
</div>

<?php if (checkRole(ROLE_ADMIN)): ?>
<!-- Assign Faculty Modal -->
<div class="modal fade" id="assignFacultyModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-user-plus"></i> Assign Faculty to Subject</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="assign_faculty" value="1">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Subject *</label>
                        <select class="form-select" name="subject_code" id="modal_subject_code" required>
                            <option value="">-- Select Subject --</option>
                            <?php foreach (fetchAll($conn, "SELECT s.*, c.COURSE_NAME FROM subjects s LEFT JOIN course c ON s.COURSE_CODE = c.COURSE_CODE ORDER BY c.COURSE_NAME, s.SUBJECT_NAME") as $subject_item): ?>
                                <option value="<?php echo eAttr($subject_item['SUBJECT_CODE']); ?>"
                                        data-course="<?php echo eAttr($subject_item['COURSE_CODE']); ?>"
                                        data-semester="<?php echo eAttr($subject_item['SEMESTER_NO']); ?>">
                                    <?php echo e($subject_item['COURSE_NAME'] . ' - Sem ' . $subject_item['SEMESTER_NO'] . ' - ' . $subject_item['SUBJECT_NAME']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Faculty *</label>
                        <select class="form-select" name="faculty_code" required>
                            <option value="">-- Select Faculty --</option>
                            <?php foreach ($facultyList as $faculty): ?>
                                <option value="<?php echo eAttr($faculty['FACULTY_CODE']); ?>">
                                    <?php echo e($faculty['FACULTY_NAME']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <input type="hidden" name="course_code" id="modal_course_code">
                    <input type="hidden" name="semester_no" id="modal_semester_no">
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
    document.getElementById('modal_subject_code').addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        document.getElementById('modal_course_code').value = selectedOption.getAttribute('data-course');
        document.getElementById('modal_semester_no').value = selectedOption.getAttribute('data-semester');
    });
</script>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
