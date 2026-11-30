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
    $dl_no = $_POST['driving_license_no'];
    $aadhaar = $_POST['aadhaar_no'];
    $aadhaar_app = $_POST['aadhaar_app_no'];
    $address = $_POST['address'];
    $enrol_date = !empty($_POST['enrolment_date']) ? $_POST['enrolment_date'] : null;
    $serial_no = $_POST['register_serial_no']; 
    $train_from = !empty($_POST['training_from_date']) ? $_POST['training_from_date'] : null;
    $train_to = !empty($_POST['training_to_date']) ? $_POST['training_to_date'] : null;

    // Start with existing photo path
    $photo_path = $record['photo_path'] ?? null;
    $target_dir = "uploads/";

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    // 1. Handle Webcam Capture
    if (!empty($_POST['webcam_photo'])) {
        $img = $_POST['webcam_photo'];
        
        if (strpos($img, ',') !== false) {
            $img = substr($img, strpos($img, ',') + 1);
        }
        
        $img = str_replace(' ', '+', $img);
        $data = base64_decode($img);
        
        $new_filename = time() . '_webcam_5a_' . rand(1000, 9999) . '.jpg';
        $target_file = $target_dir . $new_filename;
        
        if (file_put_contents($target_file, $data) !== false) {
            if (!empty($record['photo_path']) && file_exists($record['photo_path'])) {
                @unlink($record['photo_path']);
            }
            $photo_path = $target_file;
        }
    } 
    // 2. Handle Standard File Upload
    elseif (isset($_FILES['trainee_photo']) && $_FILES['trainee_photo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['trainee_photo']['name'];
        $ext = pathinfo($filename, PATHINFO_EXTENSION);

        if (in_array(strtolower($ext), $allowed)) {
            $new_filename = time() . '_5a_' . preg_replace("/[^a-zA-Z0-9.]/", "", $filename);
            $target_file = $target_dir . $new_filename;

            if (move_uploaded_file($_FILES['trainee_photo']['tmp_name'], $target_file)) {
                if (!empty($record['photo_path']) && file_exists($record['photo_path'])) {
                    @unlink($record['photo_path']);
                }
                $photo_path = $target_file;
            }
        }
    }

    $stmt = $conn->prepare("UPDATE trainees_fuel_efficient SET trainee_name=?, relative_name=?, mobile_no=?, driving_license_no=?, aadhaar_no=?, aadhaar_app_no=?, address=?, enrolment_date=?, register_serial_no=?, training_from_date=?, training_to_date=?, photo_path=? WHERE id=?");
    
    // 12 strings, 1 integer (13 total)
    $stmt->bind_param("ssssssssssssi", $name, $relative, $mobile, $dl_no, $aadhaar, $aadhaar_app, $address, $enrol_date, $serial_no, $train_from, $train_to, $photo_path, $post_id);
    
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
        input[type="file"] { padding: 5px 0; }
        input[readonly] { background: #e9ecef; color: #495057; cursor: not-allowed; }
        button { background-color: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 16px; margin-top: 10px; }
        .back-btn { display: inline-block; margin-bottom: 15px; text-decoration: none; color: #007bff; }
        .current-photo { margin-bottom: 10px; padding: 10px; border: 1px dashed #ccc; display: inline-block; }
        .current-photo img { max-width: 100px; display: block; margin-bottom: 5px; }
        
        /* Camera Styles */
        .camera-controls { margin-top: 10px; padding: 10px; background: #f8f9fa; border: 1px solid #ddd; border-radius: 4px; }
        #video, #canvas { max-width: 100%; border: 1px solid #ccc; border-radius: 4px; margin-bottom: 10px; }
        .btn-cam { background-color: #17a2b8; width: auto; margin-right: 5px; border: none; padding: 8px 12px; color: white; border-radius: 4px; cursor: pointer;}
        .btn-cap { background-color: #28a745; width: auto; border: none; padding: 8px 12px; color: white; border-radius: 4px; cursor: pointer;}
    </style>
</head>
<body>
    <div class="container">
        <a href="index_5a.php" class="back-btn">&larr; Back to Dashboard</a>
        <h2>Edit Form 5A Record</h2>
        <form action="edit_form5a.php?id=<?php echo $record['id']; ?>" method="POST" enctype="multipart/form-data" onsubmit="return confirm('Are you sure you want to save this Form 5A record?');">
            <input type="hidden" name="id" value="<?php echo $record['id']; ?>">
            <input type="hidden" name="register_serial_no" value="<?php echo htmlspecialchars($record['register_serial_no'] ?? ''); ?>">
            
            <div class="form-group">
                <label>Registered Serial Number (Auto-assigned):</label>
                <input type="text" value="<?php echo htmlspecialchars($record['register_serial_no'] ?? ''); ?>" readonly>
            </div>

            <div class="form-group"><label>Name of the trainee:</label><input type="text" name="trainee_name" value="<?php echo htmlspecialchars($record['trainee_name'] ?? ''); ?>" required></div>
            <div class="form-group"><label>S/o, W/o, D/o:</label><input type="text" name="relative_name" value="<?php echo htmlspecialchars($record['relative_name'] ?? ''); ?>" required></div>
            <div class="form-group"><label>Mobile No.:</label><input type="text" name="mobile_no" value="<?php echo htmlspecialchars($record['mobile_no'] ?? ''); ?>" required></div>
            <div class="form-group"><label>Driving licence number:</label><input type="text" name="driving_license_no" value="<?php echo htmlspecialchars($record['driving_license_no'] ?? ''); ?>"></div>
            <div class="form-group"><label>Aadhaar number (if available):</label><input type="text" name="aadhaar_no" value="<?php echo htmlspecialchars($record['aadhaar_no'] ?? ''); ?>"></div>
            <div class="form-group"><label>Aadhaar application number (if applied):</label><input type="text" name="aadhaar_app_no" value="<?php echo htmlspecialchars($record['aadhaar_app_no'] ?? ''); ?>"></div>
            <div class="form-group"><label>Address:</label><textarea name="address" rows="2" required><?php echo htmlspecialchars($record['address'] ?? ''); ?></textarea></div>
            <div class="form-group"><label>Enrolled in school on (Date):</label><input type="date" name="enrolment_date" value="<?php echo $record['enrolment_date'] ?? ''; ?>"></div>
            <div class="form-group"><label>Training period FROM (Date):</label><input type="date" name="training_from_date" value="<?php echo $record['training_from_date'] ?? ''; ?>"></div>
            <div class="form-group"><label>Training period TO (Date):</label><input type="date" name="training_to_date" value="<?php echo $record['training_to_date'] ?? ''; ?>"></div>
            
            <!-- Photo Upload / Webcam Section -->
            <div class="form-group">
                <label>Update Trainee Photo:</label>
                <?php if (!empty($record['photo_path']) && file_exists($record['photo_path'])): ?>
                    <div class="current-photo">
                        <img src="<?php echo htmlspecialchars($record['photo_path']); ?>" alt="Current Photo">
                        <small>Current Photo</small>
                    </div>
                <?php endif; ?>

                <div class="camera-controls">
                    <p style="margin-top:0; font-size:14px; color:#555;">Option 1: Upload a file</p>
                    <input type="file" name="trainee_photo" accept="image/jpeg, image/png">
                    <hr style="border: 0; border-top: 1px solid #ddd; margin: 15px 0;">
                    <p style="margin-top:0; font-size:14px; color:#555;">Option 2: Take a picture now</p>
                    <button type="button" id="start-camera" class="btn-cam">Start Camera</button>
                    <button type="button" id="capture-image" class="btn-cap" style="display:none;">Capture Photo</button>
                    <div style="margin-top: 10px;">
                        <video id="video" width="320" height="240" autoplay style="display:none;"></video>
                        <canvas id="canvas" width="320" height="240" style="display:none;"></canvas>
                    </div>
                    <input type="hidden" name="webcam_photo" id="webcam_photo">
                </div>
            </div>

            <button type="submit">Update Record</button>
        </form>
    </div>

    <!-- Webcam JavaScript -->
    <script>
        let camera_button = document.querySelector("#start-camera");
        let video = document.querySelector("#video");
        let capture_button = document.querySelector("#capture-image");
        let canvas = document.querySelector("#canvas");
        let webcam_input = document.querySelector("#webcam_photo");
        let file_input = document.querySelector("input[name='trainee_photo']");
        let stream = null;

        camera_button.addEventListener('click', async function() {
            try {
                stream = await navigator.mediaDevices.getUserMedia({ video: true, audio: false });
                video.srcObject = stream;
                video.style.display = 'block';
                canvas.style.display = 'none';
                capture_button.style.display = 'inline-block';
                camera_button.style.display = 'none';
                file_input.value = "";
                webcam_input.value = "";
            } catch (error) {
                alert('Could not access the camera. Please check your browser permissions.');
                console.error(error);
            }
        });

        capture_button.addEventListener('click', function() {
            canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
            canvas.style.display = 'block';
            video.style.display = 'none';
            capture_button.style.display = 'none';
            camera_button.style.display = 'inline-block';
            camera_button.innerText = 'Retake Photo';
            let image_data_url = canvas.toDataURL('image/jpeg', 0.9);
            webcam_input.value = image_data_url;
            if (stream) { stream.getTracks().forEach(track => track.stop()); }
        });

        file_input.addEventListener('change', function() {
            if (this.value) {
                webcam_input.value = "";
                canvas.style.display = 'none';
                camera_button.innerText = 'Start Camera';
                if (stream) { stream.getTracks().forEach(track => track.stop()); }
                video.style.display = 'none';
                capture_button.style.display = 'none';
                camera_button.style.display = 'inline-block';
            }
        });
    </script>
</body>
</html>