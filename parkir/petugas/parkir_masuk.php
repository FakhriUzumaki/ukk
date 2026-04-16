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

// Ambil data untuk dropdown
$jenis_kendaraan = mysqli_query($conn, "SELECT * FROM tb_jenis_kendaraan ORDER BY nama_jenis");

// Generate ID Parkir contoh untuk ditampilkan
$contoh_id_parkir = generateIdParkir($conn);

// Proses simpan data
if (isset($_POST['simpan'])) {
    $id_parkir = generateIdParkir($conn);
    $id_jenis_kendaraan = mysqli_real_escape_string($conn, $_POST['id_jenis_kendaraan']);
    $id_area = mysqli_real_escape_string($conn, $_POST['id_area']);
    $ciri_ciri = mysqli_real_escape_string($conn, $_POST['ciri_ciri']);
    $waktu_masuk = date('Y-m-d H:i:s');
    
    // Cek apakah area mengizinkan jenis kendaraan ini
    $cek_izin = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_area_jenis_kendaraan 
                                      WHERE id_area='$id_area' AND id_jenis_kendaraan='$id_jenis_kendaraan'");
    $izin = mysqli_fetch_assoc($cek_izin);
    
    // Cek apakah area memiliki aturan (jika tidak ada aturan, semua jenis diperbolehkan)
    $cek_aturan = mysqli_query($conn, "SELECT COUNT(*) as total FROM tb_area_jenis_kendaraan WHERE id_area='$id_area'");
    $aturan = mysqli_fetch_assoc($cek_aturan);
    
    if ($aturan['total'] > 0 && $izin['total'] == 0) {
        $error = "Area ini tidak diperuntukkan untuk jenis kendaraan ini!";
    } else {
        // Cek ketersediaan area
        $cek_area = mysqli_query($conn, "SELECT kapasitas, terisi FROM tb_area_parkir WHERE id_area = '$id_area'");
        $area = mysqli_fetch_assoc($cek_area);
        
        if ($area['terisi'] >= $area['kapasitas']) {
            $error = "Maaf, area parkir sudah penuh!";
        } else {
            $query = "INSERT INTO tb_transaksi (id_parkir, id_jenis_kendaraan, id_area, id_user_masuk, ciri_ciri, waktu_masuk, status) 
                      VALUES ('$id_parkir', '$id_jenis_kendaraan', '$id_area', '$id_user', '$ciri_ciri', '$waktu_masuk', 'masuk')";
            
            if (mysqli_query($conn, $query)) {
                // Catat log
                logAktivitas($conn, $id_user, "Membuat tiket parkir $id_parkir", 'tambah');
                
                // Redirect ke halaman cetak struk
                header("Location: cetak_struk.php?id=$id_parkir");
                exit();
            } else {
                $error = "Gagal menyimpan数据: " . mysqli_error($conn);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parkir Masuk - Sistem Parkir</title>
    <link rel="stylesheet" href="../assets/css/petugas/parkir_msk.css">
    <style>
        /* Tambahan style untuk loading */
        .loading-area {
            text-align: center;
            padding: 15px;
            color: #666;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="navbar">
        <div class="nav-left">
            <a href="index.php" class="back-btn">←</a>
            <span class="nav-title">Form Parkir Masuk</span>
        </div>
        <div class="user-info">
            <span class="user-name"><?= $petugas['nama_lengkap'] ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
        <div class="form-card">
            <div class="card-header">
                <div class="icon">🎟️</div>
                <h2>Parkir Masuk</h2>
                <p>Isi data kendaraan untuk mencetak struk parkir</p>
            </div>
            
            <!-- Info ID Parkir Otomatis -->
            <div class="info-id">
                <span class="label">ID Parkir (Otomatis):</span>
                <span class="value"><?= $contoh_id_parkir ?></span>
            </div>
            
            <!-- Info Ketersediaan Area -->
            <?php
            $area_info = mysqli_query($conn, "SELECT COUNT(*) as total, SUM(kapasitas) as total_kapasitas, SUM(terisi) as total_terisi FROM tb_area_parkir WHERE status = 'aktif'");
            $info = mysqli_fetch_assoc($area_info);
            $tersedia = $info['total_kapasitas'] - $info['total_terisi'];
            ?>
            <div class="info-area">
                <span>📍</span>
                <span>Slot tersedia: <strong><?= $tersedia ?></strong> dari <strong><?= $info['total_kapasitas'] ?></strong> total slot</span>
            </div>
            
            <?php if (isset($error)): ?>
                <div class="error-message">
                    <span>⚠️</span>
                    <span><?= $error ?></span>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" id="formParkir">
                <div class="form-group">
                    <label><i>🚗</i> Jenis Kendaraan</label>
                    <select name="id_jenis_kendaraan" id="jenis_kendaraan" class="form-control" required>
                        <option value="">Pilih Jenis Kendaraan</option>
                        <?php while($row = mysqli_fetch_assoc($jenis_kendaraan)): ?>
                        <option value="<?= $row['id_jenis_kendaraan'] ?>"><?= $row['nama_jenis'] ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i>📍</i> Area Parkir</label>
                    <select name="id_area" id="id_area" class="form-control" required>
                        <option value="">Pilih Jenis Kendaraan Terlebih Dahulu</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label><i>📝</i> Ciri-ciri Kendaraan</label>
                    <textarea name="ciri_ciri" class="form-control" placeholder="Contoh: Motor hitam, stiker biru, helm di jok" required></textarea>
                    <small style="color: #666; margin-top: 5px; display: block;">Deskripsikan ciri-ciri kendaraan untuk memudahkan identifikasi</small>
                </div>
                
                <div class="btn-group">
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                    <button type="submit" name="simpan" class="btn btn-primary">Simpan & Cetak Struk</button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // Ambil elemen select
        const jenisSelect = document.getElementById('jenis_kendaraan');
        const areaSelect = document.getElementById('id_area');
        
        // Fungsi untuk mengambil area berdasarkan jenis kendaraan
        function loadAreaByJenis() {
            const idJenis = jenisSelect.value;
            
            if (!idJenis) {
                areaSelect.innerHTML = '<option value="">Pilih Jenis Kendaraan Terlebih Dahulu</option>';
                return;
            }
            
            // Tampilkan loading
            areaSelect.innerHTML = '<option value="">Loading...</option>';
            
            // Fetch data area dari server
            fetch('get_area_by_jenis.php?id_jenis=' + idJenis)
                .then(response => response.json())
                .then(data => {
                    if (data.length > 0) {
                        let options = '<option value="">Pilih Area Parkir</option>';
                        data.forEach(area => {
                            let status = '';
                            let disabled = false;
                            
                            if (area.terisi >= area.kapasitas) {
                                status = ' (PENUH)';
                                disabled = true;
                            } else {
                                status = ' (Tersedia ' + (area.kapasitas - area.terisi) + ' slot)';
                                disabled = false;
                            }
                            
                            options += `<option value="${area.id_area}" ${disabled ? 'disabled' : ''}>${area.kode_area} - ${area.nama_area}${status}</option>`;
                        });
                        areaSelect.innerHTML = options;
                    } else {
                        areaSelect.innerHTML = '<option value="">Tidak ada area yang tersedia untuk jenis kendaraan ini</option>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    areaSelect.innerHTML = '<option value="">Gagal memuat data area</option>';
                });
        }
        
        // Event listener ketika jenis kendaraan berubah
        jenisSelect.addEventListener('change', loadAreaByJenis);
    </script>
</body>
</html>