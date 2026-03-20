<?php
/**
 * Export to PDF
 * Generate PDF report with all IA data
 */

require_once '../includes/auth_check.php';

requireAdmin();

header('Location: ' . BASE_URL . 'reports/export_pdf.php');
exit;

// Get all data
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
$data = [];

while ($row = $result->fetch_assoc()) {
    $data[] = $row;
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
                <td><?php echo htmlspecialchars($row['BOARD_ROLL_NO']); ?></td>
                <td><?php echo htmlspecialchars($row['STUDENT_NAME']); ?></td>
                <td><?php echo htmlspecialchars($row['COURSE_NAME']); ?></td>
                <td><?php echo $row['SEMESTER_NO']; ?></td>
                <td><?php echo htmlspecialchars($row['SUBJECT_CODE'] ?? ''); ?></td>
                <td><?php echo htmlspecialchars($row['SUBJECT_NAME'] ?? ''); ?></td>
                <td><?php echo $row['CLASS_TEST_IA'] ?? '-'; ?></td>
                <td><?php echo $row['HOUSE_TEST_IA'] ?? '-'; ?></td>
                <td><?php echo $row['ATTENDANCE_IA'] ?? '-'; ?></td>
                <td><?php echo $row['ASSIGNMENT_IA'] ?? '-'; ?></td>
                <td><?php echo $row['TOTAL_IA_MARKS'] ?? '-'; ?></td>
                <td><?php echo htmlspecialchars($row['GRADE'] ?? ''); ?></td>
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

// Set headers for PDF download
header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="IA_Marks_' . date('Y-m-d') . '.pdf"');

// Using basic HTML to display (can be enhanced with TCPDF or similar library)
// For now, output as HTML which can be printed/saved as PDF from browser
echo $html;
