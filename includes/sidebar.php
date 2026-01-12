<?php
// Function to check active menu
function isActive($page_name) {
    return basename($_SERVER['PHP_SELF']) == $page_name ? 'active' : '';
}
?>
<nav class="col-md-3 col-lg-2 d-md-block bg-dark sidebar collapse">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo isActive('dashboard.php'); ?>" href="dashboard.php">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
            </li>
            
            <!-- Barang Masuk Section -->
            <li class="nav-item">
                <a class="nav-link dropdown-toggle" data-bs-toggle="collapse" href="#masukCollapse" role="button">
                    <i class="bi bi-box-arrow-in-down"></i> Barang Masuk
                </a>
                <div class="collapse <?php echo (isActive('barang_masuk.php') || isActive('laporan_masuk.php')) ? 'show' : ''; ?>" id="masukCollapse">
                    <ul class="nav flex-column ms-3">
                        <li class="nav-item">
                            <a class="nav-link <?php echo isActive('barang_masuk.php'); ?>" href="barang_masuk.php">
                                <i class="bi bi-plus-circle"></i> Data Masuk
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo isActive('laporan_masuk.php'); ?>" href="laporan_masuk.php">
                                <i class="bi bi-file-earmark-text"></i> Laporan Masuk
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            
            <!-- Barang Keluar Section -->
            <li class="nav-item">
                <a class="nav-link dropdown-toggle" data-bs-toggle="collapse" href="#keluarCollapse" role="button">
                    <i class="bi bi-box-arrow-up"></i> Barang Keluar
                </a>
                <div class="collapse <?php echo (isActive('barang_keluar.php') || isActive('laporan_keluar.php')) ? 'show' : ''; ?>" id="keluarCollapse">
                    <ul class="nav flex-column ms-3">
                        <li class="nav-item">
                            <a class="nav-link <?php echo isActive('barang_keluar.php'); ?>" href="barang_keluar.php">
                                <i class="bi bi-dash-circle"></i> Data Keluar
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo isActive('laporan_keluar.php'); ?>" href="laporan_keluar.php">
                                <i class="bi bi-file-earmark-text"></i> Laporan Keluar
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
            
            <!-- Master Data Dropdown -->
            <li class="nav-item">
                <a class="nav-link dropdown-toggle" data-bs-toggle="collapse" href="#masterDataCollapse" role="button">
                    <i class="bi bi-gear"></i> Master Data
                </a>
                <div class="collapse <?php echo (isActive('master_data.php') || isActive('master_supplier.php') || isActive('master_customer.php')) ? 'show' : ''; ?>" id="masterDataCollapse">
                    <ul class="nav flex-column ms-3">
                        <li class="nav-item">
                            <a class="nav-link <?php echo isActive('master_data.php'); ?>" href="master_data.php">
                                <i class="bi bi-tree"></i> Data Kayu
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo isActive('master_supplier.php'); ?>" href="master_supplier.php">
                                <i class="bi bi-truck"></i> Data Supplier
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link <?php echo isActive('master_customer.php'); ?>" href="master_customer.php">
                                <i class="bi bi-people"></i> Data Customer
                            </a>
                        </li>
                    </ul>
                </div>
            </li>
        </ul>
        
        <!-- Quick Stats -->
        <div class="mt-4 p-3 bg-secondary text-white rounded">
            <h6 class="sidebar-heading d-flex justify-content-between align-items-center px-3 mb-1">
                <span>Quick Stats</span>
            </h6>
            <?php
            // Get quick stats
            require_once '../config/database.php';
            $total_stok = $conn->query("SELECT SUM(stok) as total FROM varian_kayu")->fetch_assoc()['total'];
            $total_produk = $conn->query("SELECT COUNT(*) as total FROM varian_kayu")->fetch_assoc()['total'];
            $low_stock = $conn->query("SELECT COUNT(*) as total FROM varian_kayu WHERE stok <= stok_minimum")->fetch_assoc()['total'];
            ?>
            <div class="px-3">
                <small><i class="bi bi-box"></i> Total Stok: <?php echo number_format($total_stok); ?></small><br>
                <small><i class="bi bi-grid"></i> Total Produk: <?php echo $total_produk; ?></small><br>
                <small><i class="bi bi-exclamation-triangle"></i> Stok Rendah: <?php echo $low_stock; ?></small>
            </div>
        </div>
    </div>
</nav>