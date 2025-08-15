<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}
require_once 'db_connect.php';

$message = '';
$message_type = '';

// Create subjects table (without foreign keys for now to avoid issues)
$conn->query("CREATE TABLE IF NOT EXISTS subjects (
    id INT AUTO_INCREMENT PRIMARY KEY,
    subject_name VARCHAR(100) NOT NULL,
    class_id INT,
    teacher_id INT
)");

// Handle add subject
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_subject'])) {
    $subject_name = trim($_POST['subject_name'] ?? '');
    $class_id = !empty($_POST['class_id']) ? intval($_POST['class_id']) : null;
    $teacher_id = !empty($_POST['teacher_id']) ? intval($_POST['teacher_id']) : null;
    
    if (!empty($subject_name)) {
        $stmt = $conn->prepare("INSERT INTO subjects (subject_name, class_id, teacher_id) VALUES (?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("sii", $subject_name, $class_id, $teacher_id);
            if ($stmt->execute()) {
                $message = "Subject added successfully!";
                $message_type = "success";
            } else {
                $message = "Error: " . $stmt->error;
                $message_type = "error";
            }
            $stmt->close();
        } else {
            $message = "Database error: " . $conn->error;
            $message_type = "error";
        }
    } else {
        $message = "Subject name is required!";
        $message_type = "error";
    }
}

// Handle delete subject
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM subjects WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = "Subject deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Error deleting subject: " . $stmt->error;
            $message_type = "error";
        }
        $stmt->close();
    }
}

// Fetch subjects with class and teacher names
$subjects = $conn->query("
    SELECT s.*, 
           c.class_name, 
           t.full_name as teacher_name
    FROM subjects s 
    LEFT JOIN classes c ON s.class_id = c.id 
    LEFT JOIN teachers t ON s.teacher_id = t.id 
    ORDER BY s.subject_name
");

// Fetch classes for dropdown
$classes = $conn->query("SELECT * FROM classes ORDER BY year DESC, class_name");

// Fetch teachers for dropdown
$teachers = $conn->query("SELECT * FROM teachers ORDER BY full_name");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Subject Management</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; }
        .container { background: #fff; padding: 30px 40px; margin: 40px auto; max-width: 1000px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { margin-bottom: 20px; color: #0066cc; }
        .message { padding: 15px; margin-bottom: 20px; border-radius: 5px; }
        .message.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        form { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px; }
        input, select { width: 200px; padding: 8px; margin: 0 10px 10px 0; border: 1px solid #ddd; border-radius: 4px; }
        button { padding: 8px 20px; background: #0066cc; color: #fff; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background: #004999; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #0066cc; color: #fff; }
        tr:nth-child(even) { background: #f9f9f9; }
        .actions a { color: #c00; text-decoration: none; margin: 0 5px; }
        .actions a:hover { text-decoration: underline; }
        .back { display: inline-block; margin-top: 10px; color: #0066cc; text-decoration: none; }
        .back:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="container">
    <h2>Subject Management</h2>
    
    <?php if ($message): ?>
        <div class="message <?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <form method="post" action="subject_management.php">
        <h3>Add New Subject</h3>
        <br>
        <input type="text" name="subject_name" placeholder="Subject Name" required>
        <select name="class_id">
            <option value="">Select Class (Optional)</option>
            <?php 
            if ($classes) {
                $classes->data_seek(0); // Reset pointer
                while ($class = $classes->fetch_assoc()): 
                ?>
                <option value="<?php echo $class['id']; ?>"><?php echo htmlspecialchars($class['class_name'] . ' - ' . $class['year']); ?></option>
                <?php endwhile; 
            }
            ?>
        </select>
        <select name="teacher_id">
            <option value="">Select Teacher (Optional)</option>
            <?php 
            if ($teachers) {
                while ($teacher = $teachers->fetch_assoc()): 
                ?>
                <option value="<?php echo $teacher['id']; ?>"><?php echo htmlspecialchars($teacher['full_name']); ?></option>
                <?php endwhile; 
            }
            ?>
        </select>
        <br><br>
        <button type="submit" name="add_subject">Add Subject</button>
    </form>
    
    <h3>All Subjects</h3>
    <table>
        <tr><th>ID</th><th>Subject Name</th><th>Class</th><th>Teacher</th><th>Actions</th></tr>
        <?php while ($subject = $subjects->fetch_assoc()): ?>
        <tr>
            <td><?php echo $subject['id']; ?></td>
            <td><?php echo htmlspecialchars($subject['subject_name']); ?></td>
            <td><?php echo $subject['class_name'] ? htmlspecialchars($subject['class_name']) : 'Not assigned'; ?></td>
            <td><?php echo $subject['teacher_name'] ? htmlspecialchars($subject['teacher_name']) : 'Not assigned'; ?></td>
            <td class="actions">
                <a href="subject_management.php?delete=<?php echo $subject['id']; ?>" onclick="return confirm('Delete this subject?')">Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    
    <a class="back" href="dashboard.php" onclick="if(window.parent !== window) { window.parent.handleNavigation('dashboard_home'); return false; }">&larr; Back to Dashboard</a>
</div>
</body>
</html>