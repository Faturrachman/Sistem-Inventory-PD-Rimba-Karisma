<?php
require_once '../config/database.php';
checkLogin();

// Get parameters
$type = isset($_GET['type']) ? $_GET['type'] : 'masuk';
$format = isset($_GET['format']) ? $_GET['format'] : 'pdf';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Validate inputs
if (!in_array($type, ['masuk', 'keluar'])) {
    die('Jenis laporan tidak valid');
}

if (!in_array($format, ['pdf', 'excel'])) {
    die('Format tidak valid');
}

// Redirect to appropriate export file
if ($format == 'pdf') {
    header("Location: pdf_export.php?type=$type&start_date=$start_date&end_date=$end_date");
} else {
    header("Location: excel_export.php?type=$type&start_date=$start_date&end_date=$end_date");
}
exit;
?>