<?php
require 'db.php';
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("UPDATE trainees_form5 SET status = 'archived' WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}
header("Location: certificates.php");
exit();
?>