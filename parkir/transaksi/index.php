<?php
// Aktifkan error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../koneksi.php';

// Cek apakah ada parameter valid
if (!isset($_GET['id']) || !isset($_GET['token'])) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>QRIS Payment - Sistem Parkir</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
            body {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 20px;
            }
            .message-card {
                background: white;
                border-radius: 20px;
                padding: 50px;
                text-align: center;
                max-width: 500px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            }
            .icon { font-size: 80px; color: #dc3545; margin-bottom: 20px; }
            h1 { color: #333; margin-bottom: 15px; }
            p { color: #666; margin-bottom: 25px; line-height: 1.6; }
            .btn {
                display: inline-block;
                padding: 12px 30px;
                background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
                color: white;
                text-decoration: none;
                border-radius: 10px;
                font-weight: 600;
            }
        </style>
    </head>
    <body>
        <div class="message-card">
            <div class="icon">🔒</div>
            <h1>QRIS Belum Aktif</h1>
            <p>Halaman QRIS hanya dapat diakses melalui proses transaksi parkir yang valid.</p>
            <a href="../petugas/parkir_keluar.php" class="btn">Kembali ke Transaksi</a>
        </div>
    </body>
    </html>
    <?php
    exit();
}

$id_parkir = mysqli_real_escape_string($conn, $_GET['id']);
$token = mysqli_real_escape_string($conn, $_GET['token']);
$total_bayar = isset($_GET['total']) ? mysqli_real_escape_string($conn, $_GET['total']) : 0;

// Validasi token
$expected_token = md5($id_parkir . date('Ymd') . 'sistem_parkir_2024');

if ($token !== $expected_token) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Akses Ditolak</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
            body {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 20px;
            }
            .message-card {
                background: white;
                border-radius: 20px;
                padding: 50px;
                text-align: center;
                max-width: 500px;
            }
            .icon { font-size: 80px; color: #dc3545; margin-bottom: 20px; }
            h1 { color: #333; margin-bottom: 15px; }
            .btn {
                display: inline-block;
                padding: 12px 30px;
                background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
                color: white;
                text-decoration: none;
                border-radius: 10px;
            }
        </style>
    </head>
    <body>
        <div class="message-card">
            <div class="icon">⛔</div>
            <h1>Akses Ditolak</h1>
            <p>Token tidak valid atau sesi telah berakhir.</p>
            <a href="../petugas/parkir_keluar.php" class="btn">Kembali</a>
        </div>
    </body>
    </html>
    <?php
    exit();
}

if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'petugas') {
    header("Location: ../petugas/login.php");
    exit();
}

$id_user = $_SESSION['id_user'];

// Ambil data transaksi
$query = "SELECT t.*, jk.nama_jenis 
          FROM tb_transaksi t
          JOIN tb_jenis_kendaraan jk ON t.id_jenis_kendaraan = jk.id_jenis_kendaraan
          WHERE t.id_parkir = '$id_parkir' AND t.status = 'masuk'";
$result = mysqli_query($conn, $query);

if (mysqli_num_rows($result) == 0) {
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Transaksi Tidak Ditemukan</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
            body {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                min-height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 20px;
            }
            .message-card {
                background: white;
                border-radius: 20px;
                padding: 50px;
                text-align: center;
            }
            .icon { font-size: 80px; color: #dc3545; margin-bottom: 20px; }
            h1 { color: #333; margin-bottom: 15px; }
            .btn {
                display: inline-block;
                padding: 12px 30px;
                background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
                color: white;
                text-decoration: none;
                border-radius: 10px;
            }
        </style>
    </head>
    <body>
        <div class="message-card">
            <div class="icon">❌</div>
            <h1>Transaksi Tidak Ditemukan</h1>
            <p>Data parkir tidak ditemukan atau sudah selesai diproses.</p>
            <a href="../petugas/parkir_keluar.php" class="btn">Kembali</a>
        </div>
    </body>
    </html>
    <?php
    exit();
}

$data = mysqli_fetch_assoc($result);
$total_bayar = $data['total_bayar'] ?: $total_bayar;
$durasi = $data['durasi_jam'] ?: 1;

// Generate random amount untuk kode unik
$random_amount = rand(1000, 9999);

// Proses jika tombol "Bayar" diklik
if (isset($_POST['simulasi_bayar'])) {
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
        
        // Hapus session QRIS aktif di petugas
        unset($_SESSION['qris_aktif']);
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Pembayaran Berhasil</title>
            <style>
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }
                body {
                    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
                    background: rgba(0,0,0,0.5);
                    display: flex;
                    justify-content: center;
                    align-items: center;
                    min-height: 100vh;
                }
                .popup {
                    background: white;
                    border-radius: 20px;
                    padding: 40px;
                    text-align: center;
                    max-width: 400px;
                    width: 90%;
                    box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                    animation: fadeIn 0.3s ease-out;
                }
                @keyframes fadeIn {
                    from {
                        opacity: 0;
                        transform: scale(0.9);
                    }
                    to {
                        opacity: 1;
                        transform: scale(1);
                    }
                }
                .icon {
                    font-size: 80px;
                    color: #28a745;
                    margin-bottom: 20px;
                }
                h2 {
                    color: #28a745;
                    margin-bottom: 10px;
                }
                p {
                    color: #666;
                    margin-bottom: 20px;
                }
                .id-parkir {
                    background: #f8f9fa;
                    padding: 10px;
                    border-radius: 10px;
                    font-family: monospace;
                    font-size: 16px;
                    margin: 15px 0;
                    color: #1e3c72;
                    font-weight: bold;
                }
                .amount {
                    font-size: 24px;
                    font-weight: bold;
                    color: #28a745;
                    margin: 10px 0;
                }
                .btn-close {
                    background: #28a745;
                    color: white;
                    border: none;
                    padding: 12px 30px;
                    border-radius: 10px;
                    font-size: 16px;
                    font-weight: 600;
                    cursor: pointer;
                    margin-top: 10px;
                    transition: all 0.3s;
                }
                .btn-close:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 5px 15px rgba(40, 167, 69, 0.3);
                }
            </style>
        </head>
        <body>
            <div class="popup">
                <div class="icon">✅</div>
                <h2>Pembayaran Berhasil!</h2>
                <p>Transaksi QRIS telah diproses</p>
                <div class="id-parkir">ID Parkir: <?= $id_parkir ?></div>
                <div class="amount">Rp <?= number_format($total_bayar, 0, ',', '.') ?></div>
                <p>Terima kasih telah menggunakan layanan kami.</p>
                <button class="btn-close" onclick="tutupDanRedirect()">Tutup</button>
            </div>
            <script>
                function tutupDanRedirect() {
                    // Redirect halaman petugas ke halaman sukses
                    if (window.opener && !window.opener.closed) {
                        window.opener.location.href = '../petugas/parkir_keluar.php?qris_success=1&id=<?= $id_parkir ?>&bayar=<?= $total_bayar ?>';
                    }
                    window.close();
                }
            </script>
        </body>
        </html>
        <?php
        exit();
    } else {
        $error_payment = "Gagal memproses pembayaran: " . mysqli_error($conn);
    }
}

// Data untuk QR Code
$merchant_name = "PT SISTEM PARKIR";
$merchant_code = "1234567890";
$amount = $total_bayar;

// Format QRIS standard (simulasi)
$qris_data = "QRIS|$merchant_name|$merchant_code|$id_parkir|$amount|$random_amount";
$qris_qr_url = "https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=" . urlencode($qris_data);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QRIS Payment - Sistem Parkir</title>
    <style>
        /* ============================================
   QRIS PAYMENT - PREMIUM ELEGANT THEME
   Warna: Abu Tua (#1a1a2e, #2a2a2a, #1f1f1f) + Emas (#D4AF37, #FFD700)
   ============================================ */

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: 'Segoe UI', 'Montserrat', 'Poppins', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #0f0f1a 0%, #1a1a2e 50%, #16213e 100%);
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
    position: relative;
}

