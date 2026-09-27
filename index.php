<?php
require 'db.php';

// Check if a search term was submitted
$search_term = $_GET['search'] ?? '';

if (!empty($search_term)) {
    // If searching, filter by name or mobile number
    $search_like = "%" . $conn->real_escape_string($search_term) . "%";
    $sql = "SELECT id, trainee_name, mobile_no, enrolment_date 
            FROM trainees_main 
            WHERE status = 'active' AND (trainee_name LIKE '$search_like' OR mobile_no LIKE '$search_like') 
            ORDER BY id DESC";
} else {
    // Default: Fetch all active trainees
    $sql = "SELECT id, trainee_name, mobile_no, enrolment_date 
            FROM trainees_main 
            WHERE status = 'active' 
            ORDER BY id DESC";
}

$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Driving School Dashboard</title>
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

        .btn-add {
            background: #28a745;
        }

        .btn-search {
            background: #007bff;
        }

        .btn-clear {
            background: #dc3545;
        }

        .btn-view-archive {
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
            background: #0056b3;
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

        .btn-form14 {
            background: #17a2b8;
        }

        .btn-cert {
            background: #ffc107;
            color: #333 !important;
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
        <a href="index.php">
            <h2>Active Trainees Panel</h2>
        </a>

        <div class="header-actions">
            <!-- Search Form -->
            <form method="GET" action="index.php" class="search-form">
                <input type="text" name="search" placeholder="Search name or mobile..." value="<?php echo htmlspecialchars($search_term); ?>">
                <button type="submit" class="btn btn-search">Search</button>
                <?php if (!empty($search_term)): ?>
                    <a href="index.php" class="btn btn-clear">Clear</a>
                <?php endif; ?>
            </form>

            <a href="add_trainee.php" class="btn btn-add">+ Add New Trainee</a>
            <a href="archived.php" class="btn btn-view-archive">View Archives</a>
            <!-- Add this line inside <div class="header-actions"> -->
            <a href="report.php" class="btn" style="background: #343a40;">View Reports</a>
            <a href="certificates.php" class="btn" style="background: #28a745;">View Completed Certificates</a><br>
            <!-- NEW: Backup Database Button -->
            <a href="backup.php" style="background-color: #17a2b8; color: white; padding: 10px 15px; text-decoration: none; border-radius: 4px; font-weight: bold; margin-bottom: 15px; display: inline-block; margin-left: 10px;">
                💾 Backup Database
            </a>
            <a href="index_5a.php" class="btn btn-switch" style="background: #6c757d;">Switch to Form 5A</a>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Mobile</th>
                <th>Enrolment Date</th>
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
                    echo "<td>" . $row['enrolment_date'] . "</td>";
                    echo "<td class='action-btns'>";
                    // PDF Generators
                    echo "<a href='generate_form14.php?id=" . $row['id'] . "' class='btn-form14' target='_blank' onclick=\"return confirm('Do you want to generate Form 14 for this trainee?');\">Gen Form 14</a>";
                    echo "<a href='create_form5.php?id=" . $row['id'] . "' class='btn-cert' onclick=\"return confirm('Do you want to generate the Certificate for this trainee?');\">Gen Certificate</a>";
                    echo "<a href='add_form5a.php?source_id=" . $row['id'] . "' class='btn-form14' target='_blank'>Create Form 5A</a>";
                    // Data Management
                    echo "<a href='edit_trainee.php?id=" . $row['id'] . "' class='btn-edit'>Edit</a>";
                    echo "<a href='action_archive.php?id=" . $row['id'] . "' class='btn-archive' onclick=\"return confirm('Archive this completed record?');\">Archive</a>";
                    echo "<a href='action_delete.php?id=" . $row['id'] . "' class='btn-delete' onclick=\"return confirm('Are you sure you want to completely DELETE this record?');\">Delete</a>";
                    echo "</td>";
                    echo "</tr>";
                }
            } else {
                if (!empty($search_term)) {
                    echo "<tr><td colspan='5' style='text-align:center;'>No trainees found matching '" . htmlspecialchars($search_term) . "'.</td></tr>";
                } else {
                    echo "<tr><td colspan='5' style='text-align:center;'>No active trainees found.</td></tr>";
                }
            }
            ?>
        </tbody>
    </table>

</body>

</html>