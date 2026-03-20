<?php
/**
 * Export to PDF
 * Generate PDF report with all IA data
 */

require_once '../includes/auth_check.php';

requireAdmin();

// Get all data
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
$data = [];

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $row['GRADE'] = isset($row['TOTAL_MARKS']) ? getGradeForIA((float)$row['TOTAL_MARKS']) : '';
        $data[] = $row;
    }
}

// Generate HTML for PDF
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>IA Marks Report</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        h1 { text-align: center; color: #333; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th { background-color: #007bff; color: white; padding: 10px; text-align: left; }
        td { padding: 8px; border-bottom: 1px solid #ddd; }
        tr:hover { background-color: #f5f5f5; }
        .page-break { page-break-after: always; }
        .report-info { text-align: center; color: #666; margin-bottom: 20px; }
    </style>
</head>
<body>
    <h1>Student IA Marks Report</h1>
    <div class="report-info">
        <p>Generated on: <?php echo date('Y-m-d H:i:s'); ?></p>
        <p>Internal Assessment Marks Management System</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Roll No</th>
                <th>Student Name</th>
                <th>Course</th>
                <th>Sem</th>
                <th>Subject Code</th>
                <th>Subject Name</th>
                <th>Class Test</th>
                <th>House Test</th>
                <th>Attendance</th>
                <th>Assignment</th>
                <th>Total IA</th>
                <th>Grade</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($data as $row): ?>
            <tr>
                <td><?php echo e($row['BOARD_ROLL_NO'] ?? ''); ?></td>
                <td><?php echo e($row['STUDENT_NAME'] ?? ''); ?></td>
                <td><?php echo e($row['COURSE_NAME'] ?? ''); ?></td>
                <td><?php echo e((string)($row['SEMESTER_NO'] ?? '')); ?></td>
                <td><?php echo e($row['SUBJECT_CODE'] ?? ''); ?></td>
                <td><?php echo e($row['SUBJECT_NAME'] ?? ''); ?></td>
                <td><?php echo e((string)($row['CLASS_TEST_MARKS'] ?? '-')); ?></td>
                <td><?php echo e((string)($row['HOUSE_TEST_MARKS'] ?? '-')); ?></td>
                <td><?php echo e((string)($row['ATTENDANCE_MARKS'] ?? '-')); ?></td>
                <td><?php echo e((string)($row['ASSIGNMENT_MARKS'] ?? '-')); ?></td>
                <td><?php echo e((string)($row['TOTAL_MARKS'] ?? '-')); ?></td>
                <td><?php echo e($row['GRADE'] ?? ''); ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <p style="margin-top: 40px; text-align: center; color: #999; font-size: 12px;">
        <em>This is a computer-generated report. Please note that this report is based on the latest data in the system.</em>
    </p>
</body>
</html>
<?php
$html = ob_get_clean();

if (!$result) {
    die("Error fetching data.");
}

// Set headers for PDF download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="IA_Marks_' . date('Y-m-d') . '.pdf"');

// Using basic HTML to display (can be enhanced with TCPDF or similar library)
// For now, output as HTML which can be printed/saved as PDF from browser
echo $html;
