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

$data_parkir = null;
$error = '';
$success = '';

// Proses cari data parkir
if (isset($_POST['cari'])) {
    $id_parkir = mysqli_real_escape_string($conn, $_POST['id_parkir']);
    
    $query = "SELECT t.*, jk.nama_jenis, jk.id_jenis_kendaraan, 
                     ap.nama_area, ap.kode_area,
                     u.nama_lengkap as petugas_masuk,
                     tp.tarif_per_jam
              FROM tb_transaksi t
              JOIN tb_jenis_kendaraan jk ON t.id_jenis_kendaraan = jk.id_jenis_kendaraan
              JOIN tb_area_parkir ap ON t.id_area = ap.id_area
              JOIN users u ON t.id_user_masuk = u.id_user
              LEFT JOIN tb_tarif_parkir tp ON jk.id_jenis_kendaraan = tp.id_jenis_kendaraan 
                  AND tp.status = 'aktif'
              WHERE t.id_parkir = '$id_parkir' AND t.status = 'masuk'";
    
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $data_parkir = mysqli_fetch_assoc($result);
        
        // Hitung durasi dan biaya
        $waktu_masuk = strtotime($data_parkir['waktu_masuk']);
        $waktu_sekarang = time();
        $durasi_jam = ceil(($waktu_sekarang - $waktu_masuk) / 3600);
        if ($durasi_jam < 1) $durasi_jam = 1;
        
        $tarif = $data_parkir['tarif_per_jam'] ?: 5000;
        $total_bayar = $durasi_jam * $tarif;
        
        // Simpan di session untuk sementara
        $_SESSION['temp_transaksi'] = [
            'id_parkir' => $data_parkir['id_parkir'],
            'id_jenis_kendaraan' => $data_parkir['id_jenis_kendaraan'],
            'id_area' => $data_parkir['id_area'],
            'waktu_masuk' => $data_parkir['waktu_masuk'],
            'durasi' => $durasi_jam,
            'tarif' => $tarif,
            'total_bayar' => $total_bayar,
            'nama_jenis' => $data_parkir['nama_jenis'],
            'kode_area' => $data_parkir['kode_area'],
            'nama_area' => $data_parkir['nama_area'],
            'ciri_ciri' => $data_parkir['ciri_ciri'],
            'petugas_masuk' => $data_parkir['petugas_masuk']
        ];
        
        // Redirect ke halaman detail
        header("Location: parkir_keluar.php?detail=1");
        exit();
    } else {
        $error = "ID Parkir tidak ditemukan atau kendaraan sudah keluar!";
    }
}

// Pilih metode pembayaran
if (isset($_GET['metode']) && isset($_SESSION['temp_transaksi'])) {
    $metode = $_GET['metode'];
    $data = $_SESSION['temp_transaksi'];
    
    if ($metode == 'cash') {
        // Redirect ke halaman cash dengan kalkulator
        header("Location: parkir_keluar.php?cash=1");
        exit();
    } elseif ($metode == 'qris') {
        // Generate token untuk keamanan
        $token = md5($data['id_parkir'] . date('Ymd') . 'sistem_parkir_2024');
        $qris_url = "../transaksi/index.php?id=" . $data['id_parkir'] . "&total=" . $data['total_bayar'] . "&token=" . $token;
        
        // Set session untuk menandai QRIS aktif
        $_SESSION['qris_aktif'] = [
            'id_parkir' => $data['id_parkir'],
            'total' => $data['total_bayar'],
            'token' => $token,
            'waktu_mulai' => time()
        ];
        
        // Simpan URL untuk JavaScript
        $_SESSION['qris_url'] = $qris_url;
        
        // Refresh halaman untuk menampilkan status QRIS aktif
        header("Location: parkir_keluar.php?detail=1");
        exit();
    }
}

