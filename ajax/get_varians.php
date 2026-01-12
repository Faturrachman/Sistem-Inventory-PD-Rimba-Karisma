<?php
require_once '../config/database.php';

header('Content-Type: application/json');

// Check if jenis_id is provided
if (!isset($_GET['jenis_id'])) {
    echo json_encode(['error' => 'jenis_id required']);
    exit();
}

$jenis_id = intval($_GET['jenis_id']);
$with_stock = isset($_GET['with_stock']) ? $_GET['with_stock'] : 0;

// Validate jenis_id
if ($jenis_id <= 0) {
    echo json_encode([]);
    exit();
}

// Build query
$query = "SELECT * FROM varian_kayu WHERE jenis_kayu_id = ?";
if ($with_stock) {
    $query .= " AND stok > 0";
}
$query .= " ORDER BY nama_varian";

$stmt = $conn->prepare($query);
if (!$stmt) {
    echo json_encode(['error' => 'Database error']);
    exit();
}

$stmt->bind_param("i", $jenis_id);
$stmt->execute();
$result = $stmt->get_result();

$variants = [];
while ($row = $result->fetch_assoc()) {
    $variants[] = $row;
}

echo json_encode($variants);

$stmt->close();
$conn->close();
?>