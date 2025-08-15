<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: dashboard.php");
    exit();
}
require_once 'db_connect.php';

// Get student information
$stmt = $conn->prepare("SELECT * FROM students WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get available teachers/subjects (representing courses)
$teachers = $conn->query("SELECT t.*, u.username FROM teachers t LEFT JOIN users u ON t.user_id = u.id WHERE t.subject IS NOT NULL AND t.subject != '' ORDER BY t.subject");
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Courses</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; }
        .container { background: #fff; padding: 30px 40px; margin: 40px auto; max-width: 900px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { margin-bottom: 20px; color: #0066cc; }
        .info-section { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .course-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
        .course-card { background: white; border: 1px solid #ddd; border-radius: 8px; padding: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); transition: transform 0.2s, box-shadow 0.2s; }
        .course-card:hover { transform: translateY(-2px); box-shadow: 0 4px 8px rgba(0,0,0,0.15); }
        .course-title { color: #0066cc; font-size: 1.3rem; font-weight: bold; margin-bottom: 10px; }
        .course-teacher { color: #666; margin-bottom: 15px; }
        .course-actions { margin-top: 15px; }
        .course-actions a { display: inline-block; padding: 8px 16px; background: #0066cc; color: white; text-decoration: none; border-radius: 4px; margin-right: 10px; font-size: 0.9rem; }
        .course-actions a:hover { background: #004999; }
        .back { display: inline-block; margin-top: 20px; color: #0066cc; text-decoration: none; }
        .back:hover { text-decoration: underline; }
        .no-courses { text-align: center; color: #666; padding: 40px; font-style: italic; }
        .student-info { display: flex; justify-content: space-between; align-items: center; }
        .class-badge { background: #28a745; color: white; padding: 5px 15px; border-radius: 20px; font-size: 0.9rem; }
    </style>
</head>
<body>
<div class="container">
    <h2>My Courses</h2>
    
    <?php if ($student): ?>
    <div class="info-section">
        <div class="student-info">
            <div>
                <h3>Student Information</h3>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($student['full_name']); ?></p>
                <p><strong>Date of Birth:</strong> <?php echo htmlspecialchars($student['dob']); ?></p>
            </div>
            <div>
                <?php if ($student['class_id']): ?>
                <span class="class-badge">Class <?php echo htmlspecialchars($student['class_id']); ?></span>
                <?php else: ?>
                <span class="class-badge" style="background: #6c757d;">Not Assigned</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <h3>Available Courses</h3>
    
    <?php if ($teachers->num_rows > 0): ?>
    <div class="course-grid">
        <?php while ($teacher = $teachers->fetch_assoc()): ?>
        <div class="course-card">
            <div class="course-title"><?php echo htmlspecialchars($teacher['subject']); ?></div>
            <div class="course-teacher">
                <strong>Instructor:</strong> <?php echo htmlspecialchars($teacher['full_name']); ?>
                <?php if ($teacher['username']): ?>
                <br><small>(@<?php echo htmlspecialchars($teacher['username']); ?>)</small>
                <?php endif; ?>
            </div>
            <div style="color: #666; font-size: 0.9rem; margin-bottom: 15px;">
                This course covers the fundamentals and advanced topics in <?php echo htmlspecialchars($teacher['subject']); ?>.
            </div>
            <div class="course-actions">
                <?php if ($teacher['user_id']): ?>
                <a href="#" onclick="loadPage('messages')">Contact Teacher</a>
                <?php endif; ?>
                <a href="#" style="background: #28a745;">View Details</a>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="no-courses">
        <p>No courses available at the moment.</p>
        <p>Courses will appear here as teachers are assigned subjects.</p>
    </div>
    <?php endif; ?>
    
    <a class="back" href="dashboard.php" onclick="if(window.parent !== window) { window.parent.handleNavigation('dashboard_home'); return false; }">&larr; Back to Dashboard</a>
</div>
</body>
</html>