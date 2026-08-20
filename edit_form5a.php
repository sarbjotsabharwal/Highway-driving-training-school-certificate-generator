<?php
require 'db.php';

$id = $_GET['id'] ?? null;
$record = null;

if ($id) {
    $stmt = $conn->prepare("SELECT * FROM trainees_fuel_efficient WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $record = $result->fetch_assoc();
    $stmt->close();
}

if (!$record && $_SERVER["REQUEST_METHOD"] != "POST") {
    die("Record not found!");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $post_id = $_POST['id'];
    $name = $_POST['trainee_name'];
    $relative = $_POST['relative_name'];
    $mobile = $_POST['mobile_no'];
    $aadhaar = $_POST['aadhaar_no'];
    $aadhaar_app = $_POST['aadhaar_app_no'];
    $address = $_POST['address'];
    $enrol_date = !empty($_POST['enrolment_date']) ? $_POST['enrolment_date'] : null;
    // Serial number is preserved during edit from the hidden input field
    $serial_no = $_POST['register_serial_no']; 
    $train_from = !empty($_POST['training_from_date']) ? $_POST['training_from_date'] : null;
    $train_to = !empty($_POST['training_to_date']) ? $_POST['training_to_date'] : null;

    $stmt = $conn->prepare("UPDATE trainees_fuel_efficient SET trainee_name=?, relative_name=?, mobile_no=?, aadhaar_no=?, aadhaar_app_no=?, address=?, enrolment_date=?, register_serial_no=?, training_from_date=?, training_to_date=? WHERE id=?");
    
    $stmt->bind_param("ssssssssssi", $name, $relative, $mobile, $aadhaar, $aadhaar_app, $address, $enrol_date, $serial_no, $train_from, $train_to, $post_id);
    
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
    <title>Edit Form 5A</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f9; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="date"], textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; background: #fff; }
        input[readonly] { background: #e9ecef; color: #495057; cursor: not-allowed; }
        button { background-color: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 16px; margin-top: 10px; }
        .back-btn { display: inline-block; margin-bottom: 15px; text-decoration: none; color: #007bff; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index_5a.php" class="back-btn">&larr; Back to Dashboard</a>
        <h2>Edit Form 5A Record</h2>
        <form action="edit_form5a.php" method="POST" onsubmit="return confirm('Are you sure you want to save this Form 5A record?');">
            <input type="hidden" name="id" value="<?php echo $record['id']; ?>">
            <!-- Retain existing serial number securely in background -->
            <input type="hidden" name="register_serial_no" value="<?php echo htmlspecialchars($record['register_serial_no'] ?? ''); ?>">
            
            <div class="form-group">
                <label>Registered Serial Number (Auto-assigned):</label>
                <input type="text" value="<?php echo htmlspecialchars($record['register_serial_no'] ?? ''); ?>" readonly>
            </div>

            <div class="form-group"><label>Name of the trainee:</label><input type="text" name="trainee_name" value="<?php echo htmlspecialchars($record['trainee_name'] ?? ''); ?>" required></div>
            <div class="form-group"><label>S/o, W/o, D/o:</label><input type="text" name="relative_name" value="<?php echo htmlspecialchars($record['relative_name'] ?? ''); ?>" required></div>
            <div class="form-group"><label>Mobile No.:</label><input type="text" name="mobile_no" value="<?php echo htmlspecialchars($record['mobile_no'] ?? ''); ?>" required></div>
            <div class="form-group"><label>Aadhaar number (if available):</label><input type="text" name="aadhaar_no" value="<?php echo htmlspecialchars($record['aadhaar_no'] ?? ''); ?>"></div>
            <div class="form-group"><label>Aadhaar application number (if applied):</label><input type="text" name="aadhaar_app_no" value="<?php echo htmlspecialchars($record['aadhaar_app_no'] ?? ''); ?>"></div>
            <div class="form-group"><label>Address:</label><textarea name="address" rows="2" required><?php echo htmlspecialchars($record['address'] ?? ''); ?></textarea></div>
            <div class="form-group"><label>Enrolled in school on (Date):</label><input type="date" name="enrolment_date" value="<?php echo $record['enrolment_date'] ?? ''; ?>"></div>
            <div class="form-group"><label>Training period FROM (Date):</label><input type="date" name="training_from_date" value="<?php echo $record['training_from_date'] ?? ''; ?>"></div>
            <div class="form-group"><label>Training period TO (Date):</label><input type="date" name="training_to_date" value="<?php echo $record['training_to_date'] ?? ''; ?>"></div>
            
            <button type="submit">Update Record</button>
        </form>
    </div>
</body>
</html>