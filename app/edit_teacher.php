<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}
require_once 'db_connect.php';

if (!isset($_GET['id'])) {
    header("Location: teacher_management.php");
    exit();
}
$id = intval($_GET['id']);

// Fetch teacher data
$stmt = $conn->prepare("SELECT user_id, full_name, subject FROM teachers WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->bind_result($user_id, $full_name, $subject);
$stmt->fetch();
$stmt->close();

// Handle update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_user_id = $_POST['user_id'] !== '' ? intval($_POST['user_id']) : null;
    $new_full_name = trim($_POST['full_name']);
    $new_subject = trim($_POST['subject']);
    $stmt = $conn->prepare("UPDATE teachers SET user_id=?, full_name=?, subject=? WHERE id=?");
    $stmt->bind_param("issi", $new_user_id, $new_full_name, $new_subject, $id);
    $stmt->execute();
    $stmt->close();
    header("Location: teacher_management.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Edit Teacher</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f6f9; }
        .container { background: #fff; padding: 30px 40px; margin: 40px auto; max-width: 400px; border-radius: 8px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { margin-bottom: 20px; }
        form { margin-bottom: 20px; }
        input { padding: 6px; margin: 0 5px 10px 0; border-radius: 4px; border: 1px solid #ccc; width: 100%; }
        button { padding: 6px 16px; background: #0066cc; color: #fff; border: none; border-radius: 4px; font-weight: bold; width: 100%; }
        button:hover { background: #004999; }
        .back { display: inline-block; margin-top: 10px; color: #0066cc; text-decoration: none; }
        .back:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="container">
    <h2>Edit Teacher</h2>
    <form method="post">
        <input type="number" name="user_id" value="<?php echo htmlspecialchars($user_id); ?>" placeholder="User ID (optional)" />
        <input type="text" name="full_name" value="<?php echo htmlspecialchars($full_name); ?>" placeholder="Full Name" required />
        <input type="text" name="subject" value="<?php echo htmlspecialchars($subject); ?>" placeholder="Subject (optional)" />
        <button type="submit">Update Teacher</button>
    </form>
    <a class="back" href="teacher_management.php">&larr; Back to Teacher Management</a>
</div>
</body>
</html> 