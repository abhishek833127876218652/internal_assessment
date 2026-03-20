<?php
/**
 * Reports Dashboard
 * Main reports page for viewing and exporting IA data
 */

require_once '../includes/auth_check.php';

requireAdmin();

header('Location: ' . BASE_URL . 'reports/index.php');
exit;

$pageTitle = 'Reports';
?>

<?php include '../includes/header.php'; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0"><i class="fas fa-file-pdf"></i> Reports & Analytics</h1>
            <p class="text-muted mt-2">View and export Internal Assessment data</p>
        </div>
    </div>

    <!-- Report Cards -->
    <div class="row">
        <!-- Course-wise Report -->
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card h-100 shadow-sm hover-shadow" style="transition: transform 0.3s;">
                <div class="card-body text-center">
                    <i class="fas fa-graduation-cap fa-3x text-primary mb-3"></i>
                    <h5 class="card-title">Course-wise Report</h5>
                    <p class="card-text text-muted">
                        Summary of all courses with total students, average IA marks, and performance statistics
                    </p>
                    <a href="course_wise.php" class="btn btn-primary btn-sm">
                        <i class="fas fa-chart-bar"></i> View Report
                    </a>
                </div>
            </div>
        </div>

        <!-- Subject-wise Report -->
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card h-100 shadow-sm hover-shadow" style="transition: transform 0.3s;">
                <div class="card-body text-center">
                    <i class="fas fa-book fa-3x text-success mb-3"></i>
                    <h5 class="card-title">Subject-wise Report</h5>
                    <p class="card-text text-muted">
                        Performance analysis by subject with marks breakdown and student rankings
                    </p>
                    <a href="subject_wise.php" class="btn btn-success btn-sm">
                        <i class="fas fa-chart-line"></i> View Report
                    </a>
                </div>
            </div>
        </div>

        <!-- Student-wise Report -->
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card h-100 shadow-sm hover-shadow" style="transition: transform 0.3s;">
                <div class="card-body text-center">
                    <i class="fas fa-user-graduate fa-3x text-info mb-3"></i>
                    <h5 class="card-title">Student-wise Report</h5>
                    <p class="card-text text-muted">
                        Individual student performance across all subjects with detailed breakdown
                    </p>
                    <a href="student_wise.php" class="btn btn-info btn-sm">
                        <i class="fas fa-user"></i> View Report
                    </a>
                </div>
            </div>
        </div>

        <!-- Overall Statistics -->
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card h-100 shadow-sm hover-shadow" style="transition: transform 0.3s;">
                <div class="card-body text-center">
                    <i class="fas fa-chart-pie fa-3x text-warning mb-3"></i>
                    <h5 class="card-title">Overall Statistics</h5>
                    <p class="card-text text-muted">
                        System-wide analytics including grade distribution and performance trends
                    </p>
                    <button class="btn btn-warning btn-sm" onclick="alert('Coming Soon')">
                        <i class="fas fa-chart-pie"></i> View Stats
                    </button>
                </div>
            </div>
        </div>

        <!-- Export to Excel -->
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card h-100 shadow-sm hover-shadow" style="transition: transform 0.3s;">
                <div class="card-body text-center">
                    <i class="fas fa-file-excel fa-3x text-success mb-3"></i>
                    <h5 class="card-title">Export to Excel</h5>
                    <p class="card-text text-muted">
                        Export all IA data to Excel format for bulk analysis and archiving
                    </p>
                    <a href="export_excel.php" class="btn btn-success btn-sm">
                        <i class="fas fa-download"></i> Export
                    </a>
                </div>
            </div>
        </div>

        <!-- Export to PDF -->
        <div class="col-md-6 col-lg-4 mb-4">
            <div class="card h-100 shadow-sm hover-shadow" style="transition: transform 0.3s;">
                <div class="card-body text-center">
                    <i class="fas fa-file-pdf fa-3x text-danger mb-3"></i>
                    <h5 class="card-title">Export to PDF</h5>
                    <p class="card-text text-muted">
                        Generate professional PDF reports for stakeholder communication
                    </p>
                    <a href="export_pdf.php" class="btn btn-danger btn-sm">
                        <i class="fas fa-download"></i> Export
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Statistics -->
    <div class="row mt-4">
        <div class="col-md-3 mb-3">
            <div class="card">
                <div class="card-body">
                    <h6 class="card-title text-muted">Total Students</h6>
                    <?php
                    $result = $conn->query("SELECT COUNT(*) as count FROM student");
                    $row = $result->fetch_assoc();
                    ?>
                    <h3><?php echo $row['count']; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card">
                <div class="card-body">
                    <h6 class="card-title text-muted">Total Courses</h6>
                    <?php
                    $result = $conn->query("SELECT COUNT(*) as count FROM course");
                    $row = $result->fetch_assoc();
                    ?>
                    <h3><?php echo $row['count']; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card">
                <div class="card-body">
                    <h6 class="card-title text-muted">Total Subjects</h6>
                    <?php
                    $result = $conn->query("SELECT COUNT(*) as count FROM subjects");
                    $row = $result->fetch_assoc();
                    ?>
                    <h3><?php echo $row['count']; ?></h3>
                </div>
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <div class="card">
                <div class="card-body">
                    <h6 class="card-title text-muted">IA Records</h6>
                    <?php
                    $result = $conn->query("SELECT COUNT(*) as count FROM student_internal_assessment WHERE TOTAL_IA_MARKS > 0");
                    $row = $result->fetch_assoc();
                    ?>
                    <h3><?php echo $row['count']; ?></h3>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .hover-shadow {
        cursor: pointer;
    }
    .hover-shadow:hover {
        box-shadow: 0 8px 16px rgba(0,0,0,0.1) !important;
    }
</style>

<?php include '../includes/footer.php'; ?>
