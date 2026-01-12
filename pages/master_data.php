<?php
require_once '../config/database.php';
checkLogin();

$error = '';
$success = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_jenis'])) {
        $nama = $conn->real_escape_string($_POST['nama']);
        $kategori = $_POST['kategori'];
        
        $query = "INSERT INTO jenis_kayu (nama, kategori) VALUES ('$nama', '$kategori')";
        if ($conn->query($query)) {
            $success = "Jenis kayu berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan jenis kayu: " . $conn->error;
        }
    }
    elseif (isset($_POST['add_varian'])) {
        $jenis_kayu_id = $_POST['jenis_kayu_id'];
        $nama_varian = $conn->real_escape_string($_POST['nama_varian']);
        $deskripsi = $conn->real_escape_string($_POST['deskripsi']);
        $satuan = $_POST['satuan'];
        $stok_minimum = $_POST['stok_minimum'];
        
        $query = "INSERT INTO varian_kayu (jenis_kayu_id, nama_varian, deskripsi, satuan, stok_minimum) 
                  VALUES ('$jenis_kayu_id', '$nama_varian', '$deskripsi', '$satuan', '$stok_minimum')";
        if ($conn->query($query)) {
            $success = "Varian berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan varian: " . $conn->error;
        }
    }
}

// Get all wood types
$jenis_kayu = $conn->query("SELECT * FROM jenis_kayu ORDER BY nama");

// Get all variants with wood type info
$variants = $conn->query("
    SELECT v.*, j.nama as jenis_kayu 
    FROM varian_kayu v 
    JOIN jenis_kayu j ON v.jenis_kayu_id = j.id 
    ORDER BY j.nama, v.nama_varian
");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Data - Inventory Depot Kayu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="../assets/css/style.css" rel="stylesheet">
</head>
<body>
    <?php include '../includes/header.php'; ?>
    
    <div class="container-fluid mt-5">
        <div class="row">
            <?php include '../includes/sidebar.php'; ?>
            
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Master Data</h1>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Add Wood Type -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Tambah Jenis Kayu</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Nama Jenis Kayu</label>
                                <input type="text" class="form-control" name="nama" required placeholder="Contoh: Kayu Log Mahoni">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Kategori</label>
                                <select class="form-select" name="kategori" required>
                                    <option value="Log">Log</option>
                                    <option value="Olahan">Olahan</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" name="add_jenis" class="btn btn-primary w-100">
                                    <i class="bi bi-save"></i> Simpan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Add Variant -->
                <div class="card mb-4">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Tambah Varian Ukuran</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">Jenis Kayu</label>
                                <select class="form-select" name="jenis_kayu_id" required>
                                    <option value="">Pilih Jenis Kayu</option>
                                    <?php while($row = $jenis_kayu->fetch_assoc()): ?>
                                        <option value="<?php echo $row['id']; ?>"><?php echo $row['nama']; ?></option>
                                    <?php endwhile; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Nama Varian</label>
                                <input type="text" class="form-control" name="nama_varian" required placeholder="Contoh: A3, Papan Lebar">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Deskripsi Ukuran</label>
                                <input type="text" class="form-control" name="deskripsi" required placeholder="Contoh: 30-39 cm">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Satuan</label>
                                <select class="form-select" name="satuan" required>
                                    <option value="batang">Batang</option>
                                    <option value="papan">Papan</option>
                                </select>
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">Stok Minimum</label>
                                <input type="number" class="form-control" name="stok_minimum" value="10" min="1">
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" name="add_varian" class="btn btn-success w-100">
                                    <i class="bi bi-save"></i> Simpan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- List Variants -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-list"></i> Daftar Semua Varian</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Jenis Kayu</th>
                                        <th>Varian</th>
                                        <th>Deskripsi Ukuran</th>
                                        <th>Satuan</th>
                                        <th>Stok</th>
                                        <th>Stok Min</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $no = 1;
                                    while($row = $variants->fetch_assoc()): 
                                        $status_class = $row['stok'] <= $row['stok_minimum'] ? 'text-danger' : 'text-success';
                                        $status_text = $row['stok'] <= $row['stok_minimum'] ? 'Rendah' : 'Aman';
                                    ?>
                                        <tr>
                                            <td><?php echo $no++; ?></td>
                                            <td><?php echo $row['jenis_kayu']; ?></td>
                                            <td><?php echo $row['nama_varian']; ?></td>
                                            <td><?php echo $row['deskripsi']; ?></td>
                                            <td><?php echo $row['satuan']; ?></td>
                                            <td><?php echo number_format($row['stok']); ?></td>
                                            <td><?php echo $row['stok_minimum']; ?></td>
                                            <td><span class="<?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>