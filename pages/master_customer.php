<?php
require_once '../config/database.php';
checkLogin();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah_customer'])) {
        $kode_customer = $conn->real_escape_string($_POST['kode_customer']);
        $nama_customer = $conn->real_escape_string($_POST['nama_customer']);
        $alamat = $conn->real_escape_string($_POST['alamat']);
        $telepon = $conn->real_escape_string($_POST['telepon']);
        $email = $conn->real_escape_string($_POST['email']);
        
        $query = "INSERT INTO customer (kode_customer, nama_customer, alamat, telepon, email) 
                  VALUES ('$kode_customer', '$nama_customer', '$alamat', '$telepon', '$email')";
        
        if ($conn->query($query)) {
            $success = "Customer berhasil ditambahkan!";
        } else {
            $error = "Gagal menambahkan customer: " . $conn->error;
        }
    }
    
    if (isset($_POST['edit_customer'])) {
        $id = $_POST['id'];
        $kode_customer = $conn->real_escape_string($_POST['kode_customer']);
        $nama_customer = $conn->real_escape_string($_POST['nama_customer']);
        $alamat = $conn->real_escape_string($_POST['alamat']);
        $telepon = $conn->real_escape_string($_POST['telepon']);
        $email = $conn->real_escape_string($_POST['email']);
        
        $query = "UPDATE customer SET 
                  kode_customer = '$kode_customer',
                  nama_customer = '$nama_customer',
                  alamat = '$alamat',
                  telepon = '$telepon',
                  email = '$email'
                  WHERE id = $id";
        
        if ($conn->query($query)) {
            $success = "Customer berhasil diperbarui!";
        } else {
            $error = "Gagal memperbarui customer: " . $conn->error;
        }
    }
    
    if (isset($_POST['hapus_customer'])) {
        $id = $_POST['id'];
        
        // Cek apakah customer digunakan di transaksi
        $check_query = "SELECT COUNT(*) as total FROM barang_keluar WHERE customer_id = $id";
        $check_result = $conn->query($check_query);
        $check_data = $check_result->fetch_assoc();
        
        if ($check_data['total'] > 0) {
            $error = "Customer tidak dapat dihapus karena sudah digunakan dalam transaksi!";
        } else {
            $query = "DELETE FROM customer WHERE id = $id";
            if ($conn->query($query)) {
                $success = "Customer berhasil dihapus!";
            } else {
                $error = "Gagal menghapus customer: " . $conn->error;
            }
        }
    }
}

// Get all customers
$customers = $conn->query("SELECT * FROM customer ORDER BY nama_customer");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Master Customer - Inventory Depot Kayu</title>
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
                    <h1 class="h2">Master Data Customer</h1>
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
                
                <!-- Form Tambah Customer -->
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Tambah Customer Baru</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label">Kode Customer <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="kode_customer" required 
                                       placeholder="CUS-001" value="CUS-<?php echo str_pad($customers->num_rows + 1, 3, '0', STR_PAD_LEFT); ?>">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Nama Customer <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nama_customer" required 
                                       placeholder="Nama lengkap customer">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label">Alamat</label>
                                <input type="text" class="form-control" name="alamat" placeholder="Alamat customer">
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
                                <button type="submit" name="tambah_customer" class="btn btn-primary w-100">
                                    <i class="bi bi-save"></i> Simpan Customer
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Daftar Customer -->
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-list"></i> Daftar Customer (<?php echo $customers->num_rows; ?> customer)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Kode</th>
                                        <th>Nama Customer</th>
                                        <th>Alamat</th>
                                        <th>Telepon</th>
                                        <th>Email</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($customer = $customers->fetch_assoc()): ?>
                                    <tr>
                                        <td><span class="badge bg-primary"><?php echo $customer['kode_customer']; ?></span></td>
                                        <td><?php echo $customer['nama_customer']; ?></td>
                                        <td><?php echo $customer['alamat'] ?: '-'; ?></td>
                                        <td><?php echo $customer['telepon'] ?: '-'; ?></td>
                                        <td><?php echo $customer['email'] ?: '-'; ?></td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-warning" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#editModal<?php echo $customer['id']; ?>">
                                                <i class="bi bi-pencil"></i> Edit
                                            </button>
                                            <button type="button" class="btn btn-sm btn-danger" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#hapusModal<?php echo $customer['id']; ?>">
                                                <i class="bi bi-trash"></i> Hapus
                                            </button>
                                        </td>
                                    </tr>
                                    
                                    <!-- Modal Edit -->
                                    <div class="modal fade" id="editModal<?php echo $customer['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Edit Customer</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="id" value="<?php echo $customer['id']; ?>">
                                                        <div class="mb-3">
                                                            <label class="form-label">Kode Customer</label>
                                                            <input type="text" class="form-control" name="kode_customer" 
                                                                   value="<?php echo $customer['kode_customer']; ?>" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Nama Customer</label>
                                                            <input type="text" class="form-control" name="nama_customer" 
                                                                   value="<?php echo $customer['nama_customer']; ?>" required>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Alamat</label>
                                                            <textarea class="form-control" name="alamat" rows="2"><?php echo $customer['alamat']; ?></textarea>
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Telepon</label>
                                                            <input type="text" class="form-control" name="telepon" 
                                                                   value="<?php echo $customer['telepon']; ?>">
                                                        </div>
                                                        <div class="mb-3">
                                                            <label class="form-label">Email</label>
                                                            <input type="email" class="form-control" name="email" 
                                                                   value="<?php echo $customer['email']; ?>">
                                                        </div>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" name="edit_customer" class="btn btn-primary">Simpan Perubahan</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Modal Hapus -->
                                    <div class="modal fade" id="hapusModal<?php echo $customer['id']; ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Konfirmasi Hapus</h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <form method="POST">
                                                    <div class="modal-body">
                                                        <input type="hidden" name="id" value="<?php echo $customer['id']; ?>">
                                                        <p>Apakah Anda yakin ingin menghapus customer ini?</p>
                                                        <p><strong><?php echo $customer['nama_customer']; ?></strong> (<?php echo $customer['kode_customer']; ?>)</p>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                                        <button type="submit" name="hapus_customer" class="btn btn-danger">Hapus</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endwhile; ?>
                                    
                                    <?php if ($customers->num_rows == 0): ?>
                                    <tr>
                                        <td colspan="6" class="text-center">Belum ada data customer</td>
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