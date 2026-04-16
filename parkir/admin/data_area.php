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

// Ambil data jenis kendaraan untuk checkbox
$jenis_kendaraan_list = mysqli_query($conn, "SELECT * FROM tb_jenis_kendaraan ORDER BY nama_jenis");

// PROSES TAMBAH DATA
if (isset($_POST['tambah'])) {
    $kode_area = strtoupper(mysqli_real_escape_string($conn, $_POST['kode_area']));
    $nama_area = mysqli_real_escape_string($conn, $_POST['nama_area']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi']);
    $kapasitas = mysqli_real_escape_string($conn, $_POST['kapasitas']);
    $jenis_kendaraan = isset($_POST['jenis_kendaraan']) ? $_POST['jenis_kendaraan'] : [];
    
    // Cek duplikasi kode area
    $cek_kode = mysqli_query($conn, "SELECT id_area FROM tb_area_parkir WHERE kode_area='$kode_area'");
    if (mysqli_num_rows($cek_kode) > 0) {
        $message = "Kode area sudah digunakan!";
        $message_type = "error";
    } else {
        $query = "INSERT INTO tb_area_parkir (kode_area, nama_area, lokasi, kapasitas, terisi, status) 
                  VALUES ('$kode_area', '$nama_area', '$lokasi', '$kapasitas', 0, 'aktif')";
        
        if (mysqli_query($conn, $query)) {
            $id_area = mysqli_insert_id($conn);
            
            // Simpan jenis kendaraan yang diizinkan
            foreach ($jenis_kendaraan as $id_jenis) {
                $id_jenis = mysqli_real_escape_string($conn, $id_jenis);
                mysqli_query($conn, "INSERT INTO tb_area_jenis_kendaraan (id_area, id_jenis_kendaraan) VALUES ('$id_area', '$id_jenis')");
            }
            
            logAktivitas($conn, $id_user, "Menambah area parkir: $kode_area - $nama_area", 'tambah');
            $message = "Area parkir berhasil ditambahkan!";
            $message_type = "success";
        } else {
            $message = "Gagal menambah data: " . mysqli_error($conn);
            $message_type = "error";
        }
    }
}

// PROSES EDIT DATA
if (isset($_POST['edit'])) {
    $id_area = mysqli_real_escape_string($conn, $_POST['id_area']);
    $kode_area = strtoupper(mysqli_real_escape_string($conn, $_POST['kode_area']));
    $nama_area = mysqli_real_escape_string($conn, $_POST['nama_area']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi']);
    $kapasitas = mysqli_real_escape_string($conn, $_POST['kapasitas']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $jenis_kendaraan = isset($_POST['jenis_kendaraan']) ? $_POST['jenis_kendaraan'] : [];
    
    // Cek duplikasi kode area
    $cek_kode = mysqli_query($conn, "SELECT id_area FROM tb_area_parkir WHERE kode_area='$kode_area' AND id_area != '$id_area'");
    if (mysqli_num_rows($cek_kode) > 0) {
        $message = "Kode area sudah digunakan!";
        $message_type = "error";
    } else {
        $cek_terisi = mysqli_query($conn, "SELECT terisi FROM tb_area_parkir WHERE id_area='$id_area'");
        $terisi = mysqli_fetch_assoc($cek_terisi);
        
        if ($kapasitas < $terisi['terisi']) {
            $message = "Kapasitas tidak boleh kurang dari jumlah terisi saat ini ({$terisi['terisi']})!";
            $message_type = "error";
        } else {
            $query = "UPDATE tb_area_parkir SET 
                      kode_area='$kode_area', 
                      nama_area='$nama_area', 
                      lokasi='$lokasi', 
                      kapasitas='$kapasitas',
                      status='$status'
                      WHERE id_area='$id_area'";
            
            if (mysqli_query($conn, $query)) {
                // Hapus data jenis kendaraan lama
                mysqli_query($conn, "DELETE FROM tb_area_jenis_kendaraan WHERE id_area='$id_area'");
                
                // Simpan jenis kendaraan baru
                foreach ($jenis_kendaraan as $id_jenis) {
                    $id_jenis = mysqli_real_escape_string($conn, $id_jenis);
                    mysqli_query($conn, "INSERT INTO tb_area_jenis_kendaraan (id_area, id_jenis_kendaraan) VALUES ('$id_area', '$id_jenis')");
                }
                
                logAktivitas($conn, $id_user, "Mengedit area parkir: $kode_area - $nama_area", 'edit');
                $message = "Area parkir berhasil diupdate!";
                $message_type = "success";
            } else {
                $message = "Gagal mengupdate data: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    }
}

// PROSES HAPUS DATA
if (isset($_GET['hapus'])) {
    $id = mysqli_real_escape_string($conn, $_GET['hapus']);
    
    $cek = mysqli_query($conn, "SELECT kode_area, nama_area FROM tb_area_parkir WHERE id_area='$id'");
    $data = mysqli_fetch_assoc($cek);
    $kode_area = $data['kode_area'];
    $nama_area = $data['nama_area'];
    
    mysqli_query($conn, "DELETE FROM tb_area_jenis_kendaraan WHERE id_area='$id'");
    $query = "DELETE FROM tb_area_parkir WHERE id_area='$id'";
    
    if (mysqli_query($conn, $query)) {
        logAktivitas($conn, $id_user, "Menghapus area parkir: $kode_area - $nama_area", 'hapus');
        $message = "Area parkir berhasil dihapus!";
        $message_type = "success";
    } else {
        $message = "Gagal menghapus data: " . mysqli_error($conn);
        $message_type = "error";
    }
}

// PROSES RESET TERISI
if (isset($_GET['reset'])) {
    $id = mysqli_real_escape_string($conn, $_GET['reset']);
    
    $query = "UPDATE tb_area_parkir SET terisi=0 WHERE id_area='$id'";
    
    if (mysqli_query($conn, $query)) {
        logAktivitas($conn, $id_user, "Reset jumlah terisi area parkir", 'edit');
        $message = "Jumlah terisi berhasil direset!";
        $message_type = "success";
    }
}

// PROSES AKTIFKAN KEMBALI
if (isset($_GET['aktifkan'])) {
    $id = mysqli_real_escape_string($conn, $_GET['aktifkan']);
    
    $query = "UPDATE tb_area_parkir SET status='aktif' WHERE id_area='$id'";
    
    if (mysqli_query($conn, $query)) {
        logAktivitas($conn, $id_user, "Mengaktifkan kembali area parkir", 'edit');
        $message = "Area parkir berhasil diaktifkan kembali!";
        $message_type = "success";
    }
}

// Ambil semua data dengan informasi jenis kendaraan yang diizinkan
$data_area = mysqli_query($conn, "SELECT * FROM tb_area_parkir ORDER BY 
                                   CASE status WHEN 'aktif' THEN 1 ELSE 2 END, 
                                   kode_area");

// Hitung statistik
$total_area = mysqli_num_rows($data_area);
$total_kapasitas = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(kapasitas) as total FROM tb_area_parkir"))['total'];
$total_terisi = mysqli_fetch_assoc(mysqli_query($conn, "SELECT SUM(terisi) as total FROM tb_area_parkir"))['total'];
$total_tersedia = $total_kapasitas - $total_terisi;
$area_aktif = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_area_parkir WHERE status='aktif'"))['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Area Parkir - Admin</title>
    <link rel="stylesheet" href="../assets/css/admin/data_area.css">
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
            <h1>📍 Data Area Parkir</h1>
            <p>Kelola area parkir, kapasitas, dan jenis kendaraan yang diizinkan</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message <?= $message_type ?>"><span><?= $message_type == 'success' ? '✅' : '⚠️' ?></span><span><?= $message ?></span></div>
        <?php endif; ?>
        
        <!-- Statistik -->
        <div class="stats-grid">
            <div class="stat-card"><div class="stat-icon blue">📍</div><div class="stat-detail"><div class="stat-value"><?= $total_area ?></div><div class="stat-label">Total Area</div></div></div>
            <div class="stat-card"><div class="stat-icon green">🅿️</div><div class="stat-detail"><div class="stat-value"><?= $total_kapasitas ?></div><div class="stat-label">Total Kapasitas</div></div></div>
            <div class="stat-card"><div class="stat-icon orange">🚗</div><div class="stat-detail"><div class="stat-value"><?= $total_terisi ?></div><div class="stat-label">Terisi</div></div></div>
            <div class="stat-card"><div class="stat-icon purple">✅</div><div class="stat-detail"><div class="stat-value"><?= $total_tersedia ?></div><div class="stat-label">Tersedia</div></div></div>
        </div>
        
        <!-- Tombol -->
        <div style="display: flex; justify-content: space-between; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
            <button class="btn btn-primary" onclick="openTambahModal()">➕ Tambah Area Parkir</button>
            <input type="text" id="searchInput" class="search-input" placeholder="Cari kode area, nama..." onkeyup="searchTable()">
        </div>
        
        <!-- Info -->
        <div class="info-box" style="background:#e7f3ff; padding:12px; border-radius:8px; margin-bottom:20px;">
            <strong>📌 Informasi:</strong> Centang jenis kendaraan yang diizinkan di area ini. Kosongkan jika semua jenis diperbolehkan.
        </div>
        
        <!-- Tabel -->
        <div class="card">
            <div class="card-header"><h3>Daftar Area Parkir</h3><span>Total: <?= $total_area ?> area | Aktif: <?= $area_aktif ?></span></div>
            <div style="overflow-x: auto;">
                <table id="dataTable">
                    <thead><tr><th>No</th><th>Kode</th><th>Nama Area</th><th>Lokasi</th><th>Kapasitas</th><th>Jenis Kendaraan</th><th>Status</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php if (mysqli_num_rows($data_area) > 0): ?>
                            <?php $no = 1; ?>
                            <?php while($row = mysqli_fetch_assoc($data_area)): 
                                $persentase = ($row['kapasitas'] > 0) ? round(($row['terisi'] / $row['kapasitas']) * 100) : 0;
                                $progress_class = ($persentase >= 90) ? 'danger' : (($persentase >= 70) ? 'warning' : '');
                                
                                $cek_aktif = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_area='{$row['id_area']}' AND status='masuk'");
                                $aktif = mysqli_fetch_assoc($cek_aktif);
                                $cek_riwayat = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_transaksi WHERE id_area='{$row['id_area']}'");
                                $riwayat = mysqli_fetch_assoc($cek_riwayat);
                                
                                // Ambil jenis kendaraan yang diizinkan
                                $query_jenis = mysqli_query($conn, "SELECT j.nama_jenis FROM tb_area_jenis_kendaraan aj JOIN tb_jenis_kendaraan j ON aj.id_jenis_kendaraan = j.id_jenis_kendaraan WHERE aj.id_area = '{$row['id_area']}'");
                                $jenis_list = [];
                                while($j = mysqli_fetch_assoc($query_jenis)) { $jenis_list[] = $j['nama_jenis']; }
                            ?>
                            <tr style="<?= $row['status'] == 'nonaktif' ? 'opacity:0.7;' : '' ?>">
                                <td><?= $no++ ?></td>
                                <td><strong><?= $row['kode_area'] ?></strong></td>
                                <td><?= $row['nama_area'] ?></td>
                                <td><?= $row['lokasi'] ?: '-' ?></td>
                                <td>
                                    <span class="kapasitas-info"><?= $row['kapasitas'] ?></span>
                                    <div class="kapasitas-terisi">Terisi: <?= $row['terisi'] ?></div>
                                    <div class="progress-bar"><div class="progress-fill <?= $progress_class ?>" style="width: <?= $persentase ?>%;"></div></div>
                                    <small><?= $persentase ?>%</small>
                                </td>
                                <td>
                                    <?php if (!empty($jenis_list)): ?>
                                        <?php foreach($jenis_list as $j): ?><span class="jenis-badge"><?= $j ?></span><?php endforeach; ?>
                                    <?php else: ?>
                                        <span class="jenis-badge" style="background:#e0e0e0; color:#333;">Semua Jenis</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if($row['status'] == 'aktif'): ?>
                                        <span class="status-badge status-aktif">Aktif</span>
                                        <?php if($aktif['total'] > 0): ?><br><small class="badge-warning"><?= $aktif['total'] ?> transaksi aktif</small><?php endif; ?>
                                    <?php else: ?>
                                        <span class="status-badge status-nonaktif">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-edit" onclick="openEditModal(<?= $row['id_area'] ?>, '<?= $row['kode_area'] ?>', '<?= $row['nama_area'] ?>', '<?= $row['lokasi'] ?>', <?= $row['kapasitas'] ?>, '<?= $row['status'] ?>')">✏️ Edit</button>
                                        <?php if($row['status'] == 'aktif' && $row['terisi'] > 0): ?>
                                            <a href="?reset=<?= $row['id_area'] ?>" class="btn-reset" onclick="return confirm('Reset jumlah terisi ke 0?')">🔄 Reset</a>
                                        <?php elseif($row['status'] == 'nonaktif'): ?>
                                            <a href="?aktifkan=<?= $row['id_area'] ?>" class="btn-aktifkan" onclick="return confirm('Aktifkan kembali area ini?')">✅ Aktifkan</a>
                                        <?php endif; ?>
                                        <?php if($aktif['total'] > 0): ?>
                                            <div class="tooltip"><span class="btn-hapus" style="opacity:0.5; cursor:not-allowed;">🗑️ Hapus</span><span class="tooltiptext">Tidak bisa dihapus, masih ada <?= $aktif['total'] ?> transaksi aktif</span></div>
                                        <?php else: ?>
                                            <a href="?hapus=<?= $row['id_area'] ?>" class="<?= $riwayat['total'] > 0 ? 'btn-warning' : 'btn-hapus' ?>" onclick="return confirm('Yakin ingin menghapus area <?= $row['kode_area'] ?>?<?= $riwayat['total'] > 0 ? ' Semua riwayat transaksi juga akan ikut terhapus!' : '' ?>')"><?= $riwayat['total'] > 0 ? '⚠️ Hapus' : '🗑️ Hapus' ?></a>
                                        <?php endif; ?>
                                    </div>
                                    <?php if($riwayat['total'] > 0): ?><small class="badge-info">Riwayat: <?= $riwayat['total'] ?> transaksi</small><?php endif; ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="8" class="no-data">Belum ada data area parkir</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    
    <!-- MODAL TAMBAH -->
    <div id="modalTambah" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h3>➕ Tambah Area Parkir</h3><button class="close-btn" onclick="closeTambahModal()">&times;</button></div>
            <form method="POST">
                <div class="row-2" style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                    <div class="form-group"><label>Kode Area *</label><input type="text" name="kode_area" class="form-control" required placeholder="A1"></div>
                    <div class="form-group"><label>Kapasitas *</label><input type="number" name="kapasitas" class="form-control" required min="1" value="10"></div>
                </div>
                <div class="form-group"><label>Nama Area *</label><input type="text" name="nama_area" class="form-control" required placeholder="Area A Lantai 1"></div>
                <div class="form-group"><label>Lokasi</label><input type="text" name="lokasi" class="form-control" placeholder="Lantai 1 Blok A"></div>
                <div class="form-group"><label>Jenis Kendaraan yang Diizinkan</label>
                    <div class="checkbox-group">
                        <?php mysqli_data_seek($jenis_kendaraan_list, 0); ?>
                        <?php while($jk = mysqli_fetch_assoc($jenis_kendaraan_list)): ?>
                            <label class="checkbox-item"><input type="checkbox" name="jenis_kendaraan[]" value="<?= $jk['id_jenis_kendaraan'] ?>"> <?= $jk['nama_jenis'] ?></label>
                        <?php endwhile; ?>
                    </div>
                    <small style="color:#666;">Kosongkan centang jika semua jenis diperbolehkan</small>
                </div>
                <div class="btn-group"><button type="button" class="btn-secondary" onclick="closeTambahModal()">Batal</button><button type="submit" name="tambah" class="btn-simpan">Simpan</button></div>
            </form>
        </div>
    </div>
    
    <!-- MODAL EDIT -->
    <div id="modalEdit" class="modal">
        <div class="modal-content">
            <div class="modal-header"><h3>✏️ Edit Area Parkir</h3><button class="close-btn" onclick="closeEditModal()">&times;</button></div>
            <form method="POST">
                <input type="hidden" name="id_area" id="edit_id">
                <div class="row-2" style="display:grid; grid-template-columns:1fr 1fr; gap:15px;">
                    <div class="form-group"><label>Kode Area *</label><input type="text" name="kode_area" id="edit_kode" class="form-control" required></div>
                    <div class="form-group"><label>Kapasitas *</label><input type="number" name="kapasitas" id="edit_kapasitas" class="form-control" required min="1"></div>
                </div>
                <div class="form-group"><label>Nama Area *</label><input type="text" name="nama_area" id="edit_nama" class="form-control" required></div>
                <div class="form-group"><label>Lokasi</label><input type="text" name="lokasi" id="edit_lokasi" class="form-control"></div>
                <div class="form-group"><label>Jenis Kendaraan yang Diizinkan</label>
                    <div class="checkbox-group" id="edit_checkbox_group">
                        <?php mysqli_data_seek($jenis_kendaraan_list, 0); ?>
                        <?php while($jk = mysqli_fetch_assoc($jenis_kendaraan_list)): ?>
                            <label class="checkbox-item"><input type="checkbox" name="jenis_kendaraan[]" value="<?= $jk['id_jenis_kendaraan'] ?>" class="cb_jenis_<?= $jk['id_jenis_kendaraan'] ?>"> <?= $jk['nama_jenis'] ?></label>
                        <?php endwhile; ?>
                    </div>
                    <small style="color:#666;">Kosongkan centang jika semua jenis diperbolehkan</small>
                </div>
                <div class="form-group"><label>Status</label><select name="status" id="edit_status" class="form-control"><option value="aktif">Aktif</option><option value="nonaktif">Nonaktif</option></select></div>
                <div class="btn-group"><button type="button" class="btn-secondary" onclick="closeEditModal()">Batal</button><button type="submit" name="edit" class="btn-simpan">Update</button></div>
            </form>
        </div>
    </div>
    
    <script>
        function openTambahModal() { document.getElementById('modalTambah').style.display = 'flex'; }
        function closeTambahModal() { document.getElementById('modalTambah').style.display = 'none'; }
        function closeEditModal() { document.getElementById('modalEdit').style.display = 'none'; }
        
        function openEditModal(id, kode, nama, lokasi, kapasitas, status) {
            document.getElementById('edit_id').value = id;
            document.getElementById('edit_kode').value = kode;
            document.getElementById('edit_nama').value = nama;
            document.getElementById('edit_lokasi').value = lokasi || '';
            document.getElementById('edit_kapasitas').value = kapasitas;
            document.getElementById('edit_status').value = status;
            
            // Reset checkbox
            document.querySelectorAll('#edit_checkbox_group input[type="checkbox"]').forEach(cb => cb.checked = false);
            
            // Load jenis kendaraan yang diizinkan via AJAX
            fetch('get_area_jenis.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if(data.length > 0) {
                        data.forEach(id_jenis => {
                            let cb = document.querySelector('#edit_checkbox_group input[value="' + id_jenis + '"]');
                            if(cb) cb.checked = true;
                        });
                    }
                });
            
            document.getElementById('modalEdit').style.display = 'flex';
        }
        
        function searchTable() {
            let input = document.getElementById('searchInput').value.toLowerCase();
            let rows = document.querySelectorAll('#dataTable tbody tr');
            rows.forEach(row => {
                let text = row.innerText.toLowerCase();
                row.style.display = text.indexOf(input) > -1 ? '' : 'none';
            });
        }
        
        window.onclick = function(event) {
            if (event.target == document.getElementById('modalTambah')) closeTambahModal();
            if (event.target == document.getElementById('modalEdit')) closeEditModal();
        }
    </script>
</body>
</html>