// Proses SELESAI CASH (setelah kalkulator)
if (isset($_POST['selesai_cash'])) {
    $id_parkir = mysqli_real_escape_string($conn, $_POST['id_parkir']);
    $total_bayar = mysqli_real_escape_string($conn, $_POST['total_bayar']);
    $uang_dibayar = mysqli_real_escape_string($conn, $_POST['uang_dibayar']);
    $kembalian = mysqli_real_escape_string($conn, $_POST['kembalian']);
    $durasi = mysqli_real_escape_string($conn, $_POST['durasi']);
    $waktu_keluar = date('Y-m-d H:i:s');
    
    $update = "UPDATE tb_transaksi SET 
               waktu_keluar = '$waktu_keluar',
               durasi_jam = '$durasi',
               total_bayar = '$total_bayar',
               metode_bayar = 'cash',
               id_user_keluar = '$id_user',
               status = 'selesai'
               WHERE id_parkir = '$id_parkir' AND status = 'masuk'";
    
    if (mysqli_query($conn, $update)) {
        logAktivitas($conn, $id_user, "Pembayaran CASH selesai untuk $id_parkir - Rp " . number_format($total_bayar,0,',','.'), 'transaksi');
        
        // Hapus session temporary
        unset($_SESSION['temp_transaksi']);
        unset($_SESSION['qris_aktif']);
        unset($_SESSION['qris_url']);
        
        // Redirect ke halaman sukses
        header("Location: parkir_keluar.php?cash_success=1&id=$id_parkir&bayar=$total_bayar&uang=$uang_dibayar&kembali=$kembalian");
        exit();
    } else {
        $error = "Gagal memproses pembayaran: " . mysqli_error($conn);
    }
}

// Proses SELESAI QRIS (dari tombol di halaman detail)
if (isset($_POST['selesai_qris_confirm'])) {
    $id_parkir = mysqli_real_escape_string($conn, $_POST['id_parkir']);
    $total_bayar = mysqli_real_escape_string($conn, $_POST['total_bayar']);
    $durasi = mysqli_real_escape_string($conn, $_POST['durasi']);
    $waktu_keluar = date('Y-m-d H:i:s');
    
    $update = "UPDATE tb_transaksi SET 
               waktu_keluar = '$waktu_keluar',
               durasi_jam = '$durasi',
               total_bayar = '$total_bayar',
               metode_bayar = 'qris',
               id_user_keluar = '$id_user',
               status = 'selesai'
               WHERE id_parkir = '$id_parkir' AND status = 'masuk'";
    
    if (mysqli_query($conn, $update)) {
        logAktivitas($conn, $id_user, "Pembayaran QRIS selesai untuk $id_parkir - Rp " . number_format($total_bayar,0,',','.'), 'transaksi');
        
        // Hapus session temporary
        unset($_SESSION['temp_transaksi']);
        unset($_SESSION['qris_aktif']);
        unset($_SESSION['qris_url']);
        
        // Redirect ke halaman sukses
        header("Location: parkir_keluar.php?qris_success=1&id=$id_parkir&bayar=$total_bayar");
        exit();
    } else {
        $error = "Gagal memproses pembayaran: " . mysqli_error($conn);
    }
}

// Kembali ke detail tanpa kehilangan data
if (isset($_GET['kembali_ke_detail'])) {
    header("Location: parkir_keluar.php?detail=1");
    exit();
}

