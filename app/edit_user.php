<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}
require_once 'db_connect.php';

$message = '';
$message_type = '';

if (!isset($_GET['id'])) {
    header("Location: user_management.php");
    exit();
}
$id = intval($_GET['id']);

// Add columns if they don't exist
$result = $conn->query("SHOW COLUMNS FROM users LIKE 'fullname'");
if ($result->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN fullname VARCHAR(100)");
}

$result = $conn->query("SHOW COLUMNS FROM users LIKE 'gender'");
if ($result->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN gender VARCHAR(10)");
}

$result = $conn->query("SHOW COLUMNS FROM users LIKE 'dob'");
if ($result->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN dob DATE");
}

// Get user data
$stmt = $conn->prepare("SELECT username, fullname, role, gender, dob FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: user_management.php");
    exit();
}

$user = $result->fetch_assoc();
$stmt->close();

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $fullname = trim($_POST['fullname']);
    $role = $_POST['role'];
    $password = trim($_POST['password']);
    $gender = $_POST['gender'];
    $dob = $_POST['dob'];
    
    if ($username && $fullname && $role) {
        // Check username doesn't exist for other users
        $check = $conn->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $check->bind_param("si", $username, $id);
        $check->execute();
        
        if ($check->get_result()->num_rows > 0) {
            $message = "Username already exists!";
            $message_type = "error";
        } else {
            // Update user
            if ($password) {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("UPDATE users SET username=?, fullname=?, password=?, role=?, gender=?, dob=? WHERE id=?");
                $stmt->bind_param("ssssssi", $username, $fullname, $hashed, $role, $gender, $dob, $id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET username=?, fullname=?, role=?, gender=?, dob=? WHERE id=?");
                $stmt->bind_param("sssssi", $username, $fullname, $role, $gender, $dob, $id);
            }
            
            if ($stmt->execute()) {
                // Handle role changes
                if ($user['role'] !== $role) {
                    // Remove from old role table
                    if ($user['role'] === 'student') {
                        $conn->query("DELETE FROM students WHERE user_id = $id");
                    } elseif ($user['role'] === 'teacher') {
                        $conn->query("DELETE FROM teachers WHERE user_id = $id");
                    }
                    
                    // Add to new role table
                    if ($role === 'student') {
                        $student_stmt = $conn->prepare("INSERT INTO students (user_id, full_name, gender, dob) VALUES (?, ?, ?, ?)");
                        $student_stmt->bind_param("isss", $id, $fullname, $gender, $dob);
                        $student_stmt->execute();
                        $student_stmt->close();
                    } elseif ($role === 'teacher') {
                        $teacher_stmt = $conn->prepare("INSERT INTO teachers (user_id, full_name) VALUES (?, ?)");
                        $teacher_stmt->bind_param("is", $id, $fullname);
                        $teacher_stmt->execute();
                        $teacher_stmt->close();
                    }
                } else {
                    // Update existing records if role didn't change
                    if ($role === 'student') {
                        $update_stmt = $conn->prepare("UPDATE students SET full_name=?, gender=?, dob=? WHERE user_id=?");
                        $update_stmt->bind_param("sssi", $fullname, $gender, $dob, $id);
                        $update_stmt->execute();
                        $update_stmt->close();
                    } elseif ($role === 'teacher') {
                        $update_stmt = $conn->prepare("UPDATE teachers SET full_name=? WHERE user_id=?");
                        $update_stmt->bind_param("si", $fullname, $id);
                        $update_stmt->execute();
                        $update_stmt->close();
                    }
                }
                
                $message = "User updated successfully!";
                $message_type = "success";
                // Update local data
                $user['username'] = $username;
                $user['fullname'] = $fullname;
                $user['role'] = $role;
                $user['gender'] = $gender;
                $user['dob'] = $dob;
            } else {
                $message = "Error: " . $stmt->error;
                $message_type = "error";
            }
            $stmt->close();
        }
        $check->close();
    } else {
        $message = "Please fill required fields!";
        $message_type = "error";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit User</title>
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
            max-width: 600px;
            margin: 0 auto;
        }
        h2 { 
            margin-bottom: 30px; 
            color: #333;
            text-align: center;
        }
        
        /* Message styling */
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
        
        /* Form styling */
        .form-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 8px;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            color: #555;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 12px;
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
            width: 100%;
        }
        .btn:hover {
            background: #004999;
        }
        .back {
            display: inline-block;
            margin-top: 20px;
            color: #0066cc;
            text-decoration: none;
            text-align: center;
            width: 100%;
        }
        .back:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Edit User</h2>
    
    <?php if ($message): ?>
        <div class="message <?php echo $message_type; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    
    <div class="form-section">
        <form method="post">
            <div class="form-group">
                <label for="fullname">Full Name *</label>
                <input type="text" id="fullname" name="fullname" value="<?php echo htmlspecialchars($user['fullname'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label for="username">Username *</label>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
            </div>
            <div class="form-group">
                <label for="password">New Password (leave blank to keep current)</label>
                <input type="password" id="password" name="password" placeholder="Enter new password">
            </div>
            <div class="form-group">
                <label for="role">Role *</label>
                <select id="role" name="role" required>
                    <option value="admin" <?php if ($user['role'] === 'admin') echo 'selected'; ?>>Admin</option>
                    <option value="teacher" <?php if ($user['role'] === 'teacher') echo 'selected'; ?>>Teacher</option>
                    <option value="student" <?php if ($user['role'] === 'student') echo 'selected'; ?>>Student</option>
                </select>
            </div>
            <div class="form-group">
                <label for="gender">Gender</label>
                <select id="gender" name="gender">
                    <option value="">Select Gender</option>
                    <option value="Male" <?php if ($user['gender'] === 'Male') echo 'selected'; ?>>Male</option>
                    <option value="Female" <?php if ($user['gender'] === 'Female') echo 'selected'; ?>>Female</option>
                    <option value="Other" <?php if ($user['gender'] === 'Other') echo 'selected'; ?>>Other</option>
                </select>
            </div>
            <div class="form-group">
                <label for="dob">Date of Birth</label>
                <input type="date" id="dob" name="dob" value="<?php echo $user['dob']; ?>">
            </div>
            <button type="submit" class="btn">Update User</button>
        </form>
    </div>
    
    <a href="dashboard.php" class="back">&larr; Back to Dashboard</a>
</div>
</body>
</html> 