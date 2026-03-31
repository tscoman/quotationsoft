<?php
session_start();
require_once 'db_init.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = '';

if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if ($new_password !== $confirm_password) {
        $message = "New password and confirm password do not match!";
    } else {
        $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
        $stmt->bind_param("i", $_SESSION['user_id']);
        $stmt->execute();
        $stmt->bind_result($hashed_password);
        $stmt->fetch();
        $stmt->close();

        if (password_verify($current_password, $hashed_password)) {
            $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);
            $update_stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
            $update_stmt->bind_param("si", $new_hashed, $_SESSION['user_id']);
            $update_stmt->execute();
            $update_stmt->close();
            $message = "Password updated successfully!";
        } else {
            $message = "Current password is incorrect!";
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Change Password</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        input { display: block; margin: 10px 0; padding: 8px; width: 250px; }
        .message { color: red; margin-bottom: 10px; }
        button { padding: 10px 15px; background-color: #cc3300; color: #fff; border: none; cursor: pointer; }
    </style>
</head>
<body>
<h2>Change Password</h2>
<?php if($message) echo "<div class='message'>$message</div>"; ?>
<form method="POST">
    <input type="password" name="current_password" placeholder="Current Password" required>
    <input type="password" name="new_password" placeholder="New Password" required>
    <input type="password" name="confirm_password" placeholder="Confirm New Password" required>
    <button type="submit" name="change_password">Change Password</button>
</form>
<br>
<a href="index.php">Back to Dashboard</a>
</body>
</html>
