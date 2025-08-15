<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}
require_once 'db_connect.php';

$message = '';
$message_type = '';

// Create settings table if it doesn't exist
$conn->query("CREATE TABLE IF NOT EXISTS school_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) UNIQUE NOT NULL,
    setting_value TEXT,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)");

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    $school_name = trim($_POST['school_name']);
    $school_address = trim($_POST['school_address']);
    $school_email = trim($_POST['school_email']);
    $school_phone = trim($_POST['school_phone']);
    $school_website = trim($_POST['school_website']);
    $school_principal = trim($_POST['school_principal']);
    
    // Update or insert settings
    $settings = [
        'school_name' => $school_name,
        'school_address' => $school_address,
        'school_email' => $school_email,
        'school_phone' => $school_phone,
        'school_website' => $school_website,
        'school_principal' => $school_principal
    ];
    
    $success = true;
    foreach ($settings as $key => $value) {
        $stmt = $conn->prepare("INSERT INTO school_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        if (!$stmt) {
            $success = false;
            break;
        }
        $stmt->bind_param("sss", $key, $value, $value);
        if (!$stmt->execute()) {
            $success = false;
            break;
        }
        $stmt->close();
    }
    
    if ($success) {
        $message = "School settings updated successfully!";
        $message_type = "success";
    } else {
        $message = "Error updating settings.";
        $message_type = "error";
    }
}

// Fetch current settings
$settings_result = $conn->query("SELECT setting_key, setting_value FROM school_settings");
$current_settings = [];
if ($settings_result) {
    while ($row = $settings_result->fetch_assoc()) {
        $current_settings[$row['setting_key']] = $row['setting_value'];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>School Settings</title>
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
            max-width: 800px;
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
        .form-group input, .form-group textarea { 
            width: 100%; 
            padding: 10px; 
            border: 1px solid #ddd; 
            border-radius: 5px; 
            font-size: 14px; 
            box-sizing: border-box; 
        }
        .form-group textarea { 
            min-height: 80px; 
            resize: vertical; 
        }
        .form-group input:focus, .form-group textarea:focus { 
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
        .settings-display {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        .settings-display h3 {
            margin-top: 0;
            color: #333;
            margin-bottom: 15px;
        }
        .setting-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .setting-item:last-child {
            border-bottom: none;
        }
        .setting-label {
            font-weight: bold;
            color: #555;
        }
        .setting-value {
            color: #333;
        }
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 10px;
            }
            .form-group {
                min-width: auto;
            }
            .setting-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>School Settings</h2>
        
        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>
        
        <!-- Settings Form -->
        <div class="form-section">
            <h3>Update School Information</h3>
            <form method="post">
                <div class="form-row">
                    <div class="form-group">
                        <label for="school_name">School Name *</label>
                        <input type="text" id="school_name" name="school_name" 
                               value="<?php echo htmlspecialchars($current_settings['school_name'] ?? ''); ?>" required>
                    </div>
                    <div class="form-group">
                        <label for="school_principal">Principal Name</label>
                        <input type="text" id="school_principal" name="school_principal" 
                               value="<?php echo htmlspecialchars($current_settings['school_principal'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="school_email">School Email</label>
                        <input type="email" id="school_email" name="school_email" 
                               value="<?php echo htmlspecialchars($current_settings['school_email'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label for="school_phone">School Phone</label>
                        <input type="text" id="school_phone" name="school_phone" 
                               value="<?php echo htmlspecialchars($current_settings['school_phone'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="school_website">School Website</label>
                        <input type="url" id="school_website" name="school_website" 
                               value="<?php echo htmlspecialchars($current_settings['school_website'] ?? ''); ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label for="school_address">School Address</label>
                        <textarea id="school_address" name="school_address" placeholder="Enter complete school address"><?php echo htmlspecialchars($current_settings['school_address'] ?? ''); ?></textarea>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <button type="submit" name="update_settings" class="btn">Update Settings</button>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- Current Settings Display -->
        <div class="settings-display">
            <h3>Current School Information</h3>
            <?php if (!empty($current_settings)): ?>
                <div class="setting-item">
                    <span class="setting-label">School Name:</span>
                    <span class="setting-value"><?php echo htmlspecialchars($current_settings['school_name'] ?? 'Not set'); ?></span>
                </div>
                <div class="setting-item">
                    <span class="setting-label">Principal:</span>
                    <span class="setting-value"><?php echo htmlspecialchars($current_settings['school_principal'] ?? 'Not set'); ?></span>
                </div>
                <div class="setting-item">
                    <span class="setting-label">Email:</span>
                    <span class="setting-value"><?php echo htmlspecialchars($current_settings['school_email'] ?? 'Not set'); ?></span>
                </div>
                <div class="setting-item">
                    <span class="setting-label">Phone:</span>
                    <span class="setting-value"><?php echo htmlspecialchars($current_settings['school_phone'] ?? 'Not set'); ?></span>
                </div>
                <div class="setting-item">
                    <span class="setting-label">Website:</span>
                    <span class="setting-value"><?php echo htmlspecialchars($current_settings['school_website'] ?? 'Not set'); ?></span>
                </div>
                <div class="setting-item">
                    <span class="setting-label">Address:</span>
                    <span class="setting-value"><?php echo htmlspecialchars($current_settings['school_address'] ?? 'Not set'); ?></span>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #666;">No school information has been set yet.</p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html> 