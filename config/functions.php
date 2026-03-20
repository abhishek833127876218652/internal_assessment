<?php
declare(strict_types=1);
/**
 * Core Application Functions
 */

require_once __DIR__ . '/database.php';
require_once __DIR__ . '/constants.php';

/**
 * Calculate IA marks based on component marks
 * 
 * @param float $classTestMarks Best class test mark (out of 4)
 * @param float $houseTestMarks House test mark (out of 16)
 * @param float $attendanceMarks Attendance mark (out of 8)
 * @param float $assignmentMarks Assignment marks (out of 8)
 * @return float Total IA marks (max 40)
 */
function calculateTotalIA($classTestMarks = 0, $houseTestMarks = 0, $attendanceMarks = 0, $assignmentMarks = 0) {
    $total = $classTestMarks + $houseTestMarks + $attendanceMarks + $assignmentMarks;
    return min($total, TOTAL_IA_MARKS);
}

/**
 * Calculate class test IA marks (best of two tests)
 * 
 * @param int $test1Marks First test marks (out of 30)
 * @param int $test2Marks Second test marks (out of 30)
 * @return float IA marks for class test (out of 4)
 */
function calculateClassTestIA($test1Marks, $test2Marks) {
    $test1IA = ($test1Marks / MAX_CLASS_TEST) * 4;
    $test2IA = ($test2Marks / MAX_CLASS_TEST) * 4;
    return max($test1IA, $test2IA);
}

/**
 * Calculate house test IA marks
 * 
 * @param int $houseTestMarks House test marks (out of 60)
 * @return float IA marks for house test (out of 16)
 */
function calculateHouseTestIA($houseTestMarks) {
    return ($houseTestMarks / MAX_HOUSE_TEST) * 16;
}

/**
 * Calculate attendance IA marks
 * 
 * @param int $lecturesAttended Number of lectures attended
 * @param int $totalLectures Total lectures scheduled
 * @return float IA marks for attendance (out of 8)
 */
function calculateAttendanceIA($lecturesAttended, $totalLectures = TOTAL_LECTURES) {
    if ($totalLectures == 0) return 0;
    $percentage = ($lecturesAttended / $totalLectures) * 100;
    return ($percentage / 100) * 8;
}

/**
 * Calculate assignment IA marks
 * 
 * @param int $assignment1Marks Assignment 1 marks
 * @param int $assignment1Max Assignment 1 max marks
 * @param int $assignment2Marks Assignment 2 marks
 * @param int $assignment2Max Assignment 2 max marks
 * @return float Total IA marks for assignments (out of 8)
 */
function calculateAssignmentIA($assignment1Marks, $assignment1Max, $assignment2Marks, $assignment2Max) {
    $assign1IA = ($assignment1Marks / $assignment1Max) * 4;
    $assign2IA = ($assignment2Marks / $assignment2Max) * 4;
    return min($assign1IA + $assign2IA, ASSIGNMENT_MARKS);
}

/**
 * Get grade based on marks using HP Board system
 * 
 * @param float $marks Student marks
 * @param float $maxMarks Maximum marks
 * @return string Grade (A+, A, B+, B, C+, C, D, F)
 */
function getGradeForIA($marks, $maxMarks = TOTAL_IA_MARKS) {
    if ($maxMarks == 0) return 'NG';
    
    $percentage = ($marks * 100) / $maxMarks;
    
    if ($percentage >= 90) return 'A+';
    elseif ($percentage >= 80) return 'A';
    elseif ($percentage >= 70) return 'B+';
    elseif ($percentage >= 60) return 'B';
    elseif ($percentage >= 50) return 'C+';
    elseif ($percentage >= 40) return 'C';
    elseif ($percentage >= 33) return 'D';
    else return 'F';
}

/**
 * Check if value is positive number
 * 
 * @param mixed $value Value to check
 * @return bool
 */
function isPositiveNumber($value) {
    return is_numeric($value) && $value >= 0;
}

