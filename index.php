<?php
session_start();
require_once 'db_init.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';
require_once 'PHPMailer/src/Exception.php';
require_once 'simplexlsxgen/src/SimpleXLSXGen.php';
require_once 'TCPDF/tcpdf.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Redirect if not logged in
if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

// Generate quotation number
function generateQuotationNumber($conn){
    $date = date('dmy');
    $stmt = $conn->query("SELECT COUNT(*) as cnt FROM quotations WHERE DATE(created_at)=CURDATE()");
    $row = $stmt->fetch_assoc();
    $num = str_pad($row['cnt'] + 1, 3, '0', STR_PAD_LEFT);
    return "QT/".date('m')."/".$date."/".$num."/Rev.01";
}

// Convert number to words (for total)
function numberToWords($number) {
    $f = new NumberFormatter("en", NumberFormatter::SPELLOUT);
    return ucfirst($f->format($number));
}

// Fetch products (prefilled items)
$products = [];
$result = $conn->query("SELECT * FROM products");
while($row = $result->fetch_assoc()){
    $products[] = $row;
}

// Handle quotation submission
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])){
    $customer_name = $_POST['customer_name'];
    $customer_email = $_POST['customer_email'];
    $customer_contact = $_POST['customer_contact'];
    $customer_address = $_POST['customer_address'];
    $sales_engineer = $_POST['sales_engineer'];
    $validity = $_POST['validity'];
    $payment_terms = $_POST['payment_terms'];

    $items = $_POST['items']; // array of items: [code, description, qty, unit_price]

    // Calculate totals
    $subtotal = 0;
    foreach($items as $item){
        $subtotal += $item['qty'] * $item['unit_price'];
    }
    $vat = $subtotal * 0.05;
    $grand_total = $subtotal + $vat;

    // Save quotation in DB
    $quote_no = generateQuotationNumber($conn);
    $stmt = $conn->prepare("INSERT INTO quotations (quote_no, customer_name, customer_email, customer_contact, customer_address, sales_engineer, validity, payment_terms, subtotal, vat, grand_total, created_at) VALUES (?,?,?,?,?,?,?,?,?,?,?,NOW())");
    $stmt->bind_param("ssssssddddd",$quote_no,$customer_name,$customer_email,$customer_contact,$customer_address,$sales_engineer,$validity,$payment_terms,$subtotal,$vat,$grand_total);
    $stmt->execute();
    $quotation_id = $stmt->insert_id;

    // Save quotation items
    foreach($items as $item){
        $stmt = $conn->prepare("INSERT INTO quotation_items (quotation_id, code, description, qty, unit_price) VALUES (?,?,?,?,?)");
        $stmt->bind_param("ssidd",$quotation_id,$item['code'],$item['description'],$item['qty'],$item['unit_price']);
        $stmt->execute();
    }

    // Generate PDF
    $pdf = new TCPDF();
    $pdf->AddPage();
    $html = "<h2>Quotation: $quote_no</h2>";
    $html .= "<p>Date: ".date('d-m-Y')."</p>";
    $html .= "<p>Customer: $customer_name, $customer_contact, $customer_email</p>";
    $html .= "<table border='1' cellpadding='5'><tr><th>Code</th><th>Description</th><th>Qty</th><th>Unit Price</th><th>Total</th></tr>";
    foreach($items as $item){
        $total = $item['qty'] * $item['unit_price'];
        $html .= "<tr><td>{$item['code']}</td><td>{$item['description']}</td><td>{$item['qty']}</td><td>{$item['unit_price']}</td><td>{$total}</td></tr>";
    }
    $html .= "<tr><td colspan='4'>Subtotal</td><td>{$subtotal}</td></tr>";
    $html .= "<tr><td colspan='4'>VAT 5%</td><td>{$vat}</td></tr>";
    $html .= "<tr><td colspan='4'>Grand Total</td><td>{$grand_total}</td></tr>";
    $html .= "<tr><td colspan='5'>In Words: ".numberToWords($grand_total)." Only</td></tr>";
    $html .= "</table>";
    $html .= "<p>Sales Engineer: $sales_engineer</p>";
    $html .= "<p style='color:red;'>This is computer generated quotation may contain errors, please call us before confirmation. - TSCO Management</p>";
    $pdf->writeHTML($html,true,false,true,false,'');
    $pdf_file = "archives/$quote_no.pdf";
    $pdf->Output($pdf_file,'F');

    // Send email
    $mail = new PHPMailer(true);
    try{
        $mail->isSMTP();
        $mail->Host = 'smtp.tscogroup.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'quotations@tscogroup.com';
        $mail->Password = ''; // fill later
        $mail->SMTPSecure = false;
        $mail->Port = 587;

        $mail->setFrom('quotations@tscogroup.com','TSCO');
        $mail->addAddress($customer_email);
        $mail->addCC('admin@tscogroup.com');
        $mail->addCC('sales@tscogroup.com');

        $mail->isHTML(true);
        $mail->Subject = "Quotation: $quote_no";
        $mail->Body = "Dear $customer_name,<br> Please find attached your quotation.<br>Regards, TSCO";
        $mail->addAttachment($pdf_file);
        $mail->send();
        $success = "Quotation generated and emailed successfully!";
    } catch(Exception $e){
        $error = "Email could not be sent: ".$mail->ErrorInfo;
    }

}

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Quotation Generation</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<style>
.table td, .table th { vertical-align: middle; }
.btn-primary { background-color: #cc3300; border-color: #cc3300; }
</style>
<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
function addRow(){
    let row = `<tr>
        <td><input type="text" name="items[code][]" class="form-control" required></td>
        <td><input type="text" name="items[description][]" class="form-control" required></td>
        <td><input type="number" name="items[qty][]" class="form-control" required></td>
        <td><input type="number" name="items[unit_price][]" class="form-control" required></td>
        <td><button type="button" class="btn btn-danger" onclick="deleteRow(this)">Delete</button></td>
    </tr>`;
    $('#itemsTable tbody').append(row);
}
function deleteRow(btn){
    $(btn).closest('tr').remove();
}
function calculateTotal(){
    let subtotal = 0;
    $('#itemsTable tbody tr').each(function(){
        let qty = parseFloat($(this).find('input[name^="items[qty]"]').val()) || 0;
        let price = parseFloat($(this).find('input[name^="items[unit_price]"]').val()) || 0;
        subtotal += qty * price;
    });
    let vat = subtotal*0.05;
    let grand = subtotal+vat;
    $('#subtotal').text(subtotal.toFixed(2));
    $('#vat').text(vat.toFixed(2));
    $('#grand_total').text(grand.toFixed(2));
}
</script>
</head>
<body class="p-4">

<div class="container">
    <h3 class="mb-4">Quotation Generation</h3>
    <?php if(isset($success)) echo "<div class='alert alert-success'>$success</div>"; ?>
    <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
    <form method="post">
        <div class="row mb-3">
            <div class="col-md-4"><input type="text" class="form-control" name="customer_name" placeholder="Customer Name" required></div>
            <div class="col-md-4"><input type="email" class="form-control" name="customer_email" placeholder="Customer Email" required></div>
            <div class="col-md-4"><input type="text" class="form-control" name="customer_contact" placeholder="Contact Number" required></div>
        </div>
        <div class="row mb-3">
            <div class="col-md-6"><input type="text" class="form-control" name="customer_address" placeholder="Customer Address" required></div>
            <div class="col-md-3"><input type="text" class="form-control" name="sales_engineer" placeholder="Sales Engineer" required></div>
            <div class="col-md-3">
                <select class="form-control" name="validity">
                    <option>7 days</option>
                    <option>10 days</option>
                    <option>15 days</option>
                </select>
            </div>
        </div>

        <table class="table table-bordered" id="itemsTable">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Description</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach($products as $p): ?>
                <tr>
                    <td><input type="text" name="items[code][]" class="form-control" value="<?php echo $p['code']; ?>"></td>
                    <td><input type="text" name="items[description][]" class="form-control" value="<?php echo $p['description']; ?>"></td>
                    <td><input type="number" name="items[qty][]" class="form-control" value="1"></td>
                    <td><input type="number" name="items[unit_price][]" class="form-control" value="N/A"></td>
                    <td><button type="button" class="btn btn-danger" onclick="deleteRow(this)">Delete</button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <button type="button" class="btn btn-success mb-3" onclick="addRow()">Add Item</button>
        <button type="button" class="btn btn-primary mb-3" onclick="calculateTotal()">Calculate Totals</button>

        <div class="mb-3">
            <strong>Subtotal:</strong> <span id="subtotal">0.00</span> &nbsp; 
            <strong>VAT 5%:</strong> <span id="vat">0.00</span> &nbsp;
            <strong>Grand Total:</strong> <span id="grand_total">0.00</span>
        </div>

        <button type="submit" name="action" value="generate" class="btn btn-primary">Generate & Send Quotation</button>
    </form>
</div>

</body>
</html>
