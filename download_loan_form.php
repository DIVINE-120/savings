<?php
require('fpdf/fpdf.php');  // Adjust path if needed

// Check POST data
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die('Invalid access');
}

// Sanitize inputs
$name = htmlspecialchars($_POST['name'] ?? 'N/A');
$email = htmlspecialchars($_POST['email'] ?? 'N/A');
$amount = number_format(floatval($_POST['amount'] ?? 0), 2);
$interest = number_format(floatval($_POST['interest'] ?? 0), 2);
$purpose = htmlspecialchars($_POST['purpose'] ?? 'N/A');
$repayment_period = htmlspecialchars($_POST['repayment_period'] ?? 'N/A');
$date = htmlspecialchars($_POST['date'] ?? date('Y-m-d'));

// Create PDF
$pdf = new FPDF();
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, 'Loan Application Summary', 0, 1, 'C');

$pdf->SetFont('Arial', '', 12);
$pdf->Ln(10);

$pdf->Cell(50, 10, 'Name:', 0, 0);
$pdf->Cell(0, 10, $name, 0, 1);

$pdf->Cell(50, 10, 'Email:', 0, 0);
$pdf->Cell(0, 10, $email, 0, 1);

$pdf->Cell(50, 10, 'Amount (RWF):', 0, 0);
$pdf->Cell(0, 10, $amount, 0, 1);

$pdf->Cell(50, 10, 'Interest (1st Month):', 0, 0);
$pdf->Cell(0, 10, $interest, 0, 1);

$pdf->Cell(50, 10, 'Purpose:', 0, 0);
$pdf->MultiCell(0, 10, $purpose);

$pdf->Cell(50, 10, 'Repayment Period:', 0, 0);
$pdf->Cell(0, 10, $repayment_period . ' months', 0, 1);

$pdf->Cell(50, 10, 'Request Date:', 0, 0);
$pdf->Cell(0, 10, $date, 0, 1);

// Output PDF to browser for download
$pdf->Output('D', 'loan_application_summary.pdf');
exit();
?>