/**
 * Validate and sanitize input
 * 
 * @param mixed $input Input value
 * @param string $type Input type (string, int, float, email)
 * @return mixed Sanitized value or false
 */
function sanitizeInput($data, $type = 'string') {
    $data = trim($data);
    switch ($type) {
        case 'string':
            return $data;
        case 'int':
            return filter_var($data, FILTER_VALIDATE_INT);
        case 'float':
            return filter_var($data, FILTER_VALIDATE_FLOAT);
        case 'email':
            return filter_var($data, FILTER_VALIDATE_EMAIL);
        default:
            return false;
    }
}

/**
 * Enhanced output escaping for HTML content
 * @param string|null $string
 * @return string
 */
function e(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Enhanced output escaping for HTML attributes
 * @param string|null $string
 * @return string
 */
function eAttr(?string $string): string {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Enhanced output escaping for JavaScript contexts
 * @param mixed $data
 * @return string
 */
function eJs($data): string {
    return json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}

/**
 * Safe query execution with prepared statements.
 *
 * @param mysqli $conn The database connection.
 * @param string $sql The SQL query with ? placeholders.
 * @param array $params Parameters to bind
 * @return mysqli_result|bool Query result or boolean for INSERT/UPDATE/DELETE.
 */
function safeQuery($conn, $sql, $params = []) {
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        return false;
    }

    if (!empty($params)) {
        $types = '';
        foreach ($params as $param) {
            if (is_int($param)) $types .= 'i';
            elseif (is_float($param)) $types .= 'd';
            else $types .= 's';
        }
        $stmt->bind_param($types, ...$params);
    }

    if (!$stmt->execute()) {
        error_log("Execute failed: " . $stmt->error);
        $stmt->close();
        return false;
    }

    $result = $stmt->get_result();
    $stmt->close();
    return $result;
}

/**
 * Get a single row from the database.
 *
 * @param mysqli $conn
 * @param string $sql
 * @param array $params
 * @return array|null
 */
function fetchOne($conn, $sql, $params = []) {
    $result = safeQuery($conn, $sql, $params);
    return ($result && $result->num_rows > 0) ? $result->fetch_assoc() : null;
}

/**
 * Get all rows from the database.
 *
 * @param mysqli $conn
 * @param string $sql
 * @param array $params
 * @return array
 */
function fetchAll($conn, $sql, $params = []) {
    $result = safeQuery($conn, $sql, $params);
    $rows = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
    }
    return $rows;
}

/**
 * Execute a database query with prepared statements
 * Alias for safeQuery function for backwards compatibility
 *
 * @param mysqli $conn The database connection
 * @param string $sql The SQL query with ? placeholders
 * @param array $params Array of parameters to bind
 * @return mysqli_result|bool Query result or false on error
 */
function executeQuery($conn, $sql, $params = []) {
    return safeQuery($conn, $sql, $params);
}

/**
 * Get current logged-in user ID from session
 *
 * @return string|null User ID from session or null if not logged in
 */
function getCurrentUserId() {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Get current logged-in user's name from session
 *
 * @return string|null User name from session or null if not logged in
 */
function getCurrentUserName() {
    // Support both `username` and legacy `user_name` session keys
    if (isset($_SESSION['username'])) return $_SESSION['username'];
    if (isset($_SESSION['user_name'])) return $_SESSION['user_name'];
    return 'Guest';
}

/**
 * Get student's roll number by user ID
 *
 * @param mysqli $conn The database connection
 * @param string $userId The user ID to search for
 * @return string|null Student roll number or null if not found
 */
function getStudentRollByUserId($conn, $userId) {
    $query = "SELECT BOARD_ROLL_NO FROM student WHERE USER_ID = ? LIMIT 1";
    $result = safeQuery($conn, $query, [$userId]);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['BOARD_ROLL_NO'];
    }
    return null;
}

/**
 * Get faculty code by user ID
 *
 * @param mysqli $conn The database connection
 * @param string $userId The user ID to search for
 * @return string|null Faculty code or null if not found
 */
