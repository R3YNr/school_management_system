<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'db_connect.php';

// Get analytics data
$total_users = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
$total_students = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'];
$total_teachers = $conn->query("SELECT COUNT(*) as count FROM teachers")->fetch_assoc()['count'];
$admin_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")->fetch_assoc()['count'];
$teacher_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'teacher'")->fetch_assoc()['count'];
$student_count = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'student'")->fetch_assoc()['count'];

// Gender distribution
$male_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE gender = 'Male'")->fetch_assoc()['count'];
$female_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE gender = 'Female'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Analytics</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; }
        .container { background: #fff; padding: 30px 40px; margin: 40px auto; max-width: 1000px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { margin-bottom: 20px; color: #0066cc; }
        .analytics-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin: 20px 0; }
        .stat-card { background: #f8f9fa; padding: 25px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); text-align: center; border-left: 4px solid #0066cc; }
        .stat-card h3 { margin: 0 0 10px 0; color: #0066cc; font-size: 2rem; }
        .stat-card p { margin: 0; color: #666; font-size: 1.1rem; }
        .chart-section { margin: 30px 0; padding: 20px; background: #f8f9fa; border-radius: 8px; }
        .chart-section h3 { color: #333; margin-bottom: 15px; }
        .progress-bar { background: #e9ecef; border-radius: 10px; overflow: hidden; margin: 10px 0; }
        .progress-fill { background: #0066cc; height: 30px; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold; transition: width 0.3s ease; }
        .back { display: inline-block; margin-top: 20px; color: #0066cc; text-decoration: none; }
        .back:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="container">
    <h2>System Analytics</h2>
    
    <div class="analytics-grid">
        <div class="stat-card">
            <h3><?php echo $total_users; ?></h3>
            <p>Total Users</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $total_students; ?></h3>
            <p>Students Registered</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $total_teachers; ?></h3>
            <p>Teachers Registered</p>
        </div>
        <div class="stat-card">
            <h3><?php echo $admin_count; ?></h3>
            <p>Administrators</p>
        </div>
    </div>
    
    <div class="chart-section">
        <h3>User Distribution by Role</h3>
        <div style="margin: 20px 0;">
            <p>Administrators (<?php echo $admin_count; ?>)</p>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo ($total_users > 0) ? ($admin_count / $total_users * 100) : 0; ?>%;">
                    <?php echo ($total_users > 0) ? round($admin_count / $total_users * 100, 1) : 0; ?>%
                </div>
            </div>
        </div>
        <div style="margin: 20px 0;">
            <p>Teachers (<?php echo $teacher_count; ?>)</p>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo ($total_users > 0) ? ($teacher_count / $total_users * 100) : 0; ?>%;">
                    <?php echo ($total_users > 0) ? round($teacher_count / $total_users * 100, 1) : 0; ?>%
                </div>
            </div>
        </div>
        <div style="margin: 20px 0;">
            <p>Students (<?php echo $student_count; ?>)</p>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo ($total_users > 0) ? ($student_count / $total_users * 100) : 0; ?>%;">
                    <?php echo ($total_users > 0) ? round($student_count / $total_users * 100, 1) : 0; ?>%
                </div>
            </div>
        </div>
    </div>
    
    <div class="chart-section">
        <h3>Gender Distribution</h3>
        <div style="margin: 20px 0;">
            <p>Male Users (<?php echo $male_users; ?>)</p>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo ($total_users > 0) ? ($male_users / $total_users * 100) : 0; ?>%; background: #28a745;">
                    <?php echo ($total_users > 0) ? round($male_users / $total_users * 100, 1) : 0; ?>%
                </div>
            </div>
        </div>
        <div style="margin: 20px 0;">
            <p>Female Users (<?php echo $female_users; ?>)</p>
            <div class="progress-bar">
                <div class="progress-fill" style="width: <?php echo ($total_users > 0) ? ($female_users / $total_users * 100) : 0; ?>%; background: #dc3545;">
                    <?php echo ($total_users > 0) ? round($female_users / $total_users * 100, 1) : 0; ?>%
                </div>
            </div>
        </div>
    </div>
    
    <a class="back" href="dashboard.php" onclick="if(window.parent !== window) { window.parent.handleNavigation('dashboard_home'); return false; }">&larr; Back to Dashboard</a>
</div>
</body>
</html>