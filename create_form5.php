<?php
require 'db.php';

$f14_id = $_GET['id'] ?? null;
$trainee = null;
$is_update = false;

if (!$f14_id) {
    die("Invalid request. No Trainee ID provided.");
}

// 1. Fetch Data: Check if Form 5 already exists for this Form 14 ID
$stmt = $conn->prepare("SELECT * FROM trainees_form5 WHERE form14_id = ?");
$stmt->bind_param("i", $f14_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    // Load EXISTING Form 5 data for editing
    $trainee = $result->fetch_assoc();
    $is_update = true;
} else {
    // Fallback: Pull fresh data directly from Form 14 (trainees_main)
    $stmt2 = $conn->prepare("SELECT id, enroll_number, trainee_name, relative_name, address, mobile_no, vehicle_class, enrolment_date, course_completion_date, issuing_authority, driving_license_no AS license_no, remarks FROM trainees_main WHERE id = ?");
    $stmt2->bind_param("i", $f14_id);
    $stmt2->execute();
    $trainee = $stmt2->get_result()->fetch_assoc();
    $stmt2->close();
}
$stmt->close();

if (!$trainee) {
    die("Original admission record not found!");
}

// 2. Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $post_f14_id = $_POST['form14_id'];

    // Capture Fields from POST
    $enroll_no = trim($_POST['enroll_number']);
    $cert_no = trim($_POST['certificate_number']);
    $name = $_POST['trainee_name'];
    $relative = $_POST['relative_name'];
    $address = $_POST['address'];
    $mobile = $_POST['mobile_no'];
    $vehicle_class = $_POST['vehicle_class'];
    $remarks = $_POST['remarks'];
    $license_no = $_POST['license_no'];
    $issuing_auth = $_POST['issuing_authority'];

    // Safely handle dates
    $enrol_date = !empty($_POST['enrolment_date']) ? $_POST['enrolment_date'] : null;
    $license_valid = !empty($_POST['license_valid_till']) ? $_POST['license_valid_till'] : null;
    $completion_date = !empty($_POST['course_completion_date']) ? $_POST['course_completion_date'] : null;

    // --- UPSERT (INSERT ... ON DUPLICATE KEY UPDATE) WITHOUT TEST PASS DATE ---
    $stmt = $conn->prepare("INSERT INTO trainees_form5 
        (form14_id, enroll_number, certificate_number, trainee_name, relative_name, address, mobile_no, vehicle_class, enrolment_date, license_no, license_valid_till, issuing_authority, course_completion_date, remarks) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
        enroll_number = VALUES(enroll_number),
        certificate_number = VALUES(certificate_number),
        trainee_name = VALUES(trainee_name),
        relative_name = VALUES(relative_name),
        address = VALUES(address),
        mobile_no = VALUES(mobile_no),
        vehicle_class = VALUES(vehicle_class),
        enrolment_date = VALUES(enrolment_date),
        license_no = VALUES(license_no),
        license_valid_till = VALUES(license_valid_till),
        issuing_authority = VALUES(issuing_authority),
        course_completion_date = VALUES(course_completion_date),
        remarks = VALUES(remarks)");

    $stmt->bind_param("isssssssssssss", $post_f14_id, $enroll_no, $cert_no, $name, $relative, $address, $mobile, $vehicle_class, $enrol_date, $license_no, $license_valid, $issuing_auth, $completion_date, $remarks);

    if ($stmt->execute()) {
        $get_id_stmt = $conn->prepare("SELECT id FROM trainees_form5 WHERE form14_id = ?");
        $get_id_stmt->bind_param("i", $post_f14_id);
        $get_id_stmt->execute();
        $cert_id = $get_id_stmt->get_result()->fetch_assoc()['id'];
        $get_id_stmt->close();

        header("Location: generate_cert.php?id=" . $cert_id);
        exit();
    } else {
        echo "Error saving certificate: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Finalize Form 5 (Certificate)</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f9; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; color: #333; }
        input[type="text"], input[type="date"], textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        button { background-color: #ffc107; color: #333; font-weight: bold; padding: 12px 15px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 16px; margin-top: 10px; }
        .back-btn { display: inline-block; margin-bottom: 15px; text-decoration: none; color: #007bff; }
        .alert-info { background-color: #d1ecf1; color: #0c5460; padding: 12px; border-radius: 4px; margin-bottom: 15px; font-size: 14px; border-left: 4px solid #17a2b8; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">&larr; Back to Dashboard</a>
        <h2>Finalize Form 5 (Certificate)</h2>

        <div class="alert-info">
            <?php if ($is_update): ?>
                <strong>Editing Mode:</strong> An existing Form 5 record was found for this trainee and will be safely updated without duplicates.
            <?php else: ?>
                <strong>Creation Mode:</strong> Pulling fresh admission details from Form 14.
            <?php endif; ?>
        </div>

        <form action="create_form5.php?id=<?php echo htmlspecialchars($f14_id); ?>" method="POST" onsubmit="return confirm('Save data and generate Certificate PDF?');" target="_blank">
            <input type="hidden" name="form14_id" value="<?php echo htmlspecialchars($f14_id); ?>">
            <input type="hidden" name="is_update" value="<?php echo $is_update ? '1' : '0'; ?>">
            
            <div class="form-group"><label>Enroll Number:</label><input type="text" name="enroll_number" value="<?php echo htmlspecialchars($trainee['enroll_number'] ?? ''); ?>" required></div>
            <div class="form-group"><label>Certificate Number:</label><input type="text" name="certificate_number" value="<?php echo htmlspecialchars($trainee['certificate_number'] ?? ''); ?>" required></div>

            <div class="form-group"><label>Name of the trainee:</label><input type="text" name="trainee_name" value="<?php echo htmlspecialchars($trainee['trainee_name'] ?? ''); ?>" required></div>
            <div class="form-group"><label>S/o, W/o, D/o Sh:</label><input type="text" name="relative_name" value="<?php echo htmlspecialchars($trainee['relative_name'] ?? ''); ?>" required></div>
            <div class="form-group"><label>Address:</label><textarea name="address" rows="3" required><?php echo htmlspecialchars($trainee['address'] ?? ''); ?></textarea></div>
            <div class="form-group"><label>Mobile No.:</label><input type="text" name="mobile_no" value="<?php echo htmlspecialchars($trainee['mobile_no'] ?? ''); ?>"></div>
            <div class="form-group"><label>Class of vehicle for training:</label><input type="text" name="vehicle_class" value="<?php echo htmlspecialchars($trainee['vehicle_class'] ?? ''); ?>"></div>
            <div class="form-group"><label>Date of enrolment:</label><input type="date" name="enrolment_date" value="<?php echo htmlspecialchars($trainee['enrolment_date'] ?? ''); ?>"></div>

            <div class="form-group"><label>License Number:</label><input type="text" name="license_no" value="<?php echo htmlspecialchars($trainee['license_no'] ?? ''); ?>"></div>
            <div class="form-group"><label>License Valid Till:</label><input type="date" name="license_valid_till" value="<?php echo htmlspecialchars($trainee['license_valid_till'] ?? ''); ?>"></div>
            <div class="form-group"><label>Issuing Authority:</label><input type="text" name="issuing_authority" value="<?php echo htmlspecialchars($trainee['issuing_authority'] ?? ''); ?>"></div>

            <hr style="border: 0; border-top: 1px solid #ddd; margin: 20px 0;">

            <div class="form-group">
                <label style="color: #28a745;">Date of Issue/completion of the course</label>
                <input type="date" name="course_completion_date" value="<?php echo htmlspecialchars($trainee['course_completion_date'] ?? ''); ?>" required>
            </div>
            
            <div class="form-group"><label>Remarks:</label><input type="text" name="remarks" value="<?php echo htmlspecialchars($trainee['remarks'] ?? ''); ?>"></div>

            <button type="submit">Save Form 5 Data & Download PDF</button>
        </form>
    </div>
</body>
</html>