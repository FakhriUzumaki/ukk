<?php
session_start();
require_once '../koneksi.php';

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    exit;
}

$id_area = isset($_GET['id']) ? mysqli_real_escape_string($conn, $_GET['id']) : 0;

$query = mysqli_query($conn, "SELECT id_jenis_kendaraan FROM tb_area_jenis_kendaraan WHERE id_area = '$id_area'");
$data = [];
while($row = mysqli_fetch_assoc($query)) {
    $data[] = $row['id_jenis_kendaraan'];
}

header('Content-Type: application/json');
echo json_encode($data);
?>