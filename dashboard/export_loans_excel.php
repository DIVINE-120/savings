<?php
require_once '../vendor/autoload.php';
include '../config/db.php'; // Your database connection

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Create new Spreadsheet
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// Set headers for Excel
$sheet->setCellValue('A1', 'Member Name');
$sheet->setCellValue('B1', 'Amount');
$sheet->setCellValue('C1', 'Purpose');
$sheet->setCellValue('D1', 'Status');
$sheet->setCellValue('E1', 'Date Requested');

// Fetch loans from DB
$sql = "SELECT users.fullname, loans.amount, loans.purpose, loans.status, loans.date_requested 
        FROM loans 
        JOIN users ON loans.user_id = users.id";
$result = $conn->query($sql);

// Fill Excel sheet
$row = 2;
while ($loan = $result->fetch_assoc()) {
    $sheet->setCellValue("A$row", $loan['fullname']);
    $sheet->setCellValue("B$row", $loan['amount']);
    $sheet->setCellValue("C$row", $loan['purpose']);
    $sheet->setCellValue("D$row", ucfirst($loan['status']));
    $sheet->setCellValue("E$row", $loan['date_requested']);
    $row++;
}

// Set headers to force download
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename="loan_requests.xlsx"');
header('Cache-Control: max-age=0');

// Save to output
$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
