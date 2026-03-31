<?php
session_start();
require_once 'db_init.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

// Handle delete quotation
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    $conn->query("DELETE FROM quotations WHERE id=$id");
    $message = "Quotation deleted successfully.";
}

// Fetch quotations with optional search
$search = isset($_GET['search']) ? $_GET['search'] : '';
$sql = "SELECT q.*, c.name as customer_name, c.email as customer_email FROM quotations q 
        LEFT JOIN customers c ON q.customer_id=c.id 
        WHERE c.name LIKE ? OR c.email LIKE ? OR q.quote_number LIKE ?
        ORDER BY q.id DESC";
$stmt = $conn->prepare($sql);
$like = "%$search%";
$stmt->bind_param("sss",$like,$like,$like);
$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Quotations</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <style>
        body{font-family:Arial;}
        table{border-collapse:collapse;width:100%;}
        th, td{border:1px solid #ccc;padding:8px;text-align:left;}
        th{background:#cc3300;color:#fff;}
        .btn{padding:5px 10px;background:#cc3300;color:#fff;text-decoration:none;border-radius:3px;}
        .message{color:green;}
        input{padding:5px;margin:3px;width:200px;}
    </style>
</head>
<body>
<h2>Quotations Management</h2>

<?php if(isset($message)) echo "<p class='message'>$message</p>"; ?>

<form method="GET">
    <input type="text" name="search" placeholder="Search by customer, email, quote #" value="<?= htmlspecialchars($search) ?>">
    <button type="submit" class="btn"><i class="fa fa-search"></i> Search</button>
</form>

<table>
    <tr>
        <th>ID</th>
        <th>Quotation #</th>
        <th>Date</th>
        <th>Customer</th>
        <th>Email</th>
        <th>Total</th>
        <th>Actions</th>
    </tr>
    <?php while($q=$result->fetch_assoc()): ?>
    <tr>
        <td><?= $q['id'] ?></td>
        <td><?= htmlspecialchars($q['quote_number']) ?></td>
        <td><?= htmlspecialchars($q['quote_date']) ?></td>
        <td><?= htmlspecialchars($q['customer_name']) ?></td>
        <td><?= htmlspecialchars($q['customer_email']) ?></td>
        <td><?= htmlspecialchars($q['grand_total']) ?></td>
        <td>
            <a href="quotation_pdf.php?id=<?= $q['id'] ?>" class="btn"><i class="fa fa-file-pdf"></i> PDF</a>
            <a href="quotation_email.php?id=<?= $q['id'] ?>" class="btn"><i class="fa fa-envelope"></i> Email</a>
            <a href="quotations_manage.php?delete=<?= $q['id'] ?>" class="btn" onclick="return confirm('Are you sure?')"><i class="fa fa-trash"></i> Delete</a>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
</body>
</html>