function getFacultyCodeByUserId($conn, $userId) {
    $query = "SELECT FACULTY_CODE FROM faculty WHERE USER_ID = ? LIMIT 1";
    $result = safeQuery($conn, $query, [$userId]);
    
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        return $row['FACULTY_CODE'];
    }
    return null;
}

/**
 * Format marks for display (ensure 2 decimal places)
 *
 * @param float|int $marks The marks value to format
 * @return string Formatted marks value
 */
function formatMarks($marks) {
    if (!is_numeric($marks)) {
        return '0.00';
    }
    return number_format((float)$marks, 2, '.', '');
}

/**
 * Validate marks against maximum allowed
 *
 * @param float|int $marks The marks obtained
 * @param float|int $maxMarks The maximum marks allowed
 * @return bool True if marks are valid, false otherwise
 */
function validateMarks($marks, $maxMarks) {
    return is_numeric($marks) && is_numeric($maxMarks) && 
           $marks >= 0 && $marks <= $maxMarks && $maxMarks > 0;
}

/**
 * Get all students for a subject (by subject code)
 * Fetches active students enrolled in the subject
 *
 * @param mysqli $conn The database connection
 * @param string $subjectCode The subject code to fetch students for
 * @return array Array of students with roll, name, and course details
 */
function getStudentsBySubject($conn, $subjectCode) {
    $query = "SELECT s.BOARD_ROLL_NO, s.STUDENT_NAME, s.FATHER_NAME, c.COURSE_NAME, s.SEMESTER_NO
              FROM student s
              JOIN course c ON s.COURSE_CODE = c.COURSE_CODE
              JOIN subjects sub ON s.COURSE_CODE = sub.COURSE_CODE 
                               AND s.SEMESTER_NO = sub.SEMESTER_NO
              WHERE sub.SUBJECT_CODE = ?
              AND s.STATUS = 'ACTIVE'
              ORDER BY s.STUDENT_NAME";
    
    return fetchAll($conn, $query, [$subjectCode]);
}

/**
 * Get all students for a faculty's subject
 * Fetches active students assigned to faculty for specific subject
 *
 * @param mysqli $conn The database connection
 * @param string $facultyCode The faculty code
 * @param string $subjectCode The subject code
 * @return array Array of students assigned to this faculty-subject combination
 */
function getStudentsByFaculty($conn, $facultyCode, $subjectCode) {
    $query = "SELECT DISTINCT s.BOARD_ROLL_NO, s.STUDENT_NAME, s.FATHER_NAME, c.COURSE_NAME
              FROM student s
              JOIN course c ON s.COURSE_CODE = c.COURSE_CODE
              JOIN faculty_subjects fs ON s.COURSE_CODE = fs.COURSE_CODE 
                                       AND s.SEMESTER_NO = fs.SEMESTER_NO
              WHERE fs.FACULTY_CODE = ? 
              AND fs.SUBJECT_CODE = ?
              AND s.STATUS = 'ACTIVE'
              ORDER BY s.STUDENT_NAME";
    
    return fetchAll($conn, $query, [$facultyCode, $subjectCode]);
}

/**
 * Get student details
 * 
 * @param string $rollNo Student board roll number
 * @return array|false Student details
 */
function getStudentDetails($conn, $rollNo) {
    $query = "SELECT s.*, c.COURSE_NAME 
              FROM student s 
              LEFT JOIN course c ON s.COURSE_CODE = c.COURSE_CODE 
              WHERE s.BOARD_ROLL_NO = ?";

    return fetchOne($conn, $query, [$rollNo]);
}

/**
 * Get faculty subjects
 * 
 * @param string $facultyCode Faculty code
 * @return array Faculty subjects
 */
