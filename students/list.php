<?php
declare(strict_types=1);
/**
 * Students List Page
 * Display students with filters by course, semester, subject.
 *
 * Access: Admin, Faculty
 */

require_once '../includes/auth_check.php';

requireRole([ROLE_ADMIN, ROLE_FACULTY]);

$pageTitle = 'Student List';

// Get filter parameters
$courseCode = sanitizeInput($_GET['course'] ?? '', 'int'); // Assuming COURSE_CODE is int
$semesterNo = $_GET['semester'] ?? '';
$subjectCode = $_GET['subject'] ?? '';
$searchQuery = $_GET['search'] ?? '';

// Get all courses for filter
$coursesQuery = "SELECT COURSE_CODE, COURSE_NAME FROM course ORDER BY COURSE_NAME";
$coursesResult = executeQuery($conn, $coursesQuery, []);
$courses = [];
if ($coursesResult && $coursesResult->num_rows > 0) {
    while ($row = $coursesResult->fetch_assoc()) {
        $courses[] = $row;
    }
}

// Get subjects for filter
$subjectsQuery = "SELECT DISTINCT SUBJECT_CODE, SUBJECT_NAME FROM subjects ORDER BY SUBJECT_NAME";
$subjectsResult = executeQuery($conn, $subjectsQuery, []);
$subjects = [];
if ($subjectsResult && $subjectsResult->num_rows > 0) {
    while ($row = $subjectsResult->fetch_assoc()) {
        $subjects[] = $row;
    }
}

// Build query to get students
$whereConditions = ["s.STATUS = ?"]; // Always filter active students
$params = [STATUS_ACTIVE];

// Filter by course
if (!empty($courseCode)) {
    $whereConditions[] = "s.COURSE_CODE = ?";
    $params[] = $courseCode;
} else {
    $courseCode = null;
}

// Filter by semester
if (!empty($semesterNo)) {
    $whereConditions[] = "s.SEMESTER_NO = ?";
    $params[] = $semesterNo;
} else {
    $semesterNo = null;
}

// Filter by subject (students enrolled in this subject)
if (!empty($subjectCode)) {
    // Find the course/semester for the subject, then filter students.
    $subjectDetailsQuery = "SELECT COURSE_CODE, SEMESTER_NO FROM subjects WHERE SUBJECT_CODE = ? LIMIT 1";
    $subjectDetailsResult = safeQuery($conn, $subjectDetailsQuery, [$subjectCode]);
    if ($subjectDetailsResult && $subjectDetailsResult->num_rows > 0) {
        $subjectDetails = $subjectDetailsResult->fetch_assoc();
        $whereConditions[] = "s.COURSE_CODE = ?";
        $params[] = $subjectDetails['COURSE_CODE'];
        $whereConditions[] = "s.SEMESTER_NO = ?";
        $params[] = $subjectDetails['SEMESTER_NO'];
    }
}

// Search by name or roll number
if (!empty($searchQuery)) {
    $whereConditions[] = "(s.STUDENT_NAME LIKE ? OR s.BOARD_ROLL_NO LIKE ?)";
    $searchParam = '%' . $searchQuery . '%';
    $params[] = $searchParam;
    $params[] = $searchParam;
} else {
    $searchQuery = null;
}

$whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

$studentsQuery = "SELECT s.*, c.COURSE_NAME
                 FROM student s
                 LEFT JOIN course c ON s.COURSE_CODE = c.COURSE_CODE
                 $whereClause
                 ORDER BY s.STUDENT_NAME
                 LIMIT 100";

$studentsResult = executeQuery($conn, $studentsQuery, $params);
$students = [];
if ($studentsResult && $studentsResult->num_rows > 0) {
    while ($row = $studentsResult->fetch_assoc()) {
        $students[] = $row;
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-users"></i> Student List</h1>
            <p class="text-muted mt-2">View and search students</p>
        </div>
        <?php if (checkRole(ROLE_ADMIN)): ?>
            <a href="<?php echo BASE_URL; ?>admin/dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to Dashboard
            </a>
        <?php endif; ?>
    </div>

    <!-- Filters Card -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-filter"></i> Filter Options
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Course</label>
                    <select class="form-select" name="course">
                        <option value="">All Courses</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo $course['COURSE_CODE']; ?>"
                                    <?php echo ($courseCode == $course['COURSE_CODE']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($course['COURSE_NAME']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-2">
                    <label class="form-label">Semester</label>
                    <select class="form-select" name="semester">
                        <option value="">All Semesters</option>
                        <?php for ($i = 1; $i <= 8; $i++): ?>
                            <option value="<?php echo $i; ?>" <?php echo ($semesterNo == $i) ? 'selected' : ''; ?>>
                                Semester <?php echo $i; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Subject</label>
                    <select class="form-select" name="subject">
                        <option value="">All Subjects</option>
                        <?php foreach ($subjects as $subject): ?>
                            <option value="<?php echo htmlspecialchars($subject['SUBJECT_CODE']); ?>"
                                    <?php echo ($subjectCode == $subject['SUBJECT_CODE']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($subject['SUBJECT_NAME']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label">Search</label>
                    <input type="text" class="form-control" name="search"
                           placeholder="Name or Roll No" value="<?php echo htmlspecialchars($searchQuery); ?>">
                </div>

                <div class="col-md-1">
                    <label class="form-label">&nbsp;</label>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="fas fa-search"></i> Filter
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Students Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fas fa-table"></i> Students (<?php echo count($students); ?>)</span>
            <?php if (!empty($courseCode) || !empty($semesterNo) || !empty($subjectCode) || !empty($searchQuery)): ?>
                <a href="<?php echo $_SERVER['PHP_SELF']; ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="fas fa-times"></i> Clear Filters
                </a>
            <?php endif; ?>
        </div>
        <div class="card-body p-0">
            <?php if (!empty($students)): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>Roll No</th>
                                <th>Student Name</th>
                                <th>Course</th>
                                <th>Semester</th>
                                <th class="text-center">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($students as $student): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($student['BOARD_ROLL_NO']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($student['STUDENT_NAME']); ?></td>
                                    <td><?php echo htmlspecialchars($student['COURSE_NAME'] ?? 'N/A'); ?></td>
                                    <td>Semester <?php echo $student['SEMESTER_NO']; ?></td>
                                    <td class="text-center">
                                        <a href="<?php echo BASE_URL; ?>students/profile.php?roll=<?php echo urlencode($student['BOARD_ROLL_NO']); ?>"
                                           class="btn btn-sm btn-primary">
                                            <i class="fas fa-eye"></i> View Profile
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info m-3">
                    <i class="fas fa-info-circle"></i> No students found matching the criteria.
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>

