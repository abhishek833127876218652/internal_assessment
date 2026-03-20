<?php
declare(strict_types=1);
/**
 * Index Page - Home page with login options and about section
 * Atal Bihari Vajpayee Government Institute of Engineering & Technology, Pragtinagar
 * Major Project: Internal Assessment Management System
 */

session_start();
require_once 'config/constants.php';

// If user is already logged in, redirect to respective dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['user_type'])) {
    switch ($_SESSION['user_type']) {
        case 'Admin':
            header('Location: ' . BASE_URL . 'admin/dashboard.php');
            break;
        case 'Teacher': // legacy value
        case 'Faculty':
            header('Location: ' . BASE_URL . 'faculty/dashboard.php');
            break;
        case 'Student':
            header('Location: ' . BASE_URL . 'student/dashboard.php');
            break;
        default:
            session_destroy(); // Clear session for unrecognized user types
            header('Location: ' . BASE_URL . 'login.php');
    }
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home - Internal Assessment Management System | ABVGIET</title>
    <link rel="stylesheet" href="assets/css/index.css">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    
    
</head>
<body>
<!-- Top Header with College Banner -->
<header class="top-header bg-white shadow-sm p-0">
    <div class="container-fluid p-0">
        <a href="index.php" class="d-block">
            <img src="assets/images/nav_head.jpg" alt="Atal Bihari Vajpayee Government Institute of Engineering & Technology" class="img-fluid w-100" loading="lazy">
        </a>
    </div>
</header>

<!-- Navigation with Icon Links on Desktop -->
<nav class="navbar navbar-expand-lg sticky-top">
    <div class="container-fluid">
        <!-- Enhanced Hamburger Icon with Menu text -->
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" 
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
            <span class="d-block small text-primary mt-1">Menu</span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mx-auto align-items-center">
                <li class="nav-item">
                    <a class="nav-icon-link" href="#home">
                        <i class="fas fa-home"></i>
                        <span>Home</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-icon-link" href="#about">
                        <i class="fas fa-university"></i>
                        <span>About</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-icon-link" href="#gallery">
                        <i class="fas fa-images"></i>
                        <span>Gallery</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-icon-link" href="#features">
                        <i class="fas fa-list-alt"></i>
                        <span>Features</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-icon-link" href="#contact">
                        <i class="fas fa-envelope"></i>
                        <span>Contact</span>
                    </a>
                </li>
                <li class="nav-item ms-lg-3">
                    <a href="login.php" class="btn-login">
                        <i class="fas fa-sign-in-alt"></i>
                        <span>Login</span>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Hero Section with Image Slider -->
<section class="hero-section" id="home">
    <div class="hero-image-overlay"></div>
    <div class="container hero-content">
        <div class="row align-items-center">
            <div class="col-lg-6" data-aos="fade-right">
                <div class="institute-badge">
                    <i class="fas fa-university me-2"></i>
                    Atal Bihari Vajpayee Govt. Institute of Engineering & Technology
                </div>
                <h1 class="hero-title">Internal Assessment Management System</h1>
                <div class="mt-4">
                    <a href="#login" class="btn btn-light btn-lg rounded-pill px-5 py-3 me-3">
                        <i class="fas fa-sign-in-alt me-2"></i>Get Started
                    </a>
                    <a href="#about" class="btn btn-outline-light btn-lg rounded-pill px-5 py-3">
                        <i class="fas fa-play me-2"></i>Learn More
                    </a>
                </div>
            </div>

            <div class="col-lg-6 mt-5 mt-lg-0" data-aos="fade-left">
                <div class="hero-slider">
                    <img src="assets/images/main%20building.jpeg" alt="ABVGIET Main Building" loading="lazy">
                    <div class="slider-caption">
                        <strong>ABVGIET, Pragtinagar</strong>
                        <div class="small opacity-75">Internal Assessment Portal</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- Login Options Section -->
<section class="login-section" id="login">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 class="section-title">Select Your Login Portal</h2>
            <p class="section-subtitle">Choose your role to access the respective dashboard</p>
        </div>
        
        <div class="row g-4">
            <!-- Student Login Card -->
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <a href="student/login.php" class="login-card">
                    <div class="login-icon">
                        <img class="login-icon-img" src="assets/images/role-student.svg" alt="" loading="lazy">
                    </div>
                    <h3>Student Login</h3>
                    <p>Access your internal assessment marks, attendance, and track your academic progress in real-time.</p>
                    <span class="btn-outline">Login as Student <i class="fas fa-arrow-right ms-2"></i></span>
                </a>
            </div>
            
            <!-- Faculty Login Card -->
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                <a href="faculty/login.php" class="login-card">
                    <div class="login-icon">
                        <img class="login-icon-img" src="assets/images/role-faculty.svg" alt="" loading="lazy">
                    </div>
                    <h3>Faculty Login</h3>
                    <p>Manage class tests, assignments, attendance, and evaluate student performance efficiently.</p>
                    <span class="btn-outline">Login as Faculty <i class="fas fa-arrow-right ms-2"></i></span>
                </a>
            </div>
            
            <!-- Admin Login Card -->
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                <a href="admin/login.php" class="login-card">
                    <div class="login-icon">
                        <img class="login-icon-img" src="assets/images/role-admin.svg" alt="" loading="lazy">
                    </div>
                    <h3>Admin Login</h3>
                    <p>Complete system oversight, user management, course configuration, and report generation.</p>
                    <span class="btn-outline">Login as Admin <i class="fas fa-arrow-right ms-2"></i></span>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- About Section -->
