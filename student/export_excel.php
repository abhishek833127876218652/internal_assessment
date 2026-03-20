<?php
/**
 * Export to Excel
 * Generate Excel export of all IA data
 */

require_once '../includes/auth_check.php';

requireAdmin();

header('Location: ' . BASE_URL . 'reports/export_excel.php');
exit;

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
            sia.CLASS_TEST_IA,
            sia.HOUSE_TEST_IA,
            sia.ATTENDANCE_IA,
            sia.ASSIGNMENT_IA,
            sia.TOTAL_IA_MARKS,
            sia.GRADE
         FROM student s
         JOIN course c ON s.COURSE_CODE = c.COURSE_CODE
         LEFT JOIN student_internal_assessment sia ON s.BOARD_ROLL_NO = sia.STUDENT_ROLL_NO
         LEFT JOIN subjects sub ON sia.SUBJECT_CODE = sub.SUBJECT_CODE
         ORDER BY c.COURSE_NAME, s.SEMESTER_NO, s.BOARD_ROLL_NO, sub.SUBJECT_CODE";

$result = $conn->query($query);

while ($row = $result->fetch_assoc()) {
    fputcsv($output, [
        $row['BOARD_ROLL_NO'],
        $row['STUDENT_NAME'],
        $row['COURSE_NAME'],
        $row['SEMESTER_NO'],
        $row['SUBJECT_CODE'] ?? '',
        $row['SUBJECT_NAME'] ?? '',
        $row['CLASS_TEST_IA'] ?? '',
        $row['HOUSE_TEST_IA'] ?? '',
        $row['ATTENDANCE_IA'] ?? '',
        $row['ASSIGNMENT_IA'] ?? '',
        $row['TOTAL_IA_MARKS'] ?? '',
        $row['GRADE'] ?? ''
    ]);
}

fclose($output);
exit;
