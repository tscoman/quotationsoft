<?php
session_start();
require_once 'db_init.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

// Handle add customer
if(isset($_POST['add_customer'])){
    $name = $_POST['name'];
    $contact = $_POST['contact'];
    $email = $_POST['email'];
    $address = $_POST['address'];
    
    $stmt = $conn->prepare("INSERT INTO customers (name, contact, email, address) VALUES (?,?,?,?)");
    $stmt->bind_param("ssss",$name,$contact,$email,$address);
    $stmt->execute();
    $message = "Customer added successfully.";
}

// Handle delete customer
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    $conn->query("DELETE FROM customers WHERE id=$id");
    $message = "Customer deleted successfully.";
}

// Fetch all customers
$result = $conn->query("SELECT * FROM customers ORDER BY id DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Customers</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        body{font-family:Arial;}
        table{border-collapse:collapse;width:100%;}
        th, td{border:1px solid #ccc;padding:8px;text-align:left;}
        th{background:#cc3300;color:#fff;}
        .btn{padding:5px 10px;background:#cc3300;color:#fff;text-decoration:none;border-radius:3px;}
        .message{color:green;}
        input, textarea{padding:5px;margin:3px;width:95%;}
    </style>
</head>
<body>
<h2>Customers Management</h2>

<?php if(isset($message)) echo "<p class='message'>$message</p>"; ?>

<h3>Add Customer</h3>
<form method="POST">
    <label>Name:</label><br>
    <input type="text" name="name" required><br>
    <label>Contact:</label><br>
    <input type="text" name="contact"><br>
    <label>Email:</label><br>
    <input type="email" name="email"><br>
    <label>Address:</label><br>
    <textarea name="address"></textarea><br>
    <button type="submit" name="add_customer" class="btn"><i class="fa fa-plus"></i> Add Customer</button>
</form>

<h3>Existing Customers</h3>
<table>
    <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Contact</th>
        <th>Email</th>
        <th>Address</th>
        <th>Actions</th>
    </tr>
    <?php while($c=$result->fetch_assoc()): ?>
    <tr>
        <td><?= $c['id'] ?></td>
        <td><?= htmlspecialchars($c['name']) ?></td>
        <td><?= htmlspecialchars($c['contact']) ?></td>
        <td><?= htmlspecialchars($c['email']) ?></td>
        <td><?= htmlspecialchars($c['address']) ?></td>
        <td>
            <a href="customers_manage.php?delete=<?= $c['id'] ?>" class="btn" onclick="return confirm('Are you sure?')"><i class="fa fa-trash"></i> Delete</a>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
</body>
</html>
