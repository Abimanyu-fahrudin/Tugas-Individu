<?php
require_once 'config/database.php';
require_once 'includes/auth.php';

redirectIfNotLoggedIn();

// Ambil data user
$user_id = $_SESSION['user_id'];
$sql_user = "SELECT * FROM users WHERE id = '$user_id'";
$result_user = $db->conn->query($sql_user);
$user = $result_user->fetch_assoc();

// Hitung statistik pemesanan
$sql_stats = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status_pemesanan = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status_pemesanan = 'diproses' THEN 1 ELSE 0 END) as diproses,
    SUM(CASE WHEN status_pemesanan = 'selesai' THEN 1 ELSE 0 END) as selesai
    FROM pemesanan WHERE user_id = '$user_id'";
$result_stats = $db->conn->query($sql_stats);
$stats = $result_stats->fetch_assoc();
?>

    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .stat-card {
            background: linear-gradient(135deg, #2d2d2d, #1a1a1a);
            padding: 25px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid #444444;
        }

        .stat-number {
            font-size: 36px;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 10px;
        }

        .stat-label {
            color: #cccccc;
            font-size: 14px;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 40px 0;
        }

        .menu-card {
            background: rgba(51, 51, 51, 0.8);
            padding: 30px 20px;
            border-radius: 10px;
            text-align: center;
            text-decoration: none;
            color: #ffffff;
            border: 1px solid #444444;
            transition: all 0.3s ease;
        }

        .menu-card:hover {
            background: rgba(0, 123, 255, 0.1);
            transform: translateY(-5px);
            border-color: #007bff;
        }

        .menu-icon {
            font-size: 36px;
            margin-bottom: 15px;
        }

        .recent-orders {
            background: rgba(51, 51, 51, 0.8);
            border-radius: 10px;
            padding: 30px;
            margin-top: 40px;
        }

        .order-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #444444;
        }

        .order-status {
            display: inline-block;
            padding: 6px 14px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
        }

        /* Pending / Menunggu */
        .status-pending,
        .status-menunggu {
            background: #ffc107;
            color: #212529;
        }

        /* Diproses */
        .status-diproses {
            background: #17a2b8;
            color: #ffffff;
        }

        /* Terverifikasi */
        .status-terverifikasi {
            background: #28a745;
            color: #ffffff;
        }

        /* Selesai */
        .status-selesai {
            background: #28a745;
            color: #ffffff;
        }

        /* Dibatalkan */
        .status-dibatalkan {
            background: #dc3545;
            color: #ffffff;
        }

        a.btn.btn-small {
            align-content: center;
        }

        .order-actions {
            display: flex;
            flex-direction: column;
            align-items: flex-start;
            gap: 8px;
        }

        .order-actions .btn-small {
            width: auto;
            min-width: 0;
            padding: 6px 12px;
        }

        .order-right {
            text-align: right;
            display: flex;
            flex-direction: column;
            align-items: flex-end;
            gap: 6px;
        }
    </style>
</head>

<?php
include_once 'includes/header.php';
?>

