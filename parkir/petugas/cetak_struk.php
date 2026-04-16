<?php
// Aktifkan error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../koneksi.php';

// Cek login
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'petugas') {
    header("Location: login.php");
    exit();
}

// Cek parameter ID
if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id_parkir = mysqli_real_escape_string($conn, $_GET['id']);

// Ambil data transaksi
$query = "SELECT t.*, jk.nama_jenis, ap.nama_area, ap.kode_area, u.nama_lengkap as nama_petugas
          FROM tb_transaksi t
          JOIN tb_jenis_kendaraan jk ON t.id_jenis_kendaraan = jk.id_jenis_kendaraan
          JOIN tb_area_parkir ap ON t.id_area = ap.id_area
          JOIN users u ON t.id_user_masuk = u.id_user
          WHERE t.id_parkir = '$id_parkir'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    header("Location: index.php");
    exit();
}

$data = mysqli_fetch_assoc($result);

// Catat log cetak
logAktivitas($conn, $_SESSION['id_user'], "Mencetak struk parkir $id_parkir", 'cetak');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Struk Parkir</title>
    <link rel="stylesheet" href="../assets/css/petugas/ctk_struk.css">
</head>
<body>
    <div class="struk-container">
        <div class="struk" id="struk">
            <!-- Header -->
            <div class="header">
                <h1>SISTEM PARKIR</h1>
                <p>Jl. Merdeka No. 123, Jakarta</p>
                <p>Telp: (021) 555-0123</p>
            </div>
            
            <!-- ID Parkir Besar -->
            <div class="id-parkir">
                <div class="label">ID PARKIR</div>
                <div class="value"><?= $data['id_parkir'] ?></div>
            </div>
            
            <!-- Info Kendaraan -->
            <div class="info-section">
                <div class="info-row">
                    <span class="info-label">Jenis Kendaraan</span>
                    <span class="info-value"><?= $data['nama_jenis'] ?></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Area Parkir</span>
                    <span class="info-value"><?= $data['kode_area'] ?> - <?= $data['nama_area'] ?></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Tanggal Masuk</span>
                    <span class="info-value"><?= date('d/m/Y', strtotime($data['waktu_masuk'])) ?></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Waktu Masuk</span>
                    <span class="info-value"><?= date('H:i:s', strtotime($data['waktu_masuk'])) ?></span>
                </div>
                
                <div class="info-row">
                    <span class="info-label">Petugas</span>
                    <span class="info-value"><?= $data['nama_petugas'] ?></span>
                </div>
            </div>
            
            <!-- Ciri-ciri -->
            <div class="ciri-ciri">
                <span class="label">📝 Ciri-ciri Kendaraan:</span>
                <div class="text"><?= $data['ciri_ciri'] ?></div>
            </div>
            
            <!-- Footer -->
            <div class="footer">
                <p>Simpan struk ini untuk pembayaran</p>
                <p>Parkir hilang/rusak ganti rugi 5x lipat</p>
                <div class="thanks">TERIMA KASIH</div>
            </div>
        </div>
        
        <!-- Action Buttons (Tidak ikut print) -->
        <div class="action-buttons no-print">
            <button onclick="window.print()" class="btn btn-print">
                🖨️ Cetak Struk
            </button>
            <a href="parkir_masuk.php" class="btn btn-back">
                ← Input Lagi
            </a>
        </div>
        
        <div style="text-align: center; margin-top: 15px;" class="no-print">
            <a href="index.php" style="color: #666; text-decoration: none;">Kembali ke Dashboard</a>
        </div>
    </div>
    
<script src="../assets/js/petugas/cetak_struk.js"></script>
</body>
</html>