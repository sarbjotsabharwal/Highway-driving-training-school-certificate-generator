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
$pdf = new FPDF('P', 'mm', 'A4');
$pdf->AddPage();

// Load the PNG. 
// Passing 210 for width automatically scales the image to the full width of an A4 page.
$pdf->Image('templates/FORM-5A.png', 0, 10, 210);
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
$box_x = 179; // Left-to-right position (adjust this)
$box_y = 62;  // Top-to-bottom position (adjust this)
$box_w = 28;  // Width of the photo box
$box_h = 35;  // Height of the photo box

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
$pdf->SetXY(113, 73);
$pdf->Cell(90, 8, $record['trainee_name'], 0, 0, 'L');

// Relative Name
$pdf->SetXY(60, 85);
$pdf->Cell(120, 8, $record['relative_name'], 0, 0, 'C');

// Aadhaar Number
$pdf->SetXY(90, 97);
$pdf->Cell(45, 8, $record['aadhaar_no'], 0, 0, 'C');

// Aadhaar Application Number
$pdf->SetXY(90, 97);
$pdf->Cell(45, 8, $record['aadhaar_app_no'], 0, 0, 'C');

// Mobile Number
$pdf->SetXY(160, 97);
$pdf->Cell(40, 8, $record['mobile_no'], 0, 0, 'C');

// Address (Using MultiCell to wrap nicely if the text is long)
$pdf->SetXY(40, 107);
$pdf->MultiCell(160, 10, $record['address'], 0, 'C');

// Enrolment Date
$pdf->SetXY(78, 132);
$pdf->Cell(30, 8, $enrol_date, 0, 0, 'C');

// Register Serial Number
$pdf->SetXY(30, 143);
$pdf->Cell(40, 8, $record['register_serial_no'], 0, 0, 'C');

// Training Period From Date
$pdf->SetXY(46, 179);
$pdf->Cell(40, 8, $train_from, 0, 0, 'C');

// Training Period To Date
$pdf->SetXY(97.5, 179);
$pdf->Cell(40, 8, $train_to, 0, 0, 'C');

// Bottom Fields
$pdf->Text(25, 208.5, $train_to); // Auto-fills today's date

// ---------------------------------------------------------


// Download PDF
$pdf->Output('I', 'Form_5A_' . str_replace(' ', '_', $record['trainee_name']) . '.pdf');