<?php
require_once '../config/database.php';
checkLogin();

$error = '';
$success = '';

// Initialize cart if not exists
if (!isset($_SESSION['cart_keluar'])) {
    $_SESSION['cart_keluar'] = [];
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_product'])) {
        // Add product to cart
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        $jumlah = isset($_POST['jumlah']) ? intval($_POST['jumlah']) : 0;
        $catatan = isset($_POST['catatan']) ? $conn->real_escape_string($_POST['catatan']) : '';
        
        if ($product_id > 0 && $jumlah > 0) {
            // Check stock availability
            $stock_query = $conn->query("SELECT stok FROM varian_kayu WHERE id = $product_id");
            if ($stock_query->num_rows > 0) {
                $stock = $stock_query->fetch_assoc()['stok'];
                
                if ($jumlah > $stock) {
                    $error = "Stok tidak mencukupi! Stok tersedia: $stock";
                } else {
                    $query = $conn->query("SELECT v.*, j.nama as jenis_kayu FROM varian_kayu v 
                                          JOIN jenis_kayu j ON v.jenis_kayu_id = j.id 
                                          WHERE v.id = $product_id");
                    
                    if ($query->num_rows > 0) {
                        $product = $query->fetch_assoc();
                        
                        $_SESSION['cart_keluar'][] = [
                            'id' => $product_id,
                            'jenis_kayu' => $product['jenis_kayu'],
                            'nama_varian' => $product['nama_varian'],
                            'deskripsi' => $product['deskripsi'],
                            'satuan' => $product['satuan'],
                            'stok_tersedia' => $stock,
                            'jumlah' => $jumlah,
                            'catatan' => $catatan
                        ];
                        $success = "Produk berhasil ditambahkan!";
                    } else {
                        $error = "Produk tidak ditemukan!";
                    }
                }
            } else {
                $error = "Produk tidak ditemukan!";
            }
        } else {
            $error = "Data produk tidak valid!";
        }
    }
    elseif (isset($_POST['remove_product'])) {
        // Remove product from cart
        $index = isset($_POST['index']) ? intval($_POST['index']) : -1;
        if ($index >= 0 && isset($_SESSION['cart_keluar'][$index])) {
            unset($_SESSION['cart_keluar'][$index]);
            $_SESSION['cart_keluar'] = array_values($_SESSION['cart_keluar']);
            $success = "Produk berhasil dihapus!";
        }
    }
    elseif (isset($_POST['save_transaction'])) {
        // Save transaction
        $tanggal = isset($_POST['tanggal']) ? $_POST['tanggal'] : date('Y-m-d');
        $customer_id = isset($_POST['customer_id']) ? intval($_POST['customer_id']) : 0;
        $keterangan = isset($_POST['keterangan']) ? $conn->real_escape_string($_POST['keterangan']) : '';
        
        // Get customer name dari database
        $customer_name = '';
        $customer_code = '';
        if ($customer_id > 0) {
            $customer_query = $conn->query("SELECT nama_customer, kode_customer FROM customer WHERE id = $customer_id");
            if ($customer_query->num_rows > 0) {
                $customer_data = $customer_query->fetch_assoc();
                $customer_name = $customer_data['nama_customer'];
                $customer_code = $customer_data['kode_customer'];
            }
        }
        
        if (empty($_SESSION['cart_keluar'])) {
            $error = "Tidak ada produk dalam transaksi!";
        } elseif ($customer_id <= 0) {
            $error = "Pilih customer terlebih dahulu!";
        } else {
            $conn->begin_transaction();
            
            try {
                // Generate transaction number
                $no_transaksi = generateNoTransaksi($conn, 'BK');
                
                // Insert header dengan customer_id dan customer name
                $full_customer_name = $customer_code . ' - ' . $customer_name;
                $stmt = $conn->prepare("INSERT INTO barang_keluar (no_transaksi, tanggal, customer, customer_id, keterangan) VALUES (?, ?, ?, ?, ?)");
                $stmt->bind_param("sssis", $no_transaksi, $tanggal, $full_customer_name, $customer_id, $keterangan);
                
                if (!$stmt->execute()) {
                    throw new Exception("Gagal menyimpan header transaksi: " . $stmt->error);
                }
                
                $header_id = $conn->insert_id;
                
                // Insert details and update stock
                foreach ($_SESSION['cart_keluar'] as $item) {
                    // Double check stock
                    $current_stock = $conn->query("SELECT stok FROM varian_kayu WHERE id = {$item['id']}")->fetch_assoc()['stok'];
                    
                    if ($item['jumlah'] > $current_stock) {
                        throw new Exception("Stok tidak mencukupi untuk {$item['jenis_kayu']} - {$item['nama_varian']}");
                    }
                    
                    // Insert detail
                    $stmt_detail = $conn->prepare("INSERT INTO barang_keluar_detail (barang_keluar_id, varian_kayu_id, jumlah, catatan) VALUES (?, ?, ?, ?)");
                    $stmt_detail->bind_param("iiis", $header_id, $item['id'], $item['jumlah'], $item['catatan']);
                    
                    if (!$stmt_detail->execute()) {
                        throw new Exception("Gagal menyimpan detail produk: " . $stmt_detail->error);
                    }
                    
                    // Update stock
                    $update_stock = $conn->query("UPDATE varian_kayu SET stok = stok - {$item['jumlah']} WHERE id = {$item['id']}");
                    if (!$update_stock) {
                        throw new Exception("Gagal update stok: " . $conn->error);
                    }
                    
                    // Record stock history
                    $stok_sebelum = $current_stock;
                    $stok_sesudah = $current_stock - $item['jumlah'];
                    
                    $history_query = $conn->query("INSERT INTO stok_history (tanggal, varian_kayu_id, transaksi, no_transaksi, jumlah, stok_sebelum, stok_sesudah) 
                                 VALUES ('$tanggal', {$item['id']}, 'keluar', '$no_transaksi', {$item['jumlah']}, $stok_sebelum, $stok_sesudah)");
                    
                    if (!$history_query) {
                        throw new Exception("Gagal mencatat history stok: " . $conn->error);
                    }
                }
                
                $conn->commit();
                $success = "Transaksi berhasil disimpan! No. Transaksi: <strong>$no_transaksi</strong>";
                $_SESSION['cart_keluar'] = [];
                
            } catch (Exception $e) {
                $conn->rollback();
                $error = "Gagal menyimpan transaksi: " . $e->getMessage();
            }
        }
    }
}

// Clear cart if requested
if (isset($_GET['clear'])) {
    $_SESSION['cart_keluar'] = [];
    header('Location: barang_keluar.php');
    exit();
}

// Get wood types with available stock
$jenis_kayu = $conn->query("
    SELECT DISTINCT j.* 
    FROM jenis_kayu j 
    JOIN varian_kayu v ON j.id = v.jenis_kayu_id 
    WHERE v.stok > 0 
    ORDER BY j.nama
");

// Get customers
$customers = $conn->query("SELECT * FROM customer ORDER BY nama_customer");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barang Keluar - Inventory Depot Kayu</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .product-item {
            transition: all 0.3s;
        }
        .product-item:hover {
            background-color: #f8f9fa;
        }
        .required-field::after {
            content: " *";
            color: #dc3545;
        }
        .transaction-summary {
            background-color: #f8f9fa;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        .stock-warning {
            color: #dc3545;
            font-weight: bold;
        }
        .stock-ok {
            color: #198754;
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
                    <h1 class="h2">Barang Keluar</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="laporan_keluar.php" class="btn btn-sm btn-outline-info me-2">
                            <i class="bi bi-file-text"></i> Lihat Laporan
                        </a>
                    </div>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle"></i> <?php echo $success; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>
                
                <!-- Transaction Form -->
                <form method="POST" id="transactionForm">
                    <!-- Transaction Header -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <h5 class="mb-0"><i class="bi bi-clipboard-minus"></i> Informasi Barang Keluar</h5>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label required-field">Tanggal</label>
                                        <input type="date" class="form-control" name="tanggal" value="<?php echo date('Y-m-d'); ?>" required id="tanggalInput">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label class="form-label required-field">Customer</label>
                                        <select class="form-select" name="customer_id" required id="customerSelect">
                                            <option value="">-- Pilih Customer --</option>
                                            <?php 
                                            $customers_result = $conn->query("SELECT * FROM customer ORDER BY nama_customer");
                                            while($customer = $customers_result->fetch_assoc()): 
                                            ?>
                                                <option value="<?php echo $customer['id']; ?>">
                                                    <?php echo $customer['kode_customer']; ?> - <?php echo $customer['nama_customer']; ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                        <div class="mt-1">
                                            <a href="master_customer.php" target="_blank" class="text-decoration-none">
                                                <i class="bi bi-plus-circle"></i> Tambah Customer Baru
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="mb-3">
                                        <label class="form-label">No. Transaksi</label>
                                        <input type="text" class="form-control" value="<?php echo generateNoTransaksi($conn, 'BK'); ?>" readonly>
                                        <small class="text-muted">Auto generated</small>
                                    </div>
                                </div>
                                <div class="col-md-2">
                                    <div class="mb-3">
                                        <label class="form-label">Total Produk</label>
                                        <input type="text" class="form-control" value="<?php echo count($_SESSION['cart_keluar']); ?>" readonly>
                                        <small class="text-muted">Dalam keranjang</small>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Keterangan</label>
                                <textarea class="form-control" name="keterangan" rows="2" placeholder="Catatan tambahan (optional)" id="keteranganInput"></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Hidden inputs for modal -->
                    <input type="hidden" name="save_transaction" id="saveTransactionInput" value="0">
                    
                    <!-- Add Product -->
                    <div class="card mb-4">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Tambah Produk</h5>
                        </div>
                        <div class="card-body">
                            <div class="row g-3" id="productForm">
                                <div class="col-md-4">
                                    <label class="form-label required-field">Jenis Kayu</label>
                                    <select class="form-select" id="jenis_kayu" onchange="loadVariants()" required>
                                        <option value="">-- Pilih Jenis Kayu --</option>
                                        <?php 
                                        $jenis_kayu_result = $conn->query("
                                            SELECT DISTINCT j.* 
                                            FROM jenis_kayu j 
                                            JOIN varian_kayu v ON j.id = v.jenis_kayu_id 
                                            WHERE v.stok > 0 
                                            ORDER BY j.nama
                                        ");
                                        while($row = $jenis_kayu_result->fetch_assoc()): 
                                        ?>
                                            <option value="<?php echo $row['id']; ?>"><?php echo $row['nama']; ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label required-field">Varian Ukuran</label>
                                    <select class="form-select" id="varian_kayu" name="product_id" required disabled>
                                        <option value="">-- Pilih Varian --</option>
                                    </select>
                                    <small id="stockInfo" class="text-muted"></small>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label required-field">Jumlah</label>
                                    <input type="number" class="form-control" name="jumlah" min="1" value="1" required id="jumlahInput">
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Catatan</label>
                                    <input type="text" class="form-control" name="catatan" placeholder="Optional" id="catatanInput">
                                </div>
                                <div class="col-12">
                                    <button type="submit" name="add_product" class="btn btn-success">
                                        <i class="bi bi-plus"></i> Tambah ke List
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" onclick="resetProductForm()">
                                        <i class="bi bi-arrow-clockwise"></i> Reset Form
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Product List -->
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <h5 class="mb-0"><i class="bi bi-list-check"></i> Daftar Produk dalam Transaksi</h5>
                        </div>
                        <div class="card-body">
                            <?php if (empty($_SESSION['cart_keluar'])): ?>
                                <div class="alert alert-warning">
                                    <i class="bi bi-exclamation-triangle"></i> Belum ada produk dalam transaksi. Silakan tambah produk terlebih dahulu.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>#</th>
                                                <th>Jenis Kayu</th>
                                                <th>Varian</th>
                                                <th>Deskripsi</th>
                                                <th>Stok Tersedia</th>
                                                <th>Jumlah Keluar</th>
                                                <th>Satuan</th>
                                                <th>Catatan</th>
                                                <th>Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php 
                                            $total_jumlah = 0;
                                            if (!empty($_SESSION['cart_keluar'])) {
                                                foreach ($_SESSION['cart_keluar'] as $index => $item): 
                                                    $total_jumlah += $item['jumlah'];
                                                    $stock_class = $item['stok_tersedia'] < 10 ? 'stock-warning' : 'stock-ok';
                                            ?>
                                                <tr class="product-item">
                                                    <td><?php echo $index + 1; ?></td>
                                                    <td><?php echo htmlspecialchars($item['jenis_kayu']); ?></td>
                                                    <td><span class="badge bg-primary"><?php echo htmlspecialchars($item['nama_varian']); ?></span></td>
                                                    <td><?php echo htmlspecialchars($item['deskripsi']); ?></td>
                                                    <td class="<?php echo $stock_class; ?>"><?php echo number_format($item['stok_tersedia']); ?></td>
                                                    <td><strong><?php echo number_format($item['jumlah']); ?></strong></td>
                                                    <td><?php echo htmlspecialchars($item['satuan']); ?></td>
                                                    <td><?php echo htmlspecialchars($item['catatan']); ?></td>
                                                    <td>
                                                        <button type="submit" name="remove_product" class="btn btn-sm btn-danger" onclick="setRemoveIndex(<?php echo $index; ?>)">
                                                            <i class="bi bi-trash"></i>
                                                        </button>
                                                        <input type="hidden" name="index" id="removeIndexInput" value="">
                                                    </td>
                                                </tr>
                                            <?php 
                                                endforeach; 
                                            }
                                            ?>
                                        </tbody>
                                        <tfoot>
                                            <tr class="table-primary">
                                                <td colspan="5" class="text-end"><strong>Total:</strong></td>
                                                <td><strong><?php echo number_format($total_jumlah); ?></strong></td>
                                                <td colspan="3"></td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>
                                
                                <div class="transaction-summary">
                                    <h6><i class="bi bi-info-circle"></i> Ringkasan Transaksi</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Total Produk:</strong> <?php echo count($_SESSION['cart_keluar']); ?></p>
                                            <p><strong>Total Jumlah Keluar:</strong> <?php echo number_format($total_jumlah); ?> <?php echo !empty($_SESSION['cart_keluar']) ? $_SESSION['cart_keluar'][0]['satuan'] : ''; ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>Customer:</strong> <span id="currentCustomerDisplay">Belum dipilih</span></p>
                                            <p><strong>Tanggal:</strong> <span id="currentDateDisplay"><?php echo date('d/m/Y'); ?></span></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            
                            <div class="d-flex justify-content-between">
                                <?php if (!empty($_SESSION['cart_keluar'])): ?>
                                    <a href="barang_keluar.php?clear=1" class="btn btn-warning" onclick="return confirm('Reset semua produk dalam transaksi?')">
                                        <i class="bi bi-x-circle"></i> Reset Transaksi
                                    </a>
                                <?php else: ?>
                                    <div></div>
                                <?php endif; ?>
                                
                                <?php if (!empty($_SESSION['cart_keluar'])): ?>
                                    <button type="button" class="btn btn-primary" onclick="validateAndShowModal()">
                                        <i class="bi bi-save"></i> Simpan Transaksi
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </form>
            </main>
        </div>
    </div>
    
    <!-- Confirmation Modal -->
    <div class="modal fade" id="confirmModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Konfirmasi Simpan Transaksi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Apakah Anda yakin ingin menyimpan transaksi barang keluar ini?</p>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i> Pastikan stok mencukupi sebelum menyimpan!
                    </div>
                    <p><strong>Detail Transaksi:</strong></p>
                    <ul>
                        <li>Total Produk: <strong id="modalTotalProduk"><?php echo count($_SESSION['cart_keluar']); ?></strong></li>
                        <li>Total Jumlah Keluar: <strong id="modalTotalJumlah"><?php echo isset($total_jumlah) ? number_format($total_jumlah) : '0'; ?></strong> <?php echo !empty($_SESSION['cart_keluar']) ? $_SESSION['cart_keluar'][0]['satuan'] : ''; ?></li>
                        <li>Customer: <strong id="modalCustomer">Belum dipilih</strong></li>
                        <li>Tanggal: <strong id="modalTanggal"><?php echo date('d/m/Y'); ?></strong></li>
                        <li>Keterangan: <span id="modalKeterangan">-</span></li>
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" onclick="submitTransaction()">
                        <i class="bi bi-check-circle"></i> Ya, Simpan Transaksi
                    </button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    // Store current form data
    let currentFormData = {
        tanggal: '<?php echo date("Y-m-d"); ?>',
        customer_id: '',
        customer_text: 'Belum dipilih',
        keterangan: '',
        total_produk: <?php echo count($_SESSION['cart_keluar']); ?>,
        total_jumlah: <?php echo isset($total_jumlah) ? $total_jumlah : 0; ?>
    };
    
    function loadVariants() {
        const jenisId = document.getElementById('jenis_kayu').value;
        const varianSelect = document.getElementById('varian_kayu');
        const stockInfo = document.getElementById('stockInfo');
        
        if (jenisId) {
            // Show loading
            varianSelect.innerHTML = '<option value="">Loading...</option>';
            varianSelect.disabled = true;
            stockInfo.textContent = '';
            
            fetch(`../ajax/get_varians.php?jenis_id=${jenisId}&with_stock=1`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    varianSelect.innerHTML = '<option value="">-- Pilih Varian --</option>';
                    if (data.length > 0) {
                        data.forEach(variant => {
                            varianSelect.innerHTML += `<option value="${variant.id}">${variant.nama_varian} - ${variant.deskripsi} (Stok: ${variant.stok})</option>`;
                        });
                        varianSelect.disabled = false;
                        
                        // Add change event to show stock
                        varianSelect.onchange = function() {
                            const selectedId = this.value;
                            if (selectedId) {
                                const variant = data.find(v => v.id == selectedId);
                                if (variant) {
                                    stockInfo.textContent = `Stok tersedia: ${variant.stok}`;
                                    stockInfo.className = variant.stok > 10 ? 'text-success' : 
                                                          variant.stok > 0 ? 'text-warning' : 'text-danger';
                                }
                            } else {
                                stockInfo.textContent = '';
                            }
                        };
                    } else {
                        varianSelect.innerHTML = '<option value="">Tidak ada varian dengan stok</option>';
                        varianSelect.disabled = true;
                        stockInfo.textContent = 'Tidak ada stok tersedia';
                        stockInfo.className = 'text-danger';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    varianSelect.innerHTML = '<option value="">Error loading data</option>';
                    varianSelect.disabled = true;
                    stockInfo.textContent = 'Gagal memuat data';
                    stockInfo.className = 'text-danger';
                });
        } else {
            varianSelect.innerHTML = '<option value="">-- Pilih Varian --</option>';
            varianSelect.disabled = true;
            stockInfo.textContent = '';
        }
    }
    
    function resetProductForm() {
        document.getElementById('jenis_kayu').value = '';
        document.getElementById('varian_kayu').innerHTML = '<option value="">-- Pilih Varian --</option>';
        document.getElementById('varian_kayu').disabled = true;
        document.getElementById('stockInfo').textContent = '';
        document.getElementById('jumlahInput').value = '1';
        document.getElementById('catatanInput').value = '';
    }
    
    function setRemoveIndex(index) {
        document.getElementById('removeIndexInput').value = index;
    }
    
    // Update current form data when inputs change
    document.getElementById('tanggalInput').addEventListener('change', function() {
        currentFormData.tanggal = this.value;
        updateDisplay();
    });
    
    document.getElementById('customerSelect').addEventListener('change', function() {
        currentFormData.customer_id = this.value;
        const selectedOption = this.options[this.selectedIndex];
        currentFormData.customer_text = selectedOption.text || 'Belum dipilih';
        updateDisplay();
    });
    
    document.getElementById('keteranganInput').addEventListener('input', function() {
        currentFormData.keterangan = this.value;
    });
    
    function updateDisplay() {
        // Update display in summary
        document.getElementById('currentDateDisplay').textContent = formatDate(currentFormData.tanggal);
        document.getElementById('currentCustomerDisplay').textContent = currentFormData.customer_text;
        
        // Update modal display
        document.getElementById('modalTanggal').textContent = formatDate(currentFormData.tanggal);
        document.getElementById('modalCustomer').textContent = currentFormData.customer_text;
        document.getElementById('modalKeterangan').textContent = currentFormData.keterangan || '-';
        document.getElementById('modalTotalProduk').textContent = currentFormData.total_produk;
        document.getElementById('modalTotalJumlah').textContent = currentFormData.total_jumlah.toLocaleString();
    }
    
    function formatDate(dateString) {
        if (!dateString) return 'Belum dipilih';
        const date = new Date(dateString);
        return date.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: '2-digit',
            year: 'numeric'
        });
    }
    
    function validateAndShowModal() {
        const customerSelect = document.getElementById('customerSelect');
        const tanggalInput = document.getElementById('tanggalInput');
        
        // Validation
        if (!customerSelect.value) {
            alert('Pilih customer terlebih dahulu!');
            customerSelect.focus();
            return false;
        }
        
        if (!tanggalInput.value) {
            alert('Pilih tanggal transaksi!');
            tanggalInput.focus();
            return false;
        }
        
        // Update current data from form
        currentFormData.tanggal = tanggalInput.value;
        currentFormData.customer_id = customerSelect.value;
        const selectedOption = customerSelect.options[customerSelect.selectedIndex];
        currentFormData.customer_text = selectedOption.text || 'Belum dipilih';
        currentFormData.keterangan = document.getElementById('keteranganInput').value;
        
        // Update modal content
        updateDisplay();
        
        // Show modal
        const modal = new bootstrap.Modal(document.getElementById('confirmModal'));
        modal.show();
        
        return false;
    }
    
    function submitTransaction() {
        // Set the hidden input to indicate save transaction
        document.getElementById('saveTransactionInput').value = '1';
        
        // Submit the form
        document.getElementById('transactionForm').submit();
    }
    
    // Initialize
    document.addEventListener('DOMContentLoaded', function() {
        // Set initial display
        updateDisplay();
        
        // Initialize current data from form
        const customerSelect = document.getElementById('customerSelect');
        if (customerSelect.value) {
            const selectedOption = customerSelect.options[customerSelect.selectedIndex];
            currentFormData.customer_text = selectedOption.text || 'Belum dipilih';
            currentFormData.customer_id = customerSelect.value;
        }
        
        currentFormData.keterangan = document.getElementById('keteranganInput').value;
        
        updateDisplay();
    });
    </script>
</body>
</html>