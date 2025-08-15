<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}
require_once 'db_connect.php';

$message = '';
$message_type = '';

// Handle add student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_student'])) {
    $full_name = trim($_POST['full_name']);
    $class_id = $_POST['class_id'] !== '' ? intval($_POST['class_id']) : null;
    $gender = $_POST['gender'];
    $dob = $_POST['dob'];
    $user_id = $_POST['user_id'] !== '' ? intval($_POST['user_id']) : null;
    
    if ($full_name && $gender && $dob) {
        $stmt = $conn->prepare("INSERT INTO students (user_id, full_name, class_id, gender, dob) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("isiss", $user_id, $full_name, $class_id, $gender, $dob);
        if ($stmt->execute()) {
            $message = "Student added successfully!";
            $message_type = "success";
        } else {
            $message = "Error adding student: " . $stmt->error;
            $message_type = "error";
        }
        $stmt->close();
    } else {
        $message = "Please fill in all required fields.";
        $message_type = "error";
    }
}

// Handle delete student
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM students WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = "Student deleted successfully!";
        $message_type = "success";
    } else {
        $message = "Error deleting student.";
        $message_type = "error";
    }
    $stmt->close();
}

// Fetch students from users table (role = 'student')
$students_from_users = $conn->query("SELECT id, username, fullname, gender, dob FROM users WHERE role = 'student' ORDER BY id");

// Fetch students from students table
$students_from_table = $conn->query("SELECT * FROM students ORDER BY id");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Student Management</title>
    <style>
        body { 
            font-family: Arial, sans-serif; 
            background: #f4f6f9; 
            margin: 0;
            padding: 20px;
        }
        .container { 
            background: #fff; 
            padding: 30px; 
            border-radius: 10px; 
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 1200px;
            margin: 0 auto;
        }
        h2 { 
            margin-bottom: 30px; 
            color: #333;
            text-align: center;
        }
        .message {
            padding: 15px; 
            margin-bottom: 20px; 
            border-radius: 5px; 
            text-align: center;
        }
        .message.success { 
            background: #d4edda; 
            color: #155724; 
            border: 1px solid #c3e6cb; 
        }
        .message.error { 
            background: #f8d7da; 
            color: #721c24; 
            border: 1px solid #f5c6cb; 
        }
        .form-section { 
            background: #f8f9fa; 
            padding: 25px; 
            border-radius: 8px; 
            margin-bottom: 30px; 
        }
        .form-section h3 { 
            margin-top: 0; 
            color: #333; 
            margin-bottom: 20px; 
        }
        .form-row { 
            display: flex; 
            gap: 15px; 
            margin-bottom: 15px; 
            align-items: end; 
            flex-wrap: wrap; 
        }
        .form-group { 
            flex: 1; 
            min-width: 200px; 
        }
        .form-group label { 
            display: block; 
            margin-bottom: 5px; 
            font-weight: bold; 
            color: #555; 
        }
        .form-group input, .form-group select { 
            width: 100%; 
            padding: 10px; 
            border: 1px solid #ddd; 
            border-radius: 5px; 
            font-size: 14px; 
            box-sizing: border-box; 
        }
        .form-group input:focus, .form-group select:focus { 
            outline: none; 
            border-color: #0066cc; 
            box-shadow: 0 0 5px rgba(0,102,204,0.2); 
        }
        .btn { 
            padding: 12px 25px; 
            background: #0066cc; 
            color: #fff; 
            border: none; 
            border-radius: 5px; 
            font-size: 14px; 
            font-weight: bold; 
            cursor: pointer; 
            transition: background 0.3s; 
        }
        .btn:hover { 
            background: #004999; 
        }
        .table-section { 
            overflow-x: auto; 
            margin-bottom: 30px;
        }
        table { 
            width: 100%; 
            border-collapse: collapse; 
            margin-top: 20px; 
            background: white; 
            border-radius: 8px; 
            overflow: hidden; 
            box-shadow: 0 2px 5px rgba(0,0,0,0.1); 
        }
        th, td { 
            padding: 12px; 
            text-align: left; 
            border-bottom: 1px solid #eee; 
        }
        th { 
            background: #0066cc; 
            color: white; 
            font-weight: bold; 
        }
        tr:hover { 
            background: #f8f9fa; 
        }
        .actions { 
            display: flex; 
            gap: 10px; 
        }
        .btn-edit { 
            padding: 6px 12px; 
            background: #28a745; 
            color: white; 
            text-decoration: none; 
            border-radius: 4px; 
            font-size: 12px; 
        }
        .btn-delete { 
            padding: 6px 12px; 
            background: #dc3545; 
            color: white; 
            text-decoration: none; 
            border-radius: 4px; 
            font-size: 12px; 
        }
        .btn-edit:hover, .btn-delete:hover { 
            opacity: 0.8; 
        }
        .section-title {
            margin: 30px 0 20px 0;
            color: #333;
            border-bottom: 2px solid #0066cc;
            padding-bottom: 10px;
        }
        @media (max-width: 768px) { 
            .form-row { 
                flex-direction: column; 
                gap: 10px; 
            } 
            .actions { 
                flex-direction: column; 
                gap: 5px; 
            } 
            .form-group { 
                min-width: auto; 
            } 
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Student Management</h2>
    
    <?php if ($message): ?>
        <div class="message <?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    
    <!-- Add Student Form -->
    <div class="form-section">
        <h3>Add New Student</h3>
        <form method="post">
            <div class="form-row">
                <div class="form-group">
                    <label for="user_id">User ID (optional)</label>
                    <input type="number" id="user_id" name="user_id" placeholder="User ID from users table">
                </div>
                <div class="form-group">
                    <label for="full_name">Full Name *</label>
                    <input type="text" id="full_name" name="full_name" required>
                </div>
                
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="gender">Gender *</label>
                    <select id="gender" name="gender" required>
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                <div class="form-group">
                    <label for="dob">Date of Birth *</label>
                    <input type="date" id="dob" name="dob" required>
                </div>
                <div class="form-group">
                    <button type="submit" name="add_student" class="btn">Add Student</button>
                </div>
            </div>
        </form>
    </div>
    
    <!-- Students from Users Table -->
    <div class="table-section">
        <h3 class="section-title">Students Table</h3>
        <?php if ($students_from_users && $students_from_users->num_rows > 0): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Username</th>
                        <th>Full Name</th>
                        <th>Gender</th>
                        <th>Date of Birth</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($student = $students_from_users->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $student['id']; ?></td>
                        <td><?php echo htmlspecialchars($student['username']); ?></td>
                        <td><?php echo htmlspecialchars($student['fullname'] ?: '-'); ?></td>
                        <td><?php echo htmlspecialchars($student['gender'] ?: '-'); ?></td>
                        <td><?php echo $student['dob'] ? date('M d, Y', strtotime($student['dob'])) : '-'; ?></td>
                        <td class="actions">
                            <a href="edit_user.php?id=<?php echo $student['id']; ?>" class="btn-edit">Edit</a>
                            <a href="user_management.php?delete=<?php echo $student['id']; ?>" class="btn-delete" onclick="return confirm('Are you sure you want to delete this student?')">Delete</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="text-align: center; color: #666; padding: 20px;">No students found in users table.</p>
        <?php endif; ?>
    </div>
    
</div>
</body>
</html> 