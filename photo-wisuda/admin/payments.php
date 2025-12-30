<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirectIfNotLoggedIn();
redirectIfNotAdmin();

$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';

// Query pembayaran
$sql = "SELECT py.*, p.kode_pemesanan, p.total_harga, p.status_pemesanan,
               u.nama_lengkap, u.username
        FROM pembayaran py
        JOIN pemesanan p ON py.pemesanan_id = p.id
        JOIN users u ON p.user_id = u.id";

$conditions = [];
if ($filter !== 'all') {
    $conditions[] = "py.status_pembayaran = '$filter'";
}
if (!empty($search)) {
    $conditions[] = "(p.kode_pemesanan LIKE '%$search%' OR u.nama_lengkap LIKE '%$search%')";
}
if (count($conditions) > 0) {
    $sql .= " WHERE " . implode(' AND ', $conditions);
}

$sql .= " ORDER BY py.created_at DESC";
$result = $db->conn->query($sql);

// Update status pembayaran
if (isset($_POST['update_payment'])) {
    $payment_id = $db->escape_string($_POST['payment_id']);
    $new_status = $db->escape_string($_POST['status_pembayaran']);
    $catatan = $db->escape_string($_POST['catatan']);
    $admin_id = $_SESSION['user_id'];

    $update_sql = "UPDATE pembayaran SET 
                   status_pembayaran = '$new_status',
                   verified_by = '$admin_id',
                   verified_at = NOW(),
                   catatan = '$catatan'
                   WHERE id = '$payment_id'";

    if ($db->conn->query($update_sql)) {
        // Update status pemesanan jika pembayaran diverifikasi
        if ($new_status == 'diverifikasi') {
            $sql_get_order = "SELECT pemesanan_id FROM pembayaran WHERE id = '$payment_id'";
            $result_order = $db->conn->query($sql_get_order);
            $order_data = $result_order->fetch_assoc();
            $order_id = $order_data['pemesanan_id'];

            $update_order = "UPDATE pemesanan SET status_pemesanan = 'diproses' WHERE id = '$order_id'";
            $db->conn->query($update_order);
        }

        header("Location: payments.php?filter=$filter&search=" . urlencode($search));
        exit();
    }
}
include_once '../includes/header.php';
?>
    <style>
        .payment-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .payment-card {
            background: rgba(51, 51, 51, 0.9);
            border-radius: 10px;
            padding: 25px;
            border: 1px solid #444444;
            transition: all 0.3s ease;
        }

        .payment-card:hover {
            border-color: #007bff;
            transform: translateY(-5px);
        }

        .payment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 1px solid #444444;
        }

        .payment-code {
            font-size: 18px;
            font-weight: bold;
            color: #007bff;
        }

        .payment-customer {
            color: #cccccc;
            margin-bottom: 5px;
        }

        .payment-amount {
            font-size: 22px;
            font-weight: bold;
            color: #28a745;
            margin: 15px 0;
            text-align: center;
        }

        .payment-proof {
            margin: 20px 0;
            text-align: center;
        }

        .payment-proof img {
            max-width: 100%;
            max-height: 200px;
            border-radius: 5px;
            border: 1px solid #444444;
            cursor: pointer;
        }

        .payment-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn-small {
            padding: 8px 15px;
            font-size: 12px;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.9);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .modal-content {
            background: #1a1a1a;
            padding: 30px;
            border-radius: 10px;
            max-width: 600px;
            width: 100%;
            border: 1px solid #007bff;
            max-height: 90vh;
            overflow-y: auto;
        }

        .modal-img {
            max-width: 100%;
            max-height: 70vh;
            margin: 20px 0;
            border-radius: 5px;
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

        .search-box {
            margin-bottom: 30px;
            max-width: 400px;
        }

        .search-input {
            width: 100%;
            padding: 12px 15px;
            background: rgba(26, 26, 26, 0.8);
            border: 1px solid #444444;
            border-radius: 5px;
            color: #ffffff;
        }
    </style>

    <div class="container">
        <h2>Verifikasi Pembayaran</h2>
        <p style="color: #888888; margin-bottom: 30px;">Verifikasi bukti pembayaran dari customer</p>

        <!-- Search Box -->
        <div class="search-box">
            <form method="GET" action="">
                <input type="hidden" name="filter" value="<?php echo $filter; ?>">
                <input type="text" name="search" class="search-input"
                    placeholder="Cari kode pesanan atau nama..."
                    value="<?php echo htmlspecialchars($search); ?>">
            </form>
        </div>

        <!-- Filter Buttons -->
        <div class="filter-buttons">
            <a href="?filter=all" class="filter-btn <?php echo $filter == 'all' ? 'active' : ''; ?>">
                Semua
            </a>
            <a href="?filter=pending" class="filter-btn <?php echo $filter == 'pending' ? 'active' : ''; ?>">
                Menunggu
            </a>
            <a href="?filter=diverifikasi" class="filter-btn <?php echo $filter == 'diverifikasi' ? 'active' : ''; ?>">
                Terverifikasi
            </a>
            <a href="?filter=ditolak" class="filter-btn <?php echo $filter == 'ditolak' ? 'active' : ''; ?>">
                Ditolak
            </a>
        </div>

        <!-- Payment Cards -->
        <?php if ($result->num_rows > 0): ?>
            <div class="payment-grid">
                <?php while ($payment = $result->fetch_assoc()): ?>
                    <div class="payment-card">
                        <div class="payment-header">
                            <div class="payment-code"><?php echo $payment['kode_pemesanan']; ?></div>
                            <?php echo getPaymentStatusBadge($payment['status_pembayaran']); ?>
                        </div>

                        <div class="payment-customer">
                            <strong><?php echo $payment['nama_lengkap']; ?></strong><br>
                            <small>@<?php echo $payment['username']; ?></small>
                        </div>

                        <div class="payment-amount">
                            <?php echo formatRupiah($payment['total_harga']); ?>
                        </div>

                        <div style="color: #aaaaaa; font-size: 14px;">
                            <div>Metode: <?php echo $payment['metode_pembayaran']; ?></div>
                            <div>Tanggal: <?php echo date('d/m/Y H:i', strtotime($payment['tanggal_pembayaran'])); ?></div>
                        </div>

                        <?php if ($payment['bukti_pembayaran']): ?>
                            <div class="payment-proof">
                                <?php
                                $file_ext = pathinfo($payment['bukti_pembayaran'], PATHINFO_EXTENSION);
                                $is_image = in_array(strtolower($file_ext), ['jpg', 'jpeg', 'png', 'gif']);
                                ?>

                                <?php if ($is_image): ?>
                                    <img src="../uploads/payments/<?php echo $payment['bukti_pembayaran']; ?>"
                                        alt="Bukti Pembayaran"
                                        onclick="openModal('<?php echo $payment['bukti_pembayaran']; ?>', '<?php echo $payment['kode_pemesanan']; ?>')">
                                    <p style="margin-top: 10px; font-size: 12px; color: #888888;">
                                        Klik gambar untuk memperbesar
                                    </p>
                                <?php else: ?>
                                    <a href="../uploads/payments/<?php echo $payment['bukti_pembayaran']; ?>"
                                        target="_blank" class="btn btn-small">Download File</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($payment['status_pembayaran'] == 'pending'): ?>
                            <form method="POST" action="" class="payment-actions"
                                style="display: flex; flex-direction: column; gap: 8px; margin-top: 15px;">

                                <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">

                                <select name="status_pembayaran"
                                    style="
            width: 140px;
            height: 34px;
            padding: 4px 8px;
            font-size: 13px;
            background: rgba(26,26,26,0.8);
            border: 1px solid #444444;
            color: #ffffff;
            border-radius: 5px;
        ">

                                    <option value="diverifikasi">Verifikasi</option>
                                    <option value="ditolak">Tolak</option>
                                </select>

                                <textarea name="catatan" placeholder="Catatan (opsional)"
                                    style="width: 100%; margin: 8px 0; padding: 8px; 
                                            background: rgba(26, 26, 26, 0.8); border: 1px solid #444444; 
                                            color: #ffffff; border-radius: 5px; font-size: 13px;"
                                    rows="2"></textarea>


                                <button type="submit" name="update_payment" class="btn btn-small"
                                    style="padding: 6px 14px; font-size: 12px;">
                                    Simpan
                                </button>

                            </form>
                        <?php endif; ?>

                        <?php if ($payment['catatan']): ?>
                            <div style="margin-top: 15px; padding: 10px; background: rgba(255, 193, 7, 0.1); 
                            border-radius: 5px; border: 1px solid #ffc107;">
                                <div style="font-size: 12px; color: #ffc107; margin-bottom: 5px;">Catatan:</div>
                                <div style="color: #ffc107; font-size: 14px;"><?php echo $payment['catatan']; ?></div>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div style="text-align: center; padding: 50px 20px; color: #888888;">
                <div style="font-size: 48px; margin-bottom: 20px;">💰</div>
                <h3>Tidak ada pembayaran</h3>
                <p>Tidak ada pembayaran yang ditemukan dengan filter ini.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal for Image Preview -->
    <div id="imageModal" class="modal">
        <div class="modal-content">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 id="modalTitle">Bukti Pembayaran</h3>
                <button onclick="closeModal()" style="
                    background: none; border: none; color: #ffffff; font-size: 24px; 
                    cursor: pointer; padding: 0; width: 30px; height: 30px;">
                    ✕
                </button>
            </div>
            <img id="modalImage" class="modal-img" src="" alt="Bukti Pembayaran">
        </div>
    </div>

    <script>
        function openModal(imageSrc, orderCode) {
            document.getElementById('modalImage').src = '../uploads/payments/' + imageSrc;
            document.getElementById('modalTitle').textContent = 'Bukti Pembayaran - ' + orderCode;
            document.getElementById('imageModal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('imageModal').style.display = 'none';
        }

        // Close modal when clicking outside
        document.getElementById('imageModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeModal();
            }
        });
    </script>

<?php
    include_once '../includes/footer.php';
?>