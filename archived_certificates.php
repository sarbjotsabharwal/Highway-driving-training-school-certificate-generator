<?php
require 'db.php';

$search_term = $_GET['search'] ?? '';

if (!empty($search_term)) {
    $search_like = "%" . $conn->real_escape_string($search_term) . "%";
    $sql = "SELECT id, form14_id, trainee_name, mobile_no, course_completion_date 
            FROM trainees_form5 
            WHERE status = 'archived' AND (trainee_name LIKE '$search_like' OR mobile_no LIKE '$search_like') 
            ORDER BY id DESC";
} else {
    $sql = "SELECT id, form14_id, trainee_name, mobile_no, course_completion_date 
            FROM trainees_form5 
            WHERE status = 'archived' 
            ORDER BY id DESC";
}

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Archived Certificates (Form 5)</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f9; padding: 20px; }
        .header-panel { display: flex; justify-content: space-between; align-items: center; background: #fff; padding: 15px 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border-radius: 5px; margin-bottom: 20px; flex-wrap: wrap; gap: 10px; }
        .header-actions { display: flex; align-items: center; gap: 15px; }
        .search-form { display: flex; gap: 5px; }
        .search-form input[type="text"] { padding: 8px; border: 1px solid #ccc; border-radius: 4px; width: 200px; }
        .btn { padding: 8px 12px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; color: white; font-size: 14px; }
        .btn-search { background: #007bff; }
        .btn-clear { background: #dc3545; }
        .btn-back { background: #6c757d; }
        table { width: 100%; background: #fff; border-collapse: collapse; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #6c757d; color: white; }
        .action-btns a { margin-right: 5px; padding: 5px 8px; font-size: 12px; border-radius: 3px; color: white; text-decoration: none; display: inline-block; margin-bottom: 5px; }
        .btn-cert { background: #ffc107; color: #333 !important; font-weight: bold; }
        .btn-restore { background: #28a745; }
        .btn-delete { background: #dc3545; }
    </style>
</head>
<body>

<div class="header-panel">
    <h2>Archived Certificates (Form 5)</h2>
    
    <div class="header-actions">
        <!-- Search Form -->
        <form method="GET" action="archived_certificates.php" class="search-form">
            <input type="text" name="search" placeholder="Search name or mobile..." value="<?php echo htmlspecialchars($search_term); ?>">
            <button type="submit" class="btn btn-search">Search</button>
            <?php if(!empty($search_term)): ?>
                <a href="archived_certificates.php" class="btn btn-clear">Clear</a>
            <?php endif; ?>
        </form>

        <a href="certificates.php" class="btn btn-back">&larr; Back to Active Certificates</a>
    </div>
</div>

<table>
    <thead>
        <tr>
            <th>Cert ID</th>
            <th>Name</th>
            <th>Mobile</th>
            <th>Completion Date</th>
            <th>Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php
        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . $row['id'] . "</td>";
                echo "<td>" . htmlspecialchars($row['trainee_name']) . "</td>";
                echo "<td>" . htmlspecialchars($row['mobile_no']) . "</td>";
                echo "<td>" . $row['course_completion_date'] . "</td>";
                echo "<td class='action-btns'>";
                
                // Still allow downloading the PDF from the archive
                echo "<a href='generate_cert.php?id=" . $row['id'] . "' class='btn-cert' onclick=\"return confirm('Download Certificate PDF?');\">Download PDF</a>";
                
                // Restore and Delete options
                echo "<a href='action_restore_cert.php?id=" . $row['id'] . "' class='btn-restore'>Restore</a>";
                echo "<a href='action_delete_cert.php?id=" . $row['id'] . "' class='btn-delete' onclick=\"return confirm('Completely DELETE this certificate record?');\">Delete</a>";
                
                echo "</td>";
                echo "</tr>";
            }
        } else {
            if (!empty($search_term)) {
                echo "<tr><td colspan='5' style='text-align:center;'>No archived certificates found matching '" . htmlspecialchars($search_term) . "'.</td></tr>";
            } else {
                echo "<tr><td colspan='5' style='text-align:center;'>No archived certificates found.</td></tr>";
            }
        }
        ?>
    </tbody>
</table>

</body>
</html>