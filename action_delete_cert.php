<?php
require 'db.php';
if (isset($_GET['id'])) {
    $id = $_GET['id'];
    $stmt = $conn->prepare("DELETE FROM trainees_form5 WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
}
header("Location: certificates.php");
exit();
?>