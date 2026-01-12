<?php
require_once '../config/database.php';
checkLogin();

// Get parameters
$format = isset($_GET['format']) ? $_GET['format'] : 'pdf';
$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Get main transactions data
$query = "SELECT bk.*, 
                 COUNT(bkd.id) as jumlah_produk, 
                 SUM(bkd.jumlah) as total_jumlah
          FROM barang_keluar bk
          LEFT JOIN barang_keluar_detail bkd ON bk.id = bkd.barang_keluar_id
          WHERE bk.tanggal BETWEEN '$start_date' AND '$end_date'
          GROUP BY bk.id
          ORDER BY bk.tanggal DESC";

$result = $conn->query($query);

// Calculate totals
$total_transaksi = $result->num_rows;
$total_barang = 0;
$temp_result = $conn->query($query);
while($row = $temp_result->fetch_assoc()) {
    $total_barang += $row['total_jumlah'];
}

// Reset pointer
$result->data_seek(0);

// Handle different export formats
switch($format) {
    case 'pdf':
        exportPDF($result, $start_date, $end_date, $total_transaksi, $total_barang, $conn);
        break;
        
    case 'excel':
        exportExcel($result, $start_date, $end_date, $total_transaksi, $total_barang, $conn);
        break;
        
    case 'csv':
        exportCSV($result, $start_date, $end_date, $total_transaksi, $total_barang, $conn);
        break;
        
    default:
        echo "Format tidak didukung";
        break;
}

