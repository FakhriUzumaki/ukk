<?php
session_start();
require_once '../koneksi.php';

// Cek login petugas
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'petugas') {
    echo json_encode([]);
    exit;
}

$id_jenis = isset($_GET['id_jenis']) ? mysqli_real_escape_string($conn, $_GET['id_jenis']) : 0;

if ($id_jenis == 0) {
    echo json_encode([]);
    exit;
}

// Query ambil area yang mengizinkan jenis kendaraan ini
$query = "SELECT a.* FROM tb_area_parkir a 
          WHERE a.status = 'aktif' 
          AND (
              -- Area yang tidak memiliki aturan khusus (semua jenis diperbolehkan)
              NOT EXISTS (SELECT 1 FROM tb_area_jenis_kendaraan WHERE id_area = a.id_area)
              OR 
              -- Area yang memiliki aturan dan mengizinkan jenis ini
              EXISTS (SELECT 1 FROM tb_area_jenis_kendaraan WHERE id_area = a.id_area AND id_jenis_kendaraan = '$id_jenis')
          )
          ORDER BY a.kode_area";

$result = mysqli_query($conn, $query);

$data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $data[] = [
        'id_area' => $row['id_area'],
        'kode_area' => $row['kode_area'],
        'nama_area' => $row['nama_area'],
        'kapasitas' => $row['kapasitas'],
        'terisi' => $row['terisi']
    ];
}

header('Content-Type: application/json');
echo json_encode($data);
?>