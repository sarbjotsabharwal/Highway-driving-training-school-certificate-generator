<?php
require 'db.php';
require('fpdf/fpdf.php');

if (!isset($_GET['id'])) {
    die("No record ID provided.");
}

$id = $_GET['id'];
$stmt = $conn->prepare("SELECT * FROM trainees_fuel_efficient WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$record = $result->fetch_assoc();
$stmt->close();

if (!$record) {
    die("Record not found.");
}

// Generate PDF in Portrait mode
$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();

// Load the PNG. 
// Passing 210 for width automatically scales the image to the full width of an A4 page.
$pdf->Image('templates/FORM-5A.png', 0, 0, 297, 210);
$pdf->SetFont('Arial', 'B', 12);

// Plot Data
// You will need to fine-tune these X and Y values to land precisely on the dotted lines of your PNG.
// --- FORMAT DATES TO DD-MM-YYYY ---
$enrol_date = !empty($record['enrolment_date']) ? date('d-m-Y', strtotime($record['enrolment_date'])) : '';
$train_from = !empty($record['training_from_date']) ? date('d-m-Y', strtotime($record['training_from_date'])) : '';
$train_to = !empty($record['training_to_date']) ? date('d-m-Y', strtotime($record['training_to_date'])) : '';


// --- PLOT TRAINEE PHOTO ---
// ---------------------------------------------------------

// Adjust these values to position the photo exactly where the box is on your FORM-5A template
$box_x = 225; // Left-to-right position (adjust this)
$box_y = 45;  // Top-to-bottom position (adjust this)
$box_w = 28;  // Width of the photo box
$box_h = 30;  // Height of the photo box

$stored_path = trim($record['photo_path'] ?? '');

if (!empty($stored_path)) {
    // Normalize path just in case
    $full_path = ltrim($stored_path, '/');
    
    if (file_exists($full_path)) {
        try {
            $pdf->Image($full_path, $box_x, $box_y, $box_w, $box_h);
        } catch (Exception $e) {
            // Fail silently if the image file is corrupted so the rest of the PDF still generates
        }
    }
}
// ---------------------------------------------------------


// --- PLOT DATA WITH CELLS & CENTER ALIGNMENT ---

// Trainee Name
$pdf->SetXY(135, 73);
$pdf->Cell(90, 8, $record['trainee_name'], 0, 0, 'C');

// Relative Name
$pdf->SetXY(73, 83);
$pdf->Cell(90, 8, $record['relative_name'], 0, 0, 'C');


// Aadhaar Number
$pdf->SetXY(68, 93);
$pdf->Cell(35, 8, $record['aadhaar_no'], 0, 0, 'C');

// Aadhaar Application Number
$pdf->SetXY(68, 93);
$pdf->Cell(35, 8, $record['aadhaar_app_no'], 0, 0, 'C');

// Mobile Number
$pdf->SetXY(160, 103);
$pdf->Cell(40, 8, $record['mobile_no'], 0, 0, 'C');

// Address (Using MultiCell to wrap nicely if the text is long)
// $pdf->SetXY(40, 90);
// $pdf->MultiCell(160, 10, $record['address'], 1, 'C');
$address = $record['address'];

$cellWidth = 120;
$cellWidth2 = 75;
$lineHeight = 10;

// First cell coordinates
$firstX = 125;
$firstY = 91;

// Second cell coordinates
$secondX = 47;
$secondY = 101;

// Split address according to cell width
$words = explode(' ', $address);
$firstPart = '';
$secondPart = '';

foreach ($words as $word) {
    $test = trim($firstPart . ' ' . $word);

    if ($pdf->GetStringWidth($test) <= $cellWidth - 4) {
        $firstPart = $test;
    } else {
        $secondPart .= ($secondPart ? ' ' : '') . $word;
    }
}

// First cell
$pdf->SetXY($firstX, $firstY);
$pdf->MultiCell($cellWidth, $lineHeight, $firstPart, 0, 'C');

// Second cell only if overflow exists
if (!empty($secondPart)) {
    $pdf->SetXY($secondX, $secondY);
    $pdf->MultiCell($cellWidth2, $lineHeight, $secondPart, 0, 'C');
}

// License Number
$pdf->SetXY(70, 113);
$pdf->Cell(53, 8, $record['driving_license_no'], 0, 0, 'C');

// Enrolment Date
$pdf->SetXY(190, 113);
$pdf->Cell(30, 8, $enrol_date, 0, 0, 'C');

// Register Serial Number
$pdf->SetXY(130, 123);
$pdf->Cell(40, 8, $record['register_serial_no'], 0, 0, 'C');

// Training Period From Date
$pdf->SetXY(55, 153);
$pdf->Cell(40, 8, $train_from, 0, 0, 'C');

// Training Period To Date
$pdf->SetXY(110, 153);
$pdf->Cell(40, 8, $train_to, 0, 0, 'C');

// Bottom Fields
$pdf->Text(70, 180, $train_to); // Auto-fills today's date

// ---------------------------------------------------------


// Download PDF
$pdf->Output('I', 'Form_5A_' . str_replace(' ', '_', $record['trainee_name']) . '.pdf');