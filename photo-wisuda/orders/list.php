<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$filter = $_GET['filter'] ?? 'all';

// Query pemesanan berdasarkan filter
$sql = "SELECT p.*, pk.nama_paket, pk.harga 
        FROM pemesanan p 
        JOIN paket pk ON p.paket_id = pk.id 
        WHERE p.user_id = '$user_id'";

if ($filter !== 'all') {
    $sql .= " AND p.status_pemesanan = '$filter'";
}

$sql .= " ORDER BY p.created_at DESC";
$result = $db->conn->query($sql);
include_once '../includes/header.php';

?>

    <style>
        .filter-buttons {
            display: flex;
            gap: 10px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .filter-btn {
            padding: 8px 20px;
            background: rgba(51, 51, 51, 0.8);
            border: 1px solid #444444;
            color: #cccccc;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .filter-btn.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        
        .filter-btn:hover {
            background: rgba(0, 123, 255, 0.2);
        }
        
        .orders-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .orders-table th {
            background: rgba(51, 51, 51, 0.9);
            padding: 15px;
            text-align: left;
            color: #007bff;
            border-bottom: 2px solid #444444;
        }
        
        .orders-table td {
            padding: 15px;
            border-bottom: 1px solid #444444;
            color: #cccccc;
        }
        
        .orders-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .badge-warning {
            background: #ffc107;
            color: #212529;
        }
        
        .badge-info {
            background: #17a2b8;
            color: white;
        }
        
        .badge-success {
            background: #28a745;
            color: white;
        }
        
        .badge-danger {
            background: #dc3545;
            color: white;
        }
        
        .action-buttons {
            display: flex;
            gap: 5px;
        }
        
        .btn-small {
            padding: 5px 10px;
            font-size: 12px;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #888888;
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 20px;
            display: block;
        }
    </style>

    <div class="container">
        <h2 style="margin-bottom: 10px;">Pesanan Saya</h2>
        <p style="color: #888888; margin-bottom: 30px;">Kelola dan lacak pesanan Anda</p>
        
        <!-- Filter Buttons -->
        <div class="filter-buttons">
            <a href="?filter=all" class="filter-btn <?php echo $filter == 'all' ? 'active' : ''; ?>">
                Semua
            </a>
            <a href="?filter=pending" class="filter-btn <?php echo $filter == 'pending' ? 'active' : ''; ?>">
                Pending
            </a>
            <a href="?filter=diproses" class="filter-btn <?php echo $filter == 'diproses' ? 'active' : ''; ?>">
                Diproses
            </a>
            <a href="?filter=selesai" class="filter-btn <?php echo $filter == 'selesai' ? 'active' : ''; ?>">
                Selesai
            </a>
            <a href="?filter=dibatalkan" class="filter-btn <?php echo $filter == 'dibatalkan' ? 'active' : ''; ?>">
                Dibatalkan
            </a>
        </div>
        
        <!-- Orders Table -->
        <?php if ($result->num_rows > 0): ?>
        <div style="overflow-x: auto;">
            <table class="orders-table">
                <thead>
                    <tr>
                        <th>Kode Pesanan</th>
                        <th>Paket</th>
                        <th>Tanggal Pemotretan</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($order = $result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?php echo $order['kode_pemesanan']; ?></strong><br>
                            <small style="color: #888888;"><?php echo date('d/m/Y', strtotime($order['tanggal_pemesanan'])); ?></small>
                        </td>
                        <td><?php echo $order['nama_paket']; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($order['tanggal_pemotretan'])); ?></td>
                        <td style="font-weight: bold;"><?php echo formatRupiah($order['total_harga']); ?></td>
                        <td><?php echo getStatusBadge($order['status_pemesanan']); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="detail.php?id=<?php echo $order['id']; ?>" class="btn btn-small">Detail</a>
                                <?php if ($order['status_pemesanan'] == 'pending'): ?>
                                    <a href="payment.php?id=<?php echo $order['id']; ?>" class="btn btn-small" 
                                       style="background: linear-gradient(to right, #28a745, #1e7e34);">
                                        Bayar
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div class="empty-state">
            <div style="font-size: 48px; margin-bottom: 20px;">📦</div>
            <h3>Belum ada pesanan</h3>
            <p style="margin: 15px 0;">Mulai buat pesanan pertama Anda</p>
            <a href="create.php" class="btn">Buat Pesanan Baru</a>
        </div>
        <?php endif; ?>
        
        <!-- Info tambahan -->
        <div style="margin-top: 40px; padding: 20px; background: rgba(51, 51, 51, 0.8); border-radius: 10px;">
            <h4 style="color: #007bff; margin-bottom: 15px;">Informasi Penting</h4>
            <ul style="color: #cccccc; padding-left: 20px;">
                <li>Pesanan akan diproses setelah pembayaran diverifikasi</li>
                <li>Anda dapat membatalkan pesanan sebelum status berubah ke "Diproses"</li>
                <li>Foto akan tersedia untuk diunduh setelah status "Selesai"</li>
                <li>Untuk pertanyaan, hubungi admin melalui dashboard</li>
            </ul>
        </div>
    </div>

<?php
    include_once '../includes/footer.php';
?>