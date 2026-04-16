<?php
// =============================================
// KONEKSI DATABASE UNTUK HOSTING
// Sesuaikan dengan data dari control panel hosting
// =============================================

// Set zona waktu ke Jakarta (WIB)
date_default_timezone_set('Asia/Jakarta');

// =============================================
// !!! GANTI DATA INI DENGAN PUNYA ANDA !!!
// =============================================
$host = "sql313.infinityfree.com";        // Ganti dengan host database Anda
$user = "if0_41665206";           // Ganti dengan username database Anda
$pass = "Sisparkir123";           // Ganti dengan password database Anda
$db = "if0_41665206_db_parkir";   // Ganti dengan nama database Anda

// =============================================
// KONEKSI KE DATABASE
// =============================================
$conn = mysqli_connect($host, $user, $pass, $db);

// Cek koneksi
if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}

// Set charset ke UTF-8
mysqli_set_charset($conn, "utf8mb4");

// =============================================
// FUNGSI-FUNGSI YANG DIPERLUKAN
// =============================================

// Fungsi untuk generate ID Parkir otomatis (PHP version)
function generateIdParkir($conn) {
    $tanggal = date('Ymd');
    $found = false;
    $id_parkir = '';
    
    while (!$found) {
        $random = rand(1000, 9999);
        $id_parkir = "PKR" . $tanggal . $random;
        
        $cek = mysqli_query($conn, "SELECT id_parkir FROM tb_transaksi WHERE id_parkir = '$id_parkir'");
        if ($cek && mysqli_num_rows($cek) == 0) {
            $found = true;
        }
    }
    return $id_parkir;
}

// Fungsi untuk mencatat log aktivitas
function logAktivitas($conn, $id_user, $aktivitas, $tipe = 'other') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
    
    $id_user = mysqli_real_escape_string($conn, $id_user);
    $aktivitas = mysqli_real_escape_string($conn, $aktivitas);
    $tipe = mysqli_real_escape_string($conn, $tipe);
    $ip = mysqli_real_escape_string($conn, $ip);
    $user_agent = mysqli_real_escape_string($conn, $user_agent);
    
    $query = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, tipe, ip_address, user_agent) 
              VALUES ('$id_user', '$aktivitas', '$tipe', '$ip', '$user_agent')";
    return mysqli_query($conn, $query);
}

// Fungsi untuk mendapatkan data petugas yang login
function getPetugas($conn, $id_user) {
    $id_user = mysqli_real_escape_string($conn, $id_user);
    $query = mysqli_query($conn, "SELECT * FROM users WHERE id_user = '$id_user' AND role = 'petugas'");
    if ($query && mysqli_num_rows($query) > 0) {
        return mysqli_fetch_assoc($query);
    }
    return null;
}

// Fungsi untuk cek login petugas
function cekLoginPetugas() {
    session_start();
    if (!isset($_SESSION['id_user']) || $_SESSION['role'] != 'petugas') {
        header("Location: login.php");
        exit();
    }
}

// Fungsi untuk mendapatkan tarif
function getTarif($conn, $id_jenis_kendaraan) {
    $query = mysqli_query($conn, "SELECT tarif_per_jam FROM tb_tarif_parkir 
                                  WHERE id_jenis_kendaraan = '$id_jenis_kendaraan' 
                                  AND status = 'aktif' 
                                  ORDER BY berlaku_mulai DESC LIMIT 1");
    if ($query && mysqli_num_rows($query) > 0) {
        $data = mysqli_fetch_assoc($query);
        return $data['tarif_per_jam'];
    }
    return 0;
}
?>