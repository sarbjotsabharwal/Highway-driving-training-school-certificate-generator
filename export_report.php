<?php
require 'db.php';

$search_term = $_GET['search'] ?? '';
$start_date = $_GET['start_date'] ?? '';
$end_date = $_GET['end_date'] ?? '';
$form_type = $_GET['form_type'] ?? 'all';

// Build Date Clause
$date_clause = "1=1";
if (!empty($start_date) && !empty($end_date)) {
    $date_clause = "enrolment_date BETWEEN '$start_date' AND '$end_date'";
} elseif (!empty($start_date)) {
    $date_clause = "enrolment_date >= '$start_date'";
} elseif (!empty($end_date)) {
    $date_clause = "enrolment_date <= '$end_date'";
}

// Build Search Clause
$search_main = "1=1";
$search_5a = "1=1";
if (!empty($search_term)) {
    $safe_search = "%" . $conn->real_escape_string($search_term) . "%";
    $search_main = "(trainee_name LIKE '$safe_search' OR mobile_no LIKE '$safe_search')";
    $search_5a = "(trainee_name LIKE '$safe_search' OR aadhaar_no LIKE '$safe_search')";
}

// Build Query
$queries = [];

if ($form_type === 'all' || $form_type === 'master') {
    $queries[] = "SELECT id, 'Form 14 & 5' AS Form_Type, trainee_name AS Name, mobile_no AS Contact_Identifier, enrolment_date AS Enrolment_Date, status AS Status 
                  FROM trainees_main 
                  WHERE $date_clause AND $search_main";
}

if ($form_type === 'all' || $form_type === '5a') {
    $queries[] = "SELECT id, 'Form 5A' AS Form_Type, trainee_name AS Name, aadhaar_no AS Contact_Identifier, enrolment_date AS Enrolment_Date, status AS Status 
                  FROM trainees_fuel_efficient 
                  WHERE $date_clause AND $search_5a";
}

$final_query = implode(" UNION ", $queries) . " ORDER BY Enrolment_Date DESC";
$result = $conn->query($final_query);

// Set Headers for Download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=Driving_School_Unified_Report_' . date('Y-m-d') . '.csv');

$output = fopen('php://output', 'w');
fputcsv($output, array('ID', 'Form Type', 'Name', 'Mobile / Aadhaar', 'Enrolment Date', 'Status'));

if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
}

fclose($output);
exit();
?>