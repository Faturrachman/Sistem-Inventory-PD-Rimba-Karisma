<nav class="navbar navbar-expand-lg navbar-dark bg-dark fixed-top">
    <div class="container-fluid">
        <a class="navbar-brand" href="dashboard.php">
            <i class="bi bi-house-door"></i> SISTEM INFORMASI INVENTORY PD RIMBA KARISMA
        </a>
        <div class="d-flex align-items-center">
            <span class="text-white me-3">Halo, <?php echo $_SESSION['nama_lengkap']; ?></span>
            <a href="../logout.php" class="btn btn-outline-light btn-sm">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </div>
</nav>