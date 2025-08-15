<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'db_connect.php';

// Get user-specific information
$user_role = $_SESSION['role'];
$user_name = $_SESSION['username'];
$full_name = $user_name;

// Get full name based on role
if ($user_role === 'student') {
    // Check if students table exists first
    $table_check = $conn->query("SHOW TABLES LIKE 'students'");
    if ($table_check && $table_check->num_rows > 0) {
        $stmt = $conn->prepare("SELECT full_name FROM students WHERE user_id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $full_name = $result->fetch_assoc()['full_name'];
            }
            $stmt->close();
        }
    } else {
        // Fallback: try to get from users table
        $stmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $user_data = $result->fetch_assoc();
                if (!empty($user_data['fullname'])) {
                    $full_name = $user_data['fullname'];
                }
            }
            $stmt->close();
        }
    }
} elseif ($user_role === 'teacher') {
    // Check if teachers table exists first
    $table_check = $conn->query("SHOW TABLES LIKE 'teachers'");
    if ($table_check && $table_check->num_rows > 0) {
        $stmt = $conn->prepare("SELECT full_name FROM teachers WHERE user_id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $full_name = $result->fetch_assoc()['full_name'];
            }
            $stmt->close();
        }
    } else {
        // Fallback: try to get from users table
        $stmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows > 0) {
                $user_data = $result->fetch_assoc();
                if (!empty($user_data['fullname'])) {
                    $full_name = $user_data['fullname'];
                }
            }
            $stmt->close();
        }
    }
} elseif ($user_role === 'admin') {
    // For admin, try to get fullname from users table
    $stmt = $conn->prepare("SELECT fullname FROM users WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($result->num_rows > 0) {
            $user_data = $result->fetch_assoc();
            if (!empty($user_data['fullname'])) {
                $full_name = $user_data['fullname'];
            }
        }
        $stmt->close();
    }
}

// Get dashboard statistics based on role
$total_users = 0;
$total_students = 0;
$total_teachers = 0;

