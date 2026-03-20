<?php
declare(strict_types=1);
/**
 * Student Registration Page
 * Handles new student account creation only
 */

require_once 'includes/auth_check.php';

// If user is already logged in, redirect them away from registration
if (isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = sanitizeInput($_POST['full_name'] ?? '', 'string');
    $username = sanitizeInput($_POST['username'] ?? '', 'string');
    $password = $_POST['password'] ?? '';
    $roll_no = sanitizeInput($_POST['roll_no'] ?? '', 'string');
    $course_code = sanitizeInput($_POST['course_code'] ?? '', 'int');
    $semester_no = sanitizeInput($_POST['semester_no'] ?? '', 'int');

    if (empty($username) || empty($password) || empty($roll_no) || empty($full_name) || !$course_code || !$semester_no) {
        $error = 'All fields are required';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long';
    } else {
        // Check if Roll No or Username already exists
        $existingUser = fetchOne($conn, "SELECT USER_ID FROM user_info WHERE USER_ID = ? OR USERNAME = ?", [$roll_no, $username]);

        if ($existingUser) {
            $error = 'Roll Number or Username already registered';
        } else {
            // Start transaction to ensure both tables are updated
            $conn->begin_transaction();
            try {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                // 1. Insert into user_info
                $userQuery = "INSERT INTO user_info (USER_ID, USERNAME, PASSWORD, USER_TYPE) VALUES (?, ?, ?, ?)";
                safeQuery($conn, $userQuery, [$roll_no, $username, $hashedPassword, ROLE_STUDENT]);

                // 2. Insert into student profile
                $studentQuery = "INSERT INTO student (BOARD_ROLL_NO, STUDENT_NAME, COURSE_CODE, SEMESTER_NO, USER_ID, STATUS) VALUES (?, ?, ?, ?, ?, ?)";
                safeQuery($conn, $studentQuery, [$roll_no, $full_name, $course_code, $semester_no, $roll_no, STATUS_ACTIVE]);

                $conn->commit();
                $success = 'Account created successfully! You can now login.';
            } catch (Exception $e) {
                error_log("Registration failed: " . $e->getMessage());
                $conn->rollback();
                $error = 'Registration failed. Please try again later.';
            }
        }
    }
}

// Enable error display for debugging (remove in production)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Fetch courses for the dropdown
try {
    $courses = fetchAll($conn, "SELECT * FROM course ORDER BY COURSE_NAME");
    
    // Debug: Check if courses are loaded
    if (empty($courses)) {
        error_log("Warning: No courses found in database");
    }
} catch (Exception $e) {
    error_log("Error fetching courses: " . $e->getMessage());
    $courses = [];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - <?php echo APP_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        /* Override for registration page to accommodate longer form */
        .auth-container {
            max-width: 600px !important;
            max-height: 90vh;
            overflow-y: auto;
        }
        /* Ensure form is visible */
        .auth-container form {
            display: block !important;
        }
    </style>
</head>
<body class="auth-body bg-gradient-student">
    <div class="auth-container">
        <div class="text-center mb-4"> 
            <h1 class="h3 fw-bold"><i class="fas fa-user-graduate"></i> Student Registration</h1>
            <p class="text-muted">Create your student account</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle"></i> <?php echo e($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fas fa-check-circle"></i> <?php echo e($success); ?> 
                <a href="student/login.php" class="alert-link">Login here</a>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        
        <!-- Debug Info (remove in production) -->
        <?php if (empty($courses)): ?>
            <div class="alert alert-warning">
                <i class="fas fa-exclamation-triangle"></i> 
                <strong>Warning:</strong> No courses found in database. Please contact administrator to add courses.
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label for="full_name" class="form-label">Full Name</label>
                <div class="input-group">
                    <span class="input-group-text ps-3"><i class="fas fa-user"></i></span>
                    <input type="text" name="full_name" id="full_name" class="form-control" 
                           value="<?php echo isset($_POST['full_name']) ? eAttr($_POST['full_name']) : ''; ?>"
                           placeholder="Enter your full name" required autofocus>
                </div>
            </div>

            <div class="mb-3">
                <label for="roll_no" class="form-label">Board Roll Number</label>
                <div class="input-group">
                    <span class="input-group-text ps-3"><i class="fas fa-id-card"></i></span>
                    <input type="text" name="roll_no" id="roll_no" class="form-control" 
                           value="<?php echo isset($_POST['roll_no']) ? eAttr($_POST['roll_no']) : ''; ?>"
                           placeholder="Enter your board roll number" required>
                </div>
            </div>

            <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <div class="input-group">
                    <span class="input-group-text ps-3"><i class="fas fa-user-circle"></i></span>
                    <input type="text" name="username" id="username" class="form-control" 
                           value="<?php echo isset($_POST['username']) ? eAttr($_POST['username']) : ''; ?>"
                           placeholder="Choose a username" required>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 mb-3">
                    <label for="course_code" class="form-label">Course</label>
                    <div class="input-group">
                        <span class="input-group-text ps-3"><i class="fas fa-book"></i></span>
                        <select name="course_code" id="course_code" class="form-select" required>
                            <option value="">Select Course</option>
                            <?php if (empty($courses)): ?>
                                <option value="" disabled>No courses available - Contact admin</option>
                            <?php else: ?>
                                <?php foreach ($courses as $course): ?>
                                    <option value="<?php echo eAttr($course['COURSE_CODE']); ?>"
                                            <?php echo (isset($_POST['course_code']) && $_POST['course_code'] == $course['COURSE_CODE']) ? 'selected' : ''; ?>>
                                        <?php echo e($course['COURSE_NAME']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>
                <!-- DEBUG: If you see this, the PHP is working -->
                <div class="col-md-6 mb-3">
                    <label for="semester_no" class="form-label">Semester</label>
                    <div class="input-group">
                        <span class="input-group-text ps-3"><i class="fas fa-calendar-alt"></i></span>
                        <select name="semester_no" id="semester_no" class="form-select" required>
                            <option value="">Select Semester</option>
                            <?php for($i=1; $i<=6; $i++): ?>
                                <option value="<?php echo $i; ?>"
                                        <?php echo (isset($_POST['semester_no']) && $_POST['semester_no'] == $i) ? 'selected' : ''; ?>>
                                    Semester <?php echo $i; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text ps-3"><i class="fas fa-lock"></i></span>
                    <input type="password" name="password" id="password" class="form-control" 
                           placeholder="Enter password (min 6 characters)" required>
                    <button type="button" class="btn btn-outline-secondary" id="togglePassword">
                        <i class="fas fa-eye" id="toggleIcon"></i>
                    </button>
                </div>
                <small class="text-muted">Password must be at least 6 characters long</small>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 rounded-pill fw-bold shadow-sm mb-3">
                <i class="fas fa-user-plus"></i> Create Account
            </button>
            
            <div class="text-center">
                <p class="text-muted small mb-2">
                    Already have an account? 
                    <a href="student/login.php" class="text-decoration-none text-primary fw-bold">Login here</a>
                </p>
                <p class="text-muted small">
                    <a href="login.php" class="text-decoration-none text-muted">
                        <i class="fas fa-arrow-left"></i> Back to Portal
                    </a>
                </p>
            </div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        });

        // Auto-dismiss alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                setTimeout(function() {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });
        });
    </script>
</body>
</html>
