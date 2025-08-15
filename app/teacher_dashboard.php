<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: login.php");
    exit();
}
require_once 'db_connect.php';

// Fetch teacher name
$stmt = $conn->prepare("SELECT full_name FROM teachers WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$stmt->bind_result($full_name);
$stmt->fetch();
$stmt->close();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Teacher Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; margin: 0; }
        .header {
            background: #0066cc;
            color: #fff;
            padding: 18px 0;
            text-align: center;
            font-size: 1.6rem;
            font-weight: bold;
            letter-spacing: 1px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            position: relative;
        }
        .logout {
            position: absolute;
            right: 40px;
            top: 50%;
            transform: translateY(-50%);
            background: #0066cc;
            color: #fff;
            padding: 8px 22px;
            border-radius: 4px;
            text-decoration: none;
            font-size: 1rem;
            font-weight: bold;
            border: none;
            cursor: pointer;
            transition: background 0.2s;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            display: inline-block;
        }
        .logout:hover { background: #004999; }
        .container {
            background: #fff;
            padding: 30px 40px;
            margin: 40px auto;
            max-width: 500px;
            border-radius: 8px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        h2 { margin-bottom: 18px; }
        .teacher-links { margin-top: 20px; }
        .teacher-links a, .teacher-links .feature-placeholder {
            display: block;
            margin: 8px 0;
            color: #0066cc;
            text-decoration: none;
            font-weight: bold;
            font-size: 1.1rem;
        }
        .teacher-links a:hover { text-decoration: underline; }
        .teacher-links .feature-placeholder {
            color: #888;
            font-weight: normal;
            font-size: 1rem;
            cursor: default;
        }
        .footer {
            background: #f4f6f9;
            color: #888;
            text-align: center;
            padding: 18px 0 10px 0;
            position: fixed;
            left: 0;
            bottom: 0;
            width: 100%;
            font-size: 0.98rem;
            letter-spacing: 0.5px;
        }
    </style>
</head>
<body>
    <div class="header">
        Teacher Dashboard
        <a class="logout" href="logout.php">Logout</a>
    </div>
    <div class="container">
        <h2>Welcome, <?php echo htmlspecialchars($full_name ? $full_name : $_SESSION['username']); ?>!</h2>
        <div class="teacher-links">
            <a href="#">View Profile (coming soon)</a>
            <span class="feature-placeholder">View Assigned Classes (coming soon)</span>
            <span class="feature-placeholder">View Students (coming soon)</span>
        </div>
    </div>
    <div class="footer">&copy; <?php echo date('Y'); ?> School Management System. All rights reserved.</div>
</body>
</html> 