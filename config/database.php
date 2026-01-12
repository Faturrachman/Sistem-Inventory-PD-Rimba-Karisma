<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'inventory_kayu');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Set charset to utf8
$conn->set_charset("utf8mb4");

// Function to check if user is logged in
function checkLogin()
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: ../login.php');
        exit();
    }
}

// Function to generate transaction number
function generateNoTransaksi($conn, $prefix)
{
    $current_month = date('m');
    $current_year = date('Y');
    
    if ($prefix == 'BM') {
        $table = 'barang_masuk';
    } else {
        $table = 'barang_keluar';
    }
    
    $query = "SELECT MAX(no_transaksi) as last_no 
              FROM $table 
              WHERE no_transaksi LIKE '$prefix-%/$current_month-$current_year'";
    
    $result = $conn->query($query);
    $row = $result->fetch_assoc();
    
    if ($row['last_no']) {
        $parts = explode('-', $row['last_no']);
        $last_num = isset($parts[1]) ? intval(explode('/', $parts[1])[0]) : 0;
        $new_num = str_pad($last_num + 1, 3, '0', STR_PAD_LEFT);
    } else {
        $new_num = '001';
    }
    
    return "$prefix-$new_num/$current_month-$current_year";
}
?>