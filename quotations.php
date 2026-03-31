<?php
session_start();
require_once 'db_init.php';
require_once 'TCPDF/tcpdf.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';
require_once 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Fetch customers
$customers = $conn->query("SELECT * FROM customers ORDER BY name ASC");

// Fetch products
$products = $conn->query("SELECT * FROM products ORDER BY id ASC");

// Default message
$message = '';

// Generate next quotation number
function generate_quote_number($conn){
    $datepart = date('m/d');
    $result = $conn->query("SELECT COUNT(*) as count FROM quotations");
    $row = $result->fetch_assoc();
    $num = str_pad($row['count'] + 1, 3, '0', STR_PAD_LEFT);
    return "QT/$datepart/$num/Rev.01";
}

// Add new quotation
if(isset($_POST['create_quote'])){
    $customer_id = $_POST['customer_id'];
    $validity = $_POST['validity'];
    $payment_terms = $_POST['payment_terms'];
    $terms_service = $_POST['terms_service'];
    $sales_engineer = $_POST['sales_engineer'];
    $quote_number = generate_quote_number($conn);
    $created_at = date('Y-m-d H:i:s');
    $products_data = json_encode($_POST['products']); // array of selected products

    $stmt = $conn->prepare("INSERT INTO quotations (quote_number, customer_id, validity, payment_terms, terms_service, sales_engineer, products, created_at) VALUES (?,?,?,?,?,?,?,?)");
    $stmt->bind_param("sissssss", $quote_number, $customer_id, $validity, $payment_terms, $terms_service, $sales_engineer, $products_data, $created_at);
    if($stmt->execute()){
        $quote_id = $stmt->insert_id;
        $message = "Quotation $quote_number created successfully!";
    } else {
        $message = "Error: ".$stmt->error;
    }
    $stmt->close();
}

// Fetch existing quotations
$quotations = $conn->query("SELECT q.*, c.name as customer_name FROM quotations q LEFT JOIN customers c ON q.customer_id=c.id ORDER BY q.created_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
    <title>Quotation Generation</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        body { font-family: Arial; padding: 20px; }
        h2 { color: #cc3300; }
        table { border-collapse: collapse; width: 100%; margin-top: 20px; }
        th, td { border: 1px solid #ccc; padding: 5px; text-align: left; }
        th { background-color: #cc3300; color: #fff; }
        input, select { padding: 5px; margin: 3px; width: 100%; }
        button { background-color: #cc3300; color: #fff; border: none; padding: 8px 12px; cursor: pointer; }
    </style>
</head>
<body>
<h2>Generate New Quotation</h2>
<?php if($message) echo "<div style='color:green'>$message</div>"; ?>

<form method="POST">
    <label>Customer:</label>
    <select name="customer_id" required>
        <?php while($c = $customers->fetch_assoc()): ?>
            <option value="<?= $c['id'] ?>"><?= $c['name']." (".$c['email'].")" ?></option>
        <?php endwhile; ?>
    </select>

    <label>Validity:</label>
    <select name="validity">
        <option value="7 Days">7 Days</option>
        <option value="10 Days">10 Days</option>
        <option value="15 Days">15 Days</option>
    </select>

    <label>Payment Terms:</label>
    <select name="payment_terms">
        <option value="Advance 100% at Order">Advance 100% at Order</option>
        <option value="Advance 50%, Remaining at Delivery">Advance 50%, Remaining at Delivery</option>
        <option value="Payment as per LPO">Payment as per LPO</option>
    </select>

    <label>Terms of Service:</label>
    <textarea name="terms_service" rows="4">1. Delivery as per availability
2. Stock confirmation is needed
3. Warranty as per manufacturer standard
4. Broken or burned is not replaceable
5. Separate charges for AMC and Call per service</textarea>

    <label>Sales Engineer:</label>
    <input type="text" name="sales_engineer" placeholder="Name and Contact" required>

    <h3>Products</h3>
    <table>
        <tr>
            <th>Select</th><th>SKU</th><th>Description</th><th>Price</th><th>Qty</th>
        </tr>
        <?php while($p = $products->fetch_assoc()): ?>
        <tr>
            <td><input type="checkbox" name="products[<?= $p['id'] ?>][selected]" value="1"></td>
            <td><?= $p['sku'] ?></td>
            <td><input type="text" name="products[<?= $p['id'] ?>][description]" value="<?= $p['description'] ?>"></td>
            <td><input type="number" name="products[<?= $p['id'] ?>][price]" value="<?= $p['price'] ?? 0 ?>"></td>
            <td><input type="number" name="products[<?= $p['id'] ?>][qty]" value="1"></td>
        </tr>
        <?php endwhile; ?>
    </table>

    <button type="submit" name="create_quote">Generate Quotation</button>
</form>

<h3>Existing Quotations</h3>
<table>
    <tr><th>Quote #</th><th>Customer</th><th>Created At</th><th>Actions</th></tr>
    <?php while($q = $quotations->fetch_assoc()): ?>
    <tr>
        <td><?= $q['quote_number'] ?></td>
        <td><?= $q['customer_name'] ?></td>
        <td><?= date('d-m-Y H:i', strtotime($q['created_at'])) ?></td>
        <td>
            <a href="quotation_view.php?id=<?= $q['id'] ?>" target="_blank"><i class="fa fa-eye"></i> View</a> |
            <a href="quotation_pdf.php?id=<?= $q['id'] ?>" target="_blank"><i class="fa fa-file-pdf"></i> PDF</a> |
            <a href="quotation_email.php?id=<?= $q['id'] ?>"><i class="fa fa-envelope"></i> Email</a>
        </td>
    </tr>
    <?php endwhile; ?>
</table>
<br>
<a href="index.php">Back to Dashboard</a>
</body>
</html>
