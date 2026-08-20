<?php
require 'db.php';

$search_term = $_GET['search'] ?? '';

if (!empty($search_term)) {
    $search_like = "%" . $conn->real_escape_string($search_term) . "%";
    $sql = "SELECT id, form14_id, trainee_name, mobile_no, course_completion_date 
            FROM trainees_form5 
            WHERE status = 'active' AND (trainee_name LIKE '$search_like' OR mobile_no LIKE '$search_like') 
            ORDER BY id DESC";
} else {
    $sql = "SELECT id, form14_id, trainee_name, mobile_no, course_completion_date 
            FROM trainees_form5 
            WHERE status = 'active' 
            ORDER BY id DESC";
}

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Completed Certificates (Form 5)</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f9;
            padding: 20px;
        }

        .header-panel {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
            padding: 15px 20px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            border-radius: 5px;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 10px;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .search-form {
            display: flex;
            gap: 5px;
        }

        .search-form input[type="text"] {
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            width: 200px;
        }

        .btn {
            padding: 8px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            color: white;
            font-size: 14px;
        }

        .btn-search {
            background: #007bff;
        }

        .btn-clear {
            background: #dc3545;
        }

        .btn-switch {
            background: #6c757d;
        }

        table {
            width: 100%;
            background: #fff;
            border-collapse: collapse;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        th,
        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background: #28a745;
            color: white;
        }

        .action-btns a {
            margin-right: 5px;
            padding: 5px 8px;
            font-size: 12px;
            border-radius: 3px;
            color: white;
            text-decoration: none;
            display: inline-block;
            margin-bottom: 5px;
        }

        .btn-cert {
            background: #ffc107;
            color: #333 !important;
            font-weight: bold;
        }

        .btn-edit {
            background: #007bff;
        }

        .btn-archive {
            background: #fd7e14;
        }

        .btn-delete {
            background: #dc3545;
        }
    </style>
</head>

<body>

    <div class="header-panel">
        <h2>Completed Certificates (Form 5)</h2>

        <div class="header-actions">
            <!-- Search Form -->
            <form method="GET" action="certificates.php" class="search-form">
                <input type="text" name="search" placeholder="Search name or mobile..." value="<?php echo htmlspecialchars($search_term); ?>">
                <button type="submit" class="btn btn-search">Search</button>
                <?php if (!empty($search_term)): ?>
                    <a href="certificates.php" class="btn btn-clear">Clear</a>
                <?php endif; ?>
            </form>
            <!-- Inside your header-actions div in certificates.php -->
            <a href="archived_certificates.php" class="btn" style="background: #6c757d;">View Archives</a>
            <a href="index.php" class="btn btn-switch">Back to Master Forms</a>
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
                while ($row = $result->fetch_assoc()) {
                    echo "<tr>";
                    echo "<td>" . $row['id'] . "</td>";
                    echo "<td>" . htmlspecialchars($row['trainee_name']) . "</td>";
                    echo "<td>" . htmlspecialchars($row['mobile_no']) . "</td>";
                    echo "<td>" . $row['course_completion_date'] . "</td>";
                    echo "<td class='action-btns'>";

                    // Downloads the PDF
                    echo "<a href='generate_cert.php?id=" . $row['id'] . "' class='btn-cert' onclick=\"return confirm('Download Certificate PDF?');\">Download PDF</a>";

                    // Routes back to create_form5.php using the original form14_id so you can edit the data
                    echo "<a href='create_form5.php?id=" . $row['form14_id'] . "' class='btn-edit'>Edit Details</a>";

                    // Archive and Delete functions
                    echo "<a href='action_archive_cert.php?id=" . $row['id'] . "' class='btn-archive' onclick=\"return confirm('Archive this certificate?');\">Archive</a>";
                    echo "<a href='action_delete_cert.php?id=" . $row['id'] . "' class='btn-delete' onclick=\"return confirm('Completely DELETE this certificate record?');\">Delete</a>";

                    echo "</td>";
                    echo "</tr>";
                }
            } else {
                echo "<tr><td colspan='5' style='text-align:center;'>No finalized certificates found.</td></tr>";
            }
            ?>
        </tbody>
    </table>

</body>

</html>