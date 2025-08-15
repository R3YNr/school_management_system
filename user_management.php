<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}
require_once 'db_connect.php';

$message = '';
$message_type = '';

// Handle add user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];
    $gender = $_POST['gender'];
    $dob = $_POST['dob'];
    
    // Validation
    if (empty($username) || empty($password) || empty($role)) {
        $message = "Please fill in all required fields (Username, Password, Role).";
        $message_type = "error";
    } else {
        // Check if username already exists
        $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
        if (!$check_stmt) {
            $message = "Database error: " . $conn->error;
            $message_type = "error";
        } else {
            $check_stmt->bind_param("s", $username);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                $message = "Username already exists. Please choose a different username.";
                $message_type = "error";
            } else {
                // Hash password and insert user
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                // Check if users table has gender and dob columns
                $table_check = $conn->query("SHOW COLUMNS FROM users LIKE 'gender'");
                if ($table_check->num_rows == 0) {
                    // Add gender and dob columns if they don't exist
                    $conn->query("ALTER TABLE users ADD COLUMN gender VARCHAR(10) NULL");
                    $conn->query("ALTER TABLE users ADD COLUMN dob DATE NULL");
                }
                
                // Insert user with additional fields
                $stmt = $conn->prepare("INSERT INTO users (username, password, role, gender, dob) VALUES (?, ?, ?, ?, ?)");
                if (!$stmt) {
                    $message = "Database error: " . $conn->error;
                    $message_type = "error";
                } else {
                    $stmt->bind_param("sssss", $username, $hashed_password, $role, $gender, $dob);
                    
                    if ($stmt->execute()) {
                        $message = "User added successfully!";
                        $message_type = "success";
                    } else {
                        $message = "Error adding user: " . $stmt->error;
                        $message_type = "error";
                    }
                    $stmt->close();
                }
            }
            $check_stmt->close();
        }
    }
}

// Handle delete user
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if ($id !== $_SESSION['user_id']) { // Prevent self-delete
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $message = "User deleted successfully!";
            $message_type = "success";
        } else {
            $message = "Error deleting user.";
            $message_type = "error";
        }
        $stmt->close();
    } else {
        $message = "You cannot delete your own account.";
        $message_type = "error";
    }
}

// Check if gender and dob columns exist, if not add them
$table_check = $conn->query("SHOW COLUMNS FROM users LIKE 'gender'");
if ($table_check->num_rows == 0) {
    $conn->query("ALTER TABLE users ADD COLUMN gender VARCHAR(10) NULL");
    $conn->query("ALTER TABLE users ADD COLUMN dob DATE NULL");
}

// Fetch users with all fields - use a safer approach
$users_result = $conn->query("SELECT id, username, role, gender, dob FROM users ORDER BY id");
if (!$users_result) {
    // If the query fails, try without the new columns
    $users_result = $conn->query("SELECT id, username, role FROM users ORDER BY id");
    if (!$users_result) {
        $message = "Error fetching users: " . $conn->error;
        $message_type = "error";
        $users_result = false;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>User Management</title>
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
        
        /* Table styling */
        .table-section {
            overflow-x: auto;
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
        .role-text {
            font-weight: bold;
            text-transform: capitalize;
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
        <h2>User Management</h2>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Add User Form -->
        <div class="form-section">
            <h3>Add New User</h3>
            <form method="post">
                <div class="form-row">
                    <div class="form-group">
                        <label for="username">Username *</label>
                        <input type="text" id="username" name="username" required>
                    </div>
                    <div class="form-group">
                        <label for="password">Password *</label>
                        <input type="password" id="password" name="password" required>
                    </div>
                    <div class="form-group">
                        <label for="role">Role *</label>
                        <select id="role" name="role" required>
                            <option value="">Select Role</option>
                            <option value="admin">Admin</option>
                            <option value="teacher">Teacher</option>
                            <option value="student">Student</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="gender">Gender</label>
                        <select id="gender" name="gender">
                            <option value="">Select Gender</option>
                            <option value="Male">Male</option>
                            <option value="Female">Female</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="dob">Date of Birth</label>
                        <input type="date" id="dob" name="dob">
                    </div>
                    <div class="form-group">
                        <button type="submit" name="add_user" class="btn">Add User</button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Users Table -->
        <div class="table-section">
            <h3>All Users</h3>
            <?php if ($users_result && $users_result->num_rows > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Role</th>
                            <?php if ($users_result->fetch_field_direct(3) && $users_result->fetch_field_direct(3)->name == 'gender'): ?>
                                <th>Gender</th>
                                <th>Date of Birth</th>
                            <?php endif; ?>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Reset the result pointer
                        $users_result->data_seek(0);
                        while ($user = $users_result->fetch_assoc()): 
                        ?>
                        <tr>
                            <td><?php echo $user['id']; ?></td>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td>
                                <span class="role-text">
                                    <?php echo ucfirst(htmlspecialchars($user['role'])); ?>
                                </span>
                            </td>
                            <?php if (isset($user['gender'])): ?>
                                <td><?php echo htmlspecialchars($user['gender'] ?: '-'); ?></td>
                                <td><?php echo $user['dob'] ? date('M d, Y', strtotime($user['dob'])) : '-'; ?></td>
                            <?php endif; ?>
                            <td class="actions">
                                <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                                    <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn-edit">Edit</a>
                                    <a href="user_management.php?delete=<?php echo $user['id']; ?>" 
                                       class="btn-delete" 
                                       onclick="return confirm('Are you sure you want to delete this user?')">Delete</a>
                                <?php else: ?>
                                    <span style="color: #666; font-style: italic;">(Current User)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="text-align: center; color: #666; padding: 20px;">No users found.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>