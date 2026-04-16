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

$id_user = $_SESSION['id_user'];
$petugas = getPetugas($conn, $id_user);

// Ambil statistik hari ini
$hari_ini = date('Y-m-d');

// Total transaksi hari ini
$query_hari_ini = "SELECT COUNT(*) as total FROM tb_transaksi WHERE DATE(waktu_masuk) = '$hari_ini'";
$result_hari_ini = mysqli_query($conn, $query_hari_ini);
$total_hari_ini = mysqli_fetch_assoc($result_hari_ini)['total'];

// Kendaraan yang masih parkir (aktif)
$query_aktif = "SELECT COUNT(*) as total FROM tb_transaksi WHERE status = 'masuk'";
$result_aktif = mysqli_query($conn, $query_aktif);
$total_aktif = mysqli_fetch_assoc($result_aktif)['total'];

// Total slot tersedia
$query_tersedia = "SELECT SUM(kapasitas - terisi) as total FROM tb_area_parkir WHERE status = 'aktif'";
$result_tersedia = mysqli_query($conn, $query_tersedia);
$total_tersedia = mysqli_fetch_assoc($result_tersedia)['total'];
if ($total_tersedia === null) $total_tersedia = 0;

// Transaksi terakhir (5 data)
$query_terakhir = "SELECT t.*, jk.nama_jenis, ap.nama_area 
                   FROM tb_transaksi t
                   JOIN tb_jenis_kendaraan jk ON t.id_jenis_kendaraan = jk.id_jenis_kendaraan
                   JOIN tb_area_parkir ap ON t.id_area = ap.id_area
                   WHERE DATE(t.waktu_masuk) = '$hari_ini'
                   ORDER BY t.waktu_masuk DESC 
                   LIMIT 5";
$result_terakhir = mysqli_query($conn, $query_terakhir);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Petugas - Sistem Parkir</title>
    <link rel="stylesheet" href="../assets/css/petugas/style.css">
</head>
<body>
    <div class="navbar">
        <div class="logo">
            <h2>🚗 SISPARKIR</h2>
            <span>Petugas</span>
        </div>
        <div class="user-info">
            <div class="user-detail">
                <div class="user-name"><?= $petugas['nama_lengkap'] ?></div>
                <div class="user-role"><?= ucfirst($petugas['role']) ?></div>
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
                <h3>Selamat Datang, <?= explode(' ', $petugas['nama_lengkap'])[0] ?>! 👋</h3>
                <p>Siap melayani pelanggan parkir hari ini. Gunakan menu di bawah untuk memulai.</p>
            </div>
            <div class="date-box">
                <div class="date-day"><?= date('d') ?></div>
                <div class="date-month"><?= date('M Y') ?></div>
            </div>
        </div>
        
        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon hari-ini">📊</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $total_hari_ini ?></div>
                    <div class="stat-label">Transaksi Hari Ini</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon aktif">🚘</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $total_aktif ?></div>
                    <div class="stat-label">Kendaraan Parkir</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon tersedia">🅿️</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $total_tersedia ?></div>
                    <div class="stat-label">Slot Tersedia</div>
                </div>
            </div>
        </div>
        
        <!-- Menu Grid -->
        <div class="menu-grid">
            <a href="parkir_masuk.php" class="menu-card masuk">
                <div class="menu-icon">🎟️</div>
                <div class="menu-title">Parkir Masuk</div>
                <div class="menu-desc">Cetak struk untuk kendaraan baru</div>
                <div class="menu-badge">Klik untuk memulai →</div>
            </a>
            
            <a href="parkir_keluar.php" class="menu-card keluar">
                <div class="menu-icon">💳</div>
                <div class="menu-title">Parkir Keluar</div>
                <div class="menu-desc">Proses pembayaran kendaraan</div>
                <div class="menu-badge">Klik untuk memulai →</div>
            </a>
        </div>
        
        <!-- Recent Transactions -->
        <div class="table-card">
            <div class="table-header">
                <h3>📋 Transaksi <span>Hari Ini</span></h3>
            </div>
            
            <table>
                <thead>
                    <tr>
                        <th>ID Parkir</th>
                        <th>Jenis</th>
                        <th>Area</th>
                        <th>Ciri-ciri</th>
                        <th>Waktu Masuk</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($result_terakhir) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($result_terakhir)): ?>
                        <tr>
                            <td><strong><?= $row['id_parkir'] ?></strong></td>
                            <td><?= $row['nama_jenis'] ?></td>
                            <td><?= $row['nama_area'] ?></td>
                            <td><?= substr($row['ciri_ciri'], 0, 30) ?>...</td>
                            <td><?= date('H:i', strtotime($row['waktu_masuk'])) ?></td>
                            <td>
                                <?php if($row['status'] == 'masuk'): ?>
                                    <span class="status-badge status-masuk">Parkir</span>
                                <?php else: ?>
                                    <span class="status-badge status-selesai">Selesai</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="no-data">Belum ada transaksi hari ini</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <div class="footer">
            <p>© 2024 Sistem Parkir. All rights reserved.</p>
        </div>
    </div>
</body>
</html>