<section class="about-section" id="about">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6 mb-4 mb-lg-0" data-aos="fade-right">
                <h2 class="section-title">About the Institute</h2>
                <div class="mb-4">
                    <img src="assets/images/auditorium.jpg" alt="ABVGIET Campus" class="img-fluid rounded-4 shadow" loading="lazy">
                </div>
            </div>
            
            <div class="col-lg-6" data-aos="fade-left">
                <h3 class="text-primary mb-3">Atal Bihari Vajpayee Government Institute of Engineering & Technology, Pragtinagar</h3>
                <p class="lead mb-4">Established in 2018, ABVGIET Pragtinagar is a premier technical institute committed to excellence in engineering education and research in the heart of Himachal Pradesh.</p>
                
                <div class="row g-4 mt-3">
                    <div class="col-sm-6">
                        <div class="about-card">
                            <i class="fas fa-bullseye about-icon"></i>
                            <h4>Our Mission</h4>
                            <p>To impart quality technical education and foster innovation among students.</p>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="about-card">
                            <i class="fas fa-eye about-icon"></i>
                            <h4>Our Vision</h4>
                            <p>To become a center of excellence in technical education and research.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- College Gallery Section -->
<section class="gallery-section" id="gallery">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 class="section-title">Campus Gallery</h2>
            <p class="section-subtitle">Take a virtual tour of our beautiful campus</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <a href="assets/images/main%20building.jpeg" title="Main Administrative Building">
                    <div class="gallery-item">
                        <img src="assets/images/main%20building.jpeg" alt="Main Building" loading="lazy">
                        <div class="gallery-overlay">
                            <h5>Main Building</h5>
                            <p>Administrative Block</p>
                        </div>
                    </div>
                </a>
            </div>
            
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                <a href="assets/images/library.jpeg" title="Central Library">
                    <div class="gallery-item">
                        <img src="assets/images/library.jpeg" alt="Library" loading="lazy">
                        <div class="gallery-overlay">
                            <h5>Central Library</h5>
                            <p>Thousands of books & digital resources</p>
                        </div>
                    </div>
                </a>
            </div>
            
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                <a href="assets/images/Computer%20Lab%20.jpg" title="Computer Science Lab">
                    <div class="gallery-item">
                        <img src="assets/images/Computer%20Lab%20.jpg" alt="Computer Lab" loading="lazy">
                        <div class="gallery-overlay">
                            <h5>Computer Labs</h5>
                            <p>State-of-the-art computing facilities</p>
                        </div>
                    </div>
                </a>
            </div>
            
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="400">
                <a href="assets/images/auditorium.jpg" title="Seminar Hall">
                    <div class="gallery-item">
                        <img src="assets/images/auditorium.jpg" alt="Auditorium" loading="lazy">
                        <div class="gallery-overlay">
                            <h5>Seminar Hall</h5>
                            <p>Conferences & cultural events</p>
                        </div>
                    </div>
                </a>
            </div>
            
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="500">
                <a href="assets/images/ground.jpeg" title="Sports Complex">
                    <div class="gallery-item">
                        <img src="assets/images/ground.jpeg" alt="Sports Complex" loading="lazy">
                        <div class="gallery-overlay">
                            <h5>Sports Complex</h5>
                            <p>Indoor & outdoor sports facilities</p>
                        </div>
                    </div>
                </a>
            </div>
            
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="600">
                <a href="assets/images/canteen.jpeg" title="Student Canteen">
                    <div class="gallery-item">
                        <img src="assets/images/canteen.jpeg" alt="Canteen" loading="lazy">
                        <div class="gallery-overlay">
                            <h5>Student Canteen</h5>
                            <p>Hygienic & affordable food</p>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="features-section" id="features">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 class="section-title">Key Features</h2>
            <p class="section-subtitle">Everything you need to manage internal assessments effectively</p>
        </div>
        
        <div class="row g-4">
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-calculator"></i>
                    </div>
                    <h4>Automated Calculation</h4>
                    <p>Automatic computation of internal assessment marks based on configurable weightages.</p>
                </div>
            </div>
            
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h4>Test & Assignment Management</h4>
                    <p>Management of class tests, house tests, and assignments.</p>
                </div>
            </div>
            
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="500">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-users-cog"></i>
                    </div>
                    <h4>Role-Based Access</h4>
                    <p>Dedicated dashboards for students, faculty, and administrators.</p>
                </div>
            </div>
            
            <div class="col-md-4" data-aos="fade-up" data-aos-delay="600">
                <div class="feature-item">
                    <div class="feature-icon">
                        <i class="fas fa-mobile-alt"></i>
                    </div>
                    <h4>Responsive Design</h4>
                    <p>Access the system seamlessly from desktop, tablet, or mobile devices.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Project Team Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5" data-aos="fade-up">
            <h2 class="section-title">Project Team</h2>
            <p class="section-subtitle">Major Project - Computer Engineering (6th Semester)</p>
        </div>
        
        <div class="row justify-content-center">
            <div class="col-md-3 col-6 mb-4" data-aos="fade-up" data-aos-delay="100">
                <div class="text-center">
                    <div class="mb-3">
                        <i class="fas fa-user-circle fa-4x text-primary"></i>
                    </div>
                    <h5>Sameer Thakur</h5>
                    <p class="text-muted">Roll No: 230813304032</p>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-4" data-aos="fade-up" data-aos-delay="200">
                <div class="text-center">
                    <div class="mb-3">
                        <i class="fas fa-user-circle fa-4x text-primary"></i>
                    </div>
                    <h5>Simran</h5>
                    <p class="text-muted">Roll No: 230813304037</p>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-4" data-aos="fade-up" data-aos-delay="300">
                <div class="text-center">
                    <div class="mb-3">
                        <i class="fas fa-user-circle fa-4x text-primary"></i>
                    </div>
                    <h5>Vaishnvi</h5>
                    <p class="text-muted">Roll No: 230813304041</p>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-4" data-aos="fade-up" data-aos-delay="400">
                <div class="text-center">
                    <div class="mb-3">
                        <i class="fas fa-user-circle fa-4x text-primary"></i>
                    </div>
                    <h5>Vishal Rana</h5>
                    <p class="text-muted">Roll No: 230813304046</p>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-4" data-aos="fade-up" data-aos-delay="500">
                <div class="text-center">
                    <div class="mb-3">
                        <i class="fas fa-user-circle fa-4x text-primary"></i>
                    </div>
                    <h5>Abhishek</h5>
                    <p class="text-muted">SBRN: 240823304001</p>
                </div>
            </div>
            <div class="col-md-3 col-6 mb-4" data-aos="fade-up" data-aos-delay="600">
                <div class="text-center">
                    <div class="mb-3">
                        <i class="fas fa-user-tie fa-4x text-success"></i>
                    </div>
                    <h5>Project Guide</h5>
                    <p class="text-muted">Rajesh Kumar Jarial</p>
                </div>
            </div>
        </div>
    </div>
