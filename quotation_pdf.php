<?php
session_start();
require_once 'db_init.php';
require_once 'TCPDF/tcpdf.php';

if(!isset($_SESSION['user_id'])){
    header("Location: login.php");
    exit;
}

if(!isset($_GET['id'])) exit('Quotation ID required');

$id = intval($_GET['id']);
$stmt = $conn->prepare("SELECT q.*, c.name as customer_name, c.email as customer_email, c.contact as customer_contact, se.name as se_name, se.email as se_email, se.contact as se_contact
FROM quotations q
LEFT JOIN customers c ON q.customer_id=c.id
LEFT JOIN sales_engineers se ON q.sales_engineer_id=se.id
WHERE q.id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$q = $stmt->get_result()->fetch_assoc();
if(!$q) exit('Quotation not found');

// Fetch items
$items_res = $conn->query("SELECT * FROM quotation_items WHERE quotation_id=$id");

// Create new PDF
$pdf = new TCPDF();
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('TSCO Group');
$pdf->SetTitle('Quotation '.$q['quote_number']);
$pdf->SetMargins(15, 40, 15);
$pdf->SetHeaderMargin(10);
$pdf->SetFooterMargin(20);
$pdf->SetAutoPageBreak(TRUE, 25);
$pdf->AddPage();

// Header
$pdf->Image('header.png',15,10,180);

// Customer Info
$html = '<h2>Quotation</h2>';
$html .= '<table cellpadding="4">
<tr><td><strong>Customer:</strong> '.htmlspecialchars($q['customer_name']).'</td>
<td><strong>Quotation #:</strong> '.htmlspecialchars($q['quote_number']).'</td></tr>
<tr><td><strong>Email:</strong> '.htmlspecialchars($q['customer_email']).'</td>
<td><strong>Date:</strong> '.htmlspecialchars($q['quote_date']).'</td></tr>
<tr><td><strong>Contact:</strong> '.htmlspecialchars($q['customer_contact']).'</td>
<td><strong>Validity:</strong> '.htmlspecialchars($q['validity']).'</td></tr>
<tr><td colspan="2"><strong>Sales Engineer:</strong> '.htmlspecialchars($q['se_name']).', '.htmlspecialchars($q['se_contact']).', '.htmlspecialchars($q['se_email']).'</td></tr>
</table>';

// Items table
$html .= '<table border="1" cellpadding="4">
<tr style="background-color:#cc3300;color:#fff;">
<th>Code</th><th>Description</th><th>Qty</th><th>Unit Price</th><th>VAT(5%)</th><th>Total</th>
</tr>';
$grand_total = 0;
while($item = $items_res->fetch_assoc()){
    $total = $item['quantity'] * $item['unit_price'];
    $vat = $total * 0.05;
    $total_with_vat = $total + $vat;
    $grand_total += $total_with_vat;
    $html .= '<tr>
    <td>'.$item['sku'].'</td>
    <td>'.$item['description'].'</td>
    <td>'.$item['quantity'].'</td>
    <td>'.$item['unit_price'].'</td>
    <td>'.$vat.'</td>
    <td>'.$total_with_vat.'</td>
    </tr>';
}
$html .= '<tr><td colspan="5" align="right"><strong>Grand Total</strong></td><td>'.$grand_total.'</td></tr>';
$html .= '</table>';

// Footer notice
$html .= '<p style="font-size:10px;">This is computer generated quotation may contain errors, please call us before confirmation - TSCO Management.</p>';
$html .= '<p>Thanking you for your inquiry, looking forward for your prompt response.</p>';

$pdf->writeHTML($html,true,false,true,false,'');
$pdf->Image('footer.png',15,260,180);

// Output PDF
$pdf->Output('archives/Quotation_'.$q['quote_number'].'.pdf','I');
?>
