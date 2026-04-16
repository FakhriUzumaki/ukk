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

// Pagination
$limit = 20;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter
$filter_tanggal = isset($_GET['tanggal']) ? $_GET['tanggal'] : '';
$filter_user = isset($_GET['user']) ? (int)$_GET['user'] : '';
$filter_tipe = isset($_GET['tipe']) ? $_GET['tipe'] : '';

// Query untuk total data
$where = [];
if ($filter_tanggal) {
    $where[] = "DATE(l.created_at) = '$filter_tanggal'";
}
if ($filter_user) {
    $where[] = "l.id_user = '$filter_user'";
}
if ($filter_tipe) {
    $where[] = "l.tipe = '$filter_tipe'";
}

$where_clause = $where ? "WHERE " . implode(" AND ", $where) : "";

$total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_log_aktivitas l $where_clause"))['total'];
$total_pages = ceil($total / $limit);

// Ambil data log dengan join ke users
$query = "SELECT l.*, u.username, u.nama_lengkap 
          FROM tb_log_aktivitas l
          LEFT JOIN users u ON l.id_user = u.id_user
          $where_clause
          ORDER BY l.created_at DESC
          LIMIT $offset, $limit";
$data_log = mysqli_query($conn, $query);

// Ambil daftar user untuk filter
$users = mysqli_query($conn, "SELECT id_user, username, nama_lengkap FROM users ORDER BY username");

