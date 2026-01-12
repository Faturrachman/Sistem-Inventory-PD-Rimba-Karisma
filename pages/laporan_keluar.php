<?php
require_once '../config/database.php';
checkLogin();

$start_date = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

// Build query
$query = "SELECT bk.*, COUNT(bkd.id) as jumlah_produk, SUM(bkd.jumlah) as total_jumlah
          FROM barang_keluar bk
          LEFT JOIN barang_keluar_detail bkd ON bk.id = bkd.barang_keluar_id
          WHERE bk.tanggal BETWEEN '$start_date' AND '$end_date'
          GROUP BY bk.id
          ORDER BY bk.tanggal DESC, bk.created_at DESC";

$laporan = $conn->query($query);

// Calculate totals
$total_transaksi = $laporan->num_rows;
$total_barang = 0;
$temp_result = $conn->query($query);
while($row = $temp_result->fetch_assoc()) {
    $total_barang += $row['total_jumlah'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Barang Keluar - PD RIMBA KARISMA</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            .print-only { display: block !important; }
            .card { border: none !important; box-shadow: none !important; }
            table { width: 100% !important; border-collapse: collapse !important; }
            th, td { border: 1px solid #000 !important; padding: 8px !important; }
            .badge { background-color: #f0f0f0 !important; color: #000 !important; border: 1px solid #ccc !important; }
        }
        .print-only { display: none; }
        
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        
        .detail-row {
            display: none;
        }
        
        .detail-row.show {
            display: table-row;
        }
        
        .detail-content {
            padding: 20px;
            background-color: #f8f9fa;
        }
        
        .detail-table {
            margin-bottom: 0;
            font-size: 0.9rem;
        }
        
        .detail-table thead {
            background-color: #e9ecef;
        }
    </style>
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid mt-5">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Laporan Barang Keluar</h1>
                    <div class="btn-toolbar mb-2 mb-md-0 no-print">
                        <div class="btn-group me-2">
                            <button type="button" class="btn btn-sm btn-success dropdown-toggle" data-bs-toggle="dropdown">
                                <i class="bi bi-download"></i> Export
                            </button>
                            <ul class="dropdown-menu">
                                <li>
                                    <a class="dropdown-item" href="laporan_keluar_export.php?format=pdf&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>">
                                        <i class="bi bi-file-pdf text-danger"></i> Export PDF
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="laporan_keluar_export.php?format=excel&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>">
                                        <i class="bi bi-file-excel text-success"></i> Export Excel
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="laporan_keluar_export.php?format=csv&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>">
                                        <i class="bi bi-file-earmark-text text-primary"></i> Export CSV
                                    </a>
                                </li>
                            </ul>
                        </div>
                        <button onclick="window.print()" class="btn btn-sm btn-outline-secondary no-print">
                            <i class="bi bi-printer"></i> Print
                        </button>
                    </div>
                </div>
                
                <!-- Print Header (Only visible when printing) -->
                <div class="print-only text-center mb-4">
                    <h2>PD RIMBA KARISMA</h2>
                    <h4>LAPORAN BARANG KELUAR</h4>
                    <p>Periode: <?php echo date('d/m/Y', strtotime($start_date)); ?> s/d <?php echo date('d/m/Y', strtotime($end_date)); ?></p>
                    <p>Dicetak: <?php echo date('d/m/Y H:i:s'); ?></p>
                    <hr>
                </div>
                
                <!-- Summary Cards -->
                <div class="row mb-4 no-print">
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title text-muted">Total Transaksi</h6>
                                        <h3 class="mb-0"><?php echo number_format($total_transaksi); ?></h3>
                                    </div>
                                    <div class="bg-primary text-white rounded-circle p-3">
                                        <i class="bi bi-receipt" style="font-size: 1.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title text-muted">Total Barang</h6>
                                        <h3 class="mb-0"><?php echo number_format($total_barang); ?></h3>
                                        <small>batang/papan</small>
                                    </div>
                                    <div class="bg-danger text-white rounded-circle p-3">
                                        <i class="bi bi-box-arrow-up" style="font-size: 1.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <h6 class="card-title text-muted">Periode</h6>
                                        <h6 class="mb-0"><?php echo date('d M Y', strtotime($start_date)); ?> - <?php echo date('d M Y', strtotime($end_date)); ?></h6>
                                    </div>
                                    <div class="bg-info text-white rounded-circle p-3">
                                        <i class="bi bi-calendar" style="font-size: 1.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Filter Form -->
                <div class="card mb-4 no-print">
                    <div class="card-header">
                        <h5 class="mb-0"><i class="bi bi-filter"></i> Filter Laporan</h5>
                    </div>
                    <div class="card-body">
                        <form method="GET" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" name="start_date" value="<?php echo $start_date; ?>" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Tanggal Sampai</label>
                                <input type="date" class="form-control" name="end_date" value="<?php echo $end_date; ?>" required>
                            </div>
                            <div class="col-md-4 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="bi bi-search"></i> Filter
                                </button>
                                <a href="laporan_keluar.php" class="btn btn-secondary me-2">
                                    <i class="bi bi-arrow-clockwise"></i> Reset
                                </a>
                                <div class="btn-group">
                                    <button type="button" class="btn btn-success dropdown-toggle" data-bs-toggle="dropdown">
                                        <i class="bi bi-download"></i> Export
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li>
                                            <a class="dropdown-item" href="laporan_keluar_export.php?format=pdf&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>">
                                                <i class="bi bi-file-pdf text-danger"></i> Export PDF
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="laporan_keluar_export.php?format=excel&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>">
                                                <i class="bi bi-file-excel text-success"></i> Export Excel
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="laporan_keluar_export.php?format=csv&start_date=<?php echo urlencode($start_date); ?>&end_date=<?php echo urlencode($end_date); ?>">
                                                <i class="bi bi-file-earmark-text text-primary"></i> Export CSV
                                            </a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Report Table -->
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <div class="d-flex justify-content-between align-items-center">
                            <h5 class="mb-0"><i class="bi bi-table"></i> Data Laporan Barang Keluar</h5>
                            <span class="badge bg-light text-dark">
                                <?php echo number_format($total_transaksi); ?> Transaksi
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <?php if ($total_transaksi > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped table-hover table-sm">
                                    <thead>
                                        <tr>
                                            <th style="width: 50px;">No</th>
                                            <th style="width: 100px;">Tanggal</th>
                                            <th style="width: 130px;">No. Transaksi</th>
                                            <th style="min-width: 120px;">Customer</th>
                                            <th style="width: 90px;">Jml Produk</th>
                                            <th style="width: 100px;">Total Jml</th>
                                            <th style="min-width: 150px;">Keterangan</th>
                                            <th style="width: 80px;" class="no-print">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $no = 1;
                                        while($row = $laporan->fetch_assoc()): 
                                        ?>
                                            <tr>
                                                <td><?php echo $no; ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($row['tanggal'])); ?></td>
                                                <td>
                                                    <span class="badge bg-info"><?php echo $row['no_transaksi']; ?></span>
                                                </td>
                                                <td><?php echo $row['customer'] ?: '-'; ?></td>
                                                <td>
                                                    <span class="badge bg-secondary"><?php echo $row['jumlah_produk']; ?></span>
                                                </td>
                                                <td>
                                                    <strong><?php echo number_format($row['total_jumlah']); ?></strong>
                                                </td>
                                                <td>
                                                    <?php if ($row['keterangan']): ?>
                                                        <small><?php echo substr($row['keterangan'], 0, 40); ?></small>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="no-print text-center">
                                                    <button type="button" class="btn btn-sm btn-outline-info" onclick="toggleDetail(this)" data-id="<?php echo $row['id']; ?>">
                                                        Detail
                                                    </button>
                                                </td>
                                            </tr>
                                            
                                            <!-- Detail Row -->
                                            <tr class="detail-row" id="detail-<?php echo $row['id']; ?>">
                                                <td colspan="8">
                                                    <div class="detail-content">
                                                        <div class="row mb-3">
                                                            <div class="col-md-6">
                                                                <strong>Tanggal:</strong> <?php echo date('d/m/Y', strtotime($row['tanggal'])); ?>
                                                            </div>
                                                            <div class="col-md-6">
                                                                <strong>Customer:</strong> <?php echo $row['customer'] ?: '-'; ?>
                                                            </div>
                                                        </div>
                                                        <div class="row mb-3">
                                                            <div class="col-12">
                                                                <strong>Keterangan:</strong> <?php echo $row['keterangan'] ?: '-'; ?>
                                                            </div>
                                                        </div>
                                                        
                                                        <h6>Detail Produk:</h6>
                                                        <div class="table-responsive">
                                                            <table class="table detail-table table-sm table-bordered">
                                                                <thead class="table-light">
                                                                    <tr>
                                                                        <th>Jenis Kayu</th>
                                                                        <th>Varian</th>
                                                                        <th>Deskripsi</th>
                                                                        <th class="text-end">Jumlah Keluar</th>
                                                                        <th>Satuan</th>
                                                                        <th>Catatan</th>
                                                                    </tr>
                                                                </thead>
                                                                <tbody>
                                                                    <?php 
                                                                    $detail_query = $conn->query("
                                                                        SELECT bkd.*, v.nama_varian, v.deskripsi, v.satuan, j.nama as jenis_kayu 
                                                                        FROM barang_keluar_detail bkd
                                                                        JOIN varian_kayu v ON bkd.varian_kayu_id = v.id
                                                                        JOIN jenis_kayu j ON v.jenis_kayu_id = j.id
                                                                        WHERE bkd.barang_keluar_id = {$row['id']}
                                                                    ");
                                                                    if($detail_query->num_rows > 0):
                                                                        while($detail = $detail_query->fetch_assoc()):
                                                                    ?>
                                                                        <tr>
                                                                            <td><?php echo $detail['jenis_kayu']; ?></td>
                                                                            <td><?php echo $detail['nama_varian']; ?></td>
                                                                            <td><?php echo $detail['deskripsi']; ?></td>
                                                                            <td class="text-end"><?php echo number_format($detail['jumlah']); ?></td>
                                                                            <td><?php echo $detail['satuan']; ?></td>
                                                                            <td><?php echo $detail['catatan'] ?: '-'; ?></td>
                                                                        </tr>
                                                                    <?php 
                                                                        endwhile;
                                                                    else:
                                                                    ?>
                                                                        <tr>
                                                                            <td colspan="6" class="text-center text-muted">Tidak ada detail produk</td>
                                                                        </tr>
                                                                    <?php endif; ?>
                                                                </tbody>
                                                            </table>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php 
                                        $no++;
                                        endwhile; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr class="table-primary">
                                            <td colspan="4" class="text-end"><strong>Total Keseluruhan:</strong></td>
                                            <td><strong><?php echo number_format($total_transaksi); ?> transaksi</strong></td>
                                            <td><strong><?php echo number_format($total_barang); ?></strong></td>
                                            <td colspan="2"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="alert alert-warning text-center">
                                <i class="bi bi-exclamation-triangle me-2"></i>
                                Tidak ada data untuk periode yang dipilih
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleDetail(button) {
            const id = button.getAttribute('data-id');
            const detailRow = document.getElementById('detail-' + id);
            const icon = button.querySelector('i');
            
            detailRow.classList.toggle('show');
            
            if (detailRow.classList.contains('show')) {
                icon.classList.remove('bi-chevron-down');
                icon.classList.add('bi-chevron-up');
            } else {
                icon.classList.remove('bi-chevron-up');
                icon.classList.add('bi-chevron-down');
            }
        }
    </script>
</body>
</html>