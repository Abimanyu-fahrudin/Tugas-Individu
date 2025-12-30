<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cek apakah user sudah login
$is_logged_in = isset($_SESSION['user_id']);
$is_admin = isset($_SESSION['role']) && $_SESSION['role'] === 'admin';

// Tentukan halaman aktif
$current_file = basename($_SERVER['PHP_SELF']);
$is_admin_area = strpos($_SERVER['REQUEST_URI'], '/admin/') !== false;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php 
        if (isset($page_title)) {
            echo $page_title . ' - Abim Media';
        } else {
            echo 'Abim Media - Pemesanan Foto Wisuda';
        }
        ?>
    </title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/style.css">
    <?php if (isset($additional_css)): ?>
    <style>
        <?php echo $additional_css; ?>
    </style>
    <?php endif; ?>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="nav-container">
                <a href="<?php echo BASE_URL; ?>index.php" class="logo">
                    Abim<span>Media</span>
                </a>
                
                <ul class="nav-menu">
                    <?php if ($is_logged_in): ?>
                        <?php if ($is_admin): ?>
                            <!-- MENU UNTUK ADMIN (gunakan BASE_URL agar selalu absolute) -->
                            <li><a href="<?php echo BASE_URL; ?>admin/dashboard.php" <?php echo ($current_file == 'dashboard.php' && $is_admin_area) ? 'class="active"' : ''; ?>>Dashboard</a></li>
                            <li><a href="<?php echo BASE_URL; ?>admin/orders.php" <?php echo ($current_file == 'orders.php') ? 'class="active"' : ''; ?>>Pesanan</a></li>
                            <li><a href="<?php echo BASE_URL; ?>admin/payments.php" <?php echo ($current_file == 'payments.php') ? 'class="active"' : ''; ?>>Pembayaran</a></li>
                            <li><a href="<?php echo BASE_URL; ?>admin/photos.php" <?php echo ($current_file == 'photos.php') ? 'class="active"' : ''; ?>>Foto</a></li>
                            <li><a href="<?php echo BASE_URL; ?>admin/packages.php" <?php echo ($current_file == 'packages.php') ? 'class="active"' : ''; ?>>Paket</a></li>
                            <li><a href="<?php echo BASE_URL; ?>admin/users.php" <?php echo ($current_file == 'users.php') ? 'class="active"' : ''; ?>>Users</a></li>
                            <li><a href="<?php echo BASE_URL; ?>admin/reports.php" <?php echo ($current_file == 'reports.php') ? 'class="active"' : ''; ?>>Laporan</a></li>
                        <?php else: ?>
                            <!-- MENU UNTUK USER BIASA -->
                            <li><a href="<?php echo BASE_URL; ?>index.php" <?php echo ($current_file == 'index.php') ? 'class="active"' : ''; ?>>Beranda</a></li>
                            <li><a href="<?php echo BASE_URL; ?>dashboard.php" <?php echo ($current_file == 'dashboard.php') ? 'class="active"' : ''; ?>>Dashboard</a></li>
                            <li><a href="<?php echo BASE_URL; ?>orders/list.php" <?php echo ($current_file == 'list.php') ? 'class="active"' : ''; ?>>Pesanan</a></li>
                            <li><a href="<?php echo BASE_URL; ?>orders/create.php" <?php echo ($current_file == 'create.php') ? 'class="active"' : ''; ?>>Pesan Baru</a></li>
                        <?php endif; ?>
                        
                        <!-- MENU UMUM (untuk semua user yang login) -->
                        <li><a href="<?php echo BASE_URL; ?>logout.php">Logout</a></li>
                        
                    <?php else: ?>
                        <!-- MENU UNTUK GUEST (belum login) -->
                        <li><a href="<?php echo BASE_URL; ?>index.php" <?php echo ($current_file == 'index.php') ? 'class="active"' : ''; ?>>Beranda</a></li>
                        <li><a href="<?php echo BASE_URL; ?>#paket">Paket</a></li>
                        <li><a href="<?php echo BASE_URL; ?>#tentang">Tentang</a></li>
                        <li><a href="<?php echo BASE_URL; ?>login.php" <?php echo ($current_file == 'login.php') ? 'class="active"' : ''; ?>>Login</a></li>
                        <li><a href="<?php echo BASE_URL; ?>register.php" class="btn" <?php echo ($current_file == 'register.php') ? 'style="background: #0056b3;"' : ''; ?>>Daftar</a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>