<?php
require_once '../config/database.php';
checkLogin();

// Get parameters
$type = isset($_GET['type']) ? $_GET['type'] : 'masuk';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Validate type
if (!in_array($type, ['masuk', 'keluar'])) {
    die('Type tidak valid');
}

// Get data
if ($type == 'masuk') {
    $table = 'barang_masuk';
    $detail_table = 'barang_masuk_detail';
    $supplier_field = 'supplier';
    $title = 'BARANG MASUK';
} else {
    $table = 'barang_keluar';
    $detail_table = 'barang_keluar_detail';
    $supplier_field = 'customer';
    $title = 'BARANG KELUAR';
}

$query = "SELECT b.*, COUNT(d.id) as jumlah_produk, SUM(d.jumlah) as total_jumlah
          FROM $table b
          LEFT JOIN $detail_table d ON b.id = d.{$table}_id
          WHERE b.tanggal BETWEEN '$start_date' AND '$end_date'
          GROUP BY b.id
          ORDER BY b.tanggal DESC";

$result = $conn->query($query);

// Set headers for CSV/Excel
$filename = 'Laporan_' . $title . '_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for UTF-8
fwrite($output, "\xEF\xBB\xBF");

// Add header row
$headers = [
    'LAPORAN ' . $title,
    'PD RIMBA KARISMA',
    'Periode: ' . date('d/m/Y', strtotime($start_date)) . ' s/d ' . date('d/m/Y', strtotime($end_date)),
    'Dicetak: ' . date('d/m/Y H:i:s')
];

foreach ($headers as $header) {
    fputcsv($output, [$header]);
}

// Empty row
fputcsv($output, []);

// Table headers
$table_headers = ['No', 'Tanggal', 'No. Transaksi', ($type == 'masuk' ? 'Supplier' : 'Customer'), 'Jml Produk', 'Total Jumlah', 'Keterangan'];
fputcsv($output, $table_headers);

// Data rows
$no = 1;
$grand_total = 0;

while ($row = $result->fetch_assoc()) {
    $grand_total += $row['total_jumlah'];
    
    $data = [
        $no,
        date('d/m/Y', strtotime($row['tanggal'])),
        $row['no_transaksi'],
        $row[$supplier_field] ?: '-',
        $row['jumlah_produk'],
        number_format($row['total_jumlah']),
        $row['keterangan'] ?: '-'
    ];
    
    fputcsv($output, $data);
    $no++;
}

// Summary row
fputcsv($output, []);
fputcsv($output, ['', '', '', '', 'TOTAL:', number_format($grand_total), '']);

// Close output
fclose($output);
exit;
?>