<?php
require 'db.php';

// Fetch existing data
$id = $_GET['id'] ?? null;
$trainee = null;

if ($id) {
    $stmt = $conn->prepare("SELECT * FROM trainees_main WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $trainee = $result->fetch_assoc();
    $stmt->close();
}

if (!$trainee && $_SERVER["REQUEST_METHOD"] != "POST") {
    die("Trainee not found!");
}

// Handle Form Submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $post_id = $_POST['id'];

    // Enroll Number
    $enroll_no = $_POST['enroll_number'];

    $name = $_POST['trainee_name'];
    $relative = $_POST['relative_name'];
    $address = $_POST['address'];
    $mobile = $_POST['mobile_no'];
    $dob = $_POST['dob'];
    $vehicle_class = $_POST['vehicle_class'];
    $enrol_date = $_POST['enrolment_date'];
    $completion_date = $_POST['course_completion_date'];
    $issuing_auth = $_POST['issuing_authority'];
    $dl_no = $_POST['driving_license_no'];
    $dl_issue = $_POST['dl_issue_date'];
    $remarks = $_POST['remarks'];

    // Start with the existing photo path from the database
    $photo_path = $trainee['photo_path'];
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
        
        $new_filename = time() . '_webcam_' . rand(1000, 9999) . '.jpg';
        $target_file = $target_dir . $new_filename;
        
        if (file_put_contents($target_file, $data) !== false) {
            // Delete old photo if it exists on disk
            if (!empty($trainee['photo_path']) && file_exists($trainee['photo_path'])) {
                @unlink($trainee['photo_path']);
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
            $new_filename = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", $filename);
            $target_file = $target_dir . $new_filename;

            if (move_uploaded_file($_FILES['trainee_photo']['tmp_name'], $target_file)) {
                // Delete old photo if it exists on disk
                if (!empty($trainee['photo_path']) && file_exists($trainee['photo_path'])) {
                    @unlink($trainee['photo_path']);
                }
                $photo_path = $target_file;
            }
        }
    }

    // Update DB including photo_path (14 's' and 1 'i' = 15 parameters total)
    $stmt = $conn->prepare("UPDATE trainees_main SET enroll_number=?, trainee_name=?, relative_name=?, address=?, mobile_no=?, dob=?, vehicle_class=?, enrolment_date=?, course_completion_date=?, issuing_authority=?, driving_license_no=?, dl_issue_date=?, remarks=?, photo_path=? WHERE id=?");
    
    $stmt->bind_param("ssssssssssssssi", $enroll_no, $name, $relative, $address, $mobile, $dob, $vehicle_class, $enrol_date, $completion_date, $issuing_auth, $dl_no, $dl_issue, $remarks, $photo_path, $post_id);

    if ($stmt->execute()) {
        header("Location: index.php");
        exit();
    } else {
        echo "Error updating trainee: " . $stmt->error;
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Trainee</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f9; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1); }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        input[type="text"], input[type="date"], textarea { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 4px; box-sizing: border-box; }
        input[type="file"] { padding: 5px 0; }
        button { background-color: #007bff; color: white; padding: 10px 15px; border: none; border-radius: 4px; cursor: pointer; width: 100%; font-size: 16px; margin-top: 10px; }
        .back-btn { display: inline-block; margin-bottom: 15px; text-decoration: none; color: #007bff; }
        .current-photo { margin-bottom: 10px; padding: 10px; border: 1px dashed #ccc; display: inline-block; }
        .current-photo img { max-width: 100px; display: block; margin-bottom: 5px; }
        .camera-controls { margin-top: 10px; padding: 10px; background: #f8f9fa; border: 1px solid #ddd; border-radius: 4px; }
        #video, #canvas { max-width: 100%; border: 1px solid #ccc; border-radius: 4px; margin-bottom: 10px; }
        .btn-cam { background-color: #17a2b8; width: auto; margin-right: 5px; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer;}
        .btn-cap { background-color: #28a745; width: auto; color: white; border: none; padding: 8px 12px; border-radius: 4px; cursor: pointer;}
    </style>
</head>
<body>
    <div class="container">
        <a href="index.php" class="back-btn">&larr; Back to Dashboard</a>
        <h2>Edit Trainee</h2>

        <form action="edit_trainee.php?id=<?php echo $trainee['id']; ?>" method="POST" enctype="multipart/form-data" onsubmit="return confirm('Are you sure you want to save this trainee details?');">
            <input type="hidden" name="id" value="<?php echo $trainee['id']; ?>">

            <!-- Enroll Number -->
            <div class="form-group"><label>Enroll Number:</label><input type="text" name="enroll_number" value="<?php echo htmlspecialchars($trainee['enroll_number'] ?? ''); ?>" required></div>

            <div class="form-group"><label>Name of the trainee:</label><input type="text" name="trainee_name" value="<?php echo htmlspecialchars($trainee['trainee_name']); ?>" required></div>
            <div class="form-group"><label>S/o, W/o, D/o Sh:</label><input type="text" name="relative_name" value="<?php echo htmlspecialchars($trainee['relative_name']); ?>" required></div>
            <div class="form-group"><label>Address:</label><textarea name="address" rows="3" required><?php echo htmlspecialchars($trainee['address']); ?></textarea></div>
            <div class="form-group"><label>Mobile No.:</label><input type="text" name="mobile_no" value="<?php echo htmlspecialchars($trainee['mobile_no']); ?>"></div>
            <div class="form-group"><label>Date of Birth:</label><input type="date" name="dob" value="<?php echo $trainee['dob']; ?>"></div>
            <div class="form-group"><label>Class of vehicle for training:</label><input type="text" name="vehicle_class" value="<?php echo htmlspecialchars($trainee['vehicle_class']); ?>"></div>
            <div class="form-group"><label>Date of enrolment:</label><input type="date" name="enrolment_date" value="<?php echo $trainee['enrolment_date']; ?>"></div>
            <div class="form-group"><label>Date of Issue/completion of the course:</label><input type="date" name="course_completion_date" value="<?php echo $trainee['course_completion_date']; ?>"></div>
            <div class="form-group"><label>Driving licence number:</label><input type="text" name="driving_license_no" value="<?php echo htmlspecialchars($trainee['driving_license_no']); ?>"></div>
            <div class="form-group"><label>Driving licence issue date:</label><input type="date" name="dl_issue_date" value="<?php echo $trainee['dl_issue_date']; ?>"></div>
            <div class="form-group"><label>License Issuing Authority:</label><input type="text" name="issuing_authority" value="<?php echo htmlspecialchars($trainee['issuing_authority'] ?? ''); ?>"></div>
            <div class="form-group"><label>Remarks:</label><input type="text" name="remarks" value="<?php echo htmlspecialchars($trainee['remarks']); ?>"></div>

            <div class="form-group">
                <label>Update Trainee Photo:</label>
                <?php if (!empty($trainee['photo_path']) && file_exists($trainee['photo_path'])): ?>
                    <div class="current-photo">
                        <img src="<?php echo htmlspecialchars($trainee['photo_path']); ?>" alt="Current Photo">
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

            <button type="submit">Update Trainee</button>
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
                stream = await navigator.mediaDevices.getUserMedia({
                    video: true,
                    audio: false
                });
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
            if (stream) {
                stream.getTracks().forEach(track => track.stop());
            }
        });

        file_input.addEventListener('change', function() {
            if (this.value) {
                webcam_input.value = "";
                canvas.style.display = 'none';
                camera_button.innerText = 'Start Camera';
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                }
                video.style.display = 'none';
                capture_button.style.display = 'none';
                camera_button.style.display = 'inline-block';
            }
        });
    </script>
</body>
</html>