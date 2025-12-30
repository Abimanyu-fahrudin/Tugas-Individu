<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirectIfNotLoggedIn();
redirectIfNotAdmin();

// Set default date range (month ini)
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

// Validate dates
if (!empty($_GET['start_date']) && !empty($_GET['end_date'])) {
    $start_date = $db->escape_string($_GET['start_date']);
    $end_date = $db->escape_string($_GET['end_date']);
}

// Get reports data
$sql_orders = "SELECT 
    COUNT(*) as total_orders,
    SUM(total_harga) as total_revenue,
    AVG(total_harga) as avg_order_value,
    COUNT(DISTINCT user_id) as unique_customers
    FROM pemesanan 
    WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'";

$result_orders = $db->conn->query($sql_orders);
$orders_data = $result_orders->fetch_assoc();

// Get top packages
$sql_packages = "SELECT 
    pk.nama_paket,
    COUNT(p.id) as order_count,
    SUM(p.total_harga) as revenue
    FROM pemesanan p 
    JOIN paket pk ON p.paket_id = pk.id 
    WHERE DATE(p.created_at) BETWEEN '$start_date' AND '$end_date'
    GROUP BY p.paket_id 
    ORDER BY revenue DESC 
    LIMIT 5";

$result_packages = $db->conn->query($sql_packages);

// Get daily revenue
$sql_daily = "SELECT 
    DATE(created_at) as date,
    COUNT(*) as order_count,
    SUM(total_harga) as daily_revenue
    FROM pemesanan 
    WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
    GROUP BY DATE(created_at) 
    ORDER BY date";

$result_daily = $db->conn->query($sql_daily);
$daily_data = [];

while ($row = $result_daily->fetch_assoc()) {
    $daily_data[] = $row;
}

// Get payment status summary
$sql_payments = "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status_pembayaran = 'diverifikasi' THEN 1 ELSE 0 END) as verified,
    SUM(CASE WHEN status_pembayaran = 'pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status_pembayaran = 'ditolak' THEN 1 ELSE 0 END) as rejected
    FROM pembayaran 
    WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'";

$result_payments = $db->conn->query($sql_payments);
$payments_data = $result_payments->fetch_assoc();

// Get latest orders for recent activity
$sql_recent_orders = "SELECT 
    p.kode_pemesanan,
    u.nama_lengkap,
    p.status_pemesanan,
    p.total_harga,
    p.created_at
    FROM pemesanan p
    JOIN users u ON p.user_id = u.id
    ORDER BY p.created_at DESC
    LIMIT 10";

$result_recent_orders = $db->conn->query($sql_recent_orders);

$page_title = "Laporan";
$page_subtitle = "Analisis data dan statistik";

// CSS khusus
$additional_css = '
.reports-container {
    max-width: 1200px;
    margin: 0 auto;
}

.filter-section {
    background: rgba(51, 51, 51, 0.9);
    border-radius: 10px;
    padding: 25px;
    margin-bottom: 30px;
    border: 1px solid #444444;
}

.date-filter {
    display: flex;
    gap: 15px;
    align-items: flex-end;
    flex-wrap: wrap;
}

.date-input {
    padding: 10px 15px;
    background: rgba(26, 26, 26, 0.8);
    border: 1px solid #444444;
    border-radius: 5px;
    color: #ffffff;
    min-width: 150px;
}

.date-group {
    flex: 1;
    min-width: 200px;
}

.filter-actions {
    display: flex;
    gap: 10px;
}

.quick-period {
    display: flex;
    gap: 10px;
    margin-top: 20px;
    flex-wrap: wrap;
}

.quick-btn {
    padding: 8px 15px;
    background: rgba(51, 51, 51, 0.8);
    border: 1px solid #444444;
    color: #cccccc;
    border-radius: 5px;
    text-decoration: none;
    font-size: 14px;
    transition: all 0.3s ease;
}

.quick-btn:hover {
    background: rgba(0, 123, 255, 0.2);
    border-color: #007bff;
}

.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: linear-gradient(135deg, #2d2d2d, #1a1a1a);
    padding: 20px;
    border-radius: 10px;
    border: 1px solid #444444;
    text-align: center;
}

.stat-number {
    font-size: 32px;
    font-weight: bold;
    color: #28a745;
    margin-bottom: 10px;
}

.stat-number small {
    font-size: 20px;
    color: #cccccc;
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

.report-section {
    background: rgba(51, 51, 51, 0.9);
    border-radius: 10px;
    padding: 25px;
    margin-bottom: 30px;
    border: 1px solid #444444;
}

.report-title {
    color: #007bff;
    margin-bottom: 20px;
    padding-bottom: 15px;
    border-bottom: 1px solid #444444;
    font-size: 18px;
}

.data-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

.data-table th {
    background: rgba(26, 26, 26, 0.9);
    padding: 12px 15px;
    text-align: left;
    color: #007bff;
    border-bottom: 2px solid #444444;
    font-size: 14px;
}

.data-table td {
    padding: 12px 15px;
    border-bottom: 1px solid #444444;
    color: #cccccc;
    font-size: 14px;
}

.data-table tr:hover {
    background: rgba(255, 255, 255, 0.05);
}

.no-data {
    text-align: center;
    padding: 40px 20px;
    color: #888888;
}

.payment-stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-top: 20px;
}

.payment-stat {
    text-align: center;
    padding: 15px;
    background: rgba(26, 26, 26, 0.8);
    border-radius: 8px;
}

.payment-stat-number {
    font-size: 24px;
    font-weight: bold;
    margin-bottom: 5px;
}

.payment-stat-verified .payment-stat-number {
    color: #28a745;
}

.payment-stat-pending .payment-stat-number {
    color: #ffc107;
}

.payment-stat-rejected .payment-stat-number {
    color: #dc3545;
}

.payment-stat-label {
    color: #cccccc;
    font-size: 13px;
}

.recent-activity {
    list-style: none;
}

.activity-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 0;
    border-bottom: 1px solid #444444;
}

