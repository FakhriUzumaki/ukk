<?php
session_start();
require_once '../koneksi.php';

// Jika sudah login, redirect ke dashboard
if (isset($_SESSION['id_user']) && $_SESSION['role'] == 'petugas') {
    header("Location: index.php");
    exit();
}

$error = '';

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($conn, $_POST['username']);
    $password = md5($_POST['password']);
    
    $query = "SELECT * FROM users WHERE username='$username' AND password='$password' AND role='petugas'";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $user = mysqli_fetch_assoc($result);
        
        // Set session
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['nama'] = $user['nama_lengkap'];
        $_SESSION['role'] = $user['role'];
        
        // Catat log login
        logAktivitas($conn, $user['id_user'], "Login ke sistem sebagai petugas", 'login');
        
        // Redirect ke dashboard petugas
        header("Location: index.php");
        exit();
    } else {
        $error = "Username atau password salah, atau Anda bukan petugas!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Petugas - Sistem Parkir</title>
    <link rel="stylesheet" href="../assets/css/petugas/logg.css">

</head>
<body>
    <div class="login-container">
        <div class="header">
            <div class="icon">🚗</div>
            <h2>Login Petugas</h2>
            <p>Sistem Manajemen Parkir</p>
        </div>
        
        <?php if ($error): ?>
            <div class="error-message">
                <strong>Error!</strong> <?= $error ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" name="username" required 
                       placeholder="Masukkan username" autocomplete="off">
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" required 
                       placeholder="Masukkan password">
            </div>
            
            <button type="submit" name="login" class="btn-login">
                Login
            </button>
        </form>
        
        <div class="back-link">
            <a href="../index.php">← Kembali ke Halaman Utama</a>
        </div>
    </div>
</body>
</html>