function getFacultySubjects($conn, $facultyCode) {
    // Includes student count to prevent N+1 queries later
    $query = "SELECT fs.*, s.SUBJECT_NAME, c.COURSE_NAME, f.FACULTY_NAME,
                (SELECT COUNT(DISTINCT st.BOARD_ROLL_NO) 
                 FROM student st 
                 WHERE st.COURSE_CODE = fs.COURSE_CODE 
                 AND st.SEMESTER_NO = fs.SEMESTER_NO 
                 AND st.STATUS = ?) as student_count
              FROM faculty_subjects fs
              JOIN subjects s ON fs.SUBJECT_CODE = s.SUBJECT_CODE
              JOIN course c ON fs.COURSE_CODE = c.COURSE_CODE
              JOIN faculty f ON fs.FACULTY_CODE = f.FACULTY_CODE
              WHERE fs.FACULTY_CODE = ?
              ORDER BY c.COURSE_CODE, fs.SEMESTER_NO";
    return fetchAll($conn, $query, [STATUS_ACTIVE, $facultyCode]);
}

/**
 * Get course students
 * 
 * @param int $courseCode Course code
 * @param int $semesterNo Semester number
 * @param string $filterSubject Optional subject code filter
 * @return array<array<string, mixed>> Students list
 */
function getCourseStudents($conn, $courseCode, $semesterNo, $filterSubject = null) {
    $query = "SELECT s.*, c.COURSE_NAME 
              FROM student s
              JOIN course c ON s.COURSE_CODE = c.COURSE_CODE
              WHERE s.COURSE_CODE = ? AND s.SEMESTER_NO = ? AND s.STATUS = ?
              ORDER BY s.STUDENT_NAME";

    return fetchAll($conn, $query, [$courseCode, $semesterNo, STATUS_ACTIVE]);
}

/**
 * Get student internal assessment
 * 
 * @param string $rollNo Student roll number
 * @param string $subjectCode Subject code
 * @param int $semesterNo Semester number
 * @return array|false Assessment details
 */
function getStudentAssessment($conn, $rollNo, $subjectCode, $semesterNo) {
    $query = "SELECT * FROM student_internal_assessment 
              WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ? AND SEMESTER_NO = ?";

    return fetchOne($conn, $query, [$rollNo, $subjectCode, $semesterNo]);
}

/**
 * Save/Update student assessment
 * 
 * @param array $data Assessment data
 * @return bool Success status
 */
function saveAssessment(mysqli $conn, array $data): bool {
    // Check if record exists
    $checkQuery = "SELECT ASSESSMENT_ID FROM student_internal_assessment 
                   WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ? AND SEMESTER_NO = ?";
    
    $existing = fetchOne($conn, $checkQuery, [
        $data['board_roll_no'],
        $data['subject_code'],
        $data['semester_no']
    ]);
    
    $totalMarks = calculateTotalIA(
        $data['class_test_marks'] ?? 0,
        $data['house_test_marks'] ?? 0,
        $data['attendance_marks'] ?? 0,
        $data['assignment_marks'] ?? 0
    );
    
    if ($existing) {
        // Update existing record
        $updateQuery = "UPDATE student_internal_assessment SET
                        CLASS_TEST_MARKS = ?,
                        HOUSE_TEST_MARKS = ?,
                        ATTENDANCE_MARKS = ?,
                        ASSIGNMENT_MARKS = ?,
                        TOTAL_MARKS = ?,
                        CALCULATION_DATE = ?,
                        UPDATED_AT = CURRENT_TIMESTAMP
                        WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ? AND SEMESTER_NO = ?";
        
        $params = [
            $data['class_test_marks'] ?? 0,
            $data['house_test_marks'] ?? 0,
            $data['attendance_marks'] ?? 0,
            $data['assignment_marks'] ?? 0,
            $totalMarks,
            date('Y-m-d'),
            $data['board_roll_no'],
            $data['subject_code'],
            $data['semester_no']
        ];
        
        return safeQuery($conn, $updateQuery, $params) !== false;
    } else {
        // Insert new record
        $insertQuery = "INSERT INTO student_internal_assessment 
                        (BOARD_ROLL_NO, SUBJECT_CODE, CLASS_TEST_MARKS, HOUSE_TEST_MARKS, 
                         ATTENDANCE_MARKS, ASSIGNMENT_MARKS, TOTAL_MARKS, SEMESTER_NO, 
                         CALCULATION_DATE, CREATED_AT, INTERNAL_TYPE, TEST_COMPONENT,
                         ASSIGNMENT_COMPONENT, ATTENDANCE_COMPONENT, IS_HOUSE_TEST_INCLUDED, TEST_SCHEME)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP, ?, ?, ?, ?, ?, ?)";
        
        $params = [
            $data['board_roll_no'],
            $data['subject_code'],
            $data['class_test_marks'] ?? 0,
            $data['house_test_marks'] ?? 0,
            $data['attendance_marks'] ?? 0,
            $data['assignment_marks'] ?? 0,
            $totalMarks,
            $data['semester_no'],
            date('Y-m-d'),
            $data['internal_type'] ?? ASSESSMENT_THEORY,
            $data['test_component'] ?? 0,
            $data['assignment_component'] ?? 0,
            $data['attendance_component'] ?? 0,
            $data['is_house_test_included'] ?? 1,
            SCHEME_BEST_OF_TESTS
        ];
        
        return safeQuery($conn, $insertQuery, $params) !== false;
    }
}

