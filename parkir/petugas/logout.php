<?php
// Aktifkan error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Mulai session
session_start();

// Coba include koneksi.php dengan pengecekan
$koneksi_file = dirname(__DIR__) . '/koneksi.php';
if (file_exists($koneksi_file)) {
    require_once $koneksi_file;
} else {
    // Jika file koneksi tidak ditemukan, tetap lanjutkan logout
    error_log("koneksi.php tidak ditemukan di: " . $koneksi_file);
}

try {
    // Catat log logout jika koneksi tersedia dan user login
    if (isset($_SESSION['id_user']) && isset($conn) && $conn) {
        $id_user = $_SESSION['id_user'];
        $nama = $_SESSION['nama'] ?? 'Unknown';
        
        // Catat ke database
        $ip = $_SERVER['REMOTE_ADDR'];
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        $aktivitas = "Logout dari sistem sebagai petugas";
        
        $query = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, tipe, ip_address, user_agent) 
                  VALUES ('$id_user', '$aktivitas', 'logout', '$ip', '$user_agent')";
        mysqli_query($conn, $query);
    }
} catch (Exception $e) {
    // Abaikan error, tetap lanjutkan logout
    error_log("Error saat mencatat log logout: " . $e->getMessage());
}

// Hapus semua session
$_SESSION = array();

// Hancurkan session cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Hancurkan session
session_destroy();

// Redirect ke halaman login
header("Location: login.php");
exit();
?>