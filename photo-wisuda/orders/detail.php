<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$order_id = $db->escape_string($_GET['id']);

// Ambil detail pemesanan
$sql = "SELECT p.*, pk.nama_paket, pk.deskripsi, pk.durasi, pk.jumlah_foto, 
               u.nama_lengkap, u.email, u.no_hp
        FROM pemesanan p 
        JOIN paket pk ON p.paket_id = pk.id 
        JOIN users u ON p.user_id = u.id 
        WHERE p.id = '$order_id' AND p.user_id = '$user_id'";

$result = $db->conn->query($sql);

if ($result->num_rows === 0) {
    die("Pesanan tidak ditemukan!");
}

$order = $result->fetch_assoc();

// Ambil data pembayaran jika ada
$sql_payment = "SELECT * FROM pembayaran WHERE pemesanan_id = '$order_id' ORDER BY created_at DESC LIMIT 1";
$result_payment = $db->conn->query($sql_payment);
$payment = $result_payment->fetch_assoc();
include_once '../includes/header.php';

?>

    <style>
        .order-detail-container {
            max-width: 800px;
            margin: 0 auto;
        }
        
        .order-header {
            background: linear-gradient(to right, #1a1a1a, #2d2d2d);
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            border: 1px solid #444444;
        }
        
        .order-code {
            font-size: 24px;
            font-weight: bold;
            color: #007bff;
        }
        
        .order-status-badge {
            display: inline-block;
            padding: 8px 20px;
            border-radius: 20px;
            font-weight: 600;
            margin-top: 10px;
        }
        
        .detail-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        @media (max-width: 768px) {
            .detail-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .detail-card {
            background: rgba(51, 51, 51, 0.8);
            padding: 25px;
            border-radius: 10px;
            border: 1px solid #444444;
        }
        
        .detail-card h3 {
            color: #007bff;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #444444;
        }
        
        .info-item {
            margin-bottom: 15px;
            display: flex;
            justify-content: space-between;
        }
        
        .info-label {
            color: #aaaaaa;
        }
        
        .info-value {
            color: #ffffff;
            font-weight: 500;
        }
        
        .payment-proof {
            margin-top: 20px;
            padding: 20px;
            background: rgba(26, 26, 26, 0.8);
            border-radius: 5px;
            border: 1px dashed #444444;
        }
        
        .payment-proof img {
            max-width: 100%;
            max-height: 300px;
            border-radius: 5px;
            margin-top: 10px;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            justify-content: center;
        }
    </style>

    <div class="container">
        <div class="order-detail-container">
            <!-- Order Header -->
            <div class="order-header">
                <div class="order-code"><?php echo $order['kode_pemesanan']; ?></div>
                <h1><?php echo $order['nama_paket']; ?></h1>
                <div class="order-status-badge" style="
                    background: <?php 
                        echo $order['status_pemesanan'] == 'pending' ? '#ffc107' : 
                               ($order['status_pemesanan'] == 'diproses' ? '#17a2b8' : 
                               ($order['status_pemesanan'] == 'selesai' ? '#28a745' : '#dc3545')); ?>;
                    color: <?php echo $order['status_pemesanan'] == 'pending' ? '#212529' : 'white'; ?>;
                ">
                    <?php echo ucfirst($order['status_pemesanan']); ?>
                </div>
            </div>
            
            <!-- Detail Grid -->
            <div class="detail-grid">
                <!-- Info Paket -->
                <div class="detail-card">
                    <h3>Info Paket</h3>
                    <div class="info-item">
                        <span class="info-label">Nama Paket:</span>
                        <span class="info-value"><?php echo $order['nama_paket']; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Durasi:</span>
                        <span class="info-value"><?php echo $order['durasi']; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Jumlah Foto:</span>
                        <span class="info-value"><?php echo $order['jumlah_foto']; ?> foto</span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Total Harga:</span>
                        <span class="info-value" style="color: #28a745; font-weight: bold;">
                            <?php echo formatRupiah($order['total_harga']); ?>
                        </span>
                    </div>
                </div>
                
                <!-- Info Pemotretan -->
                <div class="detail-card">
                    <h3>Info Pemotretan</h3>
                    <div class="info-item">
                        <span class="info-label">Tanggal Pesan:</span>
                        <span class="info-value"><?php echo date('d/m/Y', strtotime($order['tanggal_pemesanan'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Tanggal Pemotretan:</span>
                        <span class="info-value"><?php echo date('d/m/Y', strtotime($order['tanggal_pemotretan'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Lokasi:</span>
                        <span class="info-value"><?php echo $order['lokasi'] ?: '-'; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Jumlah Orang:</span>
                        <span class="info-value"><?php echo $order['jumlah_orang']; ?> orang</span>
                    </div>
                </div>
            </div>
            
            <!-- Request Khusus -->
            <?php if ($order['request_khusus']): ?>
            <div class="detail-card">
                <h3>Request Khusus</h3>
                <p style="color: #cccccc; line-height: 1.6; padding: 10px; background: rgba(26, 26, 26, 0.5); border-radius: 5px;">
                    <?php echo nl2br($order['request_khusus']); ?>
                </p>
            </div>
            <?php endif; ?>
            
            <!-- Info Pembayaran -->
            <div class="detail-card">
                <h3>Status Pembayaran</h3>
                <?php if ($payment): ?>
                    <div class="info-item">
                        <span class="info-label">Status:</span>
                        <span class="info-value">
                            <?php echo getPaymentStatusBadge($payment['status_pembayaran']); ?>
                        </span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Metode:</span>
                        <span class="info-value"><?php echo $payment['metode_pembayaran']; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Tanggal Bayar:</span>
                        <span class="info-value">
                            <?php echo date('d/m/Y H:i', strtotime($payment['tanggal_pembayaran'])); ?>
                        </span>
                    </div>
                    
                    <?php if ($payment['bukti_pembayaran']): ?>
                    <div class="payment-proof">
                        <div class="info-label">Bukti Pembayaran:</div>
                        <?php if (in_array(pathinfo($payment['bukti_pembayaran'], PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png', 'gif'])): ?>
                            <img src="../uploads/payments/<?php echo $payment['bukti_pembayaran']; ?>" 
                                 alt="Bukti Pembayaran">
                        <?php else: ?>
                            <a href="../uploads/payments/<?php echo $payment['bukti_pembayaran']; ?>" 
                               target="_blank" class="btn btn-small">Download File</a>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($payment['catatan']): ?>
                    <div style="margin-top: 20px; padding: 15px; background: rgba(255, 193, 7, 0.1); border-radius: 5px;">
                        <div class="info-label">Catatan Admin:</div>
                        <p style="color: #ffc107; margin-top: 5px;"><?php echo $payment['catatan']; ?></p>
                    </div>
                    <?php endif; ?>
                    
                <?php else: ?>
                    <div style="text-align: center; padding: 30px; color: #888888;">
                        <div style="font-size: 48px; margin-bottom: 20px;">💰</div>
                        <h4>Belum ada pembayaran</h4>
                        <p style="margin: 15px 0;">Lakukan pembayaran untuk memproses pesanan</p>
                        <a href="payment.php?id=<?php echo $order_id; ?>" class="btn">Bayar Sekarang</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="list.php" class="btn" style="background: linear-gradient(to right, #6c757d, #495057);">
                    Kembali ke Daftar
                </a>
                <?php if (!$payment && $order['status_pemesanan'] == 'pending'): ?>
                    <a href="payment.php?id=<?php echo $order_id; ?>" class="btn">Bayar Pesanan</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php
        include_once '../includes/footer.php';
?>