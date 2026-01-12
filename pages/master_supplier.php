<?php
require_once '../config/database.php';
checkLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah_supplier'])) {
        $kode_supplier = $conn->real_escape_string($_POST['kode_supplier']);
        $nama_supplier = $conn->real_escape_string($_POST['nama_supplier']);
        $alamat = $conn->real_escape_string($_POST['alamat']);
        $telepon = $conn->real_escape_string($_POST['telepon']);
        $email = $conn->real_escape_string($_POST['email']);
        
        $query = "INSERT INTO supplier (kode_supplier, nama_supplier, alamat, telepon, email) 
                  VALUES ('$kode_supplier', '$nama_supplier', '$alamat', '$telepon', '$email')";
        
        if ($conn->query($query)) {
            $success = "Supplier berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan supplier: " . $conn->error;
        }
    }
    
    if (isset($_POST['edit_supplier'])) {
        $id = $_POST['id'];
        $kode_supplier = $conn->real_escape_string($_POST['kode_supplier']);
        $nama_supplier = $conn->real_escape_string($_POST['nama_supplier']);
        $alamat = $conn->real_escape_string($_POST['alamat']);
        $telepon = $conn->real_escape_string($_POST['telepon']);
        $email = $conn->real_escape_string($_POST['email']);
        
        $query = "UPDATE supplier SET 
                  kode_supplier = '$kode_supplier',
                  nama_supplier = '$nama_supplier',
                  alamat = '$alamat',
                  telepon = '$telepon',
                  email = '$email'
                  WHERE id = $id";
        
        if ($conn->query($query)) {
            $success = "Supplier berhasil diperbarui!";
        } else {
            $error = "Gagal memperbarui supplier: " . $conn->error;
        }
    }
    
    if (isset($_POST['hapus_supplier'])) {
        $id = $_POST['id'];
        
        // Cek apakah supplier digunakan di transaksi
        $check_query = "SELECT COUNT(*) as total FROM barang_masuk WHERE supplier_id = $id";
        $check_result = $conn->query($check_query);
        $check_data = $check_result->fetch_assoc();
        
        if ($check_data['total'] > 0) {
            $error = "Supplier tidak dapat dihapus karena sudah digunakan dalam transaksi!";
        } else {
            $query = "DELETE FROM supplier WHERE id = $id";
            if ($conn->query($query)) {
                $success = "Supplier berhasil dihapus!";
            } else {
                $error = "Gagal menghapus supplier: " . $conn->error;
            }
        }
    }
}

// Get all suppliers
$suppliers = $conn->query("SELECT * FROM supplier ORDER BY nama_supplier");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Supplier - Inventory Depot Kayu</title>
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
                    <h1 class="h2">Master Data Supplier</h1>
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
                
                <!-- Form Tambah Supplier -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Tambah Supplier Baru</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Kode Supplier <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="kode_supplier" required 
                                       placeholder="SUP-001" value="SUP-<?php echo str_pad($suppliers->num_rows + 1, 3, '0', STR_PAD_LEFT); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Nama Supplier <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nama_supplier" required 
                                       placeholder="Nama lengkap supplier">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Alamat</label>
                                <input type="text" class="form-control" name="alamat" placeholder="Alamat supplier">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Telepon</label>
                                <input type="text" class="form-control" name="telepon" placeholder="08xxx">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Email</label>
                                <input type="email" class="form-control" name="email" placeholder="email@example.com">
                            </div>
                            <div class="col-md-3 d-flex align-items-end">
                                <button type="submit" name="tambah_supplier" class="btn btn-primary w-100">
                                    <i class="bi bi-save"></i> Simpan Supplier
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Daftar Supplier -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-list"></i> Daftar Supplier (<?php echo $suppliers->num_rows; ?> supplier)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Nama Supplier</th>
                                        <th>Alamat</th>
                                        <th>Telepon</th>
                                        <th>Email</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($supplier = $suppliers->fetch_assoc()): ?>
                                    <tr>
                                        <td><span class="badge bg-primary"><?php echo $supplier['kode_supplier']; ?></span></td>
                                        <td><?php echo $supplier['nama_supplier']; ?></td>
                                        <td><?php echo $supplier['alamat'] ?: '-'; ?></td>
                                        <td><?php echo $supplier['telepon'] ?: '-'; ?></td>
                                        <td><?php echo $supplier['email'] ?: '-'; ?></td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-warning" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#editModal<?php echo $supplier['id']; ?>">
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#hapusModal<?php echo $supplier['id']; ?>">
                                                <i class="bi bi-trash"></i> Hapus
                                            </button>
                                        </td>
                                    </tr>
                                    
                                    <!-- Modal Edit -->
                                    <div class="modal fade" id="editModal<?php echo $supplier['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Supplier</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="id" value="<?php echo $supplier['id']; ?>">
                                                        <div class="mb-3">
                                                            <label class="form-label">Kode Supplier</label>
                                                            <input type="text" class="form-control" name="kode_supplier" 
                                                                   value="<?php echo $supplier['kode_supplier']; ?>" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Nama Supplier</label>
                                                            <input type="text" class="form-control" name="nama_supplier" 
                                                                   value="<?php echo $supplier['nama_supplier']; ?>" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Alamat</label>
                                                            <textarea class="form-control" name="alamat" rows="2"><?php echo $supplier['alamat']; ?></textarea>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Telepon</label>
                                                            <input type="text" class="form-control" name="telepon" 
                                                                   value="<?php echo $supplier['telepon']; ?>">
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Email</label>
                                                            <input type="email" class="form-control" name="email" 
                                                                   value="<?php echo $supplier['email']; ?>">
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" name="edit_supplier" class="btn btn-primary">Simpan Perubahan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Modal Hapus -->
                                    <div class="modal fade" id="hapusModal<?php echo $supplier['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Konfirmasi Hapus</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="id" value="<?php echo $supplier['id']; ?>">
                                                        <p>Apakah Anda yakin ingin menghapus supplier ini?</p>
                                                        <p><strong><?php echo $supplier['nama_supplier']; ?></strong> (<?php echo $supplier['kode_supplier']; ?>)</p>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" name="hapus_supplier" class="btn btn-danger">Hapus</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endwhile; ?>
                                    
                                    <?php if ($suppliers->num_rows == 0): ?>
                                    <tr>
                                        <td colspan="6" class="text-center">Belum ada data supplier</td>
                                    </tr>
                                    <?php endif; ?>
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