<?php
require_once '../config/database.php';

function generateOrderCode() {
    $prefix = 'WIS';
    $date = date('Ymd');
    $random = strtoupper(substr(uniqid(), -6));
    return $prefix . $date . $random;
}

function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function getStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge badge-warning">Pending</span>',
        'diproses' => '<span class="badge badge-info">Diproses</span>',
        'selesai' => '<span class="badge badge-success">Selesai</span>',
        'dibatalkan' => '<span class="badge badge-danger">Dibatalkan</span>'
    ];
    return $badges[$status] ?? '<span class="badge badge-secondary">Unknown</span>';
}

function getPaymentStatusBadge($status) {
    $badges = [
        'pending' => '<span class="badge badge-warning">Menunggu</span>',
        'diverifikasi' => '<span class="badge badge-success">Terverifikasi</span>',
        'ditolak' => '<span class="badge badge-danger">Ditolak</span>'
    ];
    return $badges[$status] ?? '<span class="badge badge-secondary">Unknown</span>';
}

function uploadFile($file, $type = 'payment') {
    // Simpan file di folder root/uploads/<type>/ (bukan relatif ke file ini)
    $projectRoot = dirname(__DIR__); // satu level di atas folder includes
    $target_dir = $projectRoot . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $type . DIRECTORY_SEPARATOR;

    // Buat folder jika belum ada
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $filename = uniqid() . '_' . basename($file["name"]);
    $target_file = $target_dir . $filename; // filesystem absolute path
    // web-relative path untuk disimpan di DB / ditampilkan di HTML
    $web_path = 'uploads/' . $type . '/' . $filename;
    $fileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
    
    // Validasi ukuran file (max 5MB)
    if ($file["size"] > 5000000) {
        return ['error' => 'Ukuran file terlalu besar. Maksimal 5MB.'];
    }
    
    // Validasi tipe file
    $allowed_types = ['jpg', 'jpeg', 'png', 'pdf'];
    if (!in_array($fileType, $allowed_types)) {
        return ['error' => 'Hanya file JPG, JPEG, PNG, dan PDF yang diizinkan.'];
    }
    
    // Upload file
    if (move_uploaded_file($file["tmp_name"], $target_file)) {
        return ['success' => true, 'filename' => $filename, 'path' => $web_path];
    } else {
        return ['error' => 'Terjadi kesalahan saat upload file.'];
    }
}

function getPackageOptions($db) {
    $options = '';
    $sql = "SELECT * FROM paket WHERE status = 'active' ORDER BY harga";
    $result = $db->conn->query($sql);
    
    while ($paket = $result->fetch_assoc()) {
        $options .= "<option value='{$paket['id']}' data-harga='{$paket['harga']}'>
                        {$paket['nama_paket']} - " . formatRupiah($paket['harga']) . "
                     </option>";
    }
    return $options;
}

function getPaymentMethods() {
    return [
        'Transfer BCA' => 'BCA - 1234 5678 9012',
        'Transfer Mandiri' => 'Mandiri - 9876 5432 1098',
        'Transfer BRI' => 'BRI - 1111 2222 3333',
        'Transfer BNI' => 'BNI - 4444 5555 6666'
    ];
}

function getOrderStats($db, $user_id = null) {
    $sql = "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status_pemesanan = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status_pemesanan = 'diproses' THEN 1 ELSE 0 END) as diproses,
        SUM(CASE WHEN status_pemesanan = 'selesai' THEN 1 ELSE 0 END) as selesai
        FROM pemesanan";
    
    if ($user_id) {
        $sql .= " WHERE user_id = '$user_id'";
    }
    
    $result = $db->conn->query($sql);
    return $result->fetch_assoc();
}

function getPaymentStats($db) {
    $sql = "SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status_pembayaran = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status_pembayaran = 'diverifikasi' THEN 1 ELSE 0 END) as verified,
        SUM(CASE WHEN status_pembayaran = 'ditolak' THEN 1 ELSE 0 END) as rejected
        FROM pembayaran";
    
    $result = $db->conn->query($sql);
    return $result->fetch_assoc();
}

function formatBytes($bytes, $precision = 2)
{
    if ($bytes <= 0) {
        return '0 B';
    }

    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $pow   = floor(log($bytes, 1024));
    $pow   = min($pow, count($units) - 1);

    $bytes /= pow(1024, $pow);

    return round($bytes, $precision) . ' ' . $units[$pow];
}
?>