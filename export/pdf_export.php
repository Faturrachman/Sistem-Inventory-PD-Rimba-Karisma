<?php
require_once '../config/database.php';
checkLogin();

// Set default timezone
date_default_timezone_set('Asia/Jakarta');

// Get parameters
$type = isset($_GET['type']) ? $_GET['type'] : 'masuk';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Validate type
if (!in_array($type, ['masuk', 'keluar'])) {
    die('Type tidak valid');
}

// Create simple PDF using FPDF alternative (HTML to PDF)
function generateSimplePDF($type, $start_date, $end_date, $conn) {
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
    
    // Generate HTML for PDF
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Laporan ' . $title . '</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            h1 { text-align: center; color: #333; }
            h2 { text-align: center; color: #666; font-size: 16px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background-color: #f2f2f2; padding: 10px; text-align: left; border: 1px solid #ddd; }
            td { padding: 8px; border: 1px solid #ddd; }
            .header { text-align: center; margin-bottom: 30px; }
            .footer { margin-top: 30px; text-align: center; font-size: 12px; color: #666; }
            .total { font-weight: bold; background-color: #e6f3ff; }
            .text-right { text-align: right; }
            .text-center { text-align: center; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>PD RIMBA KARISMA</h1>
            <h2>LAPORAN ' . $title . '</h2>
            <p>Periode: ' . date('d/m/Y', strtotime($start_date)) . ' s/d ' . date('d/m/Y', strtotime($end_date)) . '</p>
            <p>Dicetak: ' . date('d/m/Y H:i:s') . '</p>
        </div>';
    
    if ($result->num_rows > 0) {
        $html .= '<table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>No. Transaksi</th>
                    <th>' . ($type == 'masuk' ? 'Supplier' : 'Customer') . '</th>
                    <th>Jml Produk</th>
                    <th>Total Jumlah</th>
                    <th>Keterangan</th>
                </tr>
            </thead>
            <tbody>';
        
        $no = 1;
        $grand_total = 0;
        
        while ($row = $result->fetch_assoc()) {
            $grand_total += $row['total_jumlah'];
            
            $html .= '<tr>
                <td>' . $no . '</td>
                <td>' . date('d/m/Y', strtotime($row['tanggal'])) . '</td>
                <td>' . $row['no_transaksi'] . '</td>
                <td>' . ($row[$supplier_field] ?: '-') . '</td>
                <td class="text-center">' . $row['jumlah_produk'] . '</td>
                <td class="text-right">' . number_format($row['total_jumlah']) . '</td>
                <td>' . ($row['keterangan'] ?: '-') . '</td>
            </tr>';
            
            $no++;
        }
        
        $html .= '</tbody>
            <tfoot>
                <tr class="total">
                    <td colspan="5" class="text-right"><strong>Total Keseluruhan:</strong></td>
                    <td class="text-right"><strong>' . number_format($grand_total) . '</strong></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
        <div class="footer">
            <p>Total Transaksi: ' . ($no - 1) . '</p>
            <p>Total Barang: ' . number_format($grand_total) . ' batang/papan</p>
        </div>';
    } else {
        $html .= '<p style="text-align: center; color: #999;">Tidak ada data untuk periode yang dipilih</p>';
    }
    
    $html .= '</body></html>';
    
    return $html;
}

// Output PDF using browser print
$html = generateSimplePDF($type, $start_date, $end_date, $conn);

// For now, output as HTML with print dialog
echo $html;
echo '<script>
    window.onload = function() {
        window.print();
        setTimeout(function() {
            window.close();
        }, 1000);
    }
</script>';
?>