// Ambil statistik
$total_hari_ini = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_log_aktivitas WHERE DATE(created_at) = CURDATE()"))['total'];
$total_login = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_log_aktivitas WHERE tipe='login' AND DATE(created_at) = CURDATE()"))['total'];
$total_transaksi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_log_aktivitas WHERE tipe='transaksi' AND DATE(created_at) = CURDATE()"))['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Aktivitas - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin/log.css">
</head>
<body>
    <div class="navbar">
        <div class="logo">
            <h2>👑 SISPARKIR</h2>
            <a href="index.php" class="back-btn">
                <span>←</span> Dashboard
            </a>
        </div>
        <div class="user-info">
            <span class="user-name"><?= $nama_admin ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="page-title">
            <h1>📋 Log Aktivitas</h1>
            <p>Monitor semua aktivitas yang terjadi di sistem</p>
        </div>
        
        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">📊</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $total_hari_ini ?></div>
                    <div class="stat-label">Aktivitas Hari Ini</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon green">🔐</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $total_login ?></div>
                    <div class="stat-label">Login Hari Ini</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon orange">💰</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $total_transaksi ?></div>
                    <div class="stat-label">Transaksi Hari Ini</div>
                </div>
            </div>
        </div>
        
        <!-- Filter -->
        <div class="card">
            <h3 style="margin-bottom: 15px;">🔍 Filter Log</h3>
            <div class="filter-card">
                <form method="GET" class="filter-form">
                    <div class="filter-group">
                        <label>Tanggal</label>
                        <input type="date" name="tanggal" class="filter-control" value="<?= $filter_tanggal ?>">
                    </div>
                    
                    <div class="filter-group">
                        <label>User</label>
                        <select name="user" class="filter-control">
                            <option value="">Semua User</option>
                            <?php while($user = mysqli_fetch_assoc($users)): ?>
                            <option value="<?= $user['id_user'] ?>" <?= $filter_user == $user['id_user'] ? 'selected' : '' ?>>
                                <?= $user['username'] ?> - <?= $user['nama_lengkap'] ?>
                            </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    
                    <div class="filter-group">
                        <label>Tipe</label>
                        <select name="tipe" class="filter-control">
                            <option value="">Semua Tipe</option>
                            <option value="login" <?= $filter_tipe == 'login' ? 'selected' : '' ?>>Login</option>
                            <option value="logout" <?= $filter_tipe == 'logout' ? 'selected' : '' ?>>Logout</option>
                            <option value="tambah" <?= $filter_tipe == 'tambah' ? 'selected' : '' ?>>Tambah</option>
                            <option value="edit" <?= $filter_tipe == 'edit' ? 'selected' : '' ?>>Edit</option>
                            <option value="hapus" <?= $filter_tipe == 'hapus' ? 'selected' : '' ?>>Hapus</option>
                            <option value="transaksi" <?= $filter_tipe == 'transaksi' ? 'selected' : '' ?>>Transaksi</option>
                            <option value="cetak" <?= $filter_tipe == 'cetak' ? 'selected' : '' ?>>Cetak</option>
                        </select>
                    </div>
                    
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" class="btn-filter">Filter</button>
                        <a href="log_aktivitas.php" class="btn-reset">Reset</a>
                    </div>
                </form>
            </div>
            
            <!-- Tabel Log -->
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>User</th>
                        <th>Aktivitas</th>
                        <th>Tipe</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($data_log) > 0): ?>
                        <?php while($row = mysqli_fetch_assoc($data_log)): ?>
                        <tr>
                            <td>
                                <?= date('d/m/Y H:i:s', strtotime($row['created_at'])) ?>
                                <div class="log-time"><?= time_elapsed_string($row['created_at']) ?></div>
                            </td>
                            <td>
                                <?php if($row['username']): ?>
                                    <span class="log-user"><?= $row['username'] ?></span>
                                    <div style="font-size: 11px; color: #666;"><?= $row['nama_lengkap'] ?></div>
                                <?php else: ?>
                                    <em style="color: #999;">System</em>
                                <?php endif; ?>
                            </td>
                            <td><?= $row['aktivitas'] ?></td>
                            <td>
                                <span class="tipe-badge tipe-<?= $row['tipe'] ?>">
                                    <?= ucfirst($row['tipe']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="ip-address"><?= $row['ip_address'] ?: '-' ?></span>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="no-data">Tidak ada data log</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <!-- Pagination -->
            <?php if($total_pages > 1): ?>
            <div class="pagination">
                <?php if($page > 1): ?>
                    <a href="?page=<?= $page-1 ?>&tanggal=<?= $filter_tanggal ?>&user=<?= $filter_user ?>&tipe=<?= $filter_tipe ?>" class="page-link">«</a>
                <?php endif; ?>
                
                <?php for($i = 1; $i <= $total_pages; $i++): ?>
                    <a href="?page=<?= $i ?>&tanggal=<?= $filter_tanggal ?>&user=<?= $filter_user ?>&tipe=<?= $filter_tipe ?>" 
                       class="page-link <?= $i == $page ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
                
                <?php if($page < $total_pages): ?>
                    <a href="?page=<?= $page+1 ?>&tanggal=<?= $filter_tanggal ?>&user=<?= $filter_user ?>&tipe=<?= $filter_tipe ?>" class="page-link">»</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            
            <div style="margin-top: 15px; text-align: right; color: #666; font-size: 13px;">
                Total <?= $total ?> aktivitas tercatat
            </div>
        </div>
    </div>
</body>
</html>

<?php
// Fungsi untuk waktu relatif
function time_elapsed_string($datetime, $full = false) {
    $now = new DateTime;
    $ago = new DateTime($datetime);
    $diff = $now->diff($ago);

    $diff->w = floor($diff->d / 7);
    $diff->d -= $diff->w * 7;

    $string = array(
        'y' => 'tahun',
        'm' => 'bulan',
        'w' => 'minggu',
        'd' => 'hari',
        'h' => 'jam',
        'i' => 'menit',
        's' => 'detik',
    );
    foreach ($string as $k => &$v) {
        if ($diff->$k) {
            $v = $diff->$k . ' ' . $v . ($diff->$k > 1 ? '' : '');
        } else {
            unset($string[$k]);
        }
    }

    if (!$full) $string = array_slice($string, 0, 1);
    return $string ? implode(', ', $string) . ' yang lalu' : 'baru saja';
}
?>