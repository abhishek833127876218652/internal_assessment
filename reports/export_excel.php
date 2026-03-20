<?php
/**
 * Export to Excel
 * Generate Excel export of all IA data
 */

require_once '../includes/auth_check.php';

requireAdmin();

// Set CSV headers
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="IA_Marks_' . date('Y-m-d') . '.csv"');

// Create output
$output = fopen('php://output', 'w');

// Write header
fputcsv($output, ['Roll No', 'Student Name', 'Course', 'Semester', 'Subject Code', 'Subject Name', 'Class Test', 'House Test', 'Attendance', 'Assignment', 'Total IA', 'Grade']);

// Get all records
$query = "SELECT 
            s.BOARD_ROLL_NO,
            s.STUDENT_NAME,
            c.COURSE_NAME,
            se.SEMESTER_NO,
            sub.SUBJECT_CODE,
            sub.SUBJECT_NAME,
            sia.CLASS_TEST_MARKS,
            sia.HOUSE_TEST_MARKS,
            sia.ATTENDANCE_MARKS,
            sia.ASSIGNMENT_MARKS,
            sia.TOTAL_MARKS
         FROM student s
         JOIN course c ON s.COURSE_CODE = c.COURSE_CODE
         JOIN subjects sub ON sub.COURSE_CODE = s.COURSE_CODE AND sub.SEMESTER_NO = s.SEMESTER_NO
         LEFT JOIN student_internal_assessment sia ON s.BOARD_ROLL_NO = sia.BOARD_ROLL_NO AND sia.SUBJECT_CODE = sub.SUBJECT_CODE
         ORDER BY c.COURSE_NAME, s.SEMESTER_NO, s.BOARD_ROLL_NO, sub.SUBJECT_CODE";

$result = safeQuery($conn, $query);

while ($row = $result->fetch_assoc()) {
    $grade = isset($row['TOTAL_MARKS']) ? getGradeForIA((float)$row['TOTAL_MARKS']) : '';
    fputcsv($output, [
        $row['BOARD_ROLL_NO'],
        $row['STUDENT_NAME'],
        $row['COURSE_NAME'],
        $row['SEMESTER_NO'],
        $row['SUBJECT_CODE'] ?? '',
        $row['SUBJECT_NAME'] ?? '',
        $row['CLASS_TEST_MARKS'] ?? '',
        $row['HOUSE_TEST_MARKS'] ?? '',
        $row['ATTENDANCE_MARKS'] ?? '',
        $row['ASSIGNMENT_MARKS'] ?? '',
        $row['TOTAL_MARKS'] ?? '',
        $grade
    ]);
}

fclose($output);
exit;
