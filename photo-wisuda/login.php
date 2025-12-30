<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

$error = '';
$success = '';

// Jika sudah login, redirect ke dashboard
if (isLoggedIn()) {
    header("Location: " . (isAdmin() ? "admin/dashboard.php" : "dashboard.php"));
    exit();
}

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $db->escape_string($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        $error = "Username dan password harus diisi!";
    } else {
        // Cari user berdasarkan username
        $sql = "SELECT * FROM users WHERE username = '$username' AND status = 'active'";
        $result = $db->conn->query($sql);
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verifikasi password
            if (password_verify($password, $user['password'])) {
                // Set session
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
                $_SESSION['role'] = $user['role'];
                
                // Redirect berdasarkan role
                if ($user['role'] === 'admin') {
                    header("Location: admin/dashboard.php");
                } else {
                    header("Location: dashboard.php");
                }
                exit();
            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Username tidak ditemukan atau akun tidak aktif!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Pemesanan Foto Wisuda</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php
        require_once 'includes/header.php';
    ?> 
    <div class="container">
        <div class="form-container">
            <h2 class="form-title">Login</h2>
            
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
                    <label class="form-label" for="username">Username</label>
                    <input type="text" id="username" name="username" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="password">Password</label>
                    <input type="password" id="password" name="password" class="form-input" required>
                </div>
                
                <button type="submit" class="btn btn-block">Login</button>
            </form>
            
            <p class="text-center mt-20">
                Belum punya akun? <a href="register.php" class="link">Daftar disini</a>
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