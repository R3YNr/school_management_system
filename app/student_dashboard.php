<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: login.php");
    exit();
}
require_once 'db_connect.php';

// Fetch student information
$student_name = '';
$student_info = null;

// Try to get from students table first
$stmt = $conn->prepare("SELECT * FROM students WHERE user_id = ?");
if ($stmt) {
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result && $result->num_rows > 0) {
        $student_info = $result->fetch_assoc();
        $student_name = $student_info['full_name'];
    }
    $stmt->close();
}

// Fallback to users table if no student record
if (!$student_name) {
    $stmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $stmt->bind_result($student_name);
        $stmt->fetch();
        $stmt->close();
    }
}

// Get student statistics
$total_courses = 0;
$attendance_rate = 0;
$average_grade = 0;

// Count courses (subjects taught by teachers)
$courses_result = $conn->query("SELECT COUNT(DISTINCT subject) as count FROM teachers WHERE subject IS NOT NULL AND subject != ''");
if ($courses_result) {
    $total_courses = $courses_result->fetch_assoc()['count'];
}

// Calculate attendance rate (mock data for now)
$attendance_rate = 85; // This would come from attendance table

// Calculate average grade (mock data for now)
$average_grade = 3.8; // This would come from grades table
?>
<!DOCTYPE html>
<html>
<head>
    <title>Student Dashboard</title>
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f4f6f9;
            overflow-x: hidden;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            height: 100%;
            width: 260px;
            background: #0066cc;
            z-index: 100;
            transition: all 0.5s ease;
        }

        .sidebar.close {
            width: 60px;
        }

        .sidebar .logo-details {
            height: 60px;
            display: flex;
            align-items: center;
            position: relative;
        }

        .sidebar .logo-details .icon {
            opacity: 0;
            transition: all 0.5s ease;
        }

        .sidebar.close .logo-details .icon {
            opacity: 1;
        }

        .sidebar .logo-details .logo_name {
            color: #fff;
            font-size: 20px;
            font-weight: 600;
            opacity: 1;
            transition: all 0.5s ease;
        }

        .sidebar.close .logo-details .logo_name {
            opacity: 0;
            pointer-events: none;
        }

        .sidebar .logo-details #btn {
            position: absolute;
            top: 50%;
            right: 0;
            transform: translateY(-50%);
            height: 50px;
            width: 50px;
            text-align: center;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.5s ease;
        }

        .sidebar .logo-details #btn:hover {
            background: #004999;
        }

        .sidebar .logo-details #btn .bx {
            color: #fff;
            font-size: 22px;
            font-weight: 400;
            transition: all 0.5s ease;
        }

        .sidebar.close .logo-details #btn .bx {
            font-size: 22px;
        }

        .sidebar .nav-list {
            margin-top: 10px;
            padding: 0;
        }

        .sidebar li {
            position: relative;
            margin: 8px 0;
            list-style: none;
        }

        .sidebar li .tooltip {
            position: absolute;
            top: -20px;
            left: calc(100% + 15px);
            z-index: 3;
            background: #fff;
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.3);
            padding: 6px 12px;
            border-radius: 4px;
            font-size: 15px;
            font-weight: 400;
            opacity: 0;
            white-space: nowrap;
            pointer-events: none;
            transition: 0s;
        }

        .sidebar.close li .tooltip {
            display: block;
        }

        .sidebar li:hover .tooltip {
            opacity: 1;
            pointer-events: auto;
            transition: all 0.4s ease;
            top: 50%;
            transform: translateY(-50%);
        }

        .sidebar li a {
            display: flex;
            height: 100%;
            width: 100%;
            border-radius: 12px;
            align-items: center;
            text-decoration: none;
            transition: all 0.4s ease;
            background: #0066cc;
        }

        .sidebar li a:hover {
            background: #004999;
        }

        .sidebar li a .links_name {
            color: #fff;
            font-size: 15px;
            font-weight: 400;
            white-space: nowrap;
            opacity: 1;
            pointer-events: auto;
            transition: 0.4s;
        }

        .sidebar.close li a .links_name {
            opacity: 0;
            pointer-events: none;
        }

        .sidebar li a .bx {
            height: 50px;
            line-height: 50px;
            font-size: 18px;
            border-radius: 12px;
            text-align: center;
            margin: 0 15px 0 15px;
            color: #fff;
        }

        .sidebar li a:hover .bx,
        .sidebar li a:hover .links_name {
            color: #fff;
        }

        .sidebar li a:hover .bx,
        .sidebar li a:hover .links_name {
            color: #fff;
        }

        .sidebar .profile-details {
            position: fixed;
            top: 0;
            left: 0;
            width: 260px;
            height: 60px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            background: #0066cc;
            border-bottom: 1px solid #004999;
            transition: all 0.5s ease;
        }

        .sidebar.close .profile-details {
            width: 60px;
        }

        .sidebar .profile-details .profile-content {
            display: flex;
            align-items: center;
        }

        .sidebar .profile-details img {
            height: 40px;
            width: 40px;
            object-fit: cover;
            border-radius: 6px;
            margin: 0 10px 0 2px;
            background: #fff;
        }

        .sidebar .profile-details .profile_name,
        .sidebar .profile-details .job {
            color: #fff;
            font-size: 15px;
            font-weight: 400;
            white-space: nowrap;
        }

        .sidebar .profile-details .job {
            font-size: 12px;
        }

        .sidebar.close .profile-details .profile_name,
        .sidebar.close .profile-details .job {
            display: none;
        }

        .sidebar .profile-details #log_out {
            position: absolute;
            top: 50%;
            right: 0;
            transform: translateY(-50%);
            background: #004999;
            cursor: pointer;
            height: 50px;
            width: 50px;
            border-radius: 12px;
            transition: all 0.5s ease;
        }

        .sidebar .profile-details #log_out:hover {
            background: #003366;
        }

        .sidebar .profile-details #log_out .bx {
            color: #fff;
            font-size: 20px;
            text-align: center;
            line-height: 50px;
            transition: all 0.5s ease;
        }

        .home-section {
            position: relative;
            background: #f4f6f9;
            min-height: 100vh;
            width: calc(100% - 260px);
            left: 260px;
            transition: all 0.5s ease;
        }

        .sidebar.close ~ .home-section {
            left: 60px;
            width: calc(100% - 60px);
        }

        .home-section .home-content {
            height: 60px;
            display: flex;
            align-items: center;
        }

        .home-section .home-content .bx-menu,
        .home-section .home-content .text {
            color: #11101d;
            font-size: 35px;
        }

        .home-section .home-content .bx-menu {
            cursor: pointer;
            margin-right: 10px;
        }

        .home-section .home-content .text {
            font-size: 26px;
            font-weight: 600;
        }

        .content-area {
            padding: 20px;
        }

        .dashboard-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card h3 {
            font-size: 2.5rem;
            color: #0066cc;
            margin-bottom: 10px;
        }

        .stat-card p {
            color: #666;
            font-size: 1.1rem;
            font-weight: 500;
        }

        .main-content {
            background: white;
            border-radius: 10px;
            padding: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            min-height: 500px;
        }

        .welcome-section {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: linear-gradient(135deg, #0066cc, #004999);
            color: white;
            border-radius: 10px;
        }

        .welcome-section h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .welcome-section p {
            font-size: 1.2rem;
            opacity: 0.9;
        }

        .feature-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .feature-card {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 10px;
            border-left: 4px solid #0066cc;
            transition: all 0.3s ease;
        }

        .feature-card:hover {
            background: white;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .feature-card h3 {
            color: #0066cc;
            margin-bottom: 15px;
            font-size: 1.3rem;
        }

        .feature-card p {
            color: #666;
            margin-bottom: 20px;
            line-height: 1.6;
        }

        .feature-card .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #0066cc;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: background 0.3s ease;
        }

        .feature-card .btn:hover {
            background: #004999;
        }

        .quick-actions {
            background: #e3f2fd;
            padding: 20px;
            border-radius: 10px;
            margin-top: 30px;
        }

        .quick-actions h3 {
            color: #0066cc;
            margin-bottom: 15px;
        }

        .action-buttons {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 10px 20px;
            background: #0066cc;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .action-btn:hover {
            background: #004999;
            transform: translateY(-2px);
        }

        .action-btn.secondary {
            background: #6c757d;
        }

        .action-btn.secondary:hover {
            background: #545b62;
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 60px;
            }
            
            .home-section {
                left: 60px;
                width: calc(100% - 60px);
            }
            
            .dashboard-stats {
                grid-template-columns: 1fr;
            }
            
            .feature-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <div class="logo-details">
            <i class='bx bx-graduation icon'></i>
            <div class="logo_name">Student Portal</div>
            <i class='bx bx-menu' id="btn"></i>
        </div>
        <ul class="nav-list">
            <li>
                <a href="#" onclick="loadContent('dashboard')">
                    <i class='bx bx-grid-alt'></i>
                    <span class="links_name">Dashboard</span>
                </a>
                <span class="tooltip">Dashboard</span>
            </li>
            <li>
                <a href="#" onclick="loadContent('profile')">
                    <i class='bx bx-user'></i>
                    <span class="links_name">My Profile</span>
                </a>
                <span class="tooltip">My Profile</span>
            </li>
            <li>
                <a href="#" onclick="loadContent('courses')">
                    <i class='bx bx-book-open'></i>
                    <span class="links_name">My Courses</span>
                </a>
                <span class="tooltip">My Courses</span>
            </li>
            <li>
                <a href="#" onclick="loadContent('grades')">
                    <i class='bx bx-bar-chart-alt-2'></i>
                    <span class="links_name">My Grades</span>
                </a>
                <span class="tooltip">My Grades</span>
            </li>
            <li>
                <a href="#" onclick="loadContent('attendance')">
                    <i class='bx bx-calendar-check'></i>
                    <span class="links_name">Attendance</span>
                </a>
                <span class="tooltip">Attendance</span>
            </li>
            <li>
                <a href="#" onclick="loadContent('schedule')">
                    <i class='bx bx-time'></i>
                    <span class="links_name">Class Schedule</span>
                </a>
                <span class="tooltip">Class Schedule</span>
            </li>
            <li>
                <a href="#" onclick="loadContent('assignments')">
                    <i class='bx bx-task'></i>
                    <span class="links_name">Assignments</span>
                </a>
                <span class="tooltip">Assignments</span>
            </li>
        </ul>
    </div>
    <section class="home-section">
        <nav>
            <div class="home-content">
                <i class='bx bx-menu'></i>
                <span class="text">Student Dashboard</span>
            </div>
        </nav>
        <div class="content-area">
            <div id="main-content">
                <!-- Dashboard Overview -->
                <div class="welcome-section">
                    <h1>Welcome back, <?php echo htmlspecialchars($student_name ?: $_SESSION['username']); ?>!</h1>
                    <p>Here's what's happening with your studies today</p>
                </div>

                <div class="dashboard-stats">
                    <div class="stat-card">
                        <h3><?php echo $total_courses; ?></h3>
                        <p>My Courses</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $attendance_rate; ?>%</h3>
                        <p>Attendance Rate</p>
                    </div>
                    <div class="stat-card">
                        <h3><?php echo $average_grade; ?></h3>
                        <p>Average Grade</p>
                    </div>
                </div>

                <div class="feature-grid">
                    <div class="feature-card">
                        <h3>📚 My Courses</h3>
                        <p>View all your enrolled courses, subjects, and teachers. Track your progress and access course materials.</p>
                        <a href="#" class="btn" onclick="loadContent('courses')">View Courses</a>
                    </div>
                    <div class="feature-card">
                        <h3>📊 My Grades</h3>
                        <p>Check your academic performance, view test scores, and track your progress across all subjects.</p>
                        <a href="#" class="btn" onclick="loadContent('grades')">View Grades</a>
                    </div>
                    <div class="feature-card">
                        <h3>📅 Attendance</h3>
                        <p>Monitor your attendance records, view attendance history, and track your class participation.</p>
                        <a href="#" class="btn" onclick="loadContent('attendance')">View Attendance</a>
                    </div>
                    <div class="feature-card">
                        <h3>⏰ Class Schedule</h3>
                        <p>View your daily class schedule, room assignments, and important academic dates.</p>
                        <a href="#" class="btn" onclick="loadContent('schedule')">View Schedule</a>
                    </div>
                </div>

                <div class="quick-actions">
                    <h3>🚀 Quick Actions</h3>
                    <div class="action-buttons">
                        <a href="#" class="action-btn" onclick="loadContent('profile')">Update Profile</a>
                        <a href="#" class="action-btn" onclick="loadContent('assignments')">View Assignments</a>
                        <a href="#" class="action-btn secondary" onclick="loadContent('courses')">Browse Courses</a>
                        <a href="#" class="action-btn secondary" onclick="loadContent('grades')">Check Grades</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <script>
        let sidebar = document.querySelector(".sidebar");
        let closeBtn = document.querySelector("#btn");
        let searchBtn = document.querySelector(".bx-search");

        closeBtn.addEventListener("click", ()=>{
            sidebar.classList.toggle("close");
        });

        function loadContent(page) {
            const mainContent = document.getElementById('main-content');
            
            // Show loading
            mainContent.innerHTML = '<div style="text-align: center; padding: 50px;"><h3>Loading...</h3></div>';
            
            // Load content based on page
            switch(page) {
                case 'dashboard':
                    location.reload(); // Reload to show dashboard
                    break;
                case 'profile':
                    loadStudentProfile();
                    break;
                case 'courses':
                    loadStudentCourses();
                    break;
                case 'grades':
                    loadStudentGrades();
                    break;
                case 'attendance':
                    loadStudentAttendance();
                    break;
                case 'schedule':
                    loadClassSchedule();
                    break;
                case 'assignments':
                    loadAssignments();
                    break;
                default:
                    location.reload();
            }
        }

        function loadStudentProfile() {
            const mainContent = document.getElementById('main-content');
            mainContent.innerHTML = `
                <div class="welcome-section">
                    <h1>👤 My Profile</h1>
                    <p>Manage your personal information and account settings</p>
                </div>
                <div class="main-content">
                    <div class="profile-info">
                        <h3>Personal Information</h3>
                        <div class="info-grid">
                            <div class="info-item">
                                <label>Full Name:</label>
                                <span><?php echo htmlspecialchars($student_name ?: $_SESSION['username']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Username:</label>
                                <span><?php echo htmlspecialchars($_SESSION['username']); ?></span>
                            </div>
                            <div class="info-item">
                                <label>Student ID:</label>
                                <span><?php echo $_SESSION['user_id']; ?></span>
                            </div>
                            <div class="info-item">
                                <label>Role:</label>
                                <span>Student</span>
                            </div>
                        </div>
                        <div class="profile-actions">
                            <button class="action-btn" onclick="editProfile()">Edit Profile</button>
                            <button class="action-btn secondary" onclick="changePassword()">Change Password</button>
                        </div>
                    </div>
                </div>
            `;
        }

        function loadStudentCourses() {
            const mainContent = document.getElementById('main-content');
            mainContent.innerHTML = `
                <div class="welcome-section">
                    <h1>📚 My Courses</h1>
                    <p>View all your enrolled courses and subjects</p>
                </div>
                <div class="main-content">
                    <div class="courses-list">
                        <h3>Enrolled Courses</h3>
                        <div class="course-grid">
                            <div class="course-card">
                                <h4>Mathematics</h4>
                                <p><strong>Teacher:</strong> Mr. Johnson</p>
                                <p><strong>Class:</strong> Grade 10A</p>
                                <p><strong>Schedule:</strong> Mon, Wed, Fri - 9:00 AM</p>
                                <div class="course-actions">
                                    <button class="action-btn">View Materials</button>
                                    <button class="action-btn secondary">View Grades</button>
                                </div>
                            </div>
                            <div class="course-card">
                                <h4>English Literature</h4>
                                <p><strong>Teacher:</strong> Ms. Smith</p>
                                <p><strong>Class:</strong> Grade 10A</p>
                                <p><strong>Schedule:</strong> Tue, Thu - 10:30 AM</p>
                                <div class="course-actions">
                                    <button class="action-btn">View Materials</button>
                                    <button class="action-btn secondary">View Grades</button>
                                </div>
                            </div>
                            <div class="course-card">
                                <h4>Science</h4>
                                <p><strong>Teacher:</strong> Dr. Brown</p>
                                <p><strong>Class:</strong> Grade 10A</p>
                                <p><strong>Schedule:</strong> Mon, Wed - 2:00 PM</p>
                                <div class="course-actions">
                                    <button class="action-btn">View Materials</button>
                                    <button class="action-btn secondary">View Grades</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function loadStudentGrades() {
            const mainContent = document.getElementById('main-content');
            mainContent.innerHTML = `
                <div class="welcome-section">
                    <h1>📊 My Grades</h1>
                    <p>Track your academic performance across all subjects</p>
                </div>
                <div class="main-content">
                    <div class="grades-overview">
                        <h3>Academic Performance</h3>
                        <div class="grade-summary">
                            <div class="grade-stat">
                                <h4>Overall GPA</h4>
                                <span class="grade-value">3.8</span>
                            </div>
                            <div class="grade-stat">
                                <h4>Total Subjects</h4>
                                <span class="grade-value">6</span>
                            </div>
                            <div class="grade-stat">
                                <h4>Highest Grade</h4>
                                <span class="grade-value">A+</span>
                            </div>
                        </div>
                        <div class="grades-table">
                            <h4>Subject-wise Grades</h4>
                            <table style="width: 100%; border-collapse: collapse; margin-top: 20px;">
                                <thead>
                                    <tr style="background: #0066cc; color: white;">
                                        <th style="padding: 12px; text-align: left;">Subject</th>
                                        <th style="padding: 12px; text-align: center;">Grade</th>
                                        <th style="padding: 12px; text-align: center;">Score</th>
                                        <th style="padding: 12px; text-align: center;">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr style="border-bottom: 1px solid #ddd;">
                                        <td style="padding: 12px;">Mathematics</td>
                                        <td style="padding: 12px; text-align: center;">A</td>
                                        <td style="padding: 12px; text-align: center;">92%</td>
                                        <td style="padding: 12px; text-align: center; color: green;">Excellent</td>
                                    </tr>
                                    <tr style="border-bottom: 1px solid #ddd;">
                                        <td style="padding: 12px;">English Literature</td>
                                        <td style="padding: 12px; text-align: center;">A-</td>
                                        <td style="padding: 12px; text-align: center;">88%</td>
                                        <td style="padding: 12px; text-align: center; color: green;">Good</td>
                                    </tr>
                                    <tr style="border-bottom: 1px solid #ddd;">
                                        <td style="padding: 12px;">Science</td>
                                        <td style="padding: 12px; text-align: center;">B+</td>
                                        <td style="padding: 12px; text-align: center;">85%</td>
                                        <td style="padding: 12px; text-align: center; color: orange;">Above Average</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            `;
        }

        function loadStudentAttendance() {
            const mainContent = document.getElementById('main-content');
            mainContent.innerHTML = `
                <div class="welcome-section">
                    <h1>📅 Attendance Record</h1>
                    <p>Track your class attendance and participation</p>
                </div>
                <div class="main-content">
                    <div class="attendance-overview">
                        <h3>Attendance Summary</h3>
                        <div class="attendance-stats">
                            <div class="stat-item">
                                <h4>Total Classes</h4>
                                <span>120</span>
                            </div>
                            <div class="stat-item">
                                <h4>Present</h4>
                                <span style="color: green;">102</span>
                            </div>
                            <div class="stat-item">
                                <h4>Absent</h4>
                                <span style="color: red;">18</span>
                            </div>
                            <div class="stat-item">
                                <h4>Attendance Rate</h4>
                                <span style="color: #0066cc;">85%</span>
                            </div>
                        </div>
                        <div class="attendance-calendar">
                            <h4>Recent Attendance</h4>
                            <div class="calendar-grid">
                                <div class="calendar-day present">Mon</div>
                                <div class="calendar-day present">Tue</div>
                                <div class="calendar-day absent">Wed</div>
                                <div class="calendar-day present">Thu</div>
                                <div class="calendar-day present">Fri</div>
                            </div>
                            <div class="calendar-legend">
                                <span class="legend-item"><span class="legend-color present"></span> Present</span>
                                <span class="legend-item"><span class="legend-color absent"></span> Absent</span>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function loadClassSchedule() {
            const mainContent = document.getElementById('main-content');
            mainContent.innerHTML = `
                <div class="welcome-section">
                    <h1>⏰ Class Schedule</h1>
                    <p>View your daily class schedule and important dates</p>
                </div>
                <div class="main-content">
                    <div class="schedule-overview">
                        <h3>Weekly Schedule</h3>
                        <div class="schedule-grid">
                            <div class="schedule-day">
                                <h4>Monday</h4>
                                <div class="class-slot">
                                    <span class="time">9:00 AM - 10:30 AM</span>
                                    <span class="subject">Mathematics</span>
                                    <span class="room">Room 101</span>
                                </div>
                                <div class="class-slot">
                                    <span class="time">11:00 AM - 12:30 PM</span>
                                    <span class="subject">English Literature</span>
                                    <span class="room">Room 205</span>
                                </div>
                                <div class="class-slot">
                                    <span class="time">2:00 PM - 3:30 PM</span>
                                    <span class="subject">Science</span>
                                    <span class="room">Lab 3</span>
                                </div>
                            </div>
                            <div class="schedule-day">
                                <h4>Tuesday</h4>
                                <div class="class-slot">
                                    <span class="time">9:00 AM - 10:30 AM</span>
                                    <span class="subject">History</span>
                                    <span class="room">Room 103</span>
                                </div>
                                <div class="class-slot">
                                    <span class="time">11:00 AM - 12:30 PM</span>
                                    <span class="subject">English Literature</span>
                                    <span class="room">Room 205</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function loadAssignments() {
            const mainContent = document.getElementById('main-content');
            mainContent.innerHTML = `
                <div class="welcome-section">
                    <h1>📝 Assignments</h1>
                    <p>View and submit your course assignments</p>
                </div>
                <div class="main-content">
                    <div class="assignments-overview">
                        <h3>Current Assignments</h3>
                        <div class="assignment-list">
                            <div class="assignment-item">
                                <div class="assignment-header">
                                    <h4>Mathematics Assignment #5</h4>
                                    <span class="due-date">Due: Dec 15, 2024</span>
                                </div>
                                <p>Complete exercises 1-20 from Chapter 3. Show all work and submit as PDF.</p>
                                <div class="assignment-actions">
                                    <button class="action-btn">Download Assignment</button>
                                    <button class="action-btn secondary">Submit Work</button>
                                </div>
                            </div>
                            <div class="assignment-item">
                                <div class="assignment-header">
                                    <h4>English Essay</h4>
                                    <span class="due-date">Due: Dec 20, 2024</span>
                                </div>
                                <p>Write a 1000-word essay on "The Impact of Technology on Modern Education".</p>
                                <div class="assignment-actions">
                                    <button class="action-btn">View Guidelines</button>
                                    <button class="action-btn secondary">Submit Essay</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function editProfile() {
            alert('Profile editing feature coming soon!');
        }

        function changePassword() {
            alert('Password change feature coming soon!');
        }
    </script>
</body>
</html> 