<?php
// Aktifkan error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once '../koneksi.php';

// Jika sudah login sebagai admin, redirect ke dashboard
if (isset($_SESSION['id_user']) && $_SESSION['role'] == 'admin') {
    header("Location: index.php");
    exit();
}

$error = '';

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = md5($_POST['password']);
    
    $query = "SELECT * FROM users WHERE username='$username' AND password='$password' AND role='admin'";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        
        // Set session
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama'] = $user['nama_lengkap'];
        $_SESSION['role'] = $user['role'];
        
        // Catat log login
        logAktivitas($conn, $user['id_user'], "Login ke sistem sebagai admin", 'login');
        
        // Redirect ke dashboard admin
        header("Location: index.php");
        exit();
    } else {
        $error = "Username atau password salah, atau Anda bukan admin!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Sistem Parkir</title>
    <link rel="stylesheet" href="../assets/css/admin/lgn.css">
</head>
<body>
    <div class="login-container">
        <div class="header">
            <div class="icon">👑</div>
            <h2>Login Admin</h2>
            <p>Sistem Manajemen Parkir - Administrator</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message">
                <strong>⚠️ Error!</strong> <?= $error ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required 
                       placeholder="Masukkan username admin" autocomplete="off"
                       value="<?= isset($_POST['username']) ? htmlspecialchars($_POST['username']) : '' ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required 
                       placeholder="Masukkan password">
            </div>
            
            <button type="submit" name="login" class="btn-login">
                Login sebagai Admin
            </button>
        </form>
        
        <div class="back-link">
            <a href="../index.php">
                <span>←</span> Kembali ke Halaman Utama
            </a>
        </div>
        
        <div class="security-badge">
            <span>🛡️ Secure Login</span>
            <span>🔒 SSL Encrypted</span>
        </div>
    </div>
</body>
</html>