/* Efek elegan */
body::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: radial-gradient(circle at 20% 50%, rgba(212, 175, 55, 0.08) 0%, transparent 50%);
    pointer-events: none;
}

.qris-container {
    max-width: 550px;
    width: 100%;
    animation: fadeInUp 0.5s ease-out;
}

@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* ========== QRIS CARD ========== */
.qris-card {
    background: linear-gradient(145deg, #242435 0%, #1a1a2a 100%);
    border-radius: 32px;
    padding: 40px;
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.4);
    border: 1px solid rgba(212, 175, 55, 0.25);
    transition: all 0.3s ease;
    position: relative;
    z-index: 1;
}

.qris-card:hover {
    border-color: rgba(212, 175, 55, 0.5);
    box-shadow: 0 35px 70px rgba(0, 0, 0, 0.5);
}

/* ========== HEADER ========== */
.header {
    text-align: center;
    margin-bottom: 30px;
}

.header .icon {
    font-size: 60px;
    background: linear-gradient(135deg, #D4AF37, #B8860B);
    width: 110px;
    height: 110px;
    line-height: 110px;
    border-radius: 50%;
    margin: 0 auto 20px;
    color: #1a1a2e;
    box-shadow: 0 15px 30px rgba(212, 175, 55, 0.3);
    transition: all 0.3s ease;
}

.header .icon:hover {
    transform: scale(1.05);
    box-shadow: 0 20px 40px rgba(212, 175, 55, 0.4);
}

.header h1 {
    background: linear-gradient(135deg, #F5E6A3 0%, #D4AF37 50%, #FFD700 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    font-size: 32px;
    margin-bottom: 8px;
    font-weight: 600;
}

.header p {
    color: rgba(255, 255, 255, 0.6);
    font-size: 14px;
    letter-spacing: 1px;
}

/* ========== QR BOX ========== */
.qr-box {
    background: rgba(212, 175, 55, 0.05);
    border-radius: 24px;
    padding: 30px;
    text-align: center;
    margin-bottom: 25px;
    border: 1px solid rgba(212, 175, 55, 0.2);
}

.qr-image {
    width: 280px;
    height: 280px;
    margin: 0 auto 20px;
    background: white;
    border-radius: 24px;
    padding: 15px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.3s ease;
}

.qr-image:hover {
    transform: scale(1.02);
    box-shadow: 0 15px 35px rgba(212, 175, 55, 0.2);
}

.qr-image img {
    max-width: 100%;
    max-height: 100%;
    border-radius: 12px;
}

/* ========== AMOUNT ========== */
.amount {
    font-size: 38px;
    font-weight: 800;
    background: linear-gradient(135deg, #F5E6A3 0%, #D4AF37 50%, #FFD700 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    margin: 20px 0;
}

/* ========== PARKIR ID ========== */
.parkir-id {
    background: rgba(212, 175, 55, 0.1);
    padding: 15px;
    border-radius: 14px;
    font-family: 'Courier New', monospace;
    font-size: 18px;
    font-weight: 600;
    margin: 15px 0;
    letter-spacing: 1px;
    color: #D4AF37;
    border: 1px solid rgba(212, 175, 55, 0.3);
}

/* ========== INFO BOX ========== */
.info-box {
    background: rgba(212, 175, 55, 0.08);
    border-radius: 16px;
    padding: 18px;
    margin: 20px 0;
    text-align: center;
    border-left: 4px solid #D4AF37;
    color: rgba(255, 255, 255, 0.7);
    font-size: 14px;
}

.info-box strong {
    color: #D4AF37;
}

/* ========== TIMER BOX ========== */
.timer-box {
    background: rgba(212, 175, 55, 0.05);
    border-radius: 16px;
    padding: 15px;
    margin: 15px 0;
    text-align: center;
    border: 1px solid rgba(212, 175, 55, 0.2);
}

.timer-box > div:first-child {
    color: rgba(255, 255, 255, 0.6);
    margin-bottom: 8px;
    font-size: 13px;
}

.timer {
    font-size: 38px;
    font-weight: bold;
    font-family: 'Courier New', monospace;
    background: linear-gradient(135deg, #D4AF37, #B8860B);
    color: #1a1a2e;
    padding: 12px 25px;
    border-radius: 50px;
    display: inline-block;
    letter-spacing: 3px;
    box-shadow: 0 5px 15px rgba(212, 175, 55, 0.3);
}

/* ========== SIMULASI BOX ========== */
.simulasi-box {
    background: linear-gradient(135deg, #D4AF37, #B8860B);
    border-radius: 20px;
    padding: 25px;
    margin-top: 20px;
    text-align: center;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
}

.simulasi-box p {
    color: #1a1a2e;
    margin-bottom: 12px;
    font-size: 14px;
    font-weight: 500;
}

.simulasi-box p:first-child {
    font-size: 16px;
    font-weight: 700;
    margin-bottom: 8px;
}

.btn-simulasi {
    background: white;
    color: #B8860B;
    width: 100%;
    padding: 16px;
    font-size: 18px;
    font-weight: 700;
    border: none;
    border-radius: 50px;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-top: 10px;
}

.btn-simulasi:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
    background: #f8f9fa;
}

.btn-simulasi:disabled {
    opacity: 0.5;
    cursor: not-allowed;
    transform: none;
}

/* ========== WARNING TEXT ========== */
.warning-text {
    background: rgba(255, 193, 7, 0.12);
    color: #ffd966;
    padding: 14px;
    border-radius: 14px;
    margin-top: 20px;
    font-size: 12px;
    text-align: center;
    border: 1px solid rgba(255, 193, 7, 0.3);
}

/* ========== ERROR MESSAGE ========== */
.error-message {
    background: rgba(220, 53, 69, 0.12);
    color: #ff8a8a;
    padding: 14px 18px;
    border-radius: 14px;
    margin-bottom: 25px;
    font-size: 14px;
    text-align: center;
    border: 1px solid rgba(220, 53, 69, 0.3);
    animation: shake 0.5s ease-in-out;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-5px); }
    75% { transform: translateX(5px); }
}

/* ========== MESSAGE CARD (untuk error pages) ========== */
.message-card {
    background: linear-gradient(145deg, #242435 0%, #1a1a2a 100%);
    border-radius: 28px;
    padding: 50px;
    text-align: center;
    max-width: 500px;
    width: 100%;
    border: 1px solid rgba(212, 175, 55, 0.25);
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.4);
    animation: fadeInUp 0.5s ease-out;
}

.message-card .icon {
    font-size: 80px;
    color: #D4AF37;
    margin-bottom: 20px;
}

.message-card h1 {
    background: linear-gradient(135deg, #F5E6A3 0%, #D4AF37 50%, #FFD700 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    font-size: 28px;
    margin-bottom: 15px;
}

.message-card p {
    color: rgba(255, 255, 255, 0.6);
    margin-bottom: 25px;
    line-height: 1.6;
}

.message-card .btn {
    display: inline-block;
    padding: 12px 30px;
    background: linear-gradient(135deg, #D4AF37, #B8860B);
    color: #1a1a2e;
    text-decoration: none;
    border-radius: 40px;
    font-weight: 600;
    transition: all 0.3s ease;
}

.message-card .btn:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 30px rgba(212, 175, 55, 0.4);
}

/* ========== POPUP SUCCESS ========== */
.popup {
    background: linear-gradient(145deg, #242435 0%, #1a1a2a 100%);
    border-radius: 28px;
    padding: 40px;
    text-align: center;
    max-width: 400px;
    width: 90%;
    border: 1px solid rgba(212, 175, 55, 0.3);
    box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5);
    animation: popupFadeIn 0.3s ease-out;
}

@keyframes popupFadeIn {
    from {
        opacity: 0;
        transform: scale(0.9);
    }
    to {
        opacity: 1;
        transform: scale(1);
    }
}

.popup .icon {
    font-size: 80px;
    color: #8bc34a;
    margin-bottom: 20px;
}

.popup h2 {
    background: linear-gradient(135deg, #8bc34a 0%, #28a745 100%);
    -webkit-background-clip: text;
    background-clip: text;
    color: transparent;
    margin-bottom: 10px;
}

.popup p {
    color: rgba(255, 255, 255, 0.6);
    margin-bottom: 20px;
}

.popup .id-parkir {
    background: rgba(212, 175, 55, 0.1);
    padding: 12px;
    border-radius: 12px;
    font-family: monospace;
    font-size: 16px;
    margin: 15px 0;
    color: #D4AF37;
    font-weight: bold;
}

.popup .amount {
    font-size: 28px;
    font-weight: bold;
    color: #8bc34a;
    margin: 10px 0;
}

.popup .btn-close {
    background: linear-gradient(135deg, #D4AF37, #B8860B);
    color: #1a1a2e;
    border: none;
    padding: 12px 30px;
    border-radius: 40px;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    margin-top: 10px;
    transition: all 0.3s ease;
}

.popup .btn-close:hover {
    transform: translateY(-2px);
    box-shadow: 0 5px 15px rgba(212, 175, 55, 0.4);
}

/* ========== FOOTER ========== */
.footer {
    margin-top: 25px;
    text-align: center;
    color: rgba(255, 255, 255, 0.35);
    font-size: 11px;
    letter-spacing: 0.5px;
}

/* ========== RESPONSIVE ========== */
@media (max-width: 550px) {
    .qris-card {
        padding: 25px 20px;
    }
    
    .qr-image {
        width: 220px;
        height: 220px;
    }
    
    .header h1 {
        font-size: 26px;
    }
    
    .header .icon {
        width: 80px;
        height: 80px;
        line-height: 80px;
        font-size: 45px;
    }
    
    .amount {
        font-size: 28px;
    }
    
    .timer {
        font-size: 28px;
        padding: 8px 20px;
    }
    
    .message-card {
        padding: 30px 20px;
    }
    
    .message-card h1 {
        font-size: 24px;
    }
}

@media (max-width: 400px) {
    .qr-image {
        width: 180px;
        height: 180px;
    }
    
    .qr-box {
        padding: 20px;
    }
    
    .parkir-id {
        font-size: 14px;
    }
    
    .btn-simulasi {
        font-size: 16px;
        padding: 14px;
    }
}

/* ========== SCROLLBAR PREMIUM ========== */
::-webkit-scrollbar {
    width: 8px;
    height: 8px;
}

::-webkit-scrollbar-track {
    background: #1a1a2a;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb {
    background: #D4AF37;
    border-radius: 10px;
}

::-webkit-scrollbar-thumb:hover {
    background: #FFD700;
}
    </style>
</head>
<body>
    <div class="qris-container">
        <div class="qris-card">
            <div class="header">
                <div class="icon">📱</div>
                <h1>QRIS Payment</h1>
                <p>Scan QR code untuk melakukan pembayaran</p>
            </div>
            
            <?php if (isset($error_payment) && $error_payment): ?>
                <div class="error-message">
                    ⚠️ <?= $error_payment ?>
                </div>
            <?php endif; ?>
            
            <!-- QR Code -->
            <div class="qr-box">
                <div class="qr-image">
                    <img src="<?= $qris_qr_url ?>" alt="QR Code" id="qrImage" onerror="this.onerror=null; this.parentElement.innerHTML='<div style=\'text-align:center\'><span style=\'font-size:40px;\'>⬛⬛⬛⬛⬛</span><br><span style=\'font-size:40px;\'>⬛ QRIS ⬛</span><br><span style=\'font-size:40px;\'>⬛⬛⬛⬛⬛</span><br><span style=\'font-size:12px; margin-top:10px;\'>(Demo QR Code)</span><br><button onclick=\"location.reload()\" style=\'margin-top:10px; padding:5px 10px;\'>Coba Lagi</button></div>';">
                </div>
                
                <div class="amount">
                    Rp <?= number_format($total_bayar, 0, ',', '.') ?>
                </div>
                
                <div class="parkir-id">
                    ID: <?= $id_parkir ?>
                </div>
                
                <div class="info-box">
                    <strong>🏦 Bank Central Asia (BCA)</strong><br>
                    a.n. PT Sistem Parkir Indonesia<br>
                    No. Rek: 1234567890<br>
                    Kode Unik: <strong><?= $random_amount ?></strong>
                </div>
                
                <div class="timer-box">
                    <div style="margin-bottom: 5px;">⏱️ Kode QR berlaku:</div>
                    <div class="timer" id="timer">05:00</div>
                </div>
                
                <p style="color: #666; font-size: 13px;">
                    Scan menggunakan aplikasi pembayaran yang mendukung QRIS<br>
                    (GoPay, OVO, Dana, LinkAja, Mobile Banking)
                </p>
            </div>
            
            <!-- SIMULASI PEMBAYARAN -->
            <div class="simulasi-box">
                <p style="color: white; margin-bottom: 10px;">🎮 Demo Pembayaran QRIS</p>
                <p style="color: rgba(255,255,255,0.9); font-size: 13px; margin-bottom: 15px;">
                    Klik tombol di bawah untuk simulasi pembayaran
                </p>
                <form method="POST">
                    <button type="submit" name="simulasi_bayar" class="btn-simulasi">
                        💳 Bayar Rp <?= number_format($total_bayar, 0, ',', '.') ?>
                    </button>
                </form>
            </div>
            
            <div class="warning-text">
                ⚠️ Ini adalah halaman DEMO. Klik tombol "Bayar" untuk simulasi pembayaran.<br>
                Pembayaran akan langsung diproses dan pendapatan tercatat.
            </div>
            
            <div class="footer">
                <p>© 2024 Sistem Parkir - QRIS Payment</p>
            </div>
        </div>
    </div>
    
    <script>
        // Timer 5 menit (300 detik)
        let timeLeft = 300;
        const timerElement = document.getElementById('timer');
        
        function formatTime(seconds) {
            let minutes = Math.floor(seconds / 60);
            let secs = seconds % 60;
            return `${minutes.toString().padStart(2, '0')}:${secs.toString().padStart(2, '0')}`;
        }
        
        function updateTimer() {
            if (timerElement) {
                timerElement.textContent = formatTime(timeLeft);
            }
            
            if (timeLeft <= 0) {
                if (timerElement) {
                    timerElement.textContent = '00:00';
                    timerElement.style.backgroundColor = '#dc3545';
                    timerElement.style.color = 'white';
                }
                
                // Tampilkan pesan kadaluarsa
                let timerBox = document.querySelector('.timer-box');
                if (timerBox) {
                    timerBox.innerHTML = '<div style="margin-bottom: 5px;">⚠️ Kode QR telah kadaluarsa!</div><div>Silakan minta petugas untuk generate ulang.</div>';
                    timerBox.style.backgroundColor = '#f8d7da';
                    timerBox.style.color = '#721c24';
                }
                
                // Nonaktifkan tombol simulasi
                let simulasiBtn = document.querySelector('.btn-simulasi');
                if (simulasiBtn) {
                    simulasiBtn.disabled = true;
                    simulasiBtn.style.opacity = '0.5';
                    simulasiBtn.style.cursor = 'not-allowed';
                }
                return;
            }
            
            timeLeft--;
            setTimeout(updateTimer, 1000);
        }
        
        updateTimer();
    </script>
</body>
</html>