</section>
<!-- Footer -->
<footer class="footer" id="contact">
    <div class="container">
        <div class="row">
            <div class="col-lg-4 mb-4 mb-lg-0">
                <div class="d-flex align-items-center mb-3">
                    <img src="assets/images/abvgiet-logo.png" alt="ABVGIET Logo" style="height: 60px; width: auto; margin-right: 15px;" onerror="this.style.display='none'">
                    <h5 class="mb-0">ABVGIET Pragtinagar</h5>
                </div>
                <p class="text-white-50">Atal Bihari Vajpayee Government Institute of Engineering & Technology, Pragtinagar is a premier technical institute committed to excellence in engineering education and research in Himachal Pradesh.</p>
            </div>
            
            <div class="col-lg-2 col-md-6 mb-4 mb-md-0">
                <h5>Quick Links</h5>
                <ul class="footer-links">
                    <li><a href="#home">Home</a></li>
                    <li><a href="#about">About Institute</a></li>
                    <li><a href="#gallery">Gallery</a></li>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#contact">Contact</a></li>
                </ul>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
                <h5>Login Portals</h5>
                <ul class="footer-links">
                    <li><a href="student/login.php"><i class="fas fa-user-graduate me-2"></i>Student Login</a></li>
                    <li><a href="faculty/login.php"><i class="fas fa-chalkboard-teacher me-2"></i>Faculty Login</a></li>
                    <li><a href="admin/login.php"><i class="fas fa-user-cog me-2"></i>Admin Login</a></li>
                </ul>
            </div>
            
            <div class="col-lg-3">
                <h5>Contact Info</h5>
                <ul class="footer-links">
                    <li><i class="fas fa-map-marker-alt me-2"></i> Pragtinagar, Shimla, Himachal Pradesh - 171202</li>
                    <li><i class="fas fa-phone me-2"></i> +91 177 1234567</li>
                    <li><i class="fas fa-envelope me-2"></i> <a href="mailto:info@abvgiet.ac.in">info@abvgiet.ac.in</a></li>
                    <li><i class="fas fa-globe me-2"></i> <a href="https://www.abvgiet.ac.in" target="_blank">www.abvgiet.ac.in</a></li>
                </ul>
            </div>
        </div>
        
        <div class="copyright">
            <p class="mb-0">&copy; <?php echo date('Y'); ?> Atal Bihari Vajpayee Government Institute of Engineering & Technology, Pragtinagar. All rights reserved.</p>
            <p class="mb-0 mt-2"><small>Major Project - Computer Engineering (6th Semester) | Internal Assessment Management System</small></p>
        </div>
    </div>
</footer>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
<script src="assets/js/index.js"></script>
</body>
</html>