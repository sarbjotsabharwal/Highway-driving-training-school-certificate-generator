<?php
require 'db.php';
require('fpdf/fpdf.php');

if (!isset($_GET['id'])) {
    die("No certificate ID provided.");
}

$id = $_GET['id'];

// Pulling from the new trainees_form5 table
$stmt = $conn->prepare("SELECT * FROM trainees_form5 WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$trainee = $result->fetch_assoc();
$stmt->close();

if (!$trainee) {
    die("Certificate record not found in database. Make sure you Finalize Form 5 first.");
}

// Generate PDF in Landscape mode ('L')
$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();

// Landscape A4 dimensions are 297x210mm
$pdf->Image('templates/DIPLOMA.png', 0, 0, 297, 210);


// --- FORMAT DATES TO DD-MM-YYYY ---
$enrol_date = !empty($trainee['enrolment_date']) ? date('d-m-Y', strtotime($trainee['enrolment_date'])) : '';
$completion_date = !empty($trainee['course_completion_date']) ? date('d-m-Y', strtotime($trainee['course_completion_date'])) : '';
$license_valid = !empty($trainee['license_valid_till']) ? date('d-m-Y', strtotime($trainee['license_valid_till'])) : '';


$pdf->AddFont('GrungePoster-Regular', '', 'GrungePoster-Regular.json');
$pdf->SetFont('GrungePoster-Regular', '', 20);
$pdf->SetTextColor(255, 0, 0);

// Certificate Number Cell (Adjust X, Y, width, and height as needed)
$pdf->SetXY(75, 37); 
$pdf->Cell(50, 8, $trainee['certificate_number'], 0, 0, 'C');


// --- PLOT DATA WITH CELLS & CENTER ALIGNMENT ---
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetTextColor(0, 0, 0);
// Trainee Name
$pdf->SetXY(108.5, 67);
$pdf->Cell(66, 8, $trainee['trainee_name'], 0, 0, 'C');

// Relative Name
$pdf->SetXY(219, 67);
$pdf->Cell(63, 8, $trainee['relative_name'], 0, 0, 'C');

// Address (Using MultiCell to handle long text automatically)
$pdf->SetXY(53, 78.5);
$pdf->Cell(193, 8, $trainee['address'], 0, 0, 'C');

// Enrolment Date (First instance)
$pdf->SetXY(90, 90.5);
$pdf->Cell(40, 8, $enrol_date, 0, 0, 'C');


// Then use it in your Cell:
$pdf->SetXY(60, 102);
$pdf->Cell(40, 8, $trainee['enroll_number'], 0, 0, 'C');

// Enroll Number (Serial Number)
// $pdf->SetXY(60, 102);
// $pdf->Cell(40, 8, $trainee['enroll_number'], 0, 0, 'C');

// Vehicle Class
$pdf->SetXY(115, 114);
$pdf->Cell(60, 8, $trainee['vehicle_class'], 0, 0, 'C');

// Enrolment Date (Second instance)
$pdf->SetXY(70, 126);
$pdf->Cell(40, 8, $enrol_date, 0, 0, 'C');

// Course Completion Date
$pdf->SetXY(150, 126);
$pdf->Cell(40, 8, $completion_date, 0, 0, 'C');

// License Number
$pdf->SetXY(40, 149);
$pdf->Cell(60, 8, $trainee['license_no'], 0, 0, 'C');

// License Valid Till Date
$pdf->SetXY(150, 149);
$pdf->Cell(40, 8, $license_valid, 0, 0, 'C');

// for Vehicle Class
$pdf->SetXY(220, 149);
$pdf->Cell(50, 8, $trainee['vehicle_class'], 0, 0, 'C');

// Download PDF
$pdf->Output('I', 'Certificate_' . str_replace(' ', '_', $trainee['trainee_name']) . '.pdf');
