<?php
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
// --- AUTOMATICALLY GENERATE NEXT HDS FORMATTED ENROLL NUMBER ---
    $result = $conn->query("SELECT enroll_number FROM trainees_main ORDER BY id DESC LIMIT 1");
    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        // Remove 'HDS/' if present, grab just the numeric part, and convert to integer
        $last_number_str = str_replace('HDS/', '', $row['enroll_number']);
        $last_enroll = intval($last_number_str);
        $next_enroll = $last_enroll + 1;
    } else {
        $next_enroll = 1; // Starts at 1 if database is empty
    }
    // Format as HDS/0001, HDS/0002, etc.
    $enroll_no = 'HDS/' . str_pad($next_enroll, 4, '0', STR_PAD_LEFT);
    // -------------------------------------------------------------
    
    $name = $_POST['trainee_name'];
    $relative = $_POST['relative_name'];
    $address = $_POST['address'];
    $mobile = $_POST['mobile_no'];
    $vehicle_class = $_POST['vehicle_class'];
    $issuing_auth = $_POST['issuing_authority'];
    $dl_no = $_POST['driving_license_no'];
    $remarks = $_POST['remarks'];

    // Safely capture and format dates
    $dob = !empty($_POST['dob']) ? $_POST['dob'] : null;
    $enrol_date = !empty($_POST['enrolment_date']) ? $_POST['enrolment_date'] : null;
    $completion_date = !empty($_POST['course_completion_date']) ? $_POST['course_completion_date'] : null;
    $dl_issue = !empty($_POST['dl_issue_date']) ? $_POST['dl_issue_date'] : null;

    // Handle Photo
    $photo_path = null;
    $target_dir = "uploads/";
    
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    if (!empty($_POST['webcam_photo'])) {
        $img = $_POST['webcam_photo'];
        $img = str_replace('data:image/jpeg;base64,', '', $img);
        $img = str_replace(' ', '+', $img);
        $data = base64_decode($img);
        
        $new_filename = time() . '_webcam_' . rand(1000, 9999) . '.png';
        $target_file = $target_dir . $new_filename;
        
        if (file_put_contents($target_file, $data)) {
            $photo_path = $target_file;
        }
    } 
    elseif (isset($_FILES['trainee_photo']) && $_FILES['trainee_photo']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png'];
        $filename = $_FILES['trainee_photo']['name'];
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($ext), $allowed)) {
            $new_filename = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", $filename);
            $target_file = $target_dir . $new_filename;
            if (move_uploaded_file($_FILES['trainee_photo']['tmp_name'], $target_file)) {
                $photo_path = $target_file;
            }
        }
    }

    // Save to Database with the auto-generated enroll number
    $stmt = $conn->prepare("INSERT INTO trainees_main (enroll_number, trainee_name, relative_name, address, mobile_no, dob, vehicle_class, enrolment_date, course_completion_date, issuing_authority, driving_license_no, dl_issue_date, remarks, photo_path, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')");
    
    $stmt->bind_param("ssssssssssssss", $enroll_no, $name, $relative, $address, $mobile, $dob, $vehicle_class, $enrol_date, $completion_date, $issuing_auth, $dl_no, $dl_issue, $remarks, $photo_path);
    
    if ($stmt->execute()) {
        header("Location: index.php");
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
    <title>Add New Trainee</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f9; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="date"], textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        input[type="file"] { padding: 5px 0; }
        button { background-color: #28a745; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 16px; margin-top: 10px; }
        .back-btn { display: inline-block; margin-bottom: 15px; text-decoration: none; color: #007bff; }
        .camera-controls { margin-top: 10px; padding: 10px; background: #f8f9fa; border: 1px solid #ddd; border-radius: 4px; }
        #video, #canvas { max-width: 100%; border: 1px solid #ccc; border-radius: 4px; margin-bottom: 10px; }
        .btn-cam { background-color: #17a2b8; width: auto; margin-right: 5px; }
        .btn-cap { background-color: #28a745; width: auto; }
        .auto-notice { background: #e8f4fd; color: #0c5460; padding: 8px 12px; border-radius: 4px; font-size: 13px; margin-bottom: 15px; border-left: 3px solid #17a2b8; }
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">&larr; Back to Dashboard</a>
        <h2>Add New Trainee</h2>
        
        <!-- <div class="auto-notice">
            ℹ️ <strong>Enroll Number</strong> will be generated automatically upon saving (starting from 0001).
        </div> -->

        <form action="add_trainee.php" method="POST" enctype="multipart/form-data" onsubmit="return confirm('Are you sure you want to save this trainee details?');">
            
            <div class="form-group"><label>Name of the trainee:</label><input type="text" name="trainee_name" required></div>
            <div class="form-group"><label>S/o, W/o, D/o Sh:</label><input type="text" name="relative_name" required></div>
            <div class="form-group"><label>Address:</label><textarea name="address" rows="3" required></textarea></div>
            <div class="form-group"><label>Mobile No.:</label><input type="text" name="mobile_no" required></div>
            
            <div class="form-group"><label>Date of Birth:</label><input type="date" name="dob" required></div>
            
            <div class="form-group"><label>Class of vehicle for training:</label><input type="text" name="vehicle_class" required></div>
            
            <div class="form-group"><label>Date of enrolment:</label><input type="date" name="enrolment_date" required></div>
            <div class="form-group"><label>Date of Issue/completion of the course:</label><input type="date" name="course_completion_date"></div>
            
            <div class="form-group"><label>Driving licence number:</label><input type="text" name="driving_license_no"></div>
            
            <div class="form-group"><label>Driving licence issue date:</label><input type="date" name="dl_issue_date"></div>
            
            <div class="form-group"><label>License Issuing Authority:</label><input type="text" name="issuing_authority"></div>
            <div class="form-group"><label>Remarks:</label><input type="text" name="remarks"></div>
            
            <div class="form-group">
                <label>Trainee Photo (Optional):</label>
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
            
            <button type="submit">Save Trainee</button>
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
            let image_data_url = canvas.toDataURL('image/png');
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