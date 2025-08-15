<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}
require_once 'db_connect.php';

$message = '';
$message_type = '';

// Create classes table
$conn->query("CREATE TABLE IF NOT EXISTS classes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(100) NOT NULL,
    year VARCHAR(10) NOT NULL
)");

// Handle add class
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_class'])) {
    $class_name = trim($_POST['class_name'] ?? '');
    $year = trim($_POST['year'] ?? '');
    
    if (!empty($class_name) && !empty($year)) {
        $stmt = $conn->prepare("INSERT INTO classes (class_name, year) VALUES (?, ?)");
        if ($stmt) {
            $stmt->bind_param("ss", $class_name, $year);
            if ($stmt->execute()) {
                $message = "Class added successfully!";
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
        $message = "Please fill all fields!";
        $message_type = "error";
    }
}

// Handle delete class
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM classes WHERE id = ?");
    if ($stmt) {
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = "Class deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Error deleting class: " . $stmt->error;
            $message_type = "error";
        }
        $stmt->close();
    }
}

// Fetch classes
$classes = $conn->query("SELECT * FROM classes ORDER BY year DESC, class_name");
if (!$classes) {
    $message = "Error fetching classes: " . $conn->error;
    $message_type = "error";
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Class Management</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; }
        .container { background: #fff; padding: 30px 40px; margin: 40px auto; max-width: 800px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { margin-bottom: 20px; color: #0066cc; }
        .message { padding: 15px; margin-bottom: 20px; border-radius: 5px; }
        .message.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        form { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px; }
        input { width: 200px; padding: 8px; margin: 0 10px 10px 0; border: 1px solid #ddd; border-radius: 4px; }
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
    <h2>Class Management</h2>
    
    <?php if ($message): ?>
        <div class="message <?php echo $message_type; ?>"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>
    
    <form method="post" action="class_management.php">
        <h3>Add New Class</h3>
        <input type="text" name="class_name" placeholder="Class Name (e.g., Grade 1A)" required>
        <input type="text" name="year" placeholder="Year (e.g., 2024)" required>
        <button type="submit" name="add_class">Add Class</button>
    </form>
    
    <h3>All Classes</h3>
    <table>
        <tr><th>ID</th><th>Class Name</th><th>Year</th><th>Actions</th></tr>
        <?php while ($class = $classes->fetch_assoc()): ?>
        <tr>
            <td><?php echo $class['id']; ?></td>
            <td><?php echo htmlspecialchars($class['class_name']); ?></td>
            <td><?php echo htmlspecialchars($class['year']); ?></td>
            <td class="actions">
                <a href="class_management.php?delete=<?php echo $class['id']; ?>" onclick="return confirm('Delete this class?')">Delete</a>
            </td>
        </tr>
        <?php endwhile; ?>
    </table>
    
    <a class="back" href="dashboard.php" onclick="if(window.parent !== window) { window.parent.handleNavigation('dashboard_home'); return false; }">&larr; Back to Dashboard</a>
</div>
</body>
</html>