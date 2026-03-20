<?php
/**
 * Course-wise Report
 * Shows IA data summarized by course
 */

require_once '../includes/auth_check.php';

requireAdmin();

$pageTitle = 'Course-wise Report';

// Get all courses with statistics
$coursesQuery = "SELECT 
                    c.COURSE_CODE,
                    c.COURSE_NAME,
                    COUNT(DISTINCT s.BOARD_ROLL_NO) as total_students,
                    AVG(sia.TOTAL_MARKS) as avg_ia_marks,
                    MIN(sia.TOTAL_MARKS) as min_ia_marks,
                    MAX(sia.TOTAL_MARKS) as max_ia_marks
                 FROM course c
                 LEFT JOIN student s ON c.COURSE_CODE = s.COURSE_CODE
                 LEFT JOIN student_internal_assessment sia ON s.BOARD_ROLL_NO = sia.BOARD_ROLL_NO
                 GROUP BY c.COURSE_CODE, c.COURSE_NAME
                 ORDER BY c.COURSE_NAME";

$courses = fetchAll($conn, $coursesQuery);

// Get semester distribution for each course
$semesterQuery = "SELECT c.COURSE_CODE, se.SEMESTER_NO, COUNT(DISTINCT s.BOARD_ROLL_NO) as student_count
                 FROM course c
                 LEFT JOIN student s ON c.COURSE_CODE = s.COURSE_CODE
                 GROUP BY c.COURSE_CODE, s.SEMESTER_NO
                 ORDER BY c.COURSE_CODE, s.SEMESTER_NO";

$semesterResult = fetchAll($conn, $semesterQuery);
$semesters = [];
foreach ($semesterResult as $row) {
    $semesters[$row['COURSE_CODE']][] = $row;
}
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-graduation-cap"></i> Course-wise Report</h1>
            <p class="text-muted mt-2">Summary of IA marks by course</p>
        </div>
        <div>
            <button class="btn btn-success" onclick="exportTableToCSV('courseReport', 'Course_Report.csv')">
                <i class="fas fa-file-csv"></i> Export CSV
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back
            </a>
        </div>
    </div>

    <!-- Course Summary Table -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fas fa-table"></i> Course Summary
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover mb-0" id="courseReport">
                    <thead>
                        <tr>
                            <th style="width: 150px;">Course Code</th>
                            <th>Course Name</th>
                            <th style="width: 120px;" class="text-center">Total Students</th>
                            <th style="width: 120px;" class="text-center">Avg IA</th>
                            <th style="width: 120px;" class="text-center">Min IA</th>
                            <th style="width: 120px;" class="text-center">Max IA</th>
                            <th style="width: 100px;" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($courses as $course): ?>
                            <tr>
                                <td><strong><?php echo e($course['COURSE_CODE']); ?></strong></td>
                                <td><?php echo e($course['COURSE_NAME']); ?></td>
                                <td class="text-center"><?php echo $course['total_students']; ?></td>
                                <td class="text-center">
                                    <?php echo !is_null($course['avg_ia_marks']) ? number_format($course['avg_ia_marks'], 2) : '-'; ?>
                                </td>
                                <td class="text-center">
                                    <?php echo !is_null($course['min_ia_marks']) ? number_format($course['min_ia_marks'], 2) : '-'; ?>
                                </td>
                                <td class="text-center">
                                    <?php echo !is_null($course['max_ia_marks']) ? number_format($course['max_ia_marks'], 2) : '-'; ?>
                                </td>
                                <td class="text-center">
                                    <button class="btn btn-sm btn-outline-primary" onclick="toggleDetails('course-<?php echo eAttr($course['COURSE_CODE']); ?>')">
                                        <i class="fas fa-expand"></i> Details
                                    </button>
                                </td>
                            </tr>
                            <!-- Details Row -->
                            <tr id="course-<?php echo eAttr($course['COURSE_CODE']); ?>" style="display: none;">
                                <td colspan="7">
                                    <div class="p-3 bg-light">
                                        <h6>Semester Distribution</h6>
                                        <div class="row">
                                            <?php if (isset($semesters[$course['COURSE_CODE']])): ?>
                                                <?php foreach ($semesters[$course['COURSE_CODE']] as $sem): ?>
                                                    <div class="col-md-3 mb-2">
                                                        <div class="card">
                                                            <div class="card-body p-2">
                                                                <strong>Semester <?php echo $sem['SEMESTER_NO']; ?></strong>
                                                                <br>
                                                                <small class="text-muted">Students: <?php echo $sem['student_count']; ?></small>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Grade Distribution -->
    <div class="card">
        <div class="card-header">
            <i class="fas fa-chart-bar"></i> Grade Distribution by Course
        </div>
        <div class="card-body">
            <div class="row">
                <?php foreach ($courses as $course): ?>
                    <div class="col-md-6 mb-4">
                        <h6><?php echo e($course['COURSE_NAME']); ?></h6>
                        <canvas id="chart-<?php echo eAttr($course['COURSE_CODE']); ?>" height="100"></canvas>
                    </div>
                    <script>
                        (function() {
                            const courseCode = <?php echo eJs($course['COURSE_CODE']); ?>;
                            fetch('../../api/get_grade_distribution.php?course_code=' + courseCode)
                                .then(resp => resp.json())
                                .then(data => {
                                    if (typeof Chart !== 'undefined') {
                                        new Chart(document.getElementById('chart-' + courseCode), {
                                            type: 'bar',
                                            data: {
                                                labels: ['A+', 'A', 'B+', 'B', 'C+', 'C', 'D', 'F'],
                                                datasets: [{
                                                    label: 'Student Count',
                                                    data: data.grades,
                                                    backgroundColor: 'rgba(54, 162, 235, 0.5)',
                                                    borderColor: 'rgba(54, 162, 235, 1)',
                                                    borderWidth: 1
                                                }]
                                            },
                                            options: {
                                                responsive: true,
                                                scales: { y: { beginAtZero: true } }
                                            }
                                        });
                                    }
                                });
                        })();
                    </script>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
