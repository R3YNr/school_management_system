<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
require_once 'db_connect.php';

// Get user details
$stmt = $conn->prepare("SELECT * FROM users WHERE id = ?");
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Get additional details based on role
$additional_info = null;
if ($_SESSION['role'] === 'student') {
    $stmt = $conn->prepare("SELECT * FROM students WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $additional_info = $stmt->get_result()->fetch_assoc();
    $stmt->close();
} elseif ($_SESSION['role'] === 'teacher') {
    $stmt = $conn->prepare("SELECT * FROM teachers WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $additional_info = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Handle password update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    if (password_verify($current_password, $user['password'])) {
        if ($new_password === $confirm_password && strlen($new_password) >= 6) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed_password, $_SESSION['user_id']);
            $stmt->execute();
            $stmt->close();
            $success_message = "Password updated successfully!";
        } else {
            $error_message = "New passwords don't match or are too short (minimum 6 characters).";
        }
    } else {
        $error_message = "Current password is incorrect.";
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>User Profile</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; }
        .container { background: #fff; padding: 30px 40px; margin: 40px auto; max-width: 600px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { margin-bottom: 20px; color: #0066cc; }
        .profile-section { margin-bottom: 30px; padding: 20px; background: #f9f9f9; border-radius: 6px; }
        .profile-section h3 { margin-top: 0; color: #333; }
        .info-row { display: flex; margin: 10px 0; }
        .info-label { font-weight: bold; width: 150px; color: #555; }
        .info-value { color: #333; }
        .form-group { margin: 15px 0; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; color: #333; }
        .form-group input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        button { padding: 10px 20px; background: #0066cc; color: #fff; border: none; border-radius: 4px; font-weight: bold; cursor: pointer; }
        button:hover { background: #004999; }
        .alert { padding: 10px; margin: 15px 0; border-radius: 4px; }
        .alert.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .back { display: inline-block; margin-top: 20px; color: #0066cc; text-decoration: none; }
        .back:hover { text-decoration: underline; }
        .role-badge { display: inline-block; background: #0066cc; color: white; padding: 5px 15px; border-radius: 20px; font-size: 0.9rem; text-transform: capitalize; }
    </style>
</head>
<body>
<div class="container">
    <h2>User Profile</h2>
    
    <?php if (isset($success_message)): ?>
        <div class="alert success"><?php echo $success_message; ?></div>
    <?php endif; ?>
    
    <?php if (isset($error_message)): ?>
        <div class="alert error"><?php echo $error_message; ?></div>
    <?php endif; ?>
    
    <div class="profile-section">
        <h3>Basic Information</h3>
        <div class="info-row">
            <div class="info-label">User ID:</div>
            <div class="info-value"><?php echo htmlspecialchars($user['id']); ?></div>
        </div>
        <div class="info-row">
            <div class="info-label">Username:</div>
            <div class="info-value"><?php echo htmlspecialchars($user['username']); ?></div>
        </div>
        <div class="info-row">
            <div class="info-label">Role:</div>
            <div class="info-value"><span class="role-badge"><?php echo htmlspecialchars($user['role']); ?></span></div>
        </div>
        <div class="info-row">
            <div class="info-label">Gender:</div>
            <div class="info-value"><?php echo htmlspecialchars($user['gender']); ?></div>
        </div>
    </div>
    
    <?php if ($additional_info): ?>
    <div class="profile-section">
        <h3><?php echo ucfirst($_SESSION['role']); ?> Information</h3>
        <?php if ($_SESSION['role'] === 'student'): ?>
            <div class="info-row">
                <div class="info-label">Full Name:</div>
                <div class="info-value"><?php echo htmlspecialchars($additional_info['full_name']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Class ID:</div>
                <div class="info-value"><?php echo htmlspecialchars($additional_info['class_id'] ?: 'Not assigned'); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Date of Birth:</div>
                <div class="info-value"><?php echo htmlspecialchars($additional_info['dob']); ?></div>
            </div>
        <?php elseif ($_SESSION['role'] === 'teacher'): ?>
            <div class="info-row">
                <div class="info-label">Full Name:</div>
                <div class="info-value"><?php echo htmlspecialchars($additional_info['full_name']); ?></div>
            </div>
            <div class="info-row">
                <div class="info-label">Subject:</div>
                <div class="info-value"><?php echo htmlspecialchars($additional_info['subject'] ?: 'Not specified'); ?></div>
            </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <div class="profile-section">
        <h3>Change Password</h3>
        <form method="post">
            <div class="form-group">
                <label for="current_password">Current Password:</label>
                <input type="password" id="current_password" name="current_password" required>
            </div>
            <div class="form-group">
                <label for="new_password">New Password:</label>
                <input type="password" id="new_password" name="new_password" required minlength="6">
            </div>
            <div class="form-group">
                <label for="confirm_password">Confirm New Password:</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
            </div>
            <button type="submit" name="update_password">Update Password</button>
        </form>
    </div>
    
    <a class="back" href="dashboard.php">&larr; Back to Dashboard</a>
</div>
</body>
</html>