/**
 * Calculate all IA components for a student in a subject with validation
 * @param mysqli $conn
 * @param string $rollNo
 * @param string $subjectCode
 * @return array
 */
function calculateStudentIA($conn, $rollNo, $subjectCode) {
    // Get subject info
    $subject = fetchOne($conn, "SELECT * FROM subjects WHERE SUBJECT_CODE = ?", [$subjectCode]);
    if (!$subject) return ['error' => 'Subject not found'];

    // Get student info
    $student = fetchOne($conn, "SELECT * FROM student WHERE BOARD_ROLL_NO = ?", [$rollNo]);
    if (!$student) return ['error' => 'Student not found'];

    // Class tests (best of two)
    $tests = fetchAll($conn,
        "SELECT MARKS_OBTAINED FROM student_class_test 
         WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ?
         ORDER BY MARKS_OBTAINED DESC LIMIT 2",
        [$rollNo, $subjectCode]
    );

    $testMarks = array_column($tests, 'MARKS_OBTAINED');
    $test1 = $testMarks[0] ?? 0;
    $test2 = $testMarks[1] ?? 0;
    $classTestIA = calculateClassTestIA($test1, $test2);

    // House test
    $houseTest = fetchOne($conn,
        "SELECT MARKS_OBTAINED FROM house_test 
         WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ?",
        [$rollNo, $subjectCode]
    );
    $houseTestIA = calculateHouseTestIA($houseTest['MARKS_OBTAINED'] ?? 0);

    // Attendance
    $attendance = fetchOne($conn,
        "SELECT LECTURES_ATTENDED, TOTAL_LECTURES_SCHEDULED 
         FROM student_attendance 
         WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ?",
        [$rollNo, $subjectCode]
    );
    $attended = $attendance['LECTURES_ATTENDED'] ?? 0;
    $total = $attendance['TOTAL_LECTURES_SCHEDULED'] ?? TOTAL_LECTURES;
    $attendanceIA = calculateAttendanceIA($attended, $total);

    // Assignments
    $assignments = fetchAll($conn,
        "SELECT MARKS_OBTAINED, MAX_MARKS FROM student_assignments 
         WHERE BOARD_ROLL_NO = ? AND SUBJECT_CODE = ?
         ORDER BY ASSIGNMENT_SEQUENCE LIMIT 2",
        [$rollNo, $subjectCode]
    );

    $assign1 = $assignments[0] ?? null;
    $assign2 = $assignments[1] ?? null;
    $assignmentIA = calculateAssignmentIA(
        $assign1['MARKS_OBTAINED'] ?? 0,
        $assign1['MAX_MARKS'] ?? 10, // Assuming a default max if not set
        $assign2['MARKS_OBTAINED'] ?? 0,
        $assign2['MAX_MARKS'] ?? 10
    );

    $totalIA = calculateTotalIA($classTestIA, $houseTestIA, $attendanceIA, $assignmentIA);

    return [
        'class_test' => round($classTestIA, 2),
        'house_test' => round($houseTestIA, 2),
        'attendance' => round($attendanceIA, 2),
        'assignment' => round($assignmentIA, 2),
        'total' => round($totalIA, 2),
        'grade' => getGradeForIA($totalIA)
    ];
}

