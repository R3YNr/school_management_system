<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}
require_once 'db_connect.php';

if (!isset($_GET['id'])) {
    header("Location: student_management.php");
    exit();
}
$id = intval($_GET['id']);

// Fetch student data
$stmt = $conn->prepare("SELECT user_id, full_name, class_id, gender, dob FROM students WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($user_id, $full_name, $class_id, $gender, $dob);
$stmt->fetch();
$stmt->close();

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_user_id = $_POST['user_id'] !== '' ? intval($_POST['user_id']) : null;
    $new_full_name = trim($_POST['full_name']);
    $new_class_id = $_POST['class_id'] !== '' ? intval($_POST['class_id']) : null;
    $new_gender = $_POST['gender'];
    $new_dob = $_POST['dob'];
    $stmt = $conn->prepare("UPDATE students SET user_id=?, full_name=?, class_id=?, gender=?, dob=? WHERE id=?");
    $stmt->bind_param("isissi", $new_user_id, $new_full_name, $new_class_id, $new_gender, $new_dob, $id);
    $stmt->execute();
    $stmt->close();
    header("Location: student_management.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Student</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; }
        .container { background: #fff; padding: 30px 40px; margin: 40px auto; max-width: 400px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { margin-bottom: 20px; }
        form { margin-bottom: 20px; }
        input, select { padding: 6px; margin: 0 5px 10px 0; border-radius: 4px; border: 1px solid #ccc; width: 100%; }
        button { padding: 6px 16px; background: #0066cc; color: #fff; border: none; border-radius: 4px; font-weight: bold; width: 100%; }
        button:hover { background: #004999; }
        .back { display: inline-block; margin-top: 10px; color: #0066cc; text-decoration: none; }
        .back:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="container">
    <h2>Edit Student</h2>
    <form method="post">
        <input type="number" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>" placeholder="User ID (optional)" />
        <input type="text" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>" placeholder="Full Name" required />
        <input type="number" name="class_id" value="<?php echo htmlspecialchars($class_id); ?>" placeholder="Class ID (optional)" />
        <select name="gender" required>
            <option value="Male" <?php if ($gender==="Male") echo "selected"; ?>>Male</option>
            <option value="Female" <?php if ($gender==="Female") echo "selected"; ?>>Female</option>
        </select>
        <input type="date" name="dob" value="<?php echo htmlspecialchars($dob); ?>" placeholder="Date of Birth" required />
        <button type="submit">Update Student</button>
    </form>
    <a class="back" href="student_management.php">&larr; Back to Student Management</a>
</div>
</body>
</html> 