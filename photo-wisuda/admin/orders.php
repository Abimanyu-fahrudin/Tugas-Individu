<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirectIfNotLoggedIn();
redirectIfNotAdmin();

$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

// Query pemesanan
$sql = "SELECT p.*, u.username, u.nama_lengkap, pk.nama_paket 
        FROM pemesanan p 
        JOIN users u ON p.user_id = u.id 
        JOIN paket pk ON p.paket_id = pk.id";

$conditions = [];
if ($filter !== 'all') {
    $conditions[] = "p.status_pemesanan = '$filter'";
}
if (!empty($search)) {
    $conditions[] = "(p.kode_pemesanan LIKE '%$search%' OR u.nama_lengkap LIKE '%$search%')";
}
if (count($conditions) > 0) {
    $sql .= " WHERE " . implode(' AND ', $conditions);
}

$sql .= " ORDER BY p.created_at DESC";
$result = $db->conn->query($sql);

// Update status jika ada request
if (isset($_POST['update_status'])) {
    $order_id = $db->escape_string($_POST['order_id']);
    $new_status = $db->escape_string($_POST['status_pemesanan']);
    
    $update_sql = "UPDATE pemesanan SET status_pemesanan = '$new_status' WHERE id = '$order_id'";
    if ($db->conn->query($update_sql)) {
        header("Location: orders.php?filter=$filter&search=" . urlencode($search));
        exit();
    }
}

include_once '../includes/header.php';
?>
    <style>   
        .search-box {
            flex: 1;
            max-width: 400px;
        }
        
        .search-input {
            width: 100%;
            padding: 12px 15px;
            background: rgba(26, 26, 26, 0.8);
            border: 1px solid #444444;
            border-radius: 5px;
            color: #ffffff;
            margin-bottom: 20px;
        }
        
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
            text-decoration: none;
            display: inline-block;
        }
        
        .filter-btn.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        
        .filter-btn:hover {
            background: rgba(0, 123, 255, 0.2);
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #2d2d2d, #1a1a1a);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid #444444;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 10px;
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
        
        .status-form {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        .status-select {
            padding: 5px 10px;
            background: rgba(26, 26, 26, 0.8);
            border: 1px solid #444444;
            color: #ffffff;
            border-radius: 5px;
        }
        
        .btn-small {
            height: 34px;
            padding: 0 14px;
            font-size: 12px;
            min-width: auto;
            white-space: nowrap;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.8);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal-content {
            background: #1a1a1a;
            padding: 30px;
            border-radius: 10px;
            max-width: 500px;
            width: 90%;
            border: 1px solid #007bff;
        }
        
        .modal-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            justify-content: flex-end;
        }
    </style>
    <div class="container">
        <div class="admin-header">
            <h2>Kelola Pesanan</h2>
            <div class="search-box">
                <form method="GET" action="">
                    <input type="hidden" name="filter" value="<?php echo $filter; ?>">
                    <input type="text" name="search" class="search-input" 
                           placeholder="Cari kode pesanan atau nama..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                </form>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-cards">
            <?php
            $statuses = ['pending', 'diproses', 'selesai', 'dibatalkan'];
            foreach ($statuses as $status):
                $sql_count = "SELECT COUNT(*) as count FROM pemesanan WHERE status_pemesanan = '$status'";
                $result_count = $db->conn->query($sql_count);
                $count = $result_count->fetch_assoc()['count'];
            ?>
            <a href="?filter=<?php echo $status; ?>" class="stat-card" style="text-decoration: none;">
                <div class="stat-number"><?php echo $count; ?></div>
                <div class="stat-label"><?php echo ucfirst($status); ?></div>
            </a>
            <?php endforeach; ?>
        </div>
        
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
                        <th>Customer</th>
                        <th>Paket</th>
                        <th>Tanggal</th>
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
                            <small style="color: #888888;">
                                <?php echo date('d/m/Y', strtotime($order['created_at'])); ?>
                            </small>
                        </td>
                        <td>
                            <?php echo $order['nama_lengkap']; ?><br>
                            <small style="color: #888888;">@<?php echo $order['username']; ?></small>
                        </td>
                        <td><?php echo $order['nama_paket']; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($order['tanggal_pemotretan'])); ?></td>
                        <td style="font-weight: bold;"><?php echo formatRupiah($order['total_harga']); ?></td>
                        <td><?php echo getStatusBadge($order['status_pemesanan']); ?></td>
                        <td>
                            <div style="display: flex; gap: 5px;">
                                <a href="../orders/detail.php?id=<?php echo $order['id']; ?>" 
                                   target="_blank" class="btn btn-small">Detail</a>
                                
                                <form method="POST" action="" class="status-form">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <select name="status_pemesanan" class="status-select" 
                                            onchange="this.form.submit()">
                                        <option value="pending" <?php echo $order['status_pemesanan'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="diproses" <?php echo $order['status_pemesanan'] == 'diproses' ? 'selected' : ''; ?>>Diproses</option>
                                        <option value="selesai" <?php echo $order['status_pemesanan'] == 'selesai' ? 'selected' : ''; ?>>Selesai</option>
                                        <option value="dibatalkan" <?php echo $order['status_pemesanan'] == 'dibatalkan' ? 'selected' : ''; ?>>Dibatalkan</option>
                                    </select>
                                    <button type="submit" name="update_status" class="btn btn-small" 
                                            style="padding: 5px 8px; font-size: 11px;">
                                        Update
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 50px 20px; color: #888888;">
            <div style="font-size: 48px; margin-bottom: 20px;">📋</div>
            <h3>Tidak ada pesanan</h3>
            <p>Tidak ada pesanan yang ditemukan dengan filter ini.</p>
        </div>
        <?php endif; ?>
    </div>

<?php
    include_once '../includes/footer.php';
?>