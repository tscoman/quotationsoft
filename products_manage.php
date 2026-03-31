<?php
session_start();
require_once 'db_init.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

// Check if admin for delete/edit permissions
$is_admin = $_SESSION['role'] === 'admin';

// Handle add product
if(isset($_POST['add_product'])){
    $code = $_POST['code'];
    $description = $_POST['description'];
    $manufacturer = $_POST['manufacturer'];
    $serial = $_POST['serial'];
    $warranty = $_POST['warranty'];
    $supplier = $_POST['supplier'];
    $price = $_POST['price'] ?? 'N/A';
    
    $stmt = $conn->prepare("INSERT INTO products (code, description, manufacturer, serial, warranty, supplier, price) VALUES (?,?,?,?,?,?,?)");
    $stmt->bind_param("sssssss", $code, $description, $manufacturer, $serial, $warranty, $supplier, $price);
    $stmt->execute();
}

// Handle delete product
if($is_admin && isset($_GET['delete'])){
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}

// Fetch products
$result = $conn->query("SELECT * FROM products ORDER BY id ASC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Products</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        body{font-family:Arial;}
        table{border-collapse:collapse;width:100%;}
        th,td{border:1px solid #ccc;padding:8px;}
        th{background:#cc3300;color:#fff;}
        .btn{padding:5px 10px;background:#cc3300;color:#fff;text-decoration:none;border-radius:3px;}
        .btn:hover{opacity:0.8;}
    </style>
</head>
<body>
<h2>Products Management</h2>
<form method="POST">
    <h3>Add Product</h3>
    Code: <input type="text" name="code" required>
    Description: <input type="text" name="description" size="50" required>
    Manufacturer: <input type="text" name="manufacturer">
    Serial: <input type="text" name="serial">
    Warranty: <input type="text" name="warranty">
    Supplier: <input type="text" name="supplier">
    Price: <input type="text" name="price" placeholder="N/A">
    <button type="submit" name="add_product" class="btn">Add Product</button>
</form>

<h3>Existing Products</h3>
<table>
    <tr>
        <th>ID</th>
        <th>Code</th>
        <th>Description</th>
        <th>Manufacturer</th>
        <th>Serial</th>
        <th>Warranty</th>
        <th>Supplier</th>
        <th>Price</th>
        <?php if($is_admin) echo "<th>Action</th>"; ?>
    </tr>
    <?php while($row=$result->fetch_assoc()): ?>
    <tr>
        <td><?= $row['id'] ?></td>
        <td><?= $row['code'] ?></td>
        <td><?= $row['description'] ?></td>
        <td><?= $row['manufacturer'] ?></td>
        <td><?= $row['serial'] ?></td>
        <td><?= $row['warranty'] ?></td>
        <td><?= $row['supplier'] ?></td>
        <td><?= $row['price'] ?></td>
        <?php if($is_admin): ?>
        <td><a href="?delete=<?= $row['id'] ?>" class="btn"><i class="fa fa-trash"></i> Delete</a></td>
        <?php endif; ?>
    </tr>
    <?php endwhile; ?>
</table>
</body>
</html>
