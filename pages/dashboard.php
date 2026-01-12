<?php
require_once '../config/database.php';
checkLogin();

// Get statistics
$total_produk_query = $conn->query("SELECT COUNT(*) as total FROM varian_kayu");
$total_produk = $total_produk_query->fetch_assoc()['total'];

$total_stok_query = $conn->query("SELECT SUM(stok) as total FROM varian_kayu");
$total_stok_row = $total_stok_query->fetch_assoc();
$total_stok = $total_stok_row['total'] ?? 0;

// Get low stock items
$low_stock_query = $conn->query("
    SELECT v.*, j.nama as jenis_kayu 
    FROM varian_kayu v 
    JOIN jenis_kayu j ON v.jenis_kayu_id = j.id 
    WHERE v.stok <= v.stok_minimum 
    ORDER BY v.stok ASC
");

// Get recent transactions
$recent_masuk_query = $conn->query("
    SELECT bm.*, s.nama_supplier 
    FROM barang_masuk bm
    LEFT JOIN supplier s ON bm.supplier_id = s.id
    ORDER BY bm.created_at DESC 
    LIMIT 5
");

$recent_keluar_query = $conn->query("
    SELECT bk.*, c.nama_customer 
    FROM barang_keluar bk
    LEFT JOIN customer c ON bk.customer_id = c.id
    ORDER BY bk.created_at DESC 
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Inventory Depot Kayu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <span class="btn btn-sm btn-outline-secondary">
                                <i class="bi bi-calendar"></i> <?php echo date('d F Y'); ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Profile Perusahaan -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-building"></i> Profile Perusahaan</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <h6>Nama Perusahaan</h6>
                                <p class="text-muted">PD. RIMBA KARISMA</p>
                            </div>
                            <div class="col-md-4">
                                <h6>Alamat</h6>
                                <p class="text-muted">Jl. Winduhaji-Karangtawang, Kuningan</p>
                            </div>
                            <div class="col-md-4">
                                <h6>Telepon</h6>
                                <p class="text-muted">+62 877-3559-9551</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Statistik -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-white bg-info">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Total Produk</h6>
                                        <h2 class="mb-0"><?php echo $total_produk; ?></h2>
                                        <small>varian kayu</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-box-seam" style="font-size: 2.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-success">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Total Stok</h6>
                                        <h2 class="mb-0"><?php echo number_format($total_stok); ?></h2>
                                        <small>batang/papan</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-clipboard-data" style="font-size: 2.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-warning">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Stok Rendah</h6>
                                        <h2 class="mb-0"><?php echo $low_stock_query->num_rows; ?></h2>
                                        <small>perlu restock</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-exclamation-triangle" style="font-size: 2.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-white bg-secondary">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title">Transaksi Hari Ini</h6>
                                        <h2 class="mb-0">
                                            <?php 
                                            $today = date('Y-m-d');
                                            $today_masuk = $conn->query("SELECT COUNT(*) as total FROM barang_masuk WHERE tanggal = '$today'")->fetch_assoc()['total'];
                                            $today_keluar = $conn->query("SELECT COUNT(*) as total FROM barang_keluar WHERE tanggal = '$today'")->fetch_assoc()['total'];
                                            echo $today_masuk + $today_keluar;
                                            ?>
                                        </h2>
                                        <small>masuk & keluar</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-receipt" style="font-size: 2.5rem;"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Stok Rendah & Transaksi Terbaru -->
                <div class="row">
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-warning">
                                <h5 class="mb-0"><i class="bi bi-exclamation-triangle"></i> Stok Rendah</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Jenis Kayu</th>
                                                <th>Varian</th>
                                                <th>Stok</th>
                                                <th>Minimal</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            if ($low_stock_query->num_rows > 0) {
                                                while($item = $low_stock_query->fetch_assoc()): 
                                            ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($item['jenis_kayu']); ?></td>
                                                <td><?php echo htmlspecialchars($item['nama_varian']); ?></td>
                                                <td><span class="badge bg-danger"><?php echo $item['stok']; ?></span></td>
                                                <td><?php echo $item['stok_minimum']; ?></td>
                                            </tr>
                                            <?php 
                                                endwhile; 
                                            } else {
                                            ?>
                                            <tr>
                                                <td colspan="4" class="text-center text-muted">Tidak ada stok rendah</td>
                                            </tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </div>
                                <div class="mt-3">
                                    <a href="master_data.php" class="btn btn-sm btn-outline-warning">
                                        <i class="bi bi-gear"></i> Atur Stok Minimum
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Transaksi Terbaru -->
                    <div class="col-md-6">
                        <div class="card">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0"><i class="bi bi-clock-history"></i> Transaksi Terbaru</h5>
                            </div>
                            <div class="card-body">
                                <h6><i class="bi bi-box-arrow-in-down"></i> Barang Masuk</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>No. Transaksi</th>
                                                <th>Tanggal</th>
                                                <th>Supplier</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            if ($recent_masuk_query->num_rows > 0) {
                                                while($trans = $recent_masuk_query->fetch_assoc()): 
                                            ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($trans['no_transaksi']); ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($trans['tanggal'])); ?></td>
                                                <td><?php echo htmlspecialchars($trans['nama_supplier'] ?: '-'); ?></td>
                                            </tr>
                                            <?php 
                                                endwhile; 
                                            } else {
                                            ?>
                                            <tr>
                                                <td colspan="3" class="text-center text-muted">Belum ada transaksi</td>
                                            </tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </div>
                                
                                <h6 class="mt-3"><i class="bi bi-box-arrow-up"></i> Barang Keluar</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>No. Transaksi</th>
                                                <th>Tanggal</th>
                                                <th>Customer</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            if ($recent_keluar_query->num_rows > 0) {
                                                while($trans = $recent_keluar_query->fetch_assoc()): 
                                            ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($trans['no_transaksi']); ?></td>
                                                <td><?php echo date('d/m/Y', strtotime($trans['tanggal'])); ?></td>
                                                <td><?php echo htmlspecialchars($trans['nama_customer'] ?: '-'); ?></td>
                                            </tr>
                                            <?php 
                                                endwhile; 
                                            } else {
                                            ?>
                                            <tr>
                                                <td colspan="3" class="text-center text-muted">Belum ada transaksi</td>
                                            </tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="row mt-4">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header bg-light">
                                <h5 class="mb-0"><i class="bi bi-lightning"></i> Quick Actions</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-md-3 mb-3">
                                        <a href="barang_masuk.php" class="btn btn-primary w-100 py-3">
                                            <i class="bi bi-plus-circle" style="font-size: 2rem;"></i><br>
                                            <span>Barang Masuk</span>
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <a href="barang_keluar.php" class="btn btn-danger w-100 py-3">
                                            <i class="bi bi-dash-circle" style="font-size: 2rem;"></i><br>
                                            <span>Barang Keluar</span>
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <a href="laporan_masuk.php" class="btn btn-success w-100 py-3">
                                            <i class="bi bi-file-text" style="font-size: 2rem;"></i><br>
                                            <span>Laporan Masuk</span>
                                        </a>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <a href="laporan_keluar.php" class="btn btn-info w-100 py-3">
                                            <i class="bi bi-file-text" style="font-size: 2rem;"></i><br>
                                            <span>Laporan Keluar</span>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Auto refresh dashboard every 60 seconds
    setTimeout(function() {
        window.location.reload();
    }, 60000);
    </script>
</body>
</html>