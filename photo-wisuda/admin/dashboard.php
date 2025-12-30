<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirectIfNotLoggedIn();
redirectIfNotAdmin();

// Hitung statistik untuk admin
$sql_stats = "SELECT 
    (SELECT COUNT(*) FROM users WHERE role = 'pembeli') as total_users,
    (SELECT COUNT(*) FROM pemesanan) as total_orders,
    (SELECT SUM(total_harga) FROM pemesanan WHERE status_pemesanan = 'selesai') as total_income,
    (SELECT COUNT(*) FROM pemesanan WHERE status_pemesanan = 'pending') as pending_orders,
    (SELECT COUNT(*) FROM paket WHERE status = 'active') as active_packages,
    (SELECT COUNT(*) FROM pembayaran WHERE status_pembayaran = 'pending') as pending_payments";

$result_stats = $db->conn->query($sql_stats);
$stats = $result_stats->fetch_assoc();

// Get recent orders
$sql_recent_orders = "SELECT 
    p.kode_pemesanan,
    u.nama_lengkap,
    p.status_pemesanan,
    p.total_harga,
    p.created_at
    FROM pemesanan p
    JOIN users u ON p.user_id = u.id
    ORDER BY p.created_at DESC
    LIMIT 8";

$result_recent_orders = $db->conn->query($sql_recent_orders);

// Get recent payments
$sql_recent_payments = "SELECT 
    py.id,
    p.kode_pemesanan,
    u.nama_lengkap,
    py.status_pembayaran,
    py.tanggal_pembayaran
    FROM pembayaran py
    JOIN pemesanan p ON py.pemesanan_id = p.id
    JOIN users u ON p.user_id = u.id
    ORDER BY py.created_at DESC
    LIMIT 8";

$result_recent_payments = $db->conn->query($sql_recent_payments);

