<?php
// File: /admin/index.php
// Fungsi: Redirect otomatis ke dashboard admin

require_once '../config/database.php';
require_once '../includes/auth.php';

// Cek apakah sudah login
if (!isLoggedIn()) {
    header("Location: ../login.php");
    exit();
}

// Cek apakah user adalah admin
if (!isAdmin()) {
    header("Location: ../dashboard.php");
    exit();
}

// Redirect ke dashboard admin
header("Location: dashboard.php");
exit();