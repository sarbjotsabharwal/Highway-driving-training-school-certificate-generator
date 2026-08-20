<?php
require 'db.php';

// Check if backup download was triggered
if (isset($_POST['download_backup'])) {
    $tables = array();
    
    // Get all tables from the database
    $result = $conn->query("SHOW TABLES");
    while ($row = $result->fetch_row()) {
        $tables[] = $row[0];
    }
    
    $sql_output = "-- Database Backup generated on " . date('Y-m-d H:i:s') . "\n";
    $sql_output .= "-- Server: " . $conn->host_info . "\n\n";
    $sql_output .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";
    
    foreach ($tables as $table) {
        // Get table creation structure
        $create_table_result = $conn->query("SHOW CREATE TABLE `$table`");
        $row = $create_table_result->fetch_row();
        $sql_output .= "\n\n" . $row[1] . ";\n\n";
        
        // Get table data/rows
        $data_result = $conn->query("SELECT * FROM `$table`");
        $num_fields = $data_result->field_count;
        
        while ($row = $data_result->fetch_row()) {
            $sql_output .= "INSERT INTO `$table` VALUES(";
            for ($i = 0; $i < $num_fields; $i++) {
                if (isset($row[$i])) {
                    $escaped_data = $conn->real_escape_string($row[$i]);
                    $sql_output .= '"' . $escaped_data . '"';
                } else {
                    $sql_output .= 'NULL';
                }
                if ($i < ($num_fields - 1)) {
                    $sql_output .= ',';
                }
            }
            $sql_output .= ");\n";
        }
    }
    
    $sql_output .= "\nSET FOREIGN_KEY_CHECKS = 1;\n";
    
    // File name for download
    $filename = 'mysql_backup_' . date('Y-m-d_H-i-s') . '.sql';
    
    // Force browser download
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($sql_output));
    
    echo $sql_output;
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Database Backup</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f9; padding: 20px; }
        .container { max-width: 600px; margin: 40px auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); text-align: center; }
        h2 { color: #333; margin-bottom: 10px; }
        p { color: #666; margin-bottom: 25px; font-size: 14px; }
        button { background-color: #28a745; color: white; padding: 12px 25px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: bold; }
        button:hover { background-color: #218838; }
        .back-btn { display: inline-block; margin-top: 20px; text-decoration: none; color: #007bff; font-size: 14px; }
    </style>
</head>
<body>
    <div class="container">
        <h2>MySQL Database Backup</h2>
        <p>Click the button below to generate and download a complete `.sql` backup file of your school management database. You can use this file to restore your data anytime in phpMyAdmin.</p>
        
        <form action="backup.php" method="POST">
            <button type="submit" name="download_backup">Download Database Backup (.sql)</button>
        </form>
        
        <br>
        <a href="index.php" class="back-btn">&larr; Back to Dashboard</a>
    </div>
</body>
</html>