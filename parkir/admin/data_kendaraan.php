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
    $nama_jenis = mysqli_real_escape_string($conn, $_POST['nama_jenis']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    
    $query = "INSERT INTO tb_jenis_kendaraan (nama_jenis, deskripsi) VALUES ('$nama_jenis', '$deskripsi')";
    
    if (mysqli_query($conn, $query)) {
        logAktivitas($conn, $id_user, "Menambah jenis kendaraan: $nama_jenis", 'tambah');
        $message = "Jenis kendaraan berhasil ditambahkan!";
        $message_type = "success";
    } else {
        $message = "Gagal menambah data: " . mysqli_error($conn);
        $message_type = "error";
    }
}

// PROSES EDIT DATA
if (isset($_POST['edit'])) {
    $id_jenis_kendaraan = mysqli_real_escape_string($conn, $_POST['id_jenis_kendaraan']);
    $nama_jenis = mysqli_real_escape_string($conn, $_POST['nama_jenis']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    
    $query = "UPDATE tb_jenis_kendaraan SET nama_jenis='$nama_jenis', deskripsi='$deskripsi' WHERE id_jenis_kendaraan='$id_jenis_kendaraan'";
    
    if (mysqli_query($conn, $query)) {
        logAktivitas($conn, $id_user, "Mengedit jenis kendaraan: $nama_jenis", 'edit');
        $message = "Jenis kendaraan berhasil diupdate!";
        $message_type = "success";
    } else {
        $message = "Gagal mengupdate data: " . mysqli_error($conn);
        $message_type = "error";
    }
}

// PROSES HAPUS DATA (dengan Cascade - bisa hapus semua relasi)
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    // Ambil nama untuk log
    $cek = mysqli_query($conn, "SELECT nama_jenis FROM tb_jenis_kendaraan WHERE id_jenis_kendaraan='$id'");
    $data = mysqli_fetch_assoc($cek);
    $nama_jenis = $data['nama_jenis'];
    
    // Hitung data yang akan terhapus (untuk info)
    $cek_tarif = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_tarif_parkir WHERE id_jenis_kendaraan='$id'");
    $tarif = mysqli_fetch_assoc($cek_tarif);
    $cek_transaksi = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_jenis_kendaraan='$id'");
    $transaksi = mysqli_fetch_assoc($cek_transaksi);
    
    $total_terkait = $tarif['total'] + $transaksi['total'];
    
    // Konfirmasi dengan informasi data terkait
    if ($total_terkait > 0) {
        $message = "Data ini memiliki $total_terkait data terkait (tarif: $tarif[total], transaksi: $transaksi[total]). ";
        $message .= "Klik hapus lagi untuk menghapus semuanya.";
        $message_type = "warning";
        
        // Simpan di session untuk konfirmasi kedua
        $_SESSION['confirm_hapus_kendaraan'] = $id;
    } else {
        // Langsung hapus
        $query = "DELETE FROM tb_jenis_kendaraan WHERE id_jenis_kendaraan='$id'";
        
        if (mysqli_query($conn, $query)) {
            logAktivitas($conn, $id_user, "Menghapus jenis kendaraan: $nama_jenis beserta semua relasinya", 'hapus');
            $message = "Jenis kendaraan berhasil dihapus!";
            $message_type = "success";
        } else {
            $message = "Gagal menghapus data: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

// Konfirmasi hapus kedua
if (isset($_GET['confirm_hapus']) && isset($_SESSION['confirm_hapus_kendaraan'])) {
    $id = $_SESSION['confirm_hapus_kendaraan'];
    unset($_SESSION['confirm_hapus_kendaraan']);
    
    $cek = mysqli_query($conn, "SELECT nama_jenis FROM tb_jenis_kendaraan WHERE id_jenis_kendaraan='$id'");
    $data = mysqli_fetch_assoc($cek);
    $nama_jenis = $data['nama_jenis'];
    
    $query = "DELETE FROM tb_jenis_kendaraan WHERE id_jenis_kendaraan='$id'";
    
    if (mysqli_query($conn, $query)) {
        logAktivitas($conn, $id_user, "Menghapus jenis kendaraan: $nama_jenis beserta semua relasinya", 'hapus');
        $message = "Jenis kendaraan dan semua data terkait berhasil dihapus!";
        $message_type = "success";
    } else {
        $message = "Gagal menghapus data: " . mysqli_error($conn);
        $message_type = "error";
    }
}

// Ambil semua data
$data_kendaraan = mysqli_query($conn, "SELECT * FROM tb_jenis_kendaraan ORDER BY id_jenis_kendaraan DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Jenis Kendaraan - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin/data_kendaraan.css">
    <style>
        /* ============================================
   MODAL STYLES - PREMIUM ELEGANT THEME
   Warna: Abu Tua (#1a1a2e, #2a2a2a, #1f1f1f) + Emas (#D4AF37, #FFD700)
   ============================================ */

/* Modal Styles */
.modal {
    display: none;
    position: fixed;
    z-index: 1000;
    left: 0;
    top: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(0, 0, 0, 0.7);
    backdrop-filter: blur(5px);
    justify-content: center;
    align-items: center;
}

.modal.active {
    display: flex !important;
}

.modal-content {
    background: linear-gradient(145deg, #242435 0%, #1a1a2a 100%);
    border-radius: 24px;
    width: 90%;
    max-width: 500px;
    border: 1px solid rgba(212, 175, 55, 0.3);
    box-shadow: 0 25px 50px rgba(0, 0, 0, 0.4);
    animation: modalSlideIn 0.3s ease;
    overflow: hidden;
}

@keyframes modalSlideIn {
    from {
        transform: translateY(-50px);
        opacity: 0;
    }
    to {
        transform: translateY(0);
        opacity: 1;
    }
}

/* Modal Header */
.modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 24px;
    border-bottom: 1px solid rgba(212, 175, 55, 0.2);
    background: linear-gradient(135deg, #1a1a2a 0%, #242435 100%);
}

.modal-header h3 {
    margin: 0;
    background: linear-gradient(135deg, #F5E6A3 0%, #D4AF37 50%, #FFD700 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    font-size: 1.2rem;
    font-weight: 600;
    letter-spacing: 0.5px;
}

.close-btn {
    background: rgba(212, 175, 55, 0.15);
    border: 1px solid rgba(212, 175, 55, 0.3);
    width: 32px;
    height: 32px;
    border-radius: 50%;
    font-size: 20px;
    cursor: pointer;
    color: #D4AF37;
    transition: all 0.3s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.close-btn:hover {
    transform: scale(1.1);
    background: rgba(212, 175, 55, 0.3);
    color: #FFD700;
}

/* Modal Form */
.modal-content form {
    padding: 24px;
}

/* Form Group */
.form-group {
    margin-bottom: 20px;
}

.form-group label {
    display: block;
    margin-bottom: 8px;
    font-weight: 500;
    color: rgba(255, 255, 255, 0.7);
    font-size: 13px;
    letter-spacing: 0.5px;
}

.form-group label i,
.form-group label .icon {
    margin-right: 6px;
    color: #D4AF37;
}

/* Form Control */
.form-control {
    width: 100%;
    padding: 12px 15px;
    background: #2a2a3a;
    border: 1px solid rgba(212, 175, 55, 0.3);
    border-radius: 12px;
    font-size: 14px;
    transition: all 0.3s ease;
    color: #E8E8E8;
    box-sizing: border-box;
}

.form-control:focus {
    outline: none;
    border-color: #D4AF37;
    box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.2);
}

.form-control::placeholder {
    color: rgba(255, 255, 255, 0.3);
}

/* Select dropdown */
select.form-control {
    cursor: pointer;
    appearance: none;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' viewBox='0 0 24 24' fill='none' stroke='%23D4AF37' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 15px center;
}

select.form-control option {
    background: #2a2a3a;
    color: #E8E8E8;
}

/* Textarea */
textarea.form-control {
    resize: vertical;
    min-height: 80px;
    font-family: inherit;
}

/* Row with 2 columns */
.row-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 15px;
    margin-bottom: 5px;
}

/* Button Group */
.btn-group {
    display: flex;
    gap: 12px;
    justify-content: flex-end;
    margin-top: 24px;
}

/* Buttons */
.btn-secondary {
    background: rgba(108, 117, 125, 0.3);
    color: #ccc;
    padding: 10px 24px;
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 30px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.btn-secondary:hover {
    background: rgba(108, 117, 125, 0.5);
    transform: translateY(-2px);
}

.btn-simpan {
    background: linear-gradient(135deg, #D4AF37, #B8860B);
    color: #1a1a2e;
    padding: 10px 24px;
    border: none;
    border-radius: 30px;
    cursor: pointer;
    font-size: 14px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.btn-simpan:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(212, 175, 55, 0.4);
}

/* Info box dalam modal */
.modal-info-box {
    background: rgba(212, 175, 55, 0.05);
    border-left: 4px solid #D4AF37;
    padding: 12px 15px;
    border-radius: 10px;
    margin-bottom: 20px;
    font-size: 12px;
    color: rgba(255, 255, 255, 0.6);
}

.modal-info-box strong {
    color: #D4AF37;
}

/* Responsive */
@media (max-width: 550px) {
    .modal-content {
        width: 95%;
        margin: 20px;
    }
    
    .modal-header {
        padding: 15px 20px;
    }
    
    .modal-content form {
        padding: 20px;
    }
    
    .row-2 {
        grid-template-columns: 1fr;
        gap: 0;
    }
    
    .btn-group {
        flex-direction: column;
    }
    
    .btn-secondary,
    .btn-simpan {
        width: 100%;
        text-align: center;
        justify-content: center;
    }
}

/* Scrollbar dalam modal jika overflow */
.modal-content {
    max-height: 90vh;
    overflow-y: auto;
}

.modal-content::-webkit-scrollbar {
    width: 6px;
}

.modal-content::-webkit-scrollbar-track {
    background: #1a1a2a;
    border-radius: 10px;
}

.modal-content::-webkit-scrollbar-thumb {
    background: #D4AF37;
    border-radius: 10px;
}
    </style>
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
            <h1>🚗 Data Jenis Kendaraan</h1>
            <p>Kelola jenis kendaraan yang tersedia di sistem parkir</p>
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
        
        <?php if (isset($_SESSION['confirm_hapus_kendaraan'])): ?>
            <div class="warning-box">
                <strong>⚠️ PERHATIAN!</strong><br>
                Data ini memiliki data terkait. Menghapus data ini akan menghapus juga semua tarif dan transaksi yang menggunakan jenis kendaraan ini.
                <div style="margin-top: 15px;">
                    <a href="?confirm_hapus=1" class="btn-hapus-all" onclick="return confirm('YAKIN ingin menghapus SEMUA data terkait?')">
                        🗑️ YA, HAPUS SEMUA
                    </a>
                    <a href="data_kendaraan.php" class="btn btn-secondary" style="margin-left: 10px;">Batal</a>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Tombol Tambah -->
        <div style="margin-bottom: 20px;">
            <button class="btn btn-primary" onclick="openTambahModal()">
                <span>➕</span> Tambah Jenis Kendaraan
            </button>
        </div>
        
        <!-- Info Box -->
        <div class="info-box">
            <strong>📌 Informasi:</strong> Menghapus data akan otomatis menghapus semua data terkait (tarif, transaksi) karena menggunakan ON DELETE CASCADE.
        </div>
        
        <!-- Tabel Data -->
        <div class="card">
            <div class="card-header">
                <h3>Daftar Jenis Kendaraan</h3>
                <span>Total: <?= mysqli_num_rows($data_kendaraan) ?> data</span>
            </div>
            
            <div style="overflow-x: auto;">
                <table>
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama Jenis</th>
                            <th>Deskripsi</th>
                            <th>Tanggal</th>
                            <th>Data Terkait</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($data_kendaraan) > 0): ?>
                            <?php $no = 1; ?>
                            <?php while($row = mysqli_fetch_assoc($data_kendaraan)): 
                                // Hitung data terkait
                                $id_cek = $row['id_jenis_kendaraan'];
                                $cek_tarif = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_tarif_parkir WHERE id_jenis_kendaraan='$id_cek'");
                                $tarif = mysqli_fetch_assoc($cek_tarif);
                                $cek_transaksi = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_jenis_kendaraan='$id_cek'");
                                $transaksi = mysqli_fetch_assoc($cek_transaksi);
                                
                                $total_terkait = $tarif['total'] + $transaksi['total'];
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><strong><?= $row['nama_jenis'] ?></strong></td>
                                <td><?= $row['deskripsi'] ?: '-' ?></td>
                                <td><?= date('d/m/Y', strtotime($row['created_at'])) ?></td>
                                <td>
                                    <?php if ($total_terkait > 0): ?>
                                        <span class="badge-warning">
                                            🔗 Tarif: <?= $tarif['total'] ?>, Transaksi: <?= $transaksi['total'] ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: #28a745;">✓ Tidak ada</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-edit" onclick="openEditModal(<?= $row['id_jenis_kendaraan'] ?>, '<?= $row['nama_jenis'] ?>', '<?= $row['deskripsi'] ?>')">
                                            ✏️ Edit
                                        </button>
                                        
                                        <a href="?hapus=<?= $row['id_jenis_kendaraan'] ?>" 
                                           class="btn <?= $total_terkait > 0 ? 'btn-hapus-cascade' : 'btn-hapus' ?>" 
                                           onclick="return confirm('Yakin ingin menghapus <?= $row['nama_jenis'] ?>?<?= $total_terkait > 0 ? ' Data terkait juga akan ikut terhapus!' : '' ?>')">
                                            🗑️ Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="6" class="no-data">Belum ada data jenis kendaraan</td>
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
                <h3>➕ Tambah Jenis Kendaraan</h3>
                <button class="close-btn" onclick="closeTambahModal()">&times;</button>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label>Nama Jenis Kendaraan <span style="color: red;">*</span></label>
                    <input type="text" name="nama_jenis" class="form-control" required placeholder="Contoh: Motor, Mobil, SUV">
                </div>
                
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" class="form-control" placeholder="Deskripsi jenis kendaraan (opsional)"></textarea>
                </div>
                
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="closeTambahModal()">Batal</button>
                    <button type="submit" name="tambah" class="btn btn-simpan">Simpan</button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- MODAL EDIT DATA -->
    <div id="modalEdit" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>✏️ Edit Jenis Kendaraan</h3>
                <button class="close-btn" onclick="closeEditModal()">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="id_jenis_kendaraan" id="edit_id">
                
                <div class="form-group">
                    <label>Nama Jenis Kendaraan <span style="color: red;">*</span></label>
                    <input type="text" name="nama_jenis" id="edit_nama" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label>Deskripsi</label>
                    <textarea name="deskripsi" id="edit_deskripsi" class="form-control"></textarea>
                </div>
                
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="closeEditModal()">Batal</button>
                    <button type="submit" name="edit" class="btn btn-simpan">Update</button>
                </div>
            </form>
        </div>
    </div>
    <script src="../assets/js/admin/dat_kendaraan.js"></script>
</body>
</html>