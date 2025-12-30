<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$error = '';
$success = '';

// Jika sudah login, redirect ke dashboard
if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit();
}

// Proses registrasi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $db->escape_string($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $nama_lengkap = $db->escape_string($_POST['nama_lengkap']);
    $email = $db->escape_string($_POST['email']);
    $no_hp = $db->escape_string($_POST['no_hp']);
    
    // Validasi
    if (empty($username) || empty($password) || empty($nama_lengkap)) {
        $error = "Username, password, dan nama lengkap harus diisi!";
    } elseif ($password !== $confirm_password) {
        $error = "Konfirmasi password tidak cocok!";
    } elseif (strlen($password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        // Cek username sudah ada atau belum
        $check_sql = "SELECT id FROM users WHERE username = '$username'";
        $check_result = $db->conn->query($check_sql);
        
        if ($check_result->num_rows > 0) {
            $error = "Username sudah digunakan!";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user baru
            $sql = "INSERT INTO users (username, password, nama_lengkap, email, no_hp, role) 
                    VALUES ('$username', '$hashed_password', '$nama_lengkap', '$email', '$no_hp', 'pembeli')";
            
            if ($db->conn->query($sql)) {
                $success = "Registrasi berhasil! Silakan login.";
                // Auto redirect ke login setelah 3 detik
                header("refresh:3;url=login.php");
            } else {
                $error = "Terjadi kesalahan: " . $db->conn->error;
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
    <title>Register - Pemesanan Foto Wisuda</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <div class="header">
        <div class="container">
            <a href="index.php" class="logo">Wisuda<span>Photo</span></a>
        </div>
    </div>

    <div class="container">
        <div class="form-container">
            <h2 class="form-title">Daftar Akun Baru</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label" for="username">Username *</label>
                    <input type="text" id="username" name="username" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="nama_lengkap">Nama Lengkap *</label>
                    <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="email">Email</label>
                    <input type="email" id="email" name="email" class="form-input">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="no_hp">Nomor HP</label>
                    <input type="text" id="no_hp" name="no_hp" class="form-input">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Password *</label>
                    <input type="password" id="password" name="password" class="form-input" required>
                    <small class="text-muted">Minimal 6 karakter</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="confirm_password">Konfirmasi Password *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-input" required>
                </div>
                
                <button type="submit" class="btn btn-block">Daftar</button>
            </form>
            
            <p class="text-center mt-20">
                Sudah punya akun? <a href="login.php" class="link">Login disini</a>
            </p>
            
            <p class="text-center mt-20">
                <a href="index.php" class="link">Kembali ke Beranda</a>
            </p>
        </div>
    </div>

    <div class="footer">
        <div class="container">
            <p>&copy; <?php echo date('Y'); ?> WisudaPhoto. All rights reserved.</p>
        </div>
    </div>
</body>
</html>