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

$message = '';
$message_type = '';

// PROSES TAMBAH DATA
if (isset($_POST['tambah'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = md5($_POST['password']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $no_telp = mysqli_real_escape_string($conn, $_POST['no_telp']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    
    // Cek username sudah ada atau belum
    $cek_username = mysqli_query($conn, "SELECT username FROM users WHERE username='$username'");
    if (mysqli_num_rows($cek_username) > 0) {
        $message = "Username sudah digunakan!";
        $message_type = "error";
    } 
    // Cek email sudah ada atau belum (jika diisi)
    elseif (!empty($email)) {
        $cek_email = mysqli_query($conn, "SELECT email FROM users WHERE email='$email'");
        if (mysqli_num_rows($cek_email) > 0) {
            $message = "Email sudah digunakan!";
            $message_type = "error";
        } else {
            $query = "INSERT INTO users (username, password, nama_lengkap, role, no_telp, email, alamat) 
                      VALUES ('$username', '$password', '$nama_lengkap', '$role', '$no_telp', '$email', '$alamat')";
            
            if (mysqli_query($conn, $query)) {
                logAktivitas($conn, $id_user, "Menambah user baru: $username ($role)", 'tambah');
                $message = "User berhasil ditambahkan!";
                $message_type = "success";
            } else {
                $message = "Gagal menambah data: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    } else {
        $query = "INSERT INTO users (username, password, nama_lengkap, role, no_telp, email, alamat) 
                  VALUES ('$username', '$password', '$nama_lengkap', '$role', '$no_telp', '$email', '$alamat')";
        
        if (mysqli_query($conn, $query)) {
            logAktivitas($conn, $id_user, "Menambah user baru: $username ($role)", 'tambah');
            $message = "User berhasil ditambahkan!";
            $message_type = "success";
        } else {
            $message = "Gagal menambah data: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

// PROSES EDIT DATA
if (isset($_POST['edit'])) {
    $id_user_edit = mysqli_real_escape_string($conn, $_POST['id_user']);
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $nama_lengkap = mysqli_real_escape_string($conn, $_POST['nama_lengkap']);
    $role = mysqli_real_escape_string($conn, $_POST['role']);
    $no_telp = mysqli_real_escape_string($conn, $_POST['no_telp']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    
    // Cek username sudah ada atau belum (kecuali dirinya sendiri)
    $cek_username = mysqli_query($conn, "SELECT username FROM users WHERE username='$username' AND id_user != '$id_user_edit'");
    if (mysqli_num_rows($cek_username) > 0) {
        $message = "Username sudah digunakan!";
        $message_type = "error";
    } 
    // Cek email sudah ada atau belum (kecuali dirinya sendiri)
    elseif (!empty($email)) {
        $cek_email = mysqli_query($conn, "SELECT email FROM users WHERE email='$email' AND id_user != '$id_user_edit'");
        if (mysqli_num_rows($cek_email) > 0) {
            $message = "Email sudah digunakan!";
            $message_type = "error";
        } else {
            // Jika ada password baru
            if (!empty($_POST['password_new'])) {
                $password = md5($_POST['password_new']);
                $query = "UPDATE users SET 
                          username='$username', 
                          password='$password', 
                          nama_lengkap='$nama_lengkap', 
                          role='$role', 
                          no_telp='$no_telp', 
                          email='$email', 
                          alamat='$alamat' 
                          WHERE id_user='$id_user_edit'";
            } else {
                $query = "UPDATE users SET 
                          username='$username', 
                          nama_lengkap='$nama_lengkap', 
                          role='$role', 
                          no_telp='$no_telp', 
                          email='$email', 
                          alamat='$alamat' 
                          WHERE id_user='$id_user_edit'";
            }
            
            if (mysqli_query($conn, $query)) {
                logAktivitas($conn, $id_user, "Mengedit user: $username", 'edit');
                $message = "User berhasil diupdate!";
                $message_type = "success";
            } else {
                $message = "Gagal mengupdate data: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    } else {
        // Jika ada password baru
        if (!empty($_POST['password_new'])) {
            $password = md5($_POST['password_new']);
            $query = "UPDATE users SET 
                      username='$username', 
                      password='$password', 
                      nama_lengkap='$nama_lengkap', 
                      role='$role', 
                      no_telp='$no_telp', 
                      email='$email', 
                      alamat='$alamat' 
                      WHERE id_user='$id_user_edit'";
        } else {
            $query = "UPDATE users SET 
                      username='$username', 
                      nama_lengkap='$nama_lengkap', 
                      role='$role', 
                      no_telp='$no_telp', 
                      email='$email', 
                      alamat='$alamat' 
                      WHERE id_user='$id_user_edit'";
        }
        
        if (mysqli_query($conn, $query)) {
            logAktivitas($conn, $id_user, "Mengedit user: $username", 'edit');
            $message = "User berhasil diupdate!";
            $message_type = "success";
        } else {
            $message = "Gagal mengupdate data: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

// PROSES HAPUS DATA (DENGAN CASCADE - LANGSUNG HAPUS)
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    // Cek jangan sampai menghapus diri sendiri
    if ($id == $id_user) {
        $message = "Tidak bisa menghapus akun sendiri!";
        $message_type = "error";
    } else {
        // Ambil username untuk log
        $cek = mysqli_query($conn, "SELECT username, nama_lengkap FROM users WHERE id_user='$id'");
        $data = mysqli_fetch_assoc($cek);
        $username = $data['username'];
        $nama = $data['nama_lengkap'];
        
        // Hitung data terkait untuk info
        $cek_masuk = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_user_masuk='$id'");
        $masuk = mysqli_fetch_assoc($cek_masuk);
        $cek_keluar = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_user_keluar='$id'");
        $keluar = mysqli_fetch_assoc($cek_keluar);
        $cek_log = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_log_aktivitas WHERE id_user='$id'");
        $log = mysqli_fetch_assoc($cek_log);
        
        $total_terkait = $masuk['total'] + $keluar['total'] + $log['total'];
        
        if ($total_terkait > 0) {
            $message = "User \"$username\" memiliki $total_terkait data terkait (Transaksi masuk: $masuk[total], Transaksi keluar: $keluar[total], Log: $log[total]). ";
            $message .= "Data tersebut akan ikut terhapus karena sistem menggunakan CASCADE DELETE.";
            $message_type = "warning";
            
            // Simpan di session untuk konfirmasi kedua
            $_SESSION['confirm_hapus_user'] = $id;
        } else {
            // Langsung hapus
            $query = "DELETE FROM users WHERE id_user='$id'";
            
            if (mysqli_query($conn, $query)) {
                logAktivitas($conn, $id_user, "Menghapus user: $username", 'hapus');
                $message = "User $username berhasil dihapus!";
                $message_type = "success";
            } else {
                $message = "Gagal menghapus data: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    }
}

// Konfirmasi hapus dengan cascade
if (isset($_GET['confirm_hapus']) && isset($_SESSION['confirm_hapus_user'])) {
    $id = $_SESSION['confirm_hapus_user'];
    unset($_SESSION['confirm_hapus_user']);
    
    $cek = mysqli_query($conn, "SELECT username, nama_lengkap FROM users WHERE id_user='$id'");
    $data = mysqli_fetch_assoc($cek);
    $username = $data['username'];
    $nama = $data['nama_lengkap'];
    
    $query = "DELETE FROM users WHERE id_user='$id'";
    
    if (mysqli_query($conn, $query)) {
        logAktivitas($conn, $id_user, "Menghapus user: $username beserta semua data terkait (CASCADE)", 'hapus');
        $message = "User $username dan semua data terkait berhasil dihapus!";
        $message_type = "success";
    } else {
        $message = "Gagal menghapus data: " . mysqli_error($conn);
        $message_type = "error";
    }
}

// PROSES RESET PASSWORD
if (isset($_GET['reset_password'])) {
    $id = mysqli_real_escape_string($conn, $_GET['reset_password']);
    
    // Reset password ke default (admin123)
    $password_default = md5('admin123');
    
    $query = "UPDATE users SET password='$password_default' WHERE id_user='$id'";
    
    if (mysqli_query($conn, $query)) {
        logAktivitas($conn, $id_user, "Reset password user ID: $id", 'edit');
        $message = "Password berhasil direset ke 'admin123'!";
        $message_type = "success";
    } else {
        $message = "Gagal reset password: " . mysqli_error($conn);
        $message_type = "error";
    }
}

// Ambil semua data user
$data_user = mysqli_query($conn, "SELECT * FROM users ORDER BY 
                                   CASE 
                                       WHEN id_user = '$id_user' THEN 0 
                                       WHEN role = 'admin' THEN 1 
                                       ELSE 2 
                                   END, 
                                   username");

// Hitung statistik
$total_user = mysqli_num_rows($data_user);
$total_admin = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role='admin'"))['total'];
$total_petugas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role='petugas'"))['total'];
$user_baru = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"))['total'];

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
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data User - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin/data_user.css">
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
            <h1>👥 Data User</h1>
            <p>Kelola admin dan petugas parkir</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?= $message_type ?>">
                <span><?= 
                    $message_type == 'success' ? '✅' : 
                    ($message_type == 'warning' ? '⚠️' : '❌') 
                ?></span>
                <span><?= $message ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['confirm_hapus_user'])): ?>
            <div class="warning-box">
                <strong>⚠️ PERHATIAN!</strong><br>
                User ini memiliki data terkait (transaksi dan log aktivitas). Menghapus user ini akan menghapus SEMUA data terkait karena sistem menggunakan ON DELETE CASCADE.
                <div style="margin-top: 15px;">
                    <a href="?confirm_hapus=1" class="btn-hapus-all" onclick="return confirm('YAKIN ingin menghapus SEMUA data terkait?')">
                        🗑️ YA, HAPUS SEMUA (CASCADE)
                    </a>
                    <a href="data_user.php" class="btn-secondary" style="margin-left: 10px;">Batal</a>
                </div>
            </div>
        <?php endif; ?>

        <!-- Statistik Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">👥</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $total_user ?></div>
                    <div class="stat-label">Total User</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon purple">👑</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $total_admin ?></div>
                    <div class="stat-label">Admin</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon green">👤</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $total_petugas ?></div>
                    <div class="stat-label">Petugas</div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon orange">🆕</div>
                <div class="stat-detail">
                    <div class="stat-value"><?= $user_baru ?></div>
                    <div class="stat-label">User Baru (7 Hari)</div>
                </div>
            </div>
        </div>
        
        <!-- Tombol Tambah dan Filter -->
        <div style="display: flex; justify-content: space-between; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
            <button class="btn btn-primary" onclick="openTambahModal()">
                <span>➕</span> Tambah User
            </button>
            
            <div style="display: flex; gap: 10px;">
                <select id="filterRole" class="filter-select" onchange="filterTable()">
                    <option value="">Semua Role</option>
                    <option value="Admin">Admin</option>
                    <option value="Petugas">Petugas</option>
                </select>
                
                <input type="text" id="searchInput" class="search-input" placeholder="Cari username atau nama..." onkeyup="filterTable()">
            </div>
        </div>
        
        <!-- Info Box -->
        <div class="info-box">
            <strong>📌 Informasi User:</strong>
            <ul style="margin-left: 20px; margin-top: 5px;">
                <li><strong>Tidak bisa menghapus akun sendiri</strong> untuk keamanan</li>
                <li>User yang memiliki <strong>riwayat transaksi atau log</strong> tetap bisa dihapus (data terkait akan ikut terhapus dengan CASCADE)</li>
                <li>Password default untuk reset adalah <strong>admin123</strong></li>
                <li>Username dan email harus unik</li>
            </ul>
        </div>
        
        <!-- Tabel Data -->
        <div class="card">
            <div class="card-header">
                <h3>Daftar User</h3>
                <span>Total: <?= $total_user ?> user | Admin: <?= $total_admin ?> | Petugas: <?= $total_petugas ?></span>
            </div>
            
            <div style="overflow-x: auto;">
                <table id="dataTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Username</th>
                            <th>Nama Lengkap</th>
                            <th>Role</th>
                            <th>Tanggal Daftar</th>
                            <th>Aktivitas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($data_user) > 0): ?>
                            <?php $no = 1; ?>
                            <?php while($row = mysqli_fetch_assoc($data_user)): 
                                // Hitung riwayat user
                                $id_cek = $row['id_user'];
                                $cek_masuk = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_user_masuk='$id_cek'");
                                $masuk = mysqli_fetch_assoc($cek_masuk);
                                $cek_keluar = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_user_keluar='$id_cek'");
                                $keluar = mysqli_fetch_assoc($cek_keluar);
                                $cek_log = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_log_aktivitas WHERE id_user='$id_cek'");
                                $log = mysqli_fetch_assoc($cek_log);
                                
                                $punya_riwayat = ($masuk['total'] > 0 || $keluar['total'] > 0 || $log['total'] > 0);
                                $riwayat_text = [];
                                if ($masuk['total'] > 0) $riwayat_text[] = "Masuk: $masuk[total]";
                                if ($keluar['total'] > 0) $riwayat_text[] = "Keluar: $keluar[total]";
                                if ($log['total'] > 0) $riwayat_text[] = "Log: $log[total]";
                                $total_riwayat = $masuk['total'] + $keluar['total'] + $log['total'];
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <strong><?= $row['username'] ?></strong>
                                    <?php if($row['id_user'] == $id_user): ?>
                                        <span class="current-user">Anda</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $row['nama_lengkap'] ?></td>
                                <td>
                                    <span class="role-badge <?= $row['role'] == 'admin' ? 'role-admin' : 'role-petugas' ?>">
                                        <?= ucfirst($row['role']) ?>
                                    </span>
                                </td>
                                <td>
                                    <?= date('d/m/Y', strtotime($row['created_at'])) ?>
                                    <br><small><?= time_elapsed_string($row['created_at']) ?></small>
                                </td>
                                <td>
                                    <?php if ($punya_riwayat): ?>
                                        <span class="badge-warning" title="<?= implode(', ', $riwayat_text) ?>">
                                            📊 Ada riwayat (<?= $total_riwayat ?>)
                                        </span>
                                        <div class="riwayat-info"><?= implode(', ', $riwayat_text) ?></div>
                                    <?php else: ?>
                                        <span style="color: #28a745;">✓ Baru</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-edit" onclick="openEditModal(<?= $row['id_user'] ?>, '<?= $row['username'] ?>', '<?= $row['nama_lengkap'] ?>', '<?= $row['role'] ?>', '<?= $row['no_telp'] ?>', '<?= $row['email'] ?>', '<?= $row['alamat'] ?>')">
                                            ✏️ Edit
                                        </button>
                                        
                                        <?php if($row['id_user'] != $id_user): ?>
                                            <a href="?reset_password=<?= $row['id_user'] ?>" class="btn-reset" onclick="return confirm('Reset password user <?= $row['username'] ?> ke admin123?')">
                                                🔑 Reset
                                            </a>
                                            
                                            <a href="?hapus=<?= $row['id_user'] ?>" 
                                               class="<?= $total_riwayat > 0 ? 'btn-hapus-cascade' : 'btn-hapus' ?>" 
                                               onclick="return confirm('Yakin ingin menghapus user <?= $row['username'] ?>?<?= $total_riwayat > 0 ? ' SEMUA data terkait (transaksi & log) akan ikut terhapus!' : '' ?>')">
                                                🗑️ Hapus
                                            </a>
                                        <?php else: ?>
                                            <div class="tooltip">
                                                <span class="btn-disabled">🗑️ Hapus</span>
                                                <span class="tooltiptext">Tidak dapat menghapus akun sendiri</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="no-data">Belum ada data user</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- MODAL TAMBAH DATA -->
    <div id="modalTambah" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>➕ Tambah User</h3>
                <button class="close-btn" onclick="closeTambahModal()">&times;</button>
            </div>
            
            <form method="POST">
                <div class="row-2">
                    <div class="form-group">
                        <label>Username <span style="color: red;">*</span></label>
                        <input type="text" name="username" class="form-control" required placeholder="Contoh: petugas3">
                    </div>
                    
                    <div class="form-group">
                        <label>Password <span style="color: red;">*</span></label>
                        <input type="password" name="password" class="form-control" required placeholder="Minimal 6 karakter">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Nama Lengkap <span style="color: red;">*</span></label>
                    <input type="text" name="nama_lengkap" class="form-control" required placeholder="Contoh: Petugas Tiga">
                </div>
                
                <div class="row-2">
                    <div class="form-group">
                        <label>Role <span style="color: red;">*</span></label>
                        <select name="role" class="form-control" required>
                            <option value="petugas">Petugas</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>No. Telepon</label>
                        <input type="text" name="no_telp" class="form-control" placeholder="Contoh: 08123456789">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control" placeholder="Contoh: email@example.com">
                </div>
                
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" class="form-control" placeholder="Alamat lengkap (opsional)"></textarea>
                </div>
                
                <div class="btn-group">
                    <button type="button" class="btn-secondary" onclick="closeTambahModal()">Batal</button>
                    <button type="submit" name="tambah" class="btn-simpan">Simpan</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- MODAL EDIT DATA -->
    <div id="modalEdit" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>✏️ Edit User</h3>
                <button class="close-btn" onclick="closeEditModal()">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="id_user" id="edit_id">
                
                <div class="row-2">
                    <div class="form-group">
                        <label>Username <span style="color: red;">*</span></label>
                        <input type="text" name="username" id="edit_username" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Password Baru</label>
                        <input type="password" name="password_new" class="form-control" placeholder="Kosongkan jika tidak diubah">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Nama Lengkap <span style="color: red;">*</span></label>
                    <input type="text" name="nama_lengkap" id="edit_nama" class="form-control" required>
                </div>
                
                <div class="row-2">
                    <div class="form-group">
                        <label>Role <span style="color: red;">*</span></label>
                        <select name="role" id="edit_role" class="form-control" required>
                            <option value="petugas">Petugas</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>No. Telepon</label>
                        <input type="text" name="no_telp" id="edit_telp" class="form-control">
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="edit_email" class="form-control">
                </div>
                
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" id="edit_alamat" class="form-control"></textarea>
                </div>
                
                <div class="warning-box">
                    <strong>🔑 Informasi Password:</strong> Kosongkan field password jika tidak ingin mengubah password.
                </div>
                
                <div class="btn-group">
                    <button type="button" class="btn-secondary" onclick="closeEditModal()">Batal</button>
                    <button type="submit" name="edit" class="btn-simpan">Update</button>
                </div>
            </form>
        </div>
    </div>
    
<script src="../assets/js/admin/data_user.js"></script>
</body>
</html>