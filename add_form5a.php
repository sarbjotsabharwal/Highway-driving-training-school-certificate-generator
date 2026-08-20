<?php
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // --- AUTOMATICALLY GENERATE NEXT SERIAL NUMBER FOR FORM 5A ---
    $result = $conn->query("SELECT register_serial_no FROM trainees_fuel_efficient ORDER BY id DESC LIMIT 1");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $last_serial = intval(preg_replace('/[^0-9]/', '', $row['register_serial_no']));
        $next_serial = $last_serial + 1;
    } else {
        $next_serial = 1; // Starts at 1 if table is empty
    }
    // Pad with leading zeros to maintain 4 digits (e.g., 0001, 0002)
    $serial_no = str_pad($next_serial, 4, '0', STR_PAD_LEFT);
    // -------------------------------------------------------------

    $name = $_POST['trainee_name'];
    $relative = $_POST['relative_name'];
    $mobile = $_POST['mobile_no'];
    $aadhaar = $_POST['aadhaar_no'];
    $aadhaar_app = $_POST['aadhaar_app_no'];
    $address = $_POST['address'];
    $enrol_date = !empty($_POST['enrolment_date']) ? $_POST['enrolment_date'] : null;
    $train_from = !empty($_POST['training_from_date']) ? $_POST['training_from_date'] : null;
    $train_to = !empty($_POST['training_to_date']) ? $_POST['training_to_date'] : null;

    $stmt = $conn->prepare("INSERT INTO trainees_fuel_efficient (trainee_name, relative_name, mobile_no, aadhaar_no, aadhaar_app_no, address, enrolment_date, register_serial_no, training_from_date, training_to_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    
    $stmt->bind_param("ssssssssss", $name, $relative, $mobile, $aadhaar, $aadhaar_app, $address, $enrol_date, $serial_no, $train_from, $train_to);
    
    if ($stmt->execute()) {
        header("Location: index_5a.php");
        exit();
    } else {
        echo "Error: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Add Form 5A Record</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f9; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="date"], textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; background: #fff; }
        input[readonly] { background: #e9ecef; color: #495057; cursor: not-allowed; }
        button { background-color: #28a745; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 16px; margin-top: 10px; }
        .back-btn { display: inline-block; margin-bottom: 15px; text-decoration: none; color: #007bff; }
        .auto-notice { background: #e8f4fd; color: #0c5460; padding: 8px 12px; border-radius: 4px; font-size: 13px; margin-bottom: 15px; border-left: 3px solid #17a2b8; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index_5a.php" class="back-btn">&larr; Back to Form 5A Dashboard</a>
        <h2>Add Form 5A Record</h2>

        <div class="auto-notice">
            ℹ️ <strong>Serial Number</strong> is generated automatically by the system upon saving (starting from 0001).
        </div>

        <form action="add_form5a.php" method="POST" onsubmit="return confirm('Are you sure you want to save this Form 5A record?');">
            <div class="form-group"><label>Name of the trainee:</label><input type="text" name="trainee_name" required></div>
            <div class="form-group"><label>S/o, W/o, D/o:</label><input type="text" name="relative_name" required></div>
            <div class="form-group"><label>Mobile No.:</label><input type="text" name="mobile_no" required></div>
            <div class="form-group"><label>Aadhaar number (if available):</label><input type="text" name="aadhaar_no"></div>
            <div class="form-group"><label>Aadhaar application number (if applied):</label><input type="text" name="aadhaar_app_no"></div>
            <div class="form-group"><label>Address:</label><textarea name="address" rows="2" required></textarea></div>
            <div class="form-group"><label>Enrolled in school on (Date):</label><input type="date" name="enrolment_date"></div>
            <div class="form-group"><label>Training period FROM (Date):</label><input type="date" name="training_from_date"></div>
            <div class="form-group"><label>Training period TO (Date):</label><input type="date" name="training_to_date"></div>
            
            <button type="submit">Save Form 5A Record</button>
        </form>
    </div>
</body>
</html>