/**
 * Format date to display format
 * 
 * @param string $date Date string
 * @return string Formatted date
 */
function formatDate($date) {
    if (empty($date)) return 'N/A';
    return date('d-m-Y', strtotime($date));
}

/**
 * Get all courses
 * 
 * @return array Courses list
 */
function getAllCourses($conn) {
    $query = "SELECT COURSE_CODE, COURSE_NAME FROM course ORDER BY COURSE_NAME";
    return fetchAll($conn, $query);
}

/**
 * Get all semesters
 * @return array Semesters list
 */
function getAllSemesters($conn) {
    // Since there's no semester table, return standard semesters 1-6
    $semesters = [];
    for ($i = 1; $i <= 6; $i++) {
        $semesters[] = ['SEMESTER_NO' => $i];
    }
    return $semesters;
}

/**
 * Check if user has admin role
 * @return bool
 */
function isAdmin() {
    return checkRole(ROLE_ADMIN);
}

/**
 * Check if user has faculty role
 * @return bool
 */
function isFaculty() {
    return checkRole(ROLE_FACULTY);
}

/**
 * Check if user has student role
 * @return bool
 */
function isStudent() {
    return checkRole(ROLE_STUDENT);
}

/**
 * Get user role from session
 * @return string|null
 */
function getUserRole() {
    return $_SESSION['user_type'] ?? null;
}

/**
 * Redirect to login page
 * @param string $message Optional error message
 */
function redirectToLogin($message = '') {
    $url = BASE_URL . 'login.php';
    if (!empty($message)) {
        $url .= '?error=' . urlencode($message);
    }
    header('Location: ' . $url);
    exit;
}

/**
 * Redirect to dashboard based on user role
 */
function redirectToDashboard() {
    if (checkRole(ROLE_ADMIN)) {
        header('Location: ' . BASE_URL . 'admin/dashboard.php');
    } elseif (checkRole(ROLE_FACULTY)) {
        header('Location: ' . BASE_URL . 'faculty/dashboard.php');
    } else {
        header('Location: ' . BASE_URL . 'student/dashboard.php');
    }
    exit;
}

/**
 * Get subjects by course and semester
 * @param mysqli $conn
 * @param int $courseCode
 * @param int $semesterNo
 * @return array
 */
function getSubjectsByCourse($conn, $courseCode, $semesterNo) {
    $query = "SELECT * FROM subjects WHERE COURSE_CODE = ? AND SEMESTER_NO = ? ORDER BY SUBJECT_NAME";
    return fetchAll($conn, $query, [$courseCode, $semesterNo]);
}

/**
 * Get all faculty members
 * @param mysqli $conn
 * @return array
 */
function getAllFaculty($conn) {
    $query = "SELECT * FROM faculty ORDER BY FACULTY_NAME";
    return fetchAll($conn, $query);
}

/**
 * Get faculty by code
 * @param mysqli $conn
 * @param string $facultyCode
 * @return array|null
 */
function getFacultyByCode($conn, $facultyCode) {
    $query = "SELECT * FROM faculty WHERE FACULTY_CODE = ?";
    return fetchOne($conn, $query, [$facultyCode]);
}

/**
 * Get course by code
 * @param mysqli $conn
 * @param int $courseCode
 * @return array|null
 */
function getCourseByCode($conn, $courseCode) {
    $query = "SELECT * FROM course WHERE COURSE_CODE = ?";
    return fetchOne($conn, $query, [$courseCode]);
}

