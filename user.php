<?php
session_start();
require_once 'db_init.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$message = '';

// Add User
if (isset($_POST['add_user'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $contact = $_POST['contact'];
    $role = $_POST['role'];
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $stmt = $conn->prepare("INSERT INTO users (name,email,contact,role,password) VALUES (?,?,?,?,?)");
    $stmt->bind_param("sssss", $name, $email, $contact, $role, $password);
    if ($stmt->execute()) {
        $message = "User added successfully!";
    } else {
        $message = "Error: " . $stmt->error;
    }
    $stmt->close();
}

// Delete User
if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    if ($delete_id != $_SESSION['user_id']) { // prevent admin deleting self
        $stmt = $conn->prepare("DELETE FROM users WHERE id=?");
        $stmt->bind_param("i", $delete_id);
        $stmt->execute();
        $stmt->close();
        $message = "User deleted successfully!";
    } else {
        $message = "Cannot delete your own account!";
    }
}

// Fetch all users
$users = $conn->query("SELECT id,name,email,contact,role FROM users");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Users</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #cc3300; color: #fff; }
        .message { color: green; margin-bottom: 10px; }
        input { margin: 5px 0; padding: 5px; }
        button { background-color: #cc3300; color: #fff; border: none; padding: 8px 12px; cursor: pointer; }
        a { color: #cc3300; text-decoration: none; }
    </style>
</head>
<body>
<h2>Manage Users</h2>
<?php if($message) echo "<div class='message'>$message</div>"; ?>

<h3>Add New User</h3>
<form method="POST">
    <input type="text" name="name" placeholder="Full Name" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="text" name="contact" placeholder="Contact Number" required>
    <select name="role" required>
        <option value="user">User</option>
        <option value="admin">Admin</option>
    </select>
    <input type="password" name="password" placeholder="Password" required>
    <button type="submit" name="add_user">Add User</button>
</form>

<h3>Existing Users</h3>
<table>
    <tr>
        <th>ID</th><th>Name</th><th>Email</th><th>Contact</th><th>Role</th><th>Action</th>
    </tr>
    <?php while($row = $users->fetch_assoc()): ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= $row['name'] ?></td>
        <td><?= $row['email'] ?></td>
        <td><?= $row['contact'] ?></td>
        <td><?= $row['role'] ?></td>
        <td>
            <a href="users.php?delete=<?= $row['id'] ?>" onclick="return confirm('Are you sure?')">Delete</a>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
<br>
<a href="index.php">Back to Dashboard</a>
</body>
</html>