// Get system info
$total_photos = 0;
$sql_photos = "SELECT COUNT(*) as count FROM foto";
$result_photos = $db->conn->query($sql_photos);
if ($result_photos) {
    $photos_data = $result_photos->fetch_assoc();
    $total_photos = $photos_data['count'];
}
include '../includes/header.php';
?>
    <style>
        .admin-dashboard {
            max-width: 1400px;
            margin: 0 auto;
        }
        
        .dashboard-header {
            background: linear-gradient(to right, #1a1a1a, #2d2d2d);
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
            border: 1px solid #007bff;
        }
        
        .welcome-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        
        .welcome-text {
            font-size: 28px;
            color: #ffffff;
        }
        
        .admin-info {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .admin-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(to right, #007bff, #0056b3);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #2d2d2d, #1a1a1a);
            padding: 25px;
            border-radius: 10px;
            border: 1px solid #444444;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
        }
        
        .stat-card:hover {
            border-color: #007bff;
            transform: translateY(-5px);
        }
        
        .stat-icon {
            font-size: 36px;
            margin-bottom: 15px;
            color: #007bff;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #28a745;
            margin-bottom: 10px;
        }
        
        .stat-label {
            color: #cccccc;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .stat-subtext {
            color: #888888;
            font-size: 12px;
        }
        
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .dashboard-card {
            background: rgba(51, 51, 51, 0.9);
            border-radius: 10px;
            padding: 25px;
            border: 1px solid #444444;
        }
        
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #444444;
        }
        
        .card-title {
            color: #007bff;
            font-size: 18px;
        }
        
        .card-link {
            color: #007bff;
            text-decoration: none;
            font-size: 14px;
        }
        
        .card-link:hover {
            text-decoration: underline;
        }
        
        .activity-list {
            list-style: none;
        }
        
        .activity-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #444444;
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-user {
            font-weight: bold;
            color: #ffffff;
        }
        
        .activity-desc {
            color: #cccccc;
            font-size: 14px;
            margin-top: 2px;
        }
        
        .activity-time {
            color: #888888;
            font-size: 12px;
            text-align: right;
            min-width: 80px;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }
        
        .action-card {
            background: linear-gradient(135deg, #2d2d2d, #1a1a1a);
            padding: 25px;
            border-radius: 10px;
            text-decoration: none;
            color: inherit;
            border: 1px solid #444444;
            transition: all 0.3s ease;
            text-align: center;
        }
        
        .action-card:hover {
            border-color: #007bff;
            transform: translateY(-5px);
            background: linear-gradient(135deg, #2d2d2d, #252525);
        }
        
        .action-icon {
            font-size: 36px;
            margin-bottom: 15px;
            color: #007bff;
        }
        
        .action-title {
            color: #ffffff;
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .action-desc {
            color: #888888;
            font-size: 12px;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            display: inline-block;
        }
        
        .badge-pending {
            background: #ffc107;
            color: #212529;
        }
        
        .badge-diproses {
            background: #17a2b8;
            color: white;
        }
        
        .badge-selesai {
            background: #28a745;
            color: white;
        }
        
        .badge-diverifikasi {
            background: #28a745;
            color: white;
        }
        
        .badge-menunggu {
            background: #ffc107;
            color: #212529;
        }
        
        .badge-ditolak {
            background: #dc3545;
            color: white;
        }
        
        .price {
            color: #28a745;
            font-weight: bold;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="admin-dashboard">
            <!-- Header -->
            <div class="dashboard-header">
                <div class="welcome-section">
                    <h1 class="welcome-text">Selamat Datang, <?php echo $_SESSION['nama_lengkap']; ?>!</h1>
                    <div class="admin-info">
                        <div class="admin-avatar">A</div>
                        <div>
                            <div style="color: #ffffff; font-weight: bold;">Administrator</div>
                            <div style="color: #888888; font-size: 14px;"><?php echo date('l, d F Y'); ?></div>
                        </div>
                    </div>
                </div>
                <div class="role-badge">Admin Dashboard</div>
            </div>

            <!-- Stats Grid -->
            <div class="stats-grid">
                <a href="orders.php" class="stat-card">
                    <div class="stat-icon">📋</div>
                    <div class="stat-number"><?php echo $stats['total_orders'] ?? 0; ?></div>
                    <div class="stat-label">Total Pesanan</div>
                    <div class="stat-subtext"><?php echo $stats['pending_orders'] ?? 0; ?> menunggu</div>
                </a>
                
                <a href="payments.php" class="stat-card">
                    <div class="stat-icon">💰</div>
                    <div class="stat-number">Rp <?php echo number_format($stats['total_income'] ?? 0, 0, ',', '.'); ?></div>
                    <div class="stat-label">Total Pendapatan</div>
                    <div class="stat-subtext"><?php echo $stats['pending_payments'] ?? 0; ?> pembayaran menunggu</div>
                </a>
                
                <a href="users.php" class="stat-card">
                    <div class="stat-icon">👥</div>
                    <div class="stat-number"><?php echo $stats['total_users'] ?? 0; ?></div>
                    <div class="stat-label">Total Customer</div>
                    <div class="stat-subtext">Pengguna terdaftar</div>
                </a>
                
                <a href="packages.php" class="stat-card">
                    <div class="stat-icon">📦</div>
                    <div class="stat-number"><?php echo $stats['active_packages'] ?? 0; ?></div>
                    <div class="stat-label">Paket Aktif</div>
                    <div class="stat-subtext">Paket foto tersedia</div>
                </a>
            </div>

            <!-- Dashboard Grid -->
            <div class="dashboard-grid">
                <!-- Recent Orders -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3 class="card-title">Pesanan Terbaru</h3>
                        <a href="orders.php" class="card-link">Lihat Semua</a>
                    </div>
                    
                    <?php if ($result_recent_orders->num_rows > 0): ?>
                    <div class="activity-list">
                        <?php while ($order = $result_recent_orders->fetch_assoc()): ?>
                        <div class="activity-item">
                            <div class="activity-content">
                                <div class="activity-user"><?php echo $order['nama_lengkap']; ?></div>
                                <div class="activity-desc">
                                    <?php echo $order['kode_pemesanan']; ?> • 
                                    <span class="price">Rp <?php echo number_format($order['total_harga'], 0, ',', '.'); ?></span>
                                </div>
                                <div style="margin-top: 5px;">
                                    <span class="status-badge badge-<?php echo $order['status_pemesanan']; ?>">
                                        <?php echo ucfirst($order['status_pemesanan']); ?>
                                    </span>
                                </div>
                            </div>
                            <div class="activity-time">
                                <?php echo date('H:i', strtotime($order['created_at'])); ?><br>
                                <small><?php echo date('d/m', strtotime($order['created_at'])); ?></small>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <div style="text-align: center; padding: 30px; color: #888888;">
                        <div style="font-size: 36px; margin-bottom: 10px;">📋</div>
                        <p>Belum ada pesanan</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Recent Payments -->
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3 class="card-title">Pembayaran Terbaru</h3>
                        <a href="payments.php" class="card-link">Lihat Semua</a>
                    </div>
                    
                    <?php if ($result_recent_payments->num_rows > 0): ?>
                    <div class="activity-list">
                        <?php while ($payment = $result_recent_payments->fetch_assoc()): ?>
                        <div class="activity-item">
                            <div class="activity-content">
                                <div class="activity-user"><?php echo $payment['nama_lengkap']; ?></div>
                                <div class="activity-desc">
                                    <?php echo $payment['kode_pemesanan']; ?>
                                </div>
                                <div style="margin-top: 5px;">
                                    <?php 
                                    $status_class = '';
                                    $status_text = '';
                                    switch ($payment['status_pembayaran']) {
                                        case 'diverifikasi':
                                            $status_class = 'badge-diverifikasi';
                                            $status_text = 'Terverifikasi';
                                            break;
                                        case 'pending':
                                            $status_class = 'badge-menunggu';
                                            $status_text = 'Menunggu';
                                            break;
                                        case 'ditolak':
                                            $status_class = 'badge-ditolak';
                                            $status_text = 'Ditolak';
                                            break;
                                        default:
                                            $status_class = 'badge-menunggu';
                                            $status_text = ucfirst($payment['status_pembayaran']);
                                    }
                                    ?>
                                    <span class="status-badge <?php echo $status_class; ?>">
                                        <?php echo $status_text; ?>
                                    </span>
                                </div>
                            </div>
                            <div class="activity-time">
                                <?php if ($payment['tanggal_pembayaran']): ?>
                                    <?php echo date('H:i', strtotime($payment['tanggal_pembayaran'])); ?><br>
                                    <small><?php echo date('d/m', strtotime($payment['tanggal_pembayaran'])); ?></small>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <div style="text-align: center; padding: 30px; color: #888888;">
                        <div style="font-size: 36px; margin-bottom: 10px;">💰</div>
                        <p>Belum ada pembayaran</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="dashboard-card">
                <div class="card-header">
                    <h3 class="card-title">Aksi Cepat</h3>
                    <span style="color: #888888; font-size: 14px;">Akses cepat ke fitur utama</span>
                </div>
                
                <div class="quick-actions">
                    <a href="orders.php?filter=pending" class="action-card">
                        <div class="action-icon">⏳</div>
                        <div class="action-title">Pesanan Pending</div>
                        <div class="action-desc">Kelola pesanan yang menunggu</div>
                    </a>
                    
                    <a href="payments.php?filter=pending" class="action-card">
                        <div class="action-icon">✅</div>
                        <div class="action-title">Verifikasi Pembayaran</div>
                        <div class="action-desc">Konfirmasi pembayaran customer</div>
                    </a>
                    
                    <a href="packages.php" class="action-card">
                        <div class="action-icon">➕</div>
                        <div class="action-title">Tambah Paket</div>
                        <div class="action-desc">Buat paket foto baru</div>
                    </a>
                    
                    <a href="photos.php" class="action-card">
                        <div class="action-icon">📸</div>
                        <div class="action-title">Upload Foto</div>
                        <div class="action-desc">Upload foto hasil untuk customer</div>
                    </a>
                    
                    <a href="reports.php" class="action-card">
                        <div class="action-icon">📊</div>
                        <div class="action-title">Lihat Laporan</div>
                        <div class="action-desc">Analisis data dan statistik</div>
                    </a>
                    
                    <a href="users.php" class="action-card">
                        <div class="action-icon">👤</div>
                        <div class="action-title">Kelola User</div>
                        <div class="action-desc">Manajemen akun pengguna</div>
                    </a>
                </div>
            </div>

            <!-- System Info -->
            <div class="dashboard-grid" style="margin-top: 30px;">
                <div class="dashboard-card">
                    <div class="card-header">
                        <h3 class="card-title">Info Sistem</h3>
                    </div>
                    <div style="color: #cccccc; line-height: 1.8;">
                        <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #444444;">
                            <span>Total Foto Diupload:</span>
                            <span style="font-weight: bold; color: #007bff;"><?php echo $total_photos; ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #444444;">
                            <span>Server Time:</span>
                            <span><?php echo date('H:i:s'); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #444444;">
                            <span>PHP Version:</span>
                            <span><?php echo phpversion(); ?></span>
                        </div>
                        <div style="display: flex; justify-content: space-between; padding: 10px 0;">
                            <span>Database:</span>
                            <span style="color: #28a745;">✓ Connected</span>
                        </div>
                    </div>
                </div>

                <div class="dashboard-card">
                    <div class="card-header">
                        <h3 class="card-title">Panduan Cepat</h3>
                    </div>
                    <div style="color: #cccccc; line-height: 1.8;">
                        <p style="margin-bottom: 15px;">Alur kerja sistem:</p>
                        <ol style="padding-left: 20px; margin-bottom: 20px;">
                            <li>Customer membuat pesanan</li>
                            <li>Verifikasi pembayaran customer</li>
                            <li>Update status pesanan ke "Diproses"</li>
                            <li>Upload foto hasil setelah selesai</li>
                            <li>Update status ke "Selesai"</li>
                        </ol>
                        <p style="color: #007bff; font-weight: bold; border-top: 1px solid #444444; padding-top: 15px;">
                            Total Foto Diupload: <?php echo $total_photos; ?> foto
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    </div>
<?php
    include_once '../includes/footer.php';
?>