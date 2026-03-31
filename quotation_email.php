<?php
session_start();
require_once 'db_init.php';
require_once 'PHPMailer/src/PHPMailer.php';
require_once 'PHPMailer/src/SMTP.php';
require_once 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

if(!isset($_GET['id'])){
    die("Quotation ID missing");
}

$quote_id = intval($_GET['id']);

// Fetch quotation
$stmt = $conn->prepare("SELECT q.*, c.name as customer_name, c.email as customer_email FROM quotations q LEFT JOIN customers c ON q.customer_id=c.id WHERE q.id=?");
$stmt->bind_param("i", $quote_id);
$stmt->execute();
$result = $stmt->get_result();
$quote = $result->fetch_assoc();
if(!$quote) die("Quotation not found");

// Path to PDF
$pdf_path = __DIR__ . '/archives/'.$quote['quote_number'].'.pdf';
if(!file_exists($pdf_path)){
    die("PDF file not found. Generate quotation PDF first.");
}

// Send email
$mail = new PHPMailer(true);
try {
    $mail->isSMTP();
    $mail->Host = 'smtp.tscogroup.com';
    $mail->SMTPAuth = true;
    $mail->Username = 'admin@tscogroup.com'; // fill SMTP username
    $mail->Password = 'Nokia&2100'; // fill SMTP password
    $mail->SMTPSecure = 'tls';
    $mail->Port = 587;

    $mail->setFrom('quotations@tscogroup.com', 'TSCO Quotation');
    $mail->addAddress($quote['customer_email'], $quote['customer_name']);
    $mail->addCC('admin@tscogroup.com');
    $mail->addCC('sales@tscogroup.com');

    $mail->Subject = 'Quotation '.$quote['quote_number'];
    $mail->Body = "Dear ".$quote['customer_name'].",\n\nPlease find attached the quotation.\n\nRegards,\nTSCO Sales Team";

    $mail->addAttachment($pdf_path);

    $mail->send();
    echo "Quotation sent successfully to ".$quote['customer_email'];
} catch (Exception $e){
    echo "Message could not be sent. Mailer Error: ".$mail->ErrorInfo;
}
?>
