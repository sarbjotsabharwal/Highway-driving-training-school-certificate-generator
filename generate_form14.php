<?php
require 'db.php';
require('fpdf/fpdf.php');

if (!isset($_GET['id'])) {
    die("No trainee ID provided.");
}

$id = $_GET['id'];
$stmt = $conn->prepare("SELECT * FROM trainees_main WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$trainee = $result->fetch_assoc();
$stmt->close();

if (!$trainee) {
    die("Trainee not found in database.");
}

// --- FORMAT DATES TO DD-MM-YYYY ---
$dob = !empty($trainee['dob']) ? date('d-m-Y', strtotime($trainee['dob'])) : '';
$enrol_date = !empty($trainee['enrolment_date']) ? date('d-m-Y', strtotime($trainee['enrolment_date'])) : '';
$ll_expiry = !empty($trainee['learner_expiry']) ? date('d-m-Y', strtotime($trainee['learner_expiry'])) : '';
$completion_date = !empty($trainee['course_completion_date']) ? date('d-m-Y', strtotime($trainee['course_completion_date'])) : '';
$test_pass = !empty($trainee['course_completion_date']) ? date('d-m-Y', strtotime($trainee['course_completion_date'])) : '';
$dl_issue = !empty($trainee['dl_issue_date']) ? date('d-m-Y', strtotime($trainee['dl_issue_date'])) : '';


// Generate PDF
$pdf = new FPDF('P', 'mm', 'A4');
$pdf->AddPage();
$pdf->Image('templates/ddddd.png', 0, 0, 210, 297);
$pdf->AddFont('GrungePoster-Regular', '', 'GrungePoster-Regular.json');
$pdf->SetFont('GrungePoster-Regular', '', 18);

$pdf->SetTextColor(255, 0, 0);
// Enroll Number
$pdf->SetXY(20, 38);
$pdf->Cell(30, 15, $trainee['enroll_number'], 0, 0, 'C');

$pdf->SetFont('Arial', 'B', 13);
$pdf->SetTextColor(0, 0, 0);
// Trainee Name
$pdf->SetXY(54, 67);
$pdf->Cell(110, 9, $trainee['trainee_name'], 0, 0, 'C');


// Relative Name
$pdf->SetXY(47, 78);
$pdf->Cell(117, 9, $trainee['relative_name'], 0, 0, 'C');


// Address
$pdf->SetXY(30, 88);
// MultiCell(Width, LineHeight, Text, Border, Alignment)
$pdf->MultiCell(136, 11, $trainee['address'], 0, 'C');

// // Address
// $pdf->SetXY(30, 87);
// $pdf->Cell(136, 9, $trainee['address'], 0, 0, 'C');

// Mobile No
$pdf->SetXY(40, 112);
$pdf->Cell(40, 8, $trainee['mobile_no'], 0, 0, 'C');

// DOB
$pdf->SetXY(50, 123);
$pdf->Cell(40, 8, $dob, 0, 0, 'C');

// Vehicle Class
$pdf->SetXY(88, 134);
$pdf->Cell(60, 8, $trainee['vehicle_class'], 0, 0, 'C');

// Enrolment Date
$pdf->SetXY(60, 145);
$pdf->Cell(40, 8, $enrol_date, 0, 0, 'C');

// License / Expiry (Note: Using your pasted variables)
// $pdf->SetXY(95, 143);
// $pdf->Cell(80, 8, $ll_expiry . ' / Exp: ' . $trainee['learner_expiry'], 0, 0, 'C');

// Course Completion Date
$pdf->SetXY(97, 178);
$pdf->Cell(40, 8, $completion_date, 0, 0, 'C');

// Test Pass Date
$pdf->SetXY(115, 189);
$pdf->Cell(40, 8, $test_pass, 0, 0, 'C');

// Driving License / Issue Date
$pdf->SetXY(22, 210);
$pdf->Cell(169, 7, $trainee['driving_license_no'] . ' / ' .$dl_issue . ' / ' . $trainee['issuing_authority'], 0, 0, 'C');

// Remarks
$pdf->SetXY(40, 220);
$pdf->Cell(120, 8, $trainee['remarks'], 0, 0, 'C');

// Handle Photo Box
$box_x = 168;
$box_y = 65;
$box_w = 33;
$box_h = 40;

if (!empty($trainee['photo_path']) && file_exists($trainee['photo_path'])) {
    $pdf->Image($trainee['photo_path'], $box_x, $box_y, $box_w, $box_h);
} else {
}

// Download PDF
$pdf->Output('I', 'Form_14_' . str_replace(' ', '_', $trainee['trainee_name']) . '.pdf');