/**
 * Get subject by code
 * @param mysqli $conn
 * @param string $subjectCode
 * @return array|null
 */
function getSubjectByCode($conn, $subjectCode) {
    $query = "SELECT * FROM subjects WHERE SUBJECT_CODE = ?";
    return fetchOne($conn, $query, [$subjectCode]);
}

/**
 * Check if student exists
 * @param mysqli $conn
 * @param string $rollNo
 * @return bool
 */
function studentExists($conn, $rollNo) {
    $query = "SELECT 1 FROM student WHERE BOARD_ROLL_NO = ?";
    $result = fetchOne($conn, $query, [$rollNo]);
    return $result !== null;
}

/**
 * Check if faculty exists
 * @param mysqli $conn
 * @param string $facultyCode
 * @return bool
 */
function facultyExists($conn, $facultyCode) {
    $query = "SELECT 1 FROM faculty WHERE FACULTY_CODE = ?";
    $result = fetchOne($conn, $query, [$facultyCode]);
    return $result !== null;
}

/**
 * Check if course exists
 * @param mysqli $conn
 * @param int $courseCode
 * @return bool
 */
function courseExists($conn, $courseCode) {
    $query = "SELECT 1 FROM course WHERE COURSE_CODE = ?";
    $result = fetchOne($conn, $query, [$courseCode]);
    return $result !== null;
}

/**
 * Check if subject exists
 * @param mysqli $conn
 * @param string $subjectCode
 * @return bool
 */
function subjectExists($conn, $subjectCode) {
    $query = "SELECT 1 FROM subjects WHERE SUBJECT_CODE = ?";
    $result = fetchOne($conn, $query, [$subjectCode]);
    return $result !== null;
}

/**
 * Get total students count
 * @param mysqli $conn
 * @return int
 */
function getTotalStudentsCount($conn) {
    $query = "SELECT COUNT(*) as count FROM student WHERE STATUS = ?";
    $result = fetchOne($conn, $query, [STATUS_ACTIVE]);
    return (int)($result['count'] ?? 0);
}

/**
 * Get total faculty count
 * @param mysqli $conn
 * @return int
 */
function getTotalFacultyCount($conn) {
    $query = "SELECT COUNT(*) as count FROM faculty";
    $result = fetchOne($conn, $query);
    return (int)($result['count'] ?? 0);
}

/**
 * Get total subjects count
 * @param mysqli $conn
 * @return int
 */
function getTotalSubjectsCount($conn) {
    $query = "SELECT COUNT(*) as count FROM subjects";
    $result = fetchOne($conn, $query);
    return (int)($result['count'] ?? 0);
}

/**
 * Get total courses count
 * @param mysqli $conn
 * @return int
 */
function getTotalCoursesCount($conn) {
    $query = "SELECT COUNT(*) as count FROM course";
    $result = fetchOne($conn, $query);
    return (int)($result['count'] ?? 0);
}

/**
 * Log user activity
 * @param mysqli $conn
 * @param string $action
 * @param string $details
 */
function logActivity($conn, $action, $details = '') {
    $userId = getCurrentUserId();
    if (!$userId) return;
    
    $query = "INSERT INTO user_activity (user_id, action, details, ip_address, user_agent, created_at) 
              VALUES (?, ?, ?, ?, ?, NOW())";
    
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
    
    safeQuery($conn, $query, [$userId, $action, $details, $ipAddress, $userAgent]);
}

/**
 * Generate random password
 * @param int $length
 * @return string
 */
function generateRandomPassword($length = 8) {
    $chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
    return substr(str_shuffle($chars), 0, $length);
}

/**
 * Send email (placeholder function)
 * @param string $to
 * @param string $subject
 * @param string $message
 * @return bool
 */
function sendEmail($to, $subject, $message) {
    // Placeholder for email functionality
    // In production, implement with PHPMailer or similar
    error_log("Email to {$to}: {$subject} - {$message}");
    return true;
}

?>
