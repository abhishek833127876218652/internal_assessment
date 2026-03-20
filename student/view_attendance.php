<?php
/**
 * Student - View Attendance
 * View attendance details
 */

require_once '../includes/auth_check.php';

requireStudent();

$pageTitle = 'My Attendance';
$userId = getCurrentUserId();
$rollNo = getStudentRollByUserId($conn, $userId);

if (!$rollNo) {
    header('Location: ' . BASE_URL . 'login.php?error=unauthorized');
    exit;
}

// Get attendance data
$attendanceQuery = "SELECT sa.*, sub.SUBJECT_NAME
                   FROM student_attendance sa
                   JOIN subjects sub ON sa.SUBJECT_CODE = sub.SUBJECT_CODE
                   WHERE sa.BOARD_ROLL_NO = ?
                   ORDER BY sa.ATTENDANCE_DATE DESC";
$attendanceResult = executeQuery($conn, $attendanceQuery, [$rollNo]);
$attendanceRecords = [];
if ($attendanceResult && $attendanceResult->num_rows > 0) {
    while ($row = $attendanceResult->fetch_assoc()) {
        $attendanceRecords[] = $row;
    }
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-calendar-check"></i> My Attendance</h1>
            <p class="text-muted mt-2">View your attendance records across all subjects</p>
        </div>
    </div>

    <!-- Attendance Summary -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-chart-bar"></i> Attendance Summary
                </div>
                <div class="card-body p-0">
                    <?php if (!empty($attendanceRecords)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Subject</th>
                                        <th class="text-center">Lectures Attended</th>
                                        <th class="text-center">Total Lectures</th>
                                        <th class="text-center">Attendance %</th>
                                        <th class="text-center">Status</th>
                                        <th class="text-center">Last Updated</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attendanceRecords as $record): ?>
                                        <?php 
                                        $percentage = ($record['LECTURES_ATTENDED'] / $record['TOTAL_LECTURES_SCHEDULED']) * 100;
                                        $status = $record['IS_ELIGIBLE'] ? 'eligible' : 'ineligible';
                                        $statusColor = $record['IS_ELIGIBLE'] ? 'success' : 'danger';
                                        ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($record['SUBJECT_NAME']); ?></strong>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-primary"><?php echo $record['LECTURES_ATTENDED']; ?></span>
                                            </td>
                                            <td class="text-center">
                                                <?php echo $record['TOTAL_LECTURES_SCHEDULED']; ?>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-info"><?php echo formatMarks($percentage); ?>%</span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-<?php echo $statusColor; ?>">
                                                    <?php echo ucfirst($status); ?>
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <?php echo formatDate($record['ATTENDANCE_DATE']); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted p-4">
                            <i class="fas fa-inbox fa-2x mb-3"></i>
                            <p>No attendance records found</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Information Card -->
    <div class="row">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-info-circle"></i> Attendance Policy
                </div>
                <div class="card-body">
                    <ul class="mb-0">
                        <li>Minimum attendance required: <strong>75%</strong></li>
                        <li>This translates to minimum <strong>30 lectures</strong> out of 40</li>
                        <li>Poor attendance may affect your IA marks</li>
                        <li>Contact your faculty for absence notifications</li>
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-graduation-cap"></i> Impact on IA
                </div>
                <div class="card-body">
                    <p><strong>Attendance contributes 8 marks to your IA (maximum 40).</strong></p>
                    <p class="mb-0">Calculation: (Lectures Attended / Total Lectures) × 8</p>
                    <p class="text-muted small">Example: 32 lectures attended / 40 total = 80% → IA marks = 6.4</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
