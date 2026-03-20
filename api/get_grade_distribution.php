<?php
/**
 * API - Get Grade Distribution
 * Returns grade distribution for a course for chart visualization
 */

require_once '../includes/auth_check.php';

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$courseCode = sanitizeInput($_GET['course_code'] ?? '', 'int');

if (empty($courseCode)) {
    http_response_code(400);
    echo json_encode(['error' => 'Course code required']);
    exit;
}

// Get IA totals for this course and build grade distribution in PHP
$query = "SELECT sia.TOTAL_MARKS
          FROM student_internal_assessment sia
          JOIN subjects sub ON sub.SUBJECT_CODE = sia.SUBJECT_CODE
          WHERE sub.COURSE_CODE = ?";

$result = executeQuery($conn, $query, [$courseCode]);

$gradeMap = ['A+' => 0, 'A' => 0, 'B+' => 0, 'B' => 0, 'C+' => 0, 'C' => 0, 'D' => 0, 'F' => 0];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $grade = getGradeForIA((float)($row['TOTAL_MARKS'] ?? 0));
        if (isset($gradeMap[$grade])) {
            $gradeMap[$grade]++;
        }
    }
}

header('Content-Type: application/json');
echo json_encode(['grades' => array_values($gradeMap)]);
