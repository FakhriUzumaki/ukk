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

// PROSES SIMPAN / EDIT TARIF
if (isset($_POST['simpan_tarif'])) {
    $id_jenis_kendaraan = mysqli_real_escape_string($conn, $_POST['id_jenis_kendaraan']);
    $tarif_per_jam = mysqli_real_escape_string($conn, $_POST['tarif_per_jam']);
    
    // Jika tarif kosong atau 0, set ke 1000 (default)
    if (empty($tarif_per_jam) || $tarif_per_jam <= 0) {
        $tarif_per_jam = 1000;
    }
    
    $tarif_maksimal = !empty($_POST['tarif_maksimal']) ? mysqli_real_escape_string($conn, $_POST['tarif_maksimal']) : 'NULL';
    
    // Cek apakah sudah ada tarif untuk jenis ini
    $cek = mysqli_query($conn, "SELECT id_tarif FROM tb_tarif_parkir WHERE id_jenis_kendaraan='$id_jenis_kendaraan'");
    
    if (mysqli_num_rows($cek) > 0) {
        // Update tarif yang sudah ada
        $query = "UPDATE tb_tarif_parkir SET 
                  tarif_per_jam='$tarif_per_jam', 
                  tarif_maksimal=$tarif_maksimal,
                  status='aktif',
                  berlaku_mulai=CURDATE()
                  WHERE id_jenis_kendaraan='$id_jenis_kendaraan'";
        
        if (mysqli_query($conn, $query)) {
            logAktivitas($conn, $id_user, "Mengupdate tarif untuk jenis kendaraan ID: $id_jenis_kendaraan menjadi Rp $tarif_per_jam", 'edit');
            $message = "Tarif berhasil diupdate menjadi Rp " . number_format($tarif_per_jam, 0, ',', '.') . "!";
            $message_type = "success";
        } else {
            $message = "Gagal mengupdate tarif: " . mysqli_error($conn);
            $message_type = "error";
        }
    } else {
        // Tambah tarif baru
        $query = "INSERT INTO tb_tarif_parkir (id_jenis_kendaraan, tarif_per_jam, tarif_maksimal, berlaku_mulai, status) 
                  VALUES ('$id_jenis_kendaraan', '$tarif_per_jam', $tarif_maksimal, CURDATE(), 'aktif')";
        
        if (mysqli_query($conn, $query)) {
            logAktivitas($conn, $id_user, "Menambah tarif untuk jenis kendaraan ID: $id_jenis_kendaraan sebesar Rp $tarif_per_jam", 'tambah');
            $message = "Tarif berhasil ditambahkan sebesar Rp " . number_format($tarif_per_jam, 0, ',', '.') . "!";
            $message_type = "success";
        } else {
            $message = "Gagal menambah tarif: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

// PROSES HAPUS TARIF (sama seperti sebelumnya)
if (isset($_GET['hapus'])) {
    $id_jenis = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    $cek = mysqli_query($conn, "SELECT nama_jenis FROM tb_jenis_kendaraan WHERE id_jenis_kendaraan='$id_jenis'");
    $data = mysqli_fetch_assoc($cek);
    $nama_jenis = $data['nama_jenis'];
    
    $cek_transaksi = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_jenis_kendaraan='$id_jenis'");
    $transaksi = mysqli_fetch_assoc($cek_transaksi);
    $total_terkait = $transaksi['total'];
    
    if ($total_terkait > 0) {
        $message = "Tarif untuk $nama_jenis memiliki $total_terkait data transaksi terkait. Data tersebut akan ikut terhapus karena sistem menggunakan CASCADE DELETE.";
        $message_type = "warning";
        $_SESSION['confirm_hapus_tarif'] = $id_jenis;
    } else {
        $query = "DELETE FROM tb_tarif_parkir WHERE id_jenis_kendaraan='$id_jenis'";
        
        if (mysqli_query($conn, $query)) {
            logAktivitas($conn, $id_user, "Menghapus tarif untuk $nama_jenis", 'hapus');
            $message = "Tarif untuk $nama_jenis berhasil dihapus!";
            $message_type = "success";
        } else {
            $message = "Gagal menghapus tarif: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

// Konfirmasi hapus dengan cascade
if (isset($_GET['confirm_hapus']) && isset($_SESSION['confirm_hapus_tarif'])) {
    $id_jenis = $_SESSION['confirm_hapus_tarif'];
    unset($_SESSION['confirm_hapus_tarif']);
    
    $cek = mysqli_query($conn, "SELECT nama_jenis FROM tb_jenis_kendaraan WHERE id_jenis_kendaraan='$id_jenis'");
    $data = mysqli_fetch_assoc($cek);
    $nama_jenis = $data['nama_jenis'];
    
    $query = "DELETE FROM tb_tarif_parkir WHERE id_jenis_kendaraan='$id_jenis'";
    
    if (mysqli_query($conn, $query)) {
        logAktivitas($conn, $id_user, "Menghapus tarif untuk $nama_jenis beserta semua transaksi terkait (CASCADE)", 'hapus');
        $message = "Tarif untuk $nama_jenis dan semua data terkait berhasil dihapus!";
        $message_type = "success";
    } else {
        $message = "Gagal menghapus tarif: " . mysqli_error($conn);
        $message_type = "error";
    }
}

// Ambil semua data jenis kendaraan dengan informasi tarif
$data_kendaraan = mysqli_query($conn, "SELECT 
    jk.id_jenis_kendaraan,
    jk.nama_jenis,
    jk.deskripsi,
    tp.id_tarif,
    tp.tarif_per_jam,
    tp.tarif_maksimal,
    tp.status,
    tp.berlaku_mulai,
    (SELECT COUNT(*) FROM tb_transaksi WHERE id_jenis_kendaraan = jk.id_jenis_kendaraan) as jumlah_transaksi
FROM tb_jenis_kendaraan jk
LEFT JOIN tb_tarif_parkir tp ON jk.id_jenis_kendaraan = tp.id_jenis_kendaraan AND tp.status = 'aktif'
ORDER BY jk.nama_jenis");

// Hitung statistik
$total_kendaraan = mysqli_num_rows($data_kendaraan);
$sudah_ada_tarif = 0;
$belum_ada_tarif = 0;

$temp_data = [];
while ($row = mysqli_fetch_assoc($data_kendaraan)) {
    $temp_data[] = $row;
    if ($row['tarif_per_jam'] > 0) {
        $sudah_ada_tarif++;
    } else {
        $belum_ada_tarif++;
    }
}

$tarif_tertinggi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT MAX(tarif_per_jam) as max FROM tb_tarif_parkir"))['max'];
?>

<!-- HTML sama seperti sebelumnya, hanya bagian tabel dan modal yang diupdate -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Tarif Parkir - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin/data_tarif.css">
    <style>
        /* Tambahan style */
        .badge-danger {
            background: #f8d7da;
            color: #721c24;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
        }
        small.text-muted {
            color: #666;
            font-size: 11px;
            display: block;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="logo">
            <h2>👑 SISPARKIR</h2>
            <a href="index.php" class="back-btn">← Dashboard</a>
        </div>
        <div class="user-info">
            <span class="user-name"><?= $nama_admin ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="page-title">
            <h1>💰 Data Tarif Parkir</h1>
            <p>Kelola tarif parkir per jam untuk setiap jenis kendaraan</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?= $message_type ?>">
                <span><?= $message_type == 'success' ? '✅' : ($message_type == 'warning' ? '⚠️' : '❌') ?></span>
                <span><?= $message ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['confirm_hapus_tarif'])): ?>
            <div class="warning-box">
                <strong>⚠️ PERHATIAN!</strong><br>
                Tarif ini memiliki data terkait (transaksi yang menggunakan jenis kendaraan ini). Menghapus tarif ini akan menghapus SEMUA data terkait karena sistem menggunakan ON DELETE CASCADE.
                <div style="margin-top: 15px;">
                    <a href="?confirm_hapus=1" class="btn-hapus-all">🗑️ YA, HAPUS SEMUA (CASCADE)</a>
                    <a href="data_tarif.php" class="btn-secondary" style="margin-left: 10px;">Batal</a>
                </div>
            </div>
        <?php endif; ?>
        
        <!-- Statistik Cards -->
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-icon blue">🚗</div><div class="stat-detail"><div class="stat-value"><?= $total_kendaraan ?></div><div class="stat-label">Total Jenis Kendaraan</div></div></div>
            <div class="stat-card"><div class="stat-icon green">✅</div><div class="stat-detail"><div class="stat-value"><?= $sudah_ada_tarif ?></div><div class="stat-label">Sudah Ada Tarif</div></div></div>
            <div class="stat-card"><div class="stat-icon orange">⚠️</div><div class="stat-detail"><div class="stat-value"><?= $belum_ada_tarif ?></div><div class="stat-label">Belum Ada Tarif</div></div></div>
            <div class="stat-card"><div class="stat-icon purple">📈</div><div class="stat-detail"><div class="stat-value">Rp <?= number_format($tarif_tertinggi ?: 0, 0, ',', '.') ?></div><div class="stat-label">Tarif Tertinggi</div></div></div>
        </div>
        
        <!-- Pencarian dan Filter -->
        <div style="display: flex; justify-content: space-between; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
            <div style="display: flex; gap: 10px;">
                <select id="filterStatus" class="filter-select" onchange="filterTable()">
                    <option value="semua">Semua Kendaraan</option>
                    <option value="sudah">Sudah Ada Tarif</option>
                    <option value="belum">Belum Ada Tarif</option>
                </select>
                <input type="text" id="searchInput" class="search-input" placeholder="Cari jenis kendaraan..." onkeyup="filterTable()">
            </div>
        </div>
        
        <!-- Info Box -->
        <div class="info-box">
            <strong>📌 Informasi Tarif:</strong>
            <ul>
                <li>Klik <strong>✏️ Edit</strong> pada kendaraan untuk mengisi atau mengubah tarif</li>
                <li>Tarif minimal <strong>Rp 1.000</strong> (akan otomatis diisi 1.000 jika kosong)</li>
                <li>Tarif yang sudah digunakan dalam transaksi <strong>TETAP BISA DIHAPUS</strong> (data terkait akan ikut terhapus dengan CASCADE)</li>
            </ul>
        </div>
        
        <!-- Tabel Data -->
        <div class="card">
            <div class="card-header">
                <h3>Daftar Jenis Kendaraan & Tarif</h3>
                <span>Total: <?= $total_kendaraan ?> jenis</span>
            </div>
            <div style="overflow-x: auto;">
                <table id="dataTable">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Jenis Kendaraan</th>
                            <th>Deskripsi</th>
                            <th>Tarif per Jam</th>
                            <th>Tarif Maksimal</th>
                            <th>Status Tarif</th>
                            <th>Transaksi</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($temp_data) > 0): ?>
                            <?php $no = 1; ?>
                            <?php foreach($temp_data as $row): 
                                $digunakan = $row['jumlah_transaksi'] > 0;
                            ?>
                            <tr class="data-row" data-status="<?= $row['tarif_per_jam'] > 0 ? 'sudah' : 'belum' ?>">
                                <td><?= $no++ ?></td>
                                <td><strong><?= $row['nama_jenis'] ?></strong></td>
                                <td><?= $row['deskripsi'] ?: '-' ?></td>
                                <td>
                                    <?php if($row['tarif_per_jam'] > 0): ?>
                                        <span class="tarif-value">Rp <?= number_format($row['tarif_per_jam'], 0, ',', '.') ?></span>
                                    <?php else: ?>
                                        <span class="badge-danger">Belum diisi (Default Rp 1.000)</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($row['tarif_maksimal']): ?>
                                        Rp <?= number_format($row['tarif_maksimal'], 0, ',', '.') ?>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($row['tarif_per_jam'] > 0): ?>
                                        <span class="status-badge status-aktif">Aktif</span>
                                    <?php else: ?>
                                        <span class="status-badge status-nonaktif">Tidak Aktif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($digunakan): ?>
                                        <span class="badge-warning"><?= $row['jumlah_transaksi'] ?> transaksi</span>
                                    <?php else: ?>
                                        <span class="badge-info">Belum digunakan</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-edit" onclick="openEditModal(<?= $row['id_jenis_kendaraan'] ?>, '<?= $row['nama_jenis'] ?>', <?= $row['tarif_per_jam'] ?: 0 ?>, <?= $row['tarif_maksimal'] ?: 'null' ?>)">
                                            ✏️ Edit
                                        </button>
                                        
                                        <?php if($row['tarif_per_jam'] > 0): ?>
                                            <?php if($digunakan): ?>
                                                <a href="?hapus=<?= $row['id_jenis_kendaraan'] ?>" class="btn-hapus-cascade" onclick="return confirm('Yakin ingin menghapus tarif <?= $row['nama_jenis'] ?>? SEMUA data transaksi yang menggunakan jenis ini akan ikut terhapus!')">⚠️ Hapus (CASCADE)</a>
                                            <?php else: ?>
                                                <a href="?hapus=<?= $row['id_jenis_kendaraan'] ?>" class="btn-hapus" onclick="return confirm('Yakin ingin menghapus tarif <?= $row['nama_jenis'] ?>?')">🗑️ Hapus</a>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr><td colspan="8" class="no-data">Belum ada data jenis kendaraan</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- MODAL EDIT / TAMBAH TARIF -->
    <div id="modalEdit" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">✏️ Edit Tarif</h3>
                <button class="close-btn" onclick="closeEditModal()">&times;</button>
            </div>
            
            <form method="POST">
                <input type="hidden" name="id_jenis_kendaraan" id="edit_id">
                
                <div class="form-group">
                    <label>Jenis Kendaraan</label>
                    <input type="text" id="edit_nama" class="form-control" readonly style="background: #e9ecef;">
                </div>
                
                <div class="row-2">
                    <div class="form-group">
                        <label>Tarif per Jam (Rp) <span style="color: red;">*</span></label>
                        <input type="number" name="tarif_per_jam" id="edit_tarif" class="form-control" required min="1000" step="500" value="1000">
                        <small class="text-muted">Minimal Rp 1.000, jika kosong akan diisi otomatis 1.000</small>
                    </div>
                    
                    <div class="form-group">
                        <label>Tarif Maksimal (Rp)</label>
                        <input type="number" name="tarif_maksimal" id="edit_maksimal" class="form-control" min="0" step="1000" placeholder="Kosongkan jika tidak ada">
                    </div>
                </div>
                
                <div class="info-box">
                    <strong>📌 Informasi:</strong> Mengisi tarif akan langsung mengaktifkan tarif untuk jenis kendaraan ini. Tarif minimal Rp 1.000.
                </div>
                
                <div class="btn-group">
                    <button type="button" class="btn-batal" onclick="closeEditModal()">Batal</button>
                    <button type="submit" name="simpan_tarif" class="btn-simpan">Simpan Tarif</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        function openEditModal(id, nama, tarif, maksimal) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_nama').value = nama;
            
            let tarifValue = (tarif > 0) ? tarif : 1000;
            document.getElementById('edit_tarif').value = tarifValue;
            document.getElementById('edit_maksimal').value = maksimal ? maksimal : '';
            
            let title = document.getElementById('modalTitle');
            if (tarif > 0) {
                title.innerHTML = '✏️ Edit Tarif - ' + nama;
            } else {
                title.innerHTML = '➕ Tambah Tarif - ' + nama + ' (Default Rp 1.000)';
            }
            
            document.getElementById('modalEdit').classList.add('active');
        }
        
        function closeEditModal() {
            document.getElementById('modalEdit').classList.remove('active');
        }
        
        // Validasi input tarif
        document.addEventListener('DOMContentLoaded', function() {
            const tarifInput = document.getElementById('edit_tarif');
            if (tarifInput) {
                tarifInput.addEventListener('change', function() {
                    if (this.value < 1000) {
                        this.value = 1000;
                        alert('Tarif minimal Rp 1.000');
                    }
                });
            }
        });
        
        function filterTable() {
            let input = document.getElementById('searchInput').value.toLowerCase();
            let filterStatus = document.getElementById('filterStatus').value;
            let table = document.getElementById('dataTable');
            let rows = table.getElementsByTagName('tr');
            
            for (let i = 1; i < rows.length; i++) {
                let row = rows[i];
                if (row.cells.length > 1) {
                    let nama = row.cells[1]?.textContent.toLowerCase() || '';
                    let statusRow = row.getAttribute('data-status') || '';
                    
                    let matchStatus = (filterStatus === 'semua') || (statusRow === filterStatus);
                    let matchSearch = !input || nama.includes(input);
                    
                    if (matchStatus && matchSearch) {
                        row.style.display = '';
                    } else {
                        row.style.display = 'none';
                    }
                }
            }
        }
        
        window.onclick = function(event) {
            if (event.target == document.getElementById('modalEdit')) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>