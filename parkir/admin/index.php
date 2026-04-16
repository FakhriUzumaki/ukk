<?php
session_start();
require_once '../koneksi.php';

// Cek login admin
if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit();
}

$id_user = $_SESSION['id_user'];
$nama_admin = $_SESSION['nama'];

// Ambil statistik untuk dashboard
$total_petugas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role='petugas'"))['total'];
$total_kendaraan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_jenis_kendaraan"))['total'];
$total_area = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_area_parkir"))['total'];
$total_transaksi_hari_ini = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_transaksi WHERE DATE(waktu_masuk) = CURDATE()"))['total'];
$total_pendapatan_hari_ini = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(total_bayar), 0) as total FROM tb_transaksi WHERE DATE(waktu_keluar) = CURDATE() AND status='selesai'"))['total'];
$parkir_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_transaksi WHERE status='masuk'"))['total'];

// Log aktivitas untuk melihat akses ke dashboard
logAktivitas($conn, $id_user, "Mengakses dashboard admin", 'other');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem Parkir</title>
    <link rel="stylesheet" href="../assets/css/admin/style.css">
</head>
<body>
    <div class="navbar">
        <div class="logo">
            <h2>👑 SISPARKIR</h2>
            <span>Admin Panel</span>
        </div>
        <div class="user-info">
            <div class="user-detail">
                <div class="user-name"><?= htmlspecialchars($nama_admin) ?></div>
                <div class="user-role">Administrator</div>
            </div>
            <a href="logout.php" class="logout-btn">
                <span>🚪</span> Logout
            </a>
        </div>
    </div>
    
    <div class="container">
        <!-- Welcome Card -->
        <div class="welcome-card">
            <div class="welcome-text">
                <h3>Selamat Datang, <?= htmlspecialchars(explode(' ', $nama_admin)[0]) ?>! 👋</h3>
                <p>Kelola seluruh data dan monitor aktivitas sistem parkir.</p>
            </div>
            <div class="date-box">
                <div class="date-day"><?= date('d') ?></div>
                <div class="date-month"><?= date('F Y') ?></div>
            </div>
        </div>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">👥</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $total_petugas ?></div>
                    <div class="stat-label">Total Petugas</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon green">🚗</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $total_kendaraan ?></div>
                    <div class="stat-label">Jenis Kendaraan</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon orange">📍</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $total_area ?></div>
                    <div class="stat-label">Area Parkir</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon purple">📊</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $total_transaksi_hari_ini ?></div>
                    <div class="stat-label">Transaksi Hari Ini</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon red">💰</div>
                <div class="stat-detail">
                    <div class="stat-value">Rp <?= number_format($total_pendapatan_hari_ini, 0, ',', '.') ?></div>
                    <div class="stat-label">Pendapatan Hari Ini</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon teal">🅿️</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $parkir_aktif ?></div>
                    <div class="stat-label">Parkir Aktif</div>
                </div>
            </div>
        </div>
        
        <!-- Menu Cards -->
        <div class="menu-grid">
            <a href="data_kendaraan.php" class="menu-card">
                <div class="menu-icon">🚗</div>
                <div class="menu-title">Data Kendaraan</div>
                <div class="menu-desc">Kelola jenis kendaraan yang terdaftar dalam sistem</div>
            </a>
            
            <a href="data_area.php" class="menu-card">
                <div class="menu-icon">📍</div>
                <div class="menu-title">Data Area Parkir</div>
                <div class="menu-desc">Kelola area parkir dan kapasitas tersedia</div>
            </a>
            
            <a href="data_user.php" class="menu-card">
                <div class="menu-icon">👥</div>
                <div class="menu-title">Data User</div>
                <div class="menu-desc">Kelola akun petugas dan admin</div>
            </a>
            
            <a href="data_tarif.php" class="menu-card">
                <div class="menu-icon">💰</div>
                <div class="menu-title">Data Tarif</div>
                <div class="menu-desc">Atur tarif parkir per jam</div>
            </a>
            
            <a href="log_aktivitas.php" class="menu-card">
                <div class="menu-icon">📋</div>
                <div class="menu-title">Log Aktivitas</div>
                <div class="menu-desc">Monitor semua aktivitas pengguna</div>
            </a>
            
            <a href="laporan.php" class="menu-card">
                <div class="menu-icon">📊</div>
                <div class="menu-title">Laporan</div>
                <div class="menu-desc">Lihat laporan transaksi parkir</div>
            </a>
        </div>
        
        <!-- Footer -->
        <div class="footer">
            <p>© 2024 Sistem Parkir - Admin Panel. All rights reserved.</p>
        </div>
    </div>
</body>
</html>