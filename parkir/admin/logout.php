<?php
// Aktifkan error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Coba include koneksi.php
$koneksi_file = dirname(__DIR__) . '/koneksi.php';
if (file_exists($koneksi_file)) {
    require_once $koneksi_file;
}

try {
    // Catat log logout jika user login
    if (isset($_SESSION['id_user']) && isset($conn) && $conn) {
        $id_user = $_SESSION['id_user'];
        $nama = $_SESSION['nama'] ?? 'Admin';
        
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $aktivitas = "Logout dari sistem sebagai admin";
        
        $query = "INSERT INTO tb_log_aktivitas (id_user, aktivitas, tipe, ip_address, user_agent) 
                  VALUES ('$id_user', '$aktivitas', 'logout', '$ip', '$user_agent')";
        @mysqli_query($conn, $query);
    }
} catch (Exception $e) {
    // Abaikan error, tetap lanjutkan logout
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

// Redirect ke halaman login admin
header("Location: login.php");
exit();
?>