<?php
session_start();
require_once 'db_init.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = '';

// Add customer
if (isset($_POST['add_customer'])) {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $contact = $_POST['contact'];
    $address = $_POST['address'];

    $stmt = $conn->prepare("INSERT INTO customers (name, email, contact, address) VALUES (?,?,?,?)");
    $stmt->bind_param("ssss", $name, $email, $contact, $address);
    if ($stmt->execute()) {
        $message = "Customer added successfully!";
    } else {
        $message = "Error: ".$stmt->error;
    }
    $stmt->close();
}

// Delete customer
if (isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM customers WHERE id=?");
    $stmt->bind_param("i",$delete_id);
    $stmt->execute();
    $stmt->close();
    $message = "Customer deleted successfully!";
}

// Fetch customers
$customers = $conn->query("SELECT * FROM customers ORDER BY name ASC");

// Fetch quotations for each customer
function get_quotations($conn, $customer_id){
    $stmt = $conn->prepare("SELECT * FROM quotations WHERE customer_id=? ORDER BY created_at DESC");
    $stmt->bind_param("i",$customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $quotations = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    return $quotations;
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Customers</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #cc3300; color: #fff; }
        .message { color: green; margin-bottom: 10px; }
        input { margin: 5px 0; padding: 5px; }
        button { background-color: #cc3300; color: #fff; border: none; padding: 8px 12px; cursor: pointer; }
    </style>
</head>
<body>
<h2>Manage Customers</h2>
<?php if($message) echo "<div class='message'>$message</div>"; ?>

<h3>Add Customer</h3>
<form method="POST">
    <input type="text" name="name" placeholder="Customer Name" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="text" name="contact" placeholder="Contact Number">
    <input type="text" name="address" placeholder="Address">
    <button type="submit" name="add_customer">Add Customer</button>
</form>

<h3>Existing Customers</h3>
<table>
<tr>
    <th>ID</th><th>Name</th><th>Email</th><th>Contact</th><th>Address</th><th>Quotations</th><th>Action</th>
</tr>
<?php while($row = $customers->fetch_assoc()): ?>
<tr>
    <td><?= $row['id'] ?></td>
    <td><?= $row['name'] ?></td>
    <td><?= $row['email'] ?></td>
    <td><?= $row['contact'] ?></td>
    <td><?= $row['address'] ?></td>
    <td>
        <?php
        $quotes = get_quotations($conn, $row['id']);
        foreach($quotes as $q){
            echo "QT#".$q['quote_number']." (".date('d-m-Y H:i', strtotime($q['created_at'])).")<br>";
        }
        ?>
    </td>
    <td>
        <a href="customers.php?delete=<?= $row['id'] ?>" onclick="return confirm('Are you sure?')">Delete</a>
    </td>
</tr>
<?php endwhile; ?>
</table>
<br>
<a href="index.php">Back to Dashboard</a>
</body>
</html>