// Cek status QRIS dari database (untuk AJAX)
if (isset($_GET['check_qris_status'])) {
    $id_parkir = mysqli_real_escape_string($conn, $_GET['id']);
    $query = mysqli_query($conn, "SELECT status FROM tb_transaksi WHERE id_parkir='$id_parkir'");
    $data = mysqli_fetch_assoc($query);
    echo json_encode(['status' => $data['status']]);
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parkir Keluar - Sistem Parkir</title>
    <link rel="stylesheet" href="../assets/css/petugas/parkir_klr.css">

</head>
<body>
    <div class="navbar">
        <div class="nav-left">
            <a href="index.php" class="back-btn">←</a>
            <span class="nav-title">Transaksi Parkir Keluar</span>
        </div>
        <div class="user-info">
            <span class="user-name"><?= $petugas['nama_lengkap'] ?></span>
            <a href="logout.php" class="logout-btn">Logout</a>
        </div>
    </div>
    
    <div class="container">
        
        <!-- Halaman Kalkulator CASH -->
        <?php if (isset($_GET['cash']) && isset($_SESSION['temp_transaksi'])): 
            $data = $_SESSION['temp_transaksi'];
        ?>
            <div class="card">
                <div class="card-header">
                    <div class="icon">🧮</div>
                    <h2>Pembayaran CASH</h2>
                    <p>Masukkan jumlah uang yang diterima</p>
                </div>
                
                <div class="detail-card" style="background: linear-gradient(135deg, #28a745 0%, #20c997 100%);">
                    <div class="detail-row">
                        <span class="detail-label">ID Parkir</span>
                        <span class="detail-value" style="font-size: 20px;"><?= $data['id_parkir'] ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Total yang harus dibayar</span>
                        <span class="detail-value" style="font-size: 24px;">Rp <?= number_format($data['total_bayar'], 0, ',', '.') ?></span>
                    </div>
                </div>
                
                <div class="kalkulator-box">
                    <div class="uang-row">
                        <span class="uang-label">Uang Dibayar</span>
                        <input type="text" id="uang_dibayar" class="uang-input" placeholder="0" oninput="hitungKembalian(<?= $data['total_bayar'] ?>)" value="0">
                    </div>
                    
                    <div class="uang-row">
                        <span class="uang-label">Kembalian</span>
                        <div id="kembalian_display" class="uang-result kurang">Rp 0</div>
                    </div>
                    
                    <div class="nominal-buttons">
                        <button type="button" class="nominal-btn" onclick="tambahNominal(5000)">Rp 5.000</button>
                        <button type="button" class="nominal-btn" onclick="tambahNominal(10000)">Rp 10.000</button>
                        <button type="button" class="nominal-btn" onclick="tambahNominal(20000)">Rp 20.000</button>
                        <button type="button" class="nominal-btn" onclick="tambahNominal(50000)">Rp 50.000</button>
                        <button type="button" class="nominal-btn" onclick="tambahNominal(100000)">Rp 100.000</button>
                        <button type="button" class="nominal-btn" onclick="resetUang()">Reset</button>
                    </div>
                    
                    <div id="warning_message" style="display: none;" class="error-message">
                        Uang yang dibayarkan kurang dari total!
                    </div>
                </div>
                
                <form method="POST" id="formCash">
                    <input type="hidden" name="id_parkir" value="<?= $data['id_parkir'] ?>">
                    <input type="hidden" name="total_bayar" value="<?= $data['total_bayar'] ?>">
                    <input type="hidden" name="durasi" value="<?= $data['durasi'] ?>">
                    <input type="hidden" name="uang_dibayar" id="uang_dibayar_hidden" value="0">
                    <input type="hidden" name="kembalian" id="kembalian_hidden" value="0">
                    
                    <div class="btn-group" style="flex-direction: column;">
                        <button type="submit" name="selesai_cash" id="btnSelesai" class="btn btn-selesai" disabled>
                            ✓ SELESAIKAN TRANSAKSI
                        </button>
                        <a href="?kembali_ke_detail=1" class="btn btn-kembali" style="text-align: center;">
                            ← Kembali ke Detail
                        </a>
                    </div>
                </form>
            </div>
            
            <script>
                function hitungKembalian(total) {
                    let uang = document.getElementById('uang_dibayar').value.replace(/[^\d]/g, '');
                    uang = uang ? parseInt(uang) : 0;
                    
                    let kembalian = uang - total;
                    let display = document.getElementById('kembalian_display');
                    let warning = document.getElementById('warning_message');
                    let btnSelesai = document.getElementById('btnSelesai');
                    
                    document.getElementById('uang_dibayar_hidden').value = uang;
                    document.getElementById('kembalian_hidden').value = kembalian;
                    
                    if (kembalian < 0) {
                        display.className = 'uang-result kurang';
                        display.innerHTML = 'Rp ' + Math.abs(kembalian).toLocaleString('id-ID') + ' (Kurang)';
                        warning.style.display = 'block';
                        btnSelesai.disabled = true;
                    } else if (kembalian === 0) {
                        display.className = 'uang-result cukup';
                        display.innerHTML = 'Rp 0 (Pas)';
                        warning.style.display = 'none';
                        btnSelesai.disabled = false;
                    } else {
                        display.className = 'uang-result lebih';
                        display.innerHTML = 'Rp ' + kembalian.toLocaleString('id-ID');
                        warning.style.display = 'none';
                        btnSelesai.disabled = false;
                    }
                }
                
                function tambahNominal(nominal) {
                    let uangInput = document.getElementById('uang_dibayar');
                    let uangSekarang = uangInput.value.replace(/[^\d]/g, '');
                    uangSekarang = uangSekarang ? parseInt(uangSekarang) : 0;
                    
                    let total = uangSekarang + nominal;
                    uangInput.value = total.toLocaleString('id-ID');
                    
                    hitungKembalian(<?= $data['total_bayar'] ?>);
                }
                
                function resetUang() {
                    document.getElementById('uang_dibayar').value = '0';
                    hitungKembalian(<?= $data['total_bayar'] ?>);
                }
                
                document.getElementById('uang_dibayar').addEventListener('keyup', function(e) {
                    let value = this.value.replace(/[^\d]/g, '');
                    if (value) {
                        this.value = parseInt(value).toLocaleString('id-ID');
                    } else {
                        this.value = '0';
                    }
                    hitungKembalian(<?= $data['total_bayar'] ?>);
                });
            </script>
        
        <!-- Halaman Detail Parkir (setelah cari) -->
        <?php elseif (isset($_GET['detail']) && isset($_SESSION['temp_transaksi'])): 
            $data = $_SESSION['temp_transaksi'];
            
            // Cek apakah QRIS sedang aktif
            $qris_aktif = isset($_SESSION['qris_aktif']) && $_SESSION['qris_aktif']['id_parkir'] == $data['id_parkir'];
            $sisa_waktu = 0;
            $qris_url = '';
            if ($qris_aktif) {
                $waktu_mulai = $_SESSION['qris_aktif']['waktu_mulai'];
                $sisa_waktu = 300 - (time() - $waktu_mulai);
                if ($sisa_waktu <= 0) {
                    unset($_SESSION['qris_aktif']);
                    unset($_SESSION['qris_url']);
                    $qris_aktif = false;
                } else {
                    $qris_url = $_SESSION['qris_url'] ?? '';
                }
            }
        ?>
            <div class="card">
                <div class="card-header">
                    <div class="icon">📋</div>
                    <h2>Detail Parkir</h2>
                    <p>Pilih metode pembayaran</p>
                </div>
                
                <!-- Info Parkir -->
                <div class="detail-card">
                    <div class="detail-row">
                        <span class="detail-label">ID Parkir</span>
                        <span class="detail-value" style="font-size: 24px; font-weight: bold;"><?= $data['id_parkir'] ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Jenis Kendaraan</span>
                        <span class="detail-value"><?= $data['nama_jenis'] ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Area Parkir</span>
                        <span class="detail-value"><?= $data['kode_area'] ?> - <?= $data['nama_area'] ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Ciri-ciri</span>
                        <span class="detail-value"><?= $data['ciri_ciri'] ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Waktu Masuk</span>
                        <span class="detail-value"><?= date('d/m/Y H:i', strtotime($data['waktu_masuk'])) ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Petugas Masuk</span>
                        <span class="detail-value"><?= $data['petugas_masuk'] ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Durasi</span>
                        <span class="detail-value"><?= $data['durasi'] ?> Jam</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label">Tarif/Jam</span>
                        <span class="detail-value">Rp <?= number_format($data['tarif'], 0, ',', '.') ?></span>
                    </div>
                </div>
                
                <!-- Total Harga -->
                <div class="total-harga">
                    <div class="label">TOTAL BAYAR</div>
                    <div class="value">Rp <?= number_format($data['total_bayar'], 0, ',', '.') ?></div>
                </div>
                
                <!-- Status QRIS jika aktif -->
                <?php if ($qris_aktif && $sisa_waktu > 0): ?>
                <div class="qris-status">
                    <div style="font-size: 24px; margin-bottom: 10px;">📱 QRIS AKTIF</div>
                    <div style="font-size: 14px; color: #511f8a; margin-bottom: 10px;">
                        Silakan scan QR code yang sudah terbuka di layar terpisah
                    </div>
                    <div class="timer-status">
                        ⏱️ <span id="timer_sisa"><?= sprintf("%02d:%02d", floor($sisa_waktu / 60), $sisa_waktu % 60) ?></span>
                    </div>
                    <div style="margin-top: 15px;">
                        <a href="#" onclick="bukaQRIS()" class="btn btn-qris" style="display: inline-block; padding: 10px 20px; text-decoration: none; font-size: 14px;">
                            🔄 Buka QR Code
                        </a>
                    </div>
                </div>
                
                <!-- Tombol Selesai QRIS -->
                <div style="margin-top: 15px; text-align: center;">
                    <form method="POST">
                        <input type="hidden" name="id_parkir" value="<?= $data['id_parkir'] ?>">
                        <input type="hidden" name="total_bayar" value="<?= $data['total_bayar'] ?>">
                        <input type="hidden" name="durasi" value="<?= $data['durasi'] ?>">
                        <button type="submit" name="selesai_qris_confirm" class="btn btn-selesai" style="background: #28a745; width: auto; padding: 12px 30px;" onclick="return confirm('Pastikan pembayaran QRIS sudah sukses?')">
                            ✓ SELESAIKAN TRANSAKSI QRIS
                        </button>
                    </form>
                </div>
                <?php endif; ?>
                
                <!-- Tombol Pilih Metode (hanya tampil jika QRIS belum aktif) -->
                <?php if (!$qris_aktif): ?>
                <div class="btn-group">
                    <a href="?metode=cash" class="btn btn-cash">
                        💵 CASH
                    </a>
                    <a href="#" onclick="bukaQRIS()" class="btn btn-qris" id="btnQRIS">
                        📱 QRIS
                    </a>
                </div>
                <?php endif; ?>
                
                <div style="text-align: center; margin-top: 20px;">
                    <a href="parkir_keluar.php" style="color: #666;">← Cari ID Lain (Hapus Data Saat Ini)</a>
                </div>
            </div>
            
            <script>
                let qrisWindow = null;
                let timerInterval = null;
                let qrisUrl = '<?= $qris_url ?>';
                
                function bukaQRIS() {
                    <?php if ($qris_aktif && $qris_url): ?>
                        if (qrisWindow && !qrisWindow.closed) {
                            qrisWindow.focus();
                        } else {
                            qrisWindow = window.open(qrisUrl, '_blank', 'width=550,height=750,resizable=yes,scrollbars=yes');
                            if (qrisWindow) {
                                qrisWindow.focus();
                            } else {
                                alert("Harap izinkan popup untuk membuka QR code.\nAtau klik OK untuk membuka di tab baru.");
                                window.open(qrisUrl, '_blank');
                            }
                        }
                    <?php else: ?>
                        // Jika QRIS belum aktif, redirect ke metode qris
                        window.location.href = '?metode=qris';
                    <?php endif; ?>
                }
                
                // Timer untuk sisa waktu QRIS
                <?php if ($qris_aktif && $sisa_waktu > 0): ?>
                let timeLeft = <?= $sisa_waktu ?>;
                const timerElement = document.getElementById('timer_sisa');
                
                function updateTimerQRIS() {
                    if (timeLeft <= 0) {
                        if (timerElement) timerElement.textContent = '00:00';
                        // Refresh halaman setelah kadaluarsa
                        location.reload();
                        return;
                    }
                    let minutes = Math.floor(timeLeft / 60);
                    let seconds = timeLeft % 60;
                    if (timerElement) timerElement.textContent = `${minutes.toString().padStart(2, '0')}:${seconds.toString().padStart(2, '0')}`;
                    timeLeft--;
                    setTimeout(updateTimerQRIS, 1000);
                }
                updateTimerQRIS();
                <?php endif; ?>
            </script>
        
        <!-- Halaman Sukses CASH -->
        <?php elseif (isset($_GET['cash_success'])): ?>
            <div class="card">
                <div class="success-page">
                    <div class="success-icon">✅</div>
                    <h2 style="margin-bottom: 15px; color: #28a745;">Pembayaran Berhasil!</h2>
                    
                    <div class="transaction-id">
                        <?= $_GET['id'] ?>
                    </div>
                    
                    <div class="detail-transaksi">
                        <div class="row">
                            <span>Total Bayar:</span>
                            <span style="font-weight: bold;">Rp <?= number_format($_GET['bayar'], 0, ',', '.') ?></span>
                        </div>
                        <div class="row">
                            <span>Uang Dibayar:</span>
                            <span style="font-weight: bold;">Rp <?= number_format($_GET['uang'], 0, ',', '.') ?></span>
                        </div>
                        <div class="row">
                            <span>Kembalian:</span>
                            <span style="font-weight: bold; color: #28a745;">Rp <?= number_format($_GET['kembali'], 0, ',', '.') ?></span>
                        </div>
                    </div>
                    
                    <div style="background: #d4edda; padding: 15px; border-radius: 10px; margin: 20px 0;">
                        <span>💰 Uang telah diterima petugas</span>
                    </div>
                    
                    <div style="display: flex; gap: 15px; margin-top: 20px;">
                        <a href="parkir_keluar.php" class="btn btn-cash" style="flex: 1; text-decoration: none; text-align: center;">
                            Transaksi Baru
                        </a>
                        <a href="index.php" class="btn btn-qris" style="flex: 1; text-decoration: none; text-align: center;">
                            Ke Dashboard
                        </a>
                    </div>
                </div>
            </div>
        
        <!-- Halaman Sukses QRIS -->
        <?php elseif (isset($_GET['qris_success'])): ?>
            <div class="card">
                <div class="success-page">
                    <div class="success-icon">✅</div>
                    <h2 style="margin-bottom: 15px; color: #6f42c1;">Pembayaran Berhasil!</h2>
                    
                    <div class="transaction-id">
                        <?= $_GET['id'] ?>
                    </div>
                    
                    <div style="background: #e2d5f2; padding: 20px; border-radius: 15px; margin: 20px 0;">
                        <div style="font-size: 16px; color: #511f8a; margin-bottom: 10px;">Total Dibayar (QRIS)</div>
                        <div style="font-size: 48px; font-weight: bold; color: #6f42c1;">
                            Rp <?= number_format($_GET['bayar'], 0, ',', '.') ?>
                        </div>
                        <div style="margin-top: 15px; color: #511f8a;">
                            <span>📱 Pembayaran QRIS sukses</span>
                        </div>
                    </div>
                    
                    <div style="display: flex; gap: 15px; margin-top: 20px;">
                        <a href="parkir_keluar.php" class="btn btn-cash" style="flex: 1; text-decoration: none; text-align: center;">
                            Transaksi Baru
                        </a>
                        <a href="index.php" class="btn btn-qris" style="flex: 1; text-decoration: none; text-align: center;">
                            Ke Dashboard
                        </a>
                    </div>
                </div>
            </div>
        
        <!-- Halaman Utama (Pencarian) -->
        <?php else: ?>
            <!-- Card Pencarian -->
            <div class="card">
                <div class="card-header">
                    <div class="icon">🔍</div>
                    <h2>Cari Data Parkir</h2>
                    <p>Masukkan ID Parkir untuk memproses pembayaran</p>
                </div>
                
                <?php if ($error): ?>
                    <div class="error-message">
                        ⚠️ <?= $error ?>
                    </div>
                <?php endif; ?>
                
                <div class="search-box">
                    <form method="POST">
                        <div class="form-group">
                            <label for="id_parkir">ID Parkir</label>
                            <input type="text" class="form-control" id="id_parkir" name="id_parkir" 
                                   placeholder="Contoh: PKR202412011234" required 
                                   value="<?= isset($_POST['id_parkir']) ? htmlspecialchars($_POST['id_parkir']) : '' ?>">
                        </div>
                        <button type="submit" name="cari" class="btn btn-search">
                            🔍 Cari Data
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Info Panduan -->
            <div class="card" style="background: #e7f3ff;">
                <h4 style="margin-bottom: 10px;">📌 Alur Transaksi Keluar:</h4>
                <ol style="margin-left: 20px; color: #333; line-height: 1.8;">
                    <li>Masukkan <strong>ID Parkir</strong> dari struk</li>
                    <li>Sistem akan menampilkan detail kendaraan dan <strong>total bayar</strong></li>
                    <li>Pilih metode pembayaran: <strong>CASH</strong> atau <strong>QRIS</strong></li>
                    <li><strong>Untuk CASH:</strong> Masukkan jumlah uang, hitung kembalian, lalu klik SELESAI</li>
                    <li><strong>Untuk QRIS:</strong> Klik tombol QRIS, akan terbuka tab baru dengan QR code, scan dan klik SELESAI</li>
                    <li>Status parkir otomatis berubah menjadi <strong>SELESAI</strong></li>
                </ol>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>