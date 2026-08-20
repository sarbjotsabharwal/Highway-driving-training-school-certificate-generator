<?php
require 'db.php';
require('fpdf/fpdf.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Capture Form Data
    $name = $_POST['trainee_name'];
    $relative = $_POST['relative_name'];
    $address = $_POST['address'];
    $mobile = $_POST['mobile_no'];
    $dob = $_POST['dob'];
    $vehicle_class = $_POST['vehicle_class'];
    $enrol_date = $_POST['enrolment_date'];
    $ll_no = $_POST['learner_license_no'];
    $ll_expiry = $_POST['learner_expiry'];
    $completion_date = $_POST['course_completion_date'];
    $test_date = $_POST['test_pass_date'];
    $dl_no = $_POST['driving_license_no'];
    $dl_issue = $_POST['dl_issue_date'];
    $remarks = $_POST['remarks'];

    // 2. Handle Photo Upload
    $photo_path = null;
    $has_photo = false;
    
    if (isset($_FILES['trainee_photo']) && $_FILES['trainee_photo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['trainee_photo']['name'];
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($ext), $allowed)) {
            // Create a unique filename to prevent overwriting
            $new_filename = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", $filename);
            $target_dir = "uploads/";
            
            // Ensure uploads directory exists
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $target_file = $target_dir . $new_filename;
            if (move_uploaded_file($_FILES['trainee_photo']['tmp_name'], $target_file)) {
                $photo_path = $target_file;
                $has_photo = true;
            }
        }
    }

    // 3. Save to Database
    $stmt = $conn->prepare("INSERT INTO trainees_main (trainee_name, relative_name, address, mobile_no, dob, vehicle_class, enrolment_date, learner_license_no, learner_expiry, course_completion_date, test_pass_date, driving_license_no, dl_issue_date, remarks, photo_path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param("sssssssssssssss", $name, $relative, $address, $mobile, $dob, $vehicle_class, $enrol_date, $ll_no, $ll_expiry, $completion_date, $test_date, $dl_no, $dl_issue, $remarks, $photo_path);
    $stmt->execute();
    $stmt->close();

    // 4. Generate PDF
    $pdf = new FPDF('P', 'mm', 'A4'); // P for Portrait, mm for dimensions, A4 size
    
    // --- PAGE 1: FORM 14 ---
    $pdf->AddPage();
    // Set Form 14 background (210x297mm is standard A4 size)
    $pdf->Image('templates/ddddd.png', 0, 0, 210, 297); 
    
    $pdf->SetFont('Arial', 'B', 11);
    
    // Note: The coordinates (X, Y) are in millimeters from the top-left corner.
    // You will need to adjust these numbers slightly to align perfectly with your JPG lines.
    $pdf->Text(60, 68, $name);
    $pdf->Text(60, 78, $relative);
    $pdf->Text(40, 88, $address);
    $pdf->Text(40, 105, $mobile);
    $pdf->Text(50, 115, $dob);
    $pdf->Text(80, 126, $vehicle_class);
    $pdf->Text(60, 137, $enrol_date);
    $pdf->Text(95, 148, $ll_no . ' / Exp: ' . $ll_expiry);
    $pdf->Text(95, 172, $completion_date);
    $pdf->Text(100, 184, $test_date);
    $pdf->Text(30, 208, $dl_no . ' / ' . $dl_issue);
    $pdf->Text(40, 222, $remarks);

    // Photo Box Logic for Form 14
    $box_x = 165; // X coordinate for photo box
    $box_y = 55;  // Y coordinate for photo box
    $box_w = 35;  // Width
    $box_h = 45;  // Height

    if ($has_photo) {
        // Place uploaded image
        $pdf->Image($photo_path, $box_x, $box_y, $box_w, $box_h);
    } else {
        // Draw blank box with text
        $pdf->Rect($box_x, $box_y, $box_w, $box_h);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Text($box_x + 3, $box_y + 22, 'Paste Photo Here');
    }

    // --- PAGE 2: FORM 5 (DIPLOMA) ---
    // Diploma is usually landscape, so we change orientation to 'L'
    $pdf->AddPage('L', 'A4'); 
    // Landscape A4 dimensions are 297x210mm
    $pdf->Image('templates/DIPLOMA.png', 0, 0, 297, 210);
    
    $pdf->SetFont('Arial', 'B', 12);
    
    // Again, adjust these X and Y coordinates to fit the Diploma lines
    $pdf->Text(100, 75, $name);
    $pdf->Text(220, 75, $relative);
    $pdf->Text(60, 88, $address);
    $pdf->Text(70, 102, $enrol_date);
    // Serial number can be fetched from DB ID or entered manually, leaving blank/demo here
    $pdf->Text(50, 115, '____'); 
    $pdf->Text(100, 128, $vehicle_class);
    $pdf->Text(65, 142, $enrol_date);
    $pdf->Text(140, 142, $completion_date);
    
    $pdf->Text(35, 172, $ll_no); // L/L No
    $pdf->Text(115, 172, $ll_expiry); // Validity Date

    // 5. Output PDF for Download
    // 'D' forces the browser to download the file instead of just displaying it
    $pdf->Output('D', 'Trainee_Forms_' . str_replace(' ', '_', $name) . '.pdf');
}
?>