.activity-content {
    flex: 1;
}

.activity-user {
    font-weight: bold;
    color: #ffffff;
    margin-bottom: 3px;
}

.activity-desc {
    color: #cccccc;
    font-size: 13px;
}

.activity-time {
    color: #888888;
    font-size: 12px;
    text-align: right;
    min-width: 70px;
}

.status-badge {
    padding: 4px 10px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: 600;
    display: inline-block;
    margin-top: 5px;
}

.badge-success {
    background: #28a745;
    color: white;
}

.badge-warning {
    background: #ffc107;
    color: #212529;
}

.badge-info {
    background: #17a2b8;
    color: white;
}

.badge-danger {
    background: #dc3545;
    color: white;
}

.report-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-top: 30px;
}

.btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.btn-print {
    background: linear-gradient(to right, #6c757d, #495057);
}

.btn-print:hover {
    background: linear-gradient(to right, #5a6268, #3d4348);
}

@media (max-width: 768px) {
    .date-filter {
        flex-direction: column;
        align-items: stretch;
    }
    
    .date-group {
        width: 100%;
    }
    
    .filter-actions {
        width: 100%;
    }
    
    .payment-stats {
        grid-template-columns: 1fr;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
    }
}
';

include '../includes/header.php';
?>

<div class="container">
    <div class="reports-container">
        <h1>Laporan & Statistik</h1>
        <p style="color: #888888; margin-bottom: 30px;">Analisis data dan kinerja sistem</p>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <h3 style="color: #007bff; margin-bottom: 20px;">Filter Periode</h3>
            <form method="GET" action="">
                <div class="date-filter">
                    <div class="date-group">
                        <label style="display: block; margin-bottom: 8px; color: #cccccc; font-size: 14px;">Dari Tanggal</label>
                        <input type="date" name="start_date" class="date-input" 
                               value="<?php echo $start_date; ?>" required>
                    </div>
                    
                    <div class="date-group">
                        <label style="display: block; margin-bottom: 8px; color: #cccccc; font-size: 14px;">Sampai Tanggal</label>
                        <input type="date" name="end_date" class="date-input" 
                               value="<?php echo $end_date; ?>" required>
                    </div>
                    
                    <div class="filter-actions">
                        <button type="submit" class="btn" style="height: 42px;">
                            Terapkan Filter
                        </button>
                        <a href="reports.php" class="btn" style="height: 42px; background: linear-gradient(to right, #6c757d, #495057);">
                            Reset
                        </a>
                    </div>
                </div>
            </form>
            
            <!-- Quick Period Buttons -->
            <div class="quick-period">
                <a href="reports.php?start_date=<?php echo date('Y-m-01'); ?>&end_date=<?php echo date('Y-m-t'); ?>" 
                   class="quick-btn">
                    Bulan Ini
                </a>
                <a href="reports.php?start_date=<?php echo date('Y-m-01', strtotime('-1 month')); ?>&end_date=<?php echo date('Y-m-t', strtotime('-1 month')); ?>" 
                   class="quick-btn">
                    Bulan Lalu
                </a>
                <a href="reports.php?start_date=<?php echo date('Y-01-01'); ?>&end_date=<?php echo date('Y-12-31'); ?>" 
                   class="quick-btn">
                    Tahun Ini
                </a>
                <a href="reports.php?start_date=<?php echo date('Y-m-d', strtotime('-7 days')); ?>&end_date=<?php echo date('Y-m-d'); ?>" 
                   class="quick-btn">
                    7 Hari Terakhir
                </a>
            </div>
        </div>
        
        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number">
                    <?php echo number_format($orders_data['total_orders'] ?? 0, 0, ',', '.'); ?>
                </div>
                <div class="stat-label">Total Pesanan</div>
                <div class="stat-subtext">
                    Periode: <?php echo date('d/m/Y', strtotime($start_date)); ?> - <?php echo date('d/m/Y', strtotime($end_date)); ?>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number">
                    Rp <?php echo number_format($orders_data['total_revenue'] ?? 0, 0, ',', '.'); ?>
                </div>
                <div class="stat-label">Total Pendapatan</div>
                <div class="stat-subtext">
                    <?php 
                    $revenue = $orders_data['total_revenue'] ?? 0;
                    if ($revenue > 0) {
                        $per_day = $revenue / max(1, count($daily_data));
                        echo '≈ Rp ' . number_format($per_day, 0, ',', '.') . '/hari';
                    }
                    ?>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number">
                    Rp <?php echo number_format($orders_data['avg_order_value'] ?? 0, 0, ',', '.'); ?>
                </div>
                <div class="stat-label">Rata-rata per Pesanan</div>
                <div class="stat-subtext">
                    <?php echo $orders_data['unique_customers'] ?? 0; ?> customer unik
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-number">
                    <?php echo $orders_data['unique_customers'] ?? 0; ?>
                </div>
                <div class="stat-label">Customer Unik</div>
                <div class="stat-subtext">
                    <?php 
                    $total_orders = $orders_data['total_orders'] ?? 0;
                    $unique_customers = $orders_data['unique_customers'] ?? 0;
                    if ($unique_customers > 0) {
                        $avg_orders = $total_orders / $unique_customers;
                        echo number_format($avg_orders, 1) . ' pesanan/customer';
                    }
                    ?>
                </div>
            </div>
        </div>
        
        <!-- Revenue Report -->
        <div class="report-section">
            <h3 class="report-title">📊 Pendapatan Harian</h3>
            
            <?php if (count($daily_data) > 0): ?>
            <div style="overflow-x: auto;">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Jumlah Pesanan</th>
                            <th>Pendapatan</th>
                            <th>Rata-rata</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daily_data as $day): 
                            $avg = $day['order_count'] > 0 ? $day['daily_revenue'] / $day['order_count'] : 0;
                        ?>
                        <tr>
                            <td>
                                <?php echo date('d/m', strtotime($day['date'])); ?>
                                <div style="color: #888888; font-size: 12px;">
                                    <?php echo date('D', strtotime($day['date'])); ?>
                                </div>
                            </td>
                            <td>
                                <strong><?php echo $day['order_count']; ?></strong> pesanan
                            </td>
                            <td style="font-weight: bold; color: #28a745;">
                                Rp <?php echo number_format($day['daily_revenue'], 0, ',', '.'); ?>
                            </td>
                            <td>
                                Rp <?php echo number_format($avg, 0, ',', '.'); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Summary -->
            <div style="margin-top: 20px; padding: 15px; background: rgba(26, 26, 26, 0.8); border-radius: 5px;">
                <div style="display: flex; justify-content: space-between; align-items: center; color: #cccccc;">
                    <div>
                        <strong><?php echo count($daily_data); ?> hari</strong> dengan transaksi
                    </div>
                    <div style="text-align: right;">
                        <div style="font-size: 12px; color: #888888;">Total Pendapatan</div>
                        <div style="font-size: 18px; font-weight: bold; color: #28a745;">
                            Rp <?php echo number_format($orders_data['total_revenue'] ?? 0, 0, ',', '.'); ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php else: ?>
            <div class="no-data">
                <p>Tidak ada data pendapatan untuk periode ini.</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Two Columns Layout -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            <?php if (count($daily_data) > 0): ?>
            <!-- Top Packages -->
            <div class="report-section">
                <h3 class="report-title">🏆 Paket Terlaris</h3>
                
                <?php if ($result_packages->num_rows > 0): ?>
                <div style="overflow-x: auto;">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Paket</th>
                                <th>Pesanan</th>
                                <th>Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($package = $result_packages->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $package['nama_paket']; ?></td>
                                <td>
                                    <strong><?php echo $package['order_count']; ?></strong>
                                    <div style="color: #888888; font-size: 12px;">
                                        <?php 
                                        $percentage = $package['order_count'] / max(1, $orders_data['total_orders']) * 100;
                                        echo number_format($percentage, 1) . '% dari total';
                                        ?>
                                    </div>
                                </td>
                                <td style="font-weight: bold; color: #28a745;">
                                    Rp <?php echo number_format($package['revenue'], 0, ',', '.'); ?>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="no-data">
                    <p>Tidak ada data paket untuk periode ini.</p>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Payment Status -->
            <div class="report-section">
                <h3 class="report-title">💰 Status Pembayaran</h3>
                
                <?php if ($payments_data['total'] > 0): ?>
                <div class="payment-stats">
                    <div class="payment-stat payment-stat-verified">
                        <div class="payment-stat-number"><?php echo $payments_data['verified'] ?? 0; ?></div>
                        <div class="payment-stat-label">Terverifikasi</div>
                    </div>
                    
                    <div class="payment-stat payment-stat-pending">
                        <div class="payment-stat-number"><?php echo $payments_data['pending'] ?? 0; ?></div>
                        <div class="payment-stat-label">Menunggu</div>
                    </div>
                    
                    <div class="payment-stat payment-stat-rejected">
                        <div class="payment-stat-number"><?php echo $payments_data['rejected'] ?? 0; ?></div>
                        <div class="payment-stat-label">Ditolak</div>
                    </div>
                </div>
                
                <!-- Percentage Chart -->
                <div style="margin-top: 25px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <div style="color: #cccccc; font-size: 13px;">Status Pembayaran</div>
                        <div style="color: #888888; font-size: 13px;">
                            Total: <?php echo $payments_data['total']; ?> transaksi
                        </div>
                    </div>
                    
                    <div style="height: 10px; background: #444444; border-radius: 5px; overflow: hidden; margin-bottom: 15px;">
                        <?php 
                        $total = $payments_data['total'];
                        $verified_percent = $total > 0 ? ($payments_data['verified'] / $total * 100) : 0;
                        $pending_percent = $total > 0 ? ($payments_data['pending'] / $total * 100) : 0;
                        $rejected_percent = $total > 0 ? ($payments_data['rejected'] / $total * 100) : 0;
                        ?>
                        <div style="height: 100%; width: <?php echo $verified_percent; ?>%; background: #28a745; float: left;"></div>
                        <div style="height: 100%; width: <?php echo $pending_percent; ?>%; background: #ffc107; float: left;"></div>
                        <div style="height: 100%; width: <?php echo $rejected_percent; ?>%; background: #dc3545; float: left;"></div>
                    </div>
                    
                    <div style="display: flex; justify-content: space-between; font-size: 12px; color: #888888;">
                        <div>
                            <span style="color: #28a745;">●</span> 
                            <?php echo number_format($verified_percent, 1); ?>% verifikasi
                        </div>
                        <div>
                            <span style="color: #ffc107;">●</span> 
                            <?php echo number_format($pending_percent, 1); ?>% menunggu
                        </div>
                        <div>
                            <span style="color: #dc3545;">●</span> 
                            <?php echo number_format($rejected_percent, 1); ?>% ditolak
                        </div>
                    </div>
                </div>
                
                <?php else: ?>
                <div class="no-data">
                    <p>Tidak ada data pembayaran untuk periode ini.</p>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Recent Activity -->
        <div class="report-section">
            <h3 class="report-title">🔄 Aktivitas Terbaru</h3>
            
            <?php if ($result_recent_orders->num_rows > 0): ?>
            <div class="recent-activity">
                <?php while ($order = $result_recent_orders->fetch_assoc()): ?>
                <div class="activity-item">
                    <div class="activity-content">
                        <div class="activity-user"><?php echo $order['nama_lengkap']; ?></div>
                        <div class="activity-desc">
                            <?php echo $order['kode_pemesanan']; ?> • 
                            <span style="color: #28a745;">Rp <?php echo number_format($order['total_harga'], 0, ',', '.'); ?></span>
                        </div>
                        <div>
                            <?php 
                            $status_class = 'badge-' . $order['status_pemesanan'];
                            ?>
                            <span class="status-badge <?php echo $status_class; ?>">
                                <?php echo ucfirst($order['status_pemesanan']); ?>
                            </span>
                        </div>
                    </div>
                    <div class="activity-time">
                        <?php echo date('H:i', strtotime($order['created_at'])); ?>
                        <div style="font-size: 11px; margin-top: 2px;">
                            <?php echo date('d/m/y', strtotime($order['created_at'])); ?>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
            
            <div style="margin-top: 20px; text-align: center;">
                <a href="orders.php" class="btn" style="padding: 10px 25px;">
                    Lihat Semua Pesanan
                </a>
            </div>
            
            <?php else: ?>
            <div class="no-data">
                <p>Belum ada aktivitas pesanan.</p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Period Info -->
        <div style="text-align: center; margin-top: 40px; padding: 20px; background: rgba(51, 51, 51, 0.9); border-radius: 10px;">
            <div style="color: #cccccc; font-size: 16px; margin-bottom: 10px;">
                📅 Periode Laporan
            </div>
            <div style="color: #007bff; font-size: 18px; font-weight: bold;">
                <?php echo date('d F Y', strtotime($start_date)); ?> - <?php echo date('d F Y', strtotime($end_date)); ?>
            </div>
            <div style="color: #888888; font-size: 14px; margin-top: 5px;">
                <?php 
                $days = (strtotime($end_date) - strtotime($start_date)) / (60 * 60 * 24) + 1;
                echo number_format($days) . ' hari • ' . ($orders_data['total_orders'] ?? 0) . ' pesanan • Rp ' . number_format($orders_data['total_revenue'] ?? 0, 0, ',', '.');
                ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>