if ($user_role === 'admin') {
    // Admin sees all statistics
    $total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
    
    // Check if students table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'students'");
    if ($table_check && $table_check->num_rows > 0) {
        $total_students = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
    } else {
        // Count students from users table
        $total_students = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'")->fetch_assoc()['count'];
    }
    
    // Check if teachers table exists
    $table_check = $conn->query("SHOW TABLES LIKE 'teachers'");
    if ($table_check && $table_check->num_rows > 0) {
        $total_teachers = $conn->query("SELECT COUNT(*) as count FROM teachers")->fetch_assoc()['count'];
    } else {
        // Count teachers from users table
        $total_teachers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher'")->fetch_assoc()['count'];
    }
} elseif ($user_role === 'teacher') {
    // Teacher sees only their students count
    $table_check = $conn->query("SHOW TABLES LIKE 'students'");
    if ($table_check && $table_check->num_rows > 0) {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM students WHERE class_id IN (SELECT class_id FROM teacher_classes WHERE teacher_id = ?)");
        if ($stmt) {
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $total_students = $result->fetch_assoc()['count'];
            $stmt->close();
        }
    } else {
        $total_students = 0; // No students table
    }
} elseif ($user_role === 'student') {
    // Student sees their course count
    $table_check = $conn->query("SHOW TABLES LIKE 'enrollments'");
    if ($table_check && $table_check->num_rows > 0) {
        $stmt = $conn->prepare("SELECT COUNT(*) as count FROM enrollments WHERE student_id = ?");
        if ($stmt) {
            $stmt->bind_param("i", $_SESSION['user_id']);
            $stmt->execute();
            $result = $stmt->get_result();
            $total_courses = $result->fetch_assoc()['count'];
            $stmt->close();
        }
    } else {
        $total_courses = 0; // No enrollments table
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <title>School Management System - Dashboard</title>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <!-- Link Styles -->
  <link rel="stylesheet" href="style.css">
  <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
  <style>
    .dashboard-stats {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 20px;
      margin: 20px 0;
    }
    .stat-card {
      background: white;
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      text-align: center;
      border-left: 4px solid var(--color-default);
    }
    .stat-card h3 {
      margin: 0 0 10px 0;
      color: var(--color-default);
      font-size: 2rem;
    }
    .stat-card p {
      margin: 0;
      color: #666;
      font-size: 1.1rem;
    }
    .welcome-section {
      background: white;
      padding: 25px;
      border-radius: 10px;
      box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      margin-bottom: 20px;
    }
  </style>
</head>
<body>
  <div class="sidebar">
    <div class="logo_details">
      <i class='bx bxl-c-plus-plus icon'></i>
      <div class="logo_name">School System</div>
      <i class='bx bx-menu' id="btn"></i>
    </div>
    <ul class="nav-list">
      <li>
        <a href="#" onclick="loadContent('dashboard')">
          <i class='bx bx-grid-alt'></i>
          <span class="link_name">Dashboard</span>
        </a>
        <span class="tooltip">Dashboard</span>
      </li>
      
      <?php if ($user_role === 'admin'): ?>
      <li>
        <a href="#" onclick="loadContent('user_management')">
          <i class='bx bx-user'></i>
          <span class="link_name">User Management</span>
        </a>
        <span class="tooltip">User Management</span>
      </li>
      <li>
        <a href="#" onclick="loadContent('student_management')">
          <i class='bx bx-user-pin'></i>
          <span class="link_name">Student Management</span>
        </a>
        <span class="tooltip">Student Management</span>
      </li>
      <li>
        <a href="#" onclick="loadContent('teacher_management')">
          <i class='bx bx-user-check'></i>
          <span class="link_name">Teacher Management</span>
        </a>
        <span class="tooltip">Teacher Management</span>
      </li>
      <li>
        <a href="#" onclick="loadContent('analytics')">
          <i class='bx bx-bar-chart-alt-2'></i>
          <span class="link_name">Analytics</span>
        </a>
        <span class="tooltip">Analytics</span>
      </li>
      <li>
        <a href="#" onclick="loadContent('class_management')">
          <i class='bx bx-building'></i>
          <span class="link_name">Class Management</span>
        </a>
        <span class="tooltip">Class Management</span>
      </li>
      <li>
        <a href="#" onclick="loadContent('subject_management')">
          <i class='bx bx-book-open'></i>
          <span class="link_name">Subject Management</span>
        </a>
        <span class="tooltip">Subject Management</span>
      </li>
      <li>
        <a href="#" onclick="loadContent('settings')">
          <i class='bx bx-cog'></i>
          <span class="link_name">Settings</span>
        </a>
        <span class="tooltip">Settings</span>
      </li>
      <?php endif; ?>
      
      <?php if ($user_role === 'teacher'): ?>
      <li>
        <a href="#" onclick="loadContent('my_students')">
          <i class='bx bx-group'></i>
          <span class="link_name">My Students</span>
        </a>
        <span class="tooltip">My Students</span>
      </li>
      <?php endif; ?>
      
      <?php if ($user_role === 'student'): ?>
      <li>
        <a href="#" onclick="loadContent('my_courses')">
          <i class='bx bx-book-open'></i>
          <span class="link_name">My Courses</span>
        </a>
        <span class="tooltip">My Courses</span>
      </li>
      <?php endif; ?>
      
      <li>
        <a href="#" onclick="loadContent('profile')">
          <i class='bx bx-user-circle'></i>
          <span class="link_name">Profile</span>
        </a>
        <span class="tooltip">Profile</span>
      </li>
      
      <li class="profile">
        <div class="profile_details">
          <img src="profile.jpeg" alt="profileImg">
          <div class="name_job">
            <div class="profile_name"><?php echo htmlspecialchars($full_name); ?></div>
            <div class="job"><?php echo ucfirst(htmlspecialchars($user_role)); ?></div>
          </div>
        </div>
        <i class='bx bx-log-out' id="log_out"></i>
      </li>
    </ul>
  </div>
  <section class="home-section">
    <div class="text">Dashboard</div>
    <div class="content">
      <div class="welcome-section">
        <h2>Welcome, <?php echo htmlspecialchars($full_name); ?>!</h2>
        <p>You are logged in as: <strong><?php echo ucfirst(htmlspecialchars($user_role)); ?></strong></p>
      </div>
      
      <div class="dashboard-stats">
        <?php if ($user_role === 'admin'): ?>
          <!-- Admin Statistics -->
          <div class="stat-card">
            <h3><?php echo $total_users; ?></h3>
            <p>Total Users</p>
          </div>
          <div class="stat-card">
            <h3><?php echo $total_students; ?></h3>
            <p>Students</p>
          </div>
          <div class="stat-card">
            <h3><?php echo $total_teachers; ?></h3>
            <p>Teachers</p>
          </div>
        <?php elseif ($user_role === 'teacher'): ?>
          <!-- Teacher Statistics -->
          <div class="stat-card">
            <h3><?php echo $total_students; ?></h3>
            <p>My Students</p>
          </div>
          <div class="stat-card">
            <h3>5</h3>
            <p>Active Classes</p>
          </div>
          <div class="stat-card">
            <h3>12</h3>
            <p>Total Lessons</p>
          </div>
        <?php elseif ($user_role === 'student'): ?>
          <!-- Student Statistics -->
          <div class="stat-card">
            <h3><?php echo isset($total_courses) ? $total_courses : 0; ?></h3>
            <p>My Courses</p>
          </div>
          <div class="stat-card">
            <h3>85%</h3>
            <p>Attendance Rate</p>
          </div>
          <div class="stat-card">
            <h3>3.8</h3>
            <p>Average Grade</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </section>
  <script src="script.js"></script>
  <script>
    document.getElementById('log_out').addEventListener('click', function() {
      window.location.href = 'logout.php';
    });
    
    function loadContent(page) {
      const contentDiv = document.querySelector('.content');
      contentDiv.innerHTML = '<div style="text-align: center; padding: 50px;"><h3>Loading...</h3></div>';
      
      fetch(page + '.php')
        .then(response => response.text())
        .then(data => {
          contentDiv.innerHTML = data;
        })
        .catch(error => {
          contentDiv.innerHTML = '<div style="text-align: center; padding: 50px;"><h3>Error loading content</h3></div>';
        });
    }
  </script>
</body>
</html>