<div class="container">
    <div class="dashboard-header">
        <h1 class="welcome-text">Halo, <?php echo htmlspecialchars($user['nama_lengkap']); ?>!</h1>
        <div class="role-badge"><?php echo ucfirst($user['role']); ?></div>
    </div>

    <!-- Statistik -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['total'] ?? 0; ?></div>
            <div class="stat-label">Total Pemesanan</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['pending'] ?? 0; ?></div>
            <div class="stat-label">Menunggu</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['diproses'] ?? 0; ?></div>
            <div class="stat-label">Diproses</div>
        </div>
        <div class="stat-card">
            <div class="stat-number"><?php echo $stats['selesai'] ?? 0; ?></div>
            <div class="stat-label">Selesai</div>
        </div>
    </div>

    <!-- Menu Utama -->
    <div class="menu-grid">
        <a href="orders/create.php" class="menu-card">
            <div class="menu-icon">📸</div>
            <h3>Pesan Baru</h3>
            <p>Buat pemesanan foto</p>
        </a>

        <a href="orders/list.php" class="menu-card">
            <div class="menu-icon">📋</div>
            <h3>Pesanan Saya</h3>
            <p>Lihat semua pesanan Anda</p>
        </a>

    </div>

    <!-- Pesanan Terbaru -->
    <div class="recent-orders">
        <h2 style="margin-bottom: 20px;">Pesanan Terbaru</h2>
        <?php
        $sql_orders = "SELECT p.*, pk.nama_paket 
                          FROM pemesanan p 
                          JOIN paket pk ON p.paket_id = pk.id 
                          WHERE p.user_id = '$user_id' 
                          ORDER BY p.created_at DESC 
                          LIMIT 5";
        $result_orders = $db->conn->query($sql_orders);

        // Foto Siap Diunduh (tampilkan sekali, terpisah dari loop pesanan terbaru)
        $sql_ready_photos = "SELECT p.*, pk.nama_paket 
                        FROM pemesanan p 
                        JOIN paket pk ON p.paket_id = pk.id 
                        WHERE p.user_id = '$user_id' 
                        AND p.status_pemesanan = 'selesai'
                        AND EXISTS (
                            SELECT 1 FROM foto f WHERE f.pemesanan_id = p.id
                        )
                        ORDER BY p.created_at DESC 
                        LIMIT 5";

        $result_ready_photos = $db->conn->query($sql_ready_photos);
        ?>

        <div class="recent-orders" style="margin-top: 40px;">
            <h2 style="margin-bottom: 20px;">Foto Siap Diunduh</h2>
            <?php
            if ($result_ready_photos && $result_ready_photos->num_rows > 0):
                while ($ready = $result_ready_photos->fetch_assoc()):
                    $sql_photo_count = "SELECT COUNT(*) as count FROM foto WHERE pemesanan_id = '{$ready['id']}'";
                    $result_count = $db->conn->query($sql_photo_count);
                    $photo_count = $result_count ? $result_count->fetch_assoc()['count'] : 0;
            ?>
                    <div class="order-item">
                        <div>
                            <strong><?php echo $ready['nama_paket']; ?></strong>
                            <p style="color: #aaaaaa; margin-top: 5px;">
                                Kode: <?php echo $ready['kode_pemesanan']; ?> |
                                <?php echo $photo_count; ?> foto tersedia
                            </p>
                        </div>
                        <div class="order-actions">
                            <span class="order-status status-selesai">Selesai</span>
                            <a href="photos/download.php?id=<?php echo $ready['id']; ?>"
                                class="btn btn-small">
                                📥 Download Foto
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="text-align: center; color: #888888; padding: 20px;">
                    Belum ada foto yang siap diunduh.
                </p>
            <?php endif; ?>
        </div>

        <?php if ($result_orders && $result_orders->num_rows > 0):
            while ($order = $result_orders->fetch_assoc()): ?>

                <div class="order-item">
                    <div>
                        <strong><?php echo htmlspecialchars($order['nama_paket'] ?? '-'); ?></strong>
                        <p style="color: #aaaaaa; margin-top: 5px;">
                            Kode: <?php echo htmlspecialchars($order['kode_pemesanan'] ?? '-'); ?> |
                            Tanggal: <?php echo !empty($order['tanggal_pemotretan']) ? date('d/m/Y', strtotime($order['tanggal_pemotretan'])) : '-'; ?>
                        </p>
                    </div>
                    <div class="order-right">
                        <div>
                            <span class="order-status status-<?php echo htmlspecialchars($order['status_pemesanan'] ?? 'pending'); ?>">
                                <?php echo htmlspecialchars(ucfirst($order['status_pemesanan'] ?? 'pending')); ?>
                            </span>
                            <p style="text-align: right; margin-top: 5px; font-weight: bold;">
                                Rp <?php echo number_format($order['total_harga'] ?? 0, 0, ',', '.'); ?>
                            </p>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p style="text-align: center; color: #888888; padding: 20px;">
                Belum ada pesanan. <a href="?action=order" class="link">Pesan sekarang!</a>
            </p>
        <?php endif; ?>
    </div>
</div>
<?php
include_once 'includes/footer.php';
?>