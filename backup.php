<?php
require 'db.php';

// Check if backup download was triggered
if (isset($_POST['download_backup'])) {
    
    // ==========================================
    // 1. GENERATE SQL DATABASE BACKUP
    // ==========================================
    $tables = array();
    $result =$conn->query("SHOW TABLES");
    while ($row = $result->fetch_row()) {$tables[] = $row[0];     }$sql_output = "-- Database Backup generated on " . date('Y-m-d H:i:s') . "\n";
    $sql_output .= "-- Server: " . $conn->host_info . "\n\n";
    $sql_output .= "SET FOREIGN_KEY_CHECKS = 0;\n\n";
    
    foreach ($tables as$table) {
        $create_table_result =$conn->query("SHOW CREATE TABLE `$table`");
        $row =$create_table_result->fetch_row();
        $sql_output .= "\n\n" . $row[1] . ";\n\n";
        
        $data_result =$conn->query("SELECT * FROM `$table`");
        $num_fields =$data_result->field_count;
        
        while ($row = $data_result->fetch_row()) {$sql_output .= "INSERT INTO `$table` VALUES(";
            for ($i = 0; $i < $num_fields; $i++) {
                if (isset($row[$i])) {
                    $escaped_data =$conn->real_escape_string($row[$i]);
                    $sql_output .= '"' . $escaped_data . '"';
                } else {
                    $sql_output .= 'NULL';
                }
                if ($i < ($num_fields - 1)) {$sql_output .= ',';
                }
            }
            $sql_output .= ");\n";
        }
    }
    $sql_output .= "\nSET FOREIGN_KEY_CHECKS = 1;\n";

    // ==========================================
    // 2. CREATE ZIP ARCHIVE
    // ==========================================
    $zip = new ZipArchive();$zip_filename = 'full_backup_' . date('Y-m-d_H-i-s') . '.zip';
    $zip_filepath = __DIR__ . '/' .$zip_filename; // Create temporarily in current folder

    if ($zip->open($zip_filepath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== TRUE) {
        die("Failed to create zip archive. Please check folder permissions.");
    }

    // Add the SQL file to the zip
    $zip->addFromString('database_backup.sql',$sql_output);

    // Add the 'uploads' folder and its images to the zip
    $uploads_dir = 'uploads/';
    if (is_dir($uploads_dir)) {
        // Iterate through all files in the uploads directory
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($uploads_dir),
            RecursiveIteratorIterator::LEAVES_ONLY
        );

        foreach ($files as $name =>$file) {
            if (!$file->isDir()) {
                $file_path =$file->getRealPath();
                // Get relative path so it creates a nice 'uploads/...' folder structure in the zip
                $relative_path = substr($file_path, strlen(realpath($uploads_dir)) + 1);$zip->addFile($file_path, 'uploads/' .$relative_path);
            }
        }
    }

    $zip->close();

    // ==========================================
    // 3. FORCE DOWNLOAD & CLEAN UP
    // ==========================================
    if (file_exists($zip_filepath)) {
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . basename($zip_filepath) . '"');
        header('Content-Length: ' . filesize($zip_filepath));
        
        // Clear output buffer to prevent corrupted zip
        ob_clean();
        flush();
        
        readfile($zip_filepath);
        
        // Delete the temporary zip file from the server after downloading
        unlink($zip_filepath);
        exit();
    } else {
        die("Error: Backup file could not be found after generation.");
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Complete System Backup</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f9; padding: 20px; }
        .container { max-width: 600px; margin: 40px auto; background: #fff; padding: 30px; border-radius: 8px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); text-align: center; }
        h2 { color: #333; margin-bottom: 10px; }
        p { color: #666; margin-bottom: 25px; font-size: 14px; line-height: 1.5; }
        button { background-color: #28a745; color: white; padding: 12px 25px; border: none; border-radius: 4px; cursor: pointer; font-size: 16px; font-weight: bold; }
        button:hover { background-color: #218838; }
        .back-btn { display: inline-block; margin-top: 20px; text-decoration: none; color: #007bff; font-size: 14px; }
        .notice { background: #e8f4fd; color: #0c5460; padding: 10px; border-radius: 4px; font-size: 13px; margin-bottom: 20px; border-left: 3px solid #17a2b8; text-align: left;}
    </style>
</head>
<body>
    <div class="container">
        <h2>Complete System Backup</h2>
        
        <div class="notice">
            <strong>What this does:</strong><br>
            1. Extracts all text data (Trainees, Form 5A, etc.) into a <code>.sql</code> file.<br>
            2. Gathers all trainee photos from the <code>uploads/</code> folder.<br>
            3. Bundles everything securely into a single <code>.zip</code> file.
        </div>

        <p>Click the button below to generate and download your full system backup. This may take a few seconds depending on how many photos you have.</p>
        
        <form action="backup.php" method="POST">
            <button type="submit" name="download_backup">Download Full Backup (.zip)</button>
        </form>
        
        <br>
        <a href="index.php" class="back-btn">&larr; Back to Dashboard</a>
    </div>
</body>
</html>