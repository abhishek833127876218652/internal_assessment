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

$courseCode = sanitizeInput($_GET['course_code'] ?? '', 'string');

if (empty($courseCode)) {
    http_response_code(400);
    echo json_encode(['error' => 'Course code required']);
    exit;
}

// Get grade distribution
$query = "SELECT GRADE, COUNT(*) as count
         FROM student_internal_assessment sia
         WHERE sia.SUBJECT_CODE IN (
             SELECT SUBJECT_CODE FROM subjects WHERE COURSE_CODE = ?
         )
         GROUP BY GRADE
         ORDER BY GRADE";

$result = executeQuery($conn, $query, [$courseCode]);

$gradeMap = ['A+' => 0, 'A' => 0, 'B+' => 0, 'B' => 0, 'C+' => 0, 'C' => 0, 'D' => 0, 'F' => 0];

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        if (isset($gradeMap[$row['GRADE']])) {
            $gradeMap[$row['GRADE']] = $row['count'];
        }
    }
}

header('Content-Type: application/json');
echo json_encode(['grades' => array_values($gradeMap)]);
