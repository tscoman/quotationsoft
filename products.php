<?php
session_start();
require_once 'db_init.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = '';

// Add product
if (isset($_POST['add_product'])) {
    $sku = $_POST['sku'];
    $description = $_POST['description'];
    $manufacturer = $_POST['manufacturer'];
    $serial = $_POST['serial'];
    $warranty = $_POST['warranty'];
    $supplier = $_POST['supplier'];
    $price = $_POST['price'];

    // Handle image upload
    $image = '';
    if(isset($_FILES['image']) && $_FILES['image']['name'] != ''){
        $target_dir = "uploads/";
        $image = time().'_'.basename($_FILES["image"]["name"]);
        move_uploaded_file($_FILES["image"]["tmp_name"], $target_dir.$image);
    }

    $stmt = $conn->prepare("INSERT INTO products (sku, description, manufacturer, serial, warranty, supplier, price, image) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->bind_param("ssssssss", $sku, $description, $manufacturer, $serial, $warranty, $supplier, $price, $image);
    if ($stmt->execute()) {
        $message = "Product added successfully!";
    } else {
        $message = "Error: ".$stmt->error;
    }
    $stmt->close();
}

// Delete product
if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
    $stmt->bind_param("i",$delete_id);
    $stmt->execute();
    $stmt->close();
    $message = "Product deleted successfully!";
}

// Fetch products
$products = $conn->query("SELECT * FROM products");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Products</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #cc3300; color: #fff; }
        .message { color: green; margin-bottom: 10px; }
        input, select { margin: 5px 0; padding: 5px; }
        button { background-color: #cc3300; color: #fff; border: none; padding: 8px 12px; cursor: pointer; }
        img { max-width: 50px; max-height: 50px; }
    </style>
</head>
<body>
<h2>Manage Products</h2>
<?php if($message) echo "<div class='message'>$message</div>"; ?>

<h3>Add Product</h3>
<form method="POST" enctype="multipart/form-data">
    <input type="text" name="sku" placeholder="SKU" required>
    <input type="text" name="description" placeholder="Description" required>
    <input type="text" name="manufacturer" placeholder="Manufacturer">
    <input type="text" name="serial" placeholder="Serial Number">
    <input type="text" name="warranty" placeholder="Warranty">
    <input type="text" name="supplier" placeholder="Supplier">
    <input type="text" name="price" placeholder="Price">
    <input type="file" name="image">
    <button type="submit" name="add_product">Add Product</button>
</form>

<h3>Existing Products</h3>
<table>
<tr>
    <th>ID</th><th>SKU</th><th>Description</th><th>Manufacturer</th><th>Serial</th><th>Warranty</th><th>Supplier</th><th>Price</th><th>Image</th><th>Action</th>
</tr>
<?php while($row = $products->fetch_assoc()): ?>
<tr>
    <td><?= $row['id'] ?></td>
    <td><?= $row['sku'] ?></td>
    <td><?= $row['description'] ?></td>
    <td><?= $row['manufacturer'] ?></td>
    <td><?= $row['serial'] ?></td>
    <td><?= $row['warranty'] ?></td>
    <td><?= $row['supplier'] ?></td>
    <td><?= $row['price'] ?></td>
    <td><?php if($row['image']) echo "<img src='uploads/".$row['image']."'>"; ?></td>
    <td><a href="products.php?delete=<?= $row['id'] ?>" onclick="return confirm('Are you sure?')">Delete</a></td>
</tr>
<?php endwhile; ?>
</table>
<br>
<a href="index.php">Back to Dashboard</a>
</body>
</html>
