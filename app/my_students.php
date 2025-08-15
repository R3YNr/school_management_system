<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'teacher') {
    header("Location: dashboard.php");
    exit();
}
require_once 'db_connect.php';

// Get teacher information
$stmt = $conn->prepare("SELECT * FROM teachers WHERE user_id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$teacher = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get all students (for now, until class system is implemented)
$students = $conn->query("SELECT s.*, u.username FROM students s LEFT JOIN users u ON s.user_id = u.id ORDER BY s.full_name");
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Students</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; }
        .container { background: #fff; padding: 30px 40px; margin: 40px auto; max-width: 900px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { margin-bottom: 20px; color: #0066cc; }
        .info-section { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background: #0066cc; color: #fff; }
        tr:nth-child(even) { background: #f9f9f9; }
        tr:hover { background: #f0f8ff; }
        .student-count { color: #666; font-style: italic; margin-bottom: 15px; }
        .back { display: inline-block; margin-top: 20px; color: #0066cc; text-decoration: none; }
        .back:hover { text-decoration: underline; }
        .no-students { text-align: center; color: #666; padding: 40px; font-style: italic; }
    </style>
</head>
<body>
<div class="container">
    <h2>My Students</h2>
    
    <?php if ($teacher): ?>
    <div class="info-section">
        <h3>Teacher Information</h3>
        <p><strong>Name:</strong> <?php echo htmlspecialchars($teacher['full_name']); ?></p>
        <p><strong>Subject:</strong> <?php echo htmlspecialchars($teacher['subject'] ?: 'Not specified'); ?></p>
    </div>
    <?php endif; ?>
    
    <div class="student-count">
        Total Students: <?php echo $students->num_rows; ?>
    </div>
    
    <?php if ($students->num_rows > 0): ?>
    <table>
        <tr>
            <th>Student ID</th>
            <th>Full Name</th>
            <th>Username</th>
            <th>Class ID</th>
            <th>Gender</th>
            <th>Date of Birth</th>
            <th>Actions</th>
        </tr>
        <?php while ($student = $students->fetch_assoc()): ?>
        <tr>
            <td><?php echo $student['id']; ?></td>
            <td><?php echo htmlspecialchars($student['full_name']); ?></td>
            <td><?php echo htmlspecialchars($student['username'] ?: 'Not linked'); ?></td>
            <td><?php echo htmlspecialchars($student['class_id'] ?: 'Not assigned'); ?></td>
            <td><?php echo htmlspecialchars($student['gender']); ?></td>
            <td><?php echo htmlspecialchars($student['dob']); ?></td>
            <td>
                <?php if ($student['user_id']): ?>
                <a href="messages.php?recipient=<?php echo $student['user_id']; ?>" style="color: #0066cc; text-decoration: none;">Send Message</a>
                <?php else: ?>
                <span style="color: #999;">No user account</span>
                <?php endif; ?>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    <?php else: ?>
    <div class="no-students">
        <p>No students assigned yet.</p>
        <p>Students will appear here once the class assignment system is implemented.</p>
    </div>
    <?php endif; ?>
    
    <a class="back" href="dashboard.php" onclick="if(window.parent !== window) { window.parent.handleNavigation('dashboard_home'); return false; }">&larr; Back to Dashboard</a>
</div>
</body>
</html>