<?php
require 'db.php';

// Capture Filter Inputs
$search_term = $_GET['search'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$form_type = $_GET['form_type'] ?? 'all'; 

// 1. Build Date Clauses
$date_clause_main = "1=1";
$date_clause_5a = "1=1";
if (!empty($start_date) && !empty($end_date)) {
    $date_clause_main = "enrolment_date BETWEEN '$start_date' AND '$end_date'";
    $date_clause_5a = "enrolment_date BETWEEN '$start_date' AND '$end_date'";
} elseif (!empty($start_date)) {
    $date_clause_main = "enrolment_date >= '$start_date'";
    $date_clause_5a = "enrolment_date >= '$start_date'";
} elseif (!empty($end_date)) {
    $date_clause_main = "enrolment_date <= '$end_date'";
    $date_clause_5a = "enrolment_date <= '$end_date'";
}

// 2. Build Search Clauses securely
$search_main = "1=1";
$search_5 = "1=1";
$search_5a = "1=1";

if (!empty($search_term)) {
    $safe_search = "%" . $conn->real_escape_string($search_term) . "%";
    $search_main = "(trainee_name LIKE '$safe_search' OR mobile_no LIKE '$safe_search' OR enroll_number LIKE '$safe_search')";
    $search_5 = "(trainee_name LIKE '$safe_search' OR enroll_number LIKE '$safe_search' OR certificate_number LIKE '$safe_search')";
    $search_5a = "(trainee_name LIKE '$safe_search' OR register_serial_no LIKE '$safe_search')";
}

// 3. Fetch Data Separately for Form 14, Form 5, and Form 5A
$form14_rows = [];
$form5_rows = [];
$form5a_rows = [];

// Fetch Form 14 (Master Admissions)
if ($form_type === 'all' || $form_type === 'form14') {
    $q1 = "SELECT id, enroll_number, trainee_name, mobile_no, enrolment_date, status FROM trainees_main WHERE $date_clause_main AND $search_main ORDER BY enrolment_date DESC";
    $res1 = $conn->query($q1);
    if ($res1) { while($r = $res1->fetch_assoc()) { $form14_rows[] = $r; } }
}

// Fetch Form 5 (Certificates)
if ($form_type === 'all' || $form_type === 'form5') {
    $q2 = "SELECT id, form14_id, enroll_number, certificate_number, trainee_name, mobile_no, course_completion_date FROM trainees_form5 WHERE $search_5 ORDER BY id DESC";
    $res2 = $conn->query($q2);
    if ($res2) { while($r = $res2->fetch_assoc()) { $form5_rows[] = $r; } }
}

// Fetch Form 5A (Fuel Efficient)
if ($form_type === 'all' || $form_type === 'form5a') {
    $q3 = "SELECT id, register_serial_no, trainee_name, enrolment_date FROM trainees_fuel_efficient WHERE $date_clause_5a AND $search_5a ORDER BY enrolment_date DESC";
    $res3 = $conn->query($q3);
    if ($res3) { while($r = $res3->fetch_assoc()) { $form5a_rows[] = $r; } }
}

$total_records = count($form14_rows) + count($form5_rows) + count($form5a_rows);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Separated Driving School Reports</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f9; padding: 20px; }
        .header-panel { background: #fff; padding: 15px 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); border-radius: 5px; margin-bottom: 20px; }
        .stats-container { display: flex; gap: 20px; margin-bottom: 20px; }
        .stat-box { flex: 1; background: #fff; padding: 20px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); text-align: center; }
        .stat-box h3 { margin: 0 0 10px 0; color: #555; }
        .stat-box .number { font-size: 24px; font-weight: bold; color: #0056b3; }
        .filter-form { display: flex; flex-wrap: wrap; gap: 15px; align-items: center; margin-bottom: 15px; }
        .filter-form input[type="text"], .filter-form input[type="date"], .filter-form select { padding: 8px; border: 1px solid #ccc; border-radius: 4px; }
        .filter-form input[type="text"] { width: 220px; }
        .btn { padding: 8px 12px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; color: white; font-size: 14px; display: inline-block; }
        .btn-search { background: #007bff; }
        .btn-clear { background: #dc3545; }
        .btn-back { background: #6c757d; margin-bottom: 15px; }
        table { width: 100%; background: #fff; border-collapse: collapse; box-shadow: 0 2px 5px rgba(0,0,0,0.1); margin-bottom: 30px; }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background: #343a40; color: white; }
        h3.section-title { margin-top: 30px; color: #333; border-bottom: 2px solid #007bff; padding-bottom: 5px; }
        .status-active { color: #28a745; font-weight: bold; }
        .status-archived { color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>

<a href="index.php" class="btn btn-back">&larr; Back to Main Dashboard</a>

<div class="header-panel">
    <h2>Comprehensive Separated Reports</h2>
    
    <form method="GET" action="report.php" class="filter-form">
        <input type="text" name="search" placeholder="Search Name, Mobile..." value="<?php echo htmlspecialchars($search_term); ?>">
        
        <select name="form_type">
            <option value="all" <?php if($form_type == 'all') echo 'selected'; ?>>All Forms</option>
            <option value="form14" <?php if($form_type == 'form14') echo 'selected'; ?>>Form 14 Only</option>
            <option value="form5" <?php if($form_type == 'form5') echo 'selected'; ?>>Form 5 Only</option>
            <option value="form5a" <?php if($form_type == 'form5a') echo 'selected'; ?>>Form 5A Only</option>
        </select>

        <label>From:</label>
        <input type="date" name="start_date" value="<?php echo htmlspecialchars($start_date); ?>">
        
        <label>To:</label>
        <input type="date" name="end_date" value="<?php echo htmlspecialchars($end_date); ?>">
        
        <button type="submit" class="btn btn-search">Apply Filters</button>
        
        <?php if(!empty($search_term) || !empty($start_date) || !empty($end_date) || $form_type != 'all'): ?>
            <a href="report.php" class="btn btn-clear">Clear</a>
        <?php endif; ?>
    </form>
</div>

<div class="stats-container">
    <div class="stat-box">
        <h3>Total Records Found</h3>
        <div class="number"><?php echo $total_records; ?></div>
    </div>
</div>

<!-- ================= FORM 14 SECTION ================= -->
<?php if (($form_type === 'all' || $form_type === 'form14') && count($form14_rows) > 0): ?>
    <h3 class="section-title">Form 14 (Admission Records)</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Enroll Number</th>
                <th>Trainee Name</th>
                <th>Mobile No</th>
                <th>Enrolment Date</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($form14_rows as $row): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($row['enroll_number'] ?? 'N/A'); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['trainee_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['mobile_no']); ?></td>
                    <td><?php echo $row['enrolment_date']; ?></td>
                    <td class="<?php echo ($row['status'] == 'active') ? 'status-active' : 'status-archived'; ?>">
                        <?php echo ucfirst($row['status']); ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<!-- ================= FORM 5 SECTION ================= -->
<?php if (($form_type === 'all' || $form_type === 'form5') && count($form5_rows) > 0): ?>
    <h3 class="section-title">Form 5 (Certificates Issued)</h3>
    <table>
        <thead>
            <tr>
                <th>Certificate ID</th>
                <th>Enroll Number</th>
                <th>Certificate Number</th>
                <th>Trainee Name</th>
                <th>Mobile No</th>
                <th>Completion Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($form5_rows as $row): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($row['enroll_number'] ?? 'N/A'); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['certificate_number'] ?? 'N/A'); ?></td>
                    <td><?php echo htmlspecialchars($row['trainee_name']); ?></td>
                    <td><?php echo htmlspecialchars($row['mobile_no'] ?? ''); ?></td>
                    <td><?php echo $row['course_completion_date']; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<!-- ================= FORM 5A SECTION ================= -->
<?php if (($form_type === 'all' || $form_type === 'form5a') && count($form5a_rows) > 0): ?>
    <h3 class="section-title">Form 5A (Fuel Efficient Records)</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Serial No</th>
                <th>Trainee Name</th>
                <th>Enrolment Date</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($form5a_rows as $row): ?>
                <tr>
                    <td><?php echo $row['id']; ?></td>
                    <td><strong><?php echo htmlspecialchars($row['register_serial_no']); ?></strong></td>
                    <td><?php echo htmlspecialchars($row['trainee_name']); ?></td>
                    <td><?php echo $row['enrolment_date']; ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<?php if ($total_records == 0): ?>
    <p style="text-align:center; background:#fff; padding:20px; border-radius:5px;">No records match your selected filters.</p>
<?php endif; ?>

</body>
</html>