function exportPDF($result, $start_date, $end_date, $total_transaksi, $total_barang, $conn) {
    // Generate HTML for PDF
    $html = '<!DOCTYPE html>
    <html>
    <head>
        <meta charset="UTF-8">
        <title>Laporan Barang Keluar</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; font-size: 12px; }
            .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 10px; }
            .footer { margin-top: 30px; text-align: center; font-size: 10px; color: #666; border-top: 1px solid #ddd; padding-top: 10px; }
            h1 { color: #333; margin-bottom: 5px; font-size: 18px; }
            h2 { color: #666; font-size: 14px; margin-top: 0; margin-bottom: 10px; }
            table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 11px; }
            th { background-color: #f2f2f2; padding: 8px; text-align: left; border: 1px solid #ddd; font-weight: bold; }
            td { padding: 6px; border: 1px solid #ddd; }
            .text-center { text-align: center; }
            .text-right { text-align: right; }
            .total-row { background-color: #e6f3ff; font-weight: bold; }
            .company-info { margin-bottom: 15px; }
            .company-name { font-size: 16px; font-weight: bold; }
            .report-title { font-size: 14px; font-weight: bold; margin: 10px 0; }
            .periode { font-size: 12px; margin-bottom: 10px; }
            .transaction-detail { margin-top: 20px; }
            .detail-header { background-color: #e9ecef; padding: 8px; font-weight: bold; margin-top: 15px; }
            .product-table { margin-top: 10px; }
            .product-table th { background-color: #f8f9fa; }
        </style>
    </head>
    <body>
        <div class="header">
            <div class="company-info">
                <div class="company-name">PD RIMBA KARISMA</div>
                <div>Jl. Winduhaji-Karangtawang, Kuningan</div>
                <div>Telepon: 087735599551</div>
            </div>
            <div class="report-title">LAPORAN BARANG KELUAR</div>
            <div class="periode">Periode: ' . date('d/m/Y', strtotime($start_date)) . ' s/d ' . date('d/m/Y', strtotime($end_date)) . '</div>
            <div>Dicetak: ' . date('d/m/Y H:i:s') . '</div>
        </div>';
    
    if ($result->num_rows > 0) {
        // Summary Table
        $html .= '<h3>Ringkasan Transaksi</h3>';
        $html .= '<table>
            <thead>
                <tr>
                    <th width="5%">No</th>
                    <th width="10%">Tanggal</th>
                    <th width="15%">No. Transaksi</th>
                    <th width="15%">Customer</th>
                    <th width="10%">Jml Produk</th>
                    <th width="10%">Total Jml</th>
                    <th width="20%">Keterangan</th>
                </tr>
            </thead>
            <tbody>';
        
        $no = 1;
        while ($row = $result->fetch_assoc()) {
            $html .= '<tr>
                <td class="text-center">' . $no . '</td>
                <td>' . date('d/m/Y', strtotime($row['tanggal'])) . '</td>
                <td>' . $row['no_transaksi'] . '</td>
                <td>' . ($row['customer'] ?: '-') . '</td>
                <td class="text-center">' . $row['jumlah_produk'] . '</td>
                <td class="text-right">' . number_format($row['total_jumlah']) . '</td>
                <td>' . ($row['keterangan'] ?: '-') . '</td>
            </tr>';
            $no++;
        }
        
        $html .= '</tbody>
            <tfoot>
                <tr class="total-row">
                    <td colspan="4" class="text-right"><strong>Total Keseluruhan:</strong></td>
                    <td class="text-center"><strong>' . $total_transaksi . ' transaksi</strong></td>
                    <td class="text-right"><strong>' . number_format($total_barang) . '</strong></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>';
        
        // Reset pointer again for detail section
        $result->data_seek(0);
        $no_detail = 1;
        
        $html .= '<div class="transaction-detail">';
        $html .= '<h3>Detail Produk per Transaksi</h3>';
        
        while ($transaction = $result->fetch_assoc()) {
            $html .= '<div class="detail-header">';
            $html .= 'Transaksi ' . $no_detail . ': ' . $transaction['no_transaksi'] . ' - ' . date('d/m/Y', strtotime($transaction['tanggal']));
            if ($transaction['customer']) {
                $html .= ' | Customer: ' . $transaction['customer'];
            }
            if ($transaction['keterangan']) {
                $html .= ' | Keterangan: ' . $transaction['keterangan'];
            }
            $html .= '</div>';
            
            // Get product details for this transaction
            $product_query = $conn->query("
                SELECT bkd.*, 
                       v.nama_varian, 
                       v.deskripsi, 
                       v.satuan,
                       j.nama as jenis_kayu,
                       j.kategori
                FROM barang_keluar_detail bkd
                JOIN varian_kayu v ON bkd.varian_kayu_id = v.id
                JOIN jenis_kayu j ON v.jenis_kayu_id = j.id
                WHERE bkd.barang_keluar_id = " . $transaction['id'] . "
                ORDER BY j.nama, v.nama_varian
            ");
            
            if ($product_query->num_rows > 0) {
                $html .= '<table class="product-table">
                    <thead>
                        <tr>
                            <th width="5%">No</th>
                            <th width="25%">Jenis Kayu</th>
                            <th width="20%">Varian</th>
                            <th width="25%">Deskripsi Ukuran</th>
                            <th width="10%">Jumlah</th>
                            <th width="10%">Satuan</th>
                            <th width="5%">Catatan</th>
                        </tr>
                    </thead>
                    <tbody>';
                
                $product_no = 1;
                while ($product = $product_query->fetch_assoc()) {
                    $html .= '<tr>
                        <td class="text-center">' . $product_no . '</td>
                        <td>' . $product['jenis_kayu'] . ' (' . $product['kategori'] . ')</td>
                        <td>' . $product['nama_varian'] . '</td>
                        <td>' . $product['deskripsi'] . '</td>
                        <td class="text-right">' . number_format($product['jumlah']) . '</td>
                        <td class="text-center">' . $product['satuan'] . '</td>
                        <td>' . ($product['catatan'] ?: '-') . '</td>
                    </tr>';
                    $product_no++;
                }
                
                $html .= '</tbody>
                </table>';
            }
            
            $no_detail++;
        }
        
        $html .= '</div>'; // Close transaction-detail
        
    } else {
        $html .= '<p style="text-align: center; color: #999; font-style: italic; padding: 20px;">Tidak ada data untuk periode yang dipilih</p>';
    }
    
    $html .= '<div class="footer">
        <p>Total Transaksi: ' . $total_transaksi . ' | Total Barang: ' . number_format($total_barang) . ' batang/papan</p>
        <p>Laporan ini dicetak oleh sistem Inventory Depot Kayu - PD RIMBA KARISMA</p>
    </div>
    </body>
    </html>';
    
    // Set headers for PDF (browser will show print dialog)
    header('Content-Type: text/html; charset=utf-8');
    echo $html;
    echo '<script>
        window.onload = function() { 
            window.print(); 
            setTimeout(function() { 
                // Optional: uncomment to auto-close window after printing
                // window.close(); 
            }, 1000); 
        }
    </script>';
    exit;
}

function exportExcel($result, $start_date, $end_date, $total_transaksi, $total_barang, $conn) {
    // Set headers for Excel
    $filename = 'Laporan_Barang_Keluar_' . date('Ymd_His') . '.xls';
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // Start output
    echo '<html>';
    echo '<head>';
    echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8">';
    echo '<style>
        table { border-collapse: collapse; width: 100%; font-family: Arial, sans-serif; font-size: 11px; }
        th { background-color: #f2f2f2; font-weight: bold; border: 1px solid #000; padding: 6px; text-align: center; }
        td { border: 1px solid #000; padding: 5px; }
        .header { text-align: center; margin-bottom: 20px; }
        .total { background-color: #e6f3ff; font-weight: bold; }
        .company { font-size: 16px; font-weight: bold; }
        .title { font-size: 14px; margin: 10px 0; }
        .periode { font-size: 12px; margin-bottom: 15px; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .transaction-header { background-color: #e9ecef; font-weight: bold; padding: 8px; margin-top: 15px; }
        .product-header { background-color: #f8f9fa; }
    </style>';
    echo '</head>';
    echo '<body>';
    
    // Header
    echo '<div class="header">';
    echo '<div class="company">PD RIMBA KARISMA</div>';
    echo '<div>Jl. Winduhaji-Karangtawang, Kuningan</div>';
    echo '<div>Telepon: 087735599551</div>';
    echo '<div class="title">LAPORAN BARANG KELUAR - DETAIL PRODUK</div>';
    echo '<div class="periode">Periode: ' . date('d/m/Y', strtotime($start_date)) . ' s/d ' . date('d/m/Y', strtotime($end_date)) . '</div>';
    echo '<div>Dicetak: ' . date('d/m/Y H:i:s') . '</div>';
    echo '</div>';
    
    if ($result->num_rows > 0) {
        // Summary Section
        echo '<h3>Ringkasan Transaksi</h3>';
        echo '<table>';
        echo '<tr>
            <th>No</th>
            <th>Tanggal</th>
            <th>No. Transaksi</th>
            <th>Customer</th>
            <th>Jml Produk</th>
            <th>Total Jml</th>
            <th>Keterangan</th>
        </tr>';
        
        $no = 1;
        while ($row = $result->fetch_assoc()) {
            echo '<tr>';
            echo '<td class="text-center">' . $no . '</td>';
            echo '<td>' . date('d/m/Y', strtotime($row['tanggal'])) . '</td>';
            echo '<td>' . $row['no_transaksi'] . '</td>';
            echo '<td>' . ($row['customer'] ?: '-') . '</td>';
            echo '<td class="text-center">' . $row['jumlah_produk'] . '</td>';
            echo '<td class="text-right">' . number_format($row['total_jumlah']) . '</td>';
            echo '<td>' . ($row['keterangan'] ?: '-') . '</td>';
            echo '</tr>';
            $no++;
        }
        
        // Total row
        echo '<tr class="total">';
        echo '<td colspan="4" class="text-right"><strong>Total Keseluruhan:</strong></td>';
        echo '<td class="text-center"><strong>' . $total_transaksi . ' transaksi</strong></td>';
        echo '<td class="text-right"><strong>' . number_format($total_barang) . '</strong></td>';
        echo '<td></td>';
        echo '</tr>';
        
        echo '</table>';
        
        // Reset pointer for detail section
        $result->data_seek(0);
        $no_detail = 1;
        
        // Detail Products Section
        echo '<h3 style="margin-top: 30px;">Detail Produk per Transaksi</h3>';
        
        while ($transaction = $result->fetch_assoc()) {
            echo '<div class="transaction-header">';
            echo 'Transaksi ' . $no_detail . ': ' . $transaction['no_transaksi'] . ' - ' . date('d/m/Y', strtotime($transaction['tanggal']));
            if ($transaction['customer']) {
                echo ' | Customer: ' . $transaction['customer'];
            }
            echo '</div>';
            
            // Get product details for this transaction
            $product_query = $conn->query("
                SELECT bkd.*, 
                       v.nama_varian, 
                       v.deskripsi, 
                       v.satuan,
                       j.nama as jenis_kayu,
                       j.kategori
                FROM barang_keluar_detail bkd
                JOIN varian_kayu v ON bkd.varian_kayu_id = v.id
                JOIN jenis_kayu j ON v.jenis_kayu_id = j.id
                WHERE bkd.barang_keluar_id = " . $transaction['id'] . "
                ORDER BY j.nama, v.nama_varian
            ");
            
            if ($product_query->num_rows > 0) {
                echo '<table>';
                echo '<tr class="product-header">
                    <th>No</th>
                    <th>Jenis Kayu</th>
                    <th>Varian</th>
                    <th>Deskripsi Ukuran</th>
                    <th>Jumlah</th>
                    <th>Satuan</th>
                    <th>Catatan</th>
                </tr>';
                
                $product_no = 1;
                while ($product = $product_query->fetch_assoc()) {
                    echo '<tr>';
                    echo '<td class="text-center">' . $product_no . '</td>';
                    echo '<td>' . $product['jenis_kayu'] . ' (' . $product['kategori'] . ')</td>';
                    echo '<td>' . $product['nama_varian'] . '</td>';
                    echo '<td>' . $product['deskripsi'] . '</td>';
                    echo '<td class="text-right">' . number_format($product['jumlah']) . '</td>';
                    echo '<td class="text-center">' . $product['satuan'] . '</td>';
                    echo '<td>' . ($product['catatan'] ?: '-') . '</td>';
                    echo '</tr>';
                    $product_no++;
                }
                
                echo '</table>';
            }
            
            echo '<br>';
            $no_detail++;
        }
        
        // Summary
        echo '<div style="margin-top: 30px;">';
        echo '<h3>Ringkasan Akhir</h3>';
        echo '<p><strong>Total Transaksi:</strong> ' . $total_transaksi . '</p>';
        echo '<p><strong>Total Barang Keluar:</strong> ' . number_format($total_barang) . ' batang/papan</p>';
        echo '</div>';
        
    } else {
        echo '<p align="center" style="padding: 20px;">Tidak ada data untuk periode yang dipilih</p>';
    }
    
    echo '</body></html>';
    exit;
}

function exportCSV($result, $start_date, $end_date, $total_transaksi, $total_barang, $conn) {
    // Set headers for CSV
    $filename = 'Laporan_Barang_Keluar_' . date('Ymd_His') . '.csv';
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8
    fwrite($output, "\xEF\xBB\xBF");
    
    // Header information
    fputcsv($output, ['PD RIMBA KARISMA']);
    fputcsv($output, ['Jl. Winduhaji-Karangtawang, Kuningan']);
    fputcsv($output, ['Telepon: 087735599551']);
    fputcsv($output, ['LAPORAN BARANG KELUAR - DETAIL PRODUK']);
    fputcsv($output, ['Periode: ' . date('d/m/Y', strtotime($start_date)) . ' s/d ' . date('d/m/Y', strtotime($end_date))]);
    fputcsv($output, ['Dicetak: ' . date('d/m/Y H:i:s')]);
    fputcsv($output, []); // Empty row
    
    // Summary Section Header
    fputcsv($output, ['RINGKASAN TRANSAKSI']);
    fputcsv($output, ['No', 'Tanggal', 'No. Transaksi', 'Customer', 'Jml Produk', 'Total Jumlah', 'Keterangan']);
    
    // Summary Data
    $no = 1;
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, [
            $no,
            date('d/m/Y', strtotime($row['tanggal'])),
            $row['no_transaksi'],
            $row['customer'] ?: '-',
            $row['jumlah_produk'],
            number_format($row['total_jumlah']),
            $row['keterangan'] ?: '-'
        ]);
        $no++;
    }
    
    // Summary Total
    fputcsv($output, []);
    fputcsv($output, ['', '', '', 'Total Transaksi:', $total_transaksi, 'Total Barang:', number_format($total_barang)]);
    
    // Empty row before detail section
    fputcsv($output, []);
    fputcsv($output, []);
    
    // Reset pointer for detail section
    $result->data_seek(0);
    $no_detail = 1;
    
    // Detail Products Section
    fputcsv($output, ['DETAIL PRODUK PER TRANSAKSI']);
    
    while ($transaction = $result->fetch_assoc()) {
        fputcsv($output, []);
        fputcsv($output, ['Transaksi ' . $no_detail . ': ' . $transaction['no_transaksi'] . ' - ' . date('d/m/Y', strtotime($transaction['tanggal'])) . 
                          ($transaction['customer'] ? ' | Customer: ' . $transaction['customer'] : '')]);
        
        fputcsv($output, ['No', 'Jenis Kayu', 'Kategori', 'Varian', 'Deskripsi Ukuran', 'Jumlah', 'Satuan', 'Catatan']);
        
        // Get product details for this transaction
        $product_query = $conn->query("
            SELECT bkd.*, 
                   v.nama_varian, 
                   v.deskripsi, 
                   v.satuan,
                   j.nama as jenis_kayu,
                   j.kategori
            FROM barang_keluar_detail bkd
            JOIN varian_kayu v ON bkd.varian_kayu_id = v.id
            JOIN jenis_kayu j ON v.jenis_kayu_id = j.id
            WHERE bkd.barang_keluar_id = " . $transaction['id'] . "
            ORDER BY j.nama, v.nama_varian
        ");
        
        $product_no = 1;
        while ($product = $product_query->fetch_assoc()) {
            fputcsv($output, [
                $product_no,
                $product['jenis_kayu'],
                $product['kategori'],
                $product['nama_varian'],
                $product['deskripsi'],
                number_format($product['jumlah']),
                $product['satuan'],
                $product['catatan'] ?: '-'
            ]);
            $product_no++;
        }
        
        $no_detail++;
    }
    
    // Final summary
    fputcsv($output, []);
    fputcsv($output, ['RINGKASAN AKHIR']);
    fputcsv($output, ['Total Transaksi:', $total_transaksi]);
    fputcsv($output, ['Total Barang Keluar:', number_format($total_barang), 'batang/papan']);
    
    fclose($output);
    exit;
}
?>