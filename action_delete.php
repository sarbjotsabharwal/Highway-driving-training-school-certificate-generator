<?php
require 'db.php';

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Optional: Fetch photo path first so we can delete the image file from the server
    $result = $conn->query("SELECT photo_path FROM trainees_main WHERE id = $id");
    if ($row = $result->fetch_assoc()) {
        if (!empty($row['photo_path']) && file_exists($row['photo_path'])) {
            unlink($row['photo_path']); // Delete the photo file
        }
    }

    $stmt = $conn->prepare("DELETE FROM trainees_main WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

header("Location: index.php");
exit();
?>