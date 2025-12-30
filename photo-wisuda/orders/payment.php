<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$order_id = $db->escape_string($_GET['id']);

// Cek apakah order milik user
$sql_check = "SELECT p.*, pk.nama_paket 
              FROM pemesanan p 
              JOIN paket pk ON p.paket_id = pk.id 
              WHERE p.id = '$order_id' AND p.user_id = '$user_id'";
$result_check = $db->conn->query($sql_check);

if ($result_check->num_rows === 0) {
    die("Pesanan tidak ditemukan!");
}

$order = $result_check->fetch_assoc();

// Cek apakah sudah ada pembayaran
$sql_payment = "SELECT * FROM pembayaran WHERE pemesanan_id = '$order_id'";
$result_payment = $db->conn->query($sql_payment);
$has_payment = $result_payment->num_rows > 0;

$error = '';
$success = '';

// Proses pembayaran
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$has_payment) {
    $metode_pembayaran = $db->escape_string($_POST['metode_pembayaran']);

    // Validasi file upload
    if (isset($_FILES['bukti_pembayaran']) && $_FILES['bukti_pembayaran']['error'] === 0) {
        $upload_result = uploadFile($_FILES['bukti_pembayaran'], 'payments');

        if (isset($upload_result['error'])) {
            $error = $upload_result['error'];
        } else {
            $filename = $upload_result['filename'];
            $tanggal_pembayaran = date('Y-m-d H:i:s');

            // Insert ke tabel pembayaran
            $sql = "INSERT INTO pembayaran 
                    (pemesanan_id, metode_pembayaran, bukti_pembayaran, tanggal_pembayaran) 
                    VALUES ('$order_id', '$metode_pembayaran', '$filename', '$tanggal_pembayaran')";

            if ($db->conn->query($sql)) {
                $success = "Bukti pembayaran berhasil diupload! Menunggu verifikasi admin.";
                $has_payment = true;
            } else {
                $error = "Terjadi kesalahan: " . $db->conn->error;
            }
        }
    } else {
        $error = "Harap upload bukti pembayaran!";
    }
}
include_once '../includes/header.php';
?>

<style>
    .payment-container {
        max-width: 700px;
        margin: 0 auto;
    }

    .order-summary {
        background: rgba(51, 51, 51, 0.9);
        padding: 25px;
        border-radius: 10px;
        margin-bottom: 30px;
        border: 1px solid #444444;
    }

    .summary-item {
        display: flex;
        justify-content: space-between;
        margin-bottom: 15px;
        padding-bottom: 15px;
        border-bottom: 1px solid #444444;
    }

    .summary-item:last-child {
        border-bottom: none;
        font-weight: bold;
        font-size: 18px;
        color: #28a745;
    }

    .bank-info {
        background: rgba(26, 26, 26, 0.8);
        padding: 25px;
        border-radius: 10px;
        margin: 30px 0;
        border: 2px dashed #007bff;
    }

    .bank-item {
        margin-bottom: 15px;
        padding: 15px;
        background: rgba(0, 123, 255, 0.1);
        border-radius: 5px;
    }

    .file-upload {
        border: 2px dashed #444444;
        border-radius: 10px;
        padding: 40px;
        text-align: center;
        margin: 20px 0;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .file-upload:hover {
        border-color: #007bff;
        background: rgba(0, 123, 255, 0.05);
    }

    .file-upload input[type="file"] {
        display: none;
    }

    .upload-icon {
        font-size: 48px;
        color: #007bff;
        margin-bottom: 15px;
    }

    .file-name {
        margin-top: 10px;
        color: #888888;
        font-size: 14px;
    }

    .payment-instructions {
        background: rgba(255, 193, 7, 0.1);
        border: 1px solid #ffc107;
        border-radius: 10px;
        padding: 20px;
        margin: 20px 0;
    }

    .payment-instructions h4 {
        color: #ffc107;
        margin-bottom: 15px;
    }

    .payment-info-all {
        margin-top: 15px;
        padding: 15px;
        background: #2d2d2d;
        border: 1px solid #444;
        border-radius: 8px;
        color: #ddd;
        font-size: 14px;
    }

    .payment-info-all h4 {
        margin-top: 10px;
        margin-bottom: 8px;
        color: #28a745;
    }

    .payment-info-all ul {
        padding-left: 20px;
        margin-bottom: 10px;
    }

    .payment-info-all li {
        margin-bottom: 5px;
    }

    .payment-note {
        margin-top: 10px;
        color: #ffc107;
    }
</style>
<script>
    function previewFile() {
        const fileInput = document.getElementById('bukti_pembayaran');
        const fileName = document.getElementById('file-name');
        const uploadArea = document.querySelector('.file-upload');

        if (fileInput.files.length > 0) {
            const file = fileInput.files[0];
            fileName.textContent = file.name;
            uploadArea.style.borderColor = '#28a745';
            uploadArea.style.background = 'rgba(40, 167, 69, 0.05)';
        }
    }
</script>

<div class="container">
    <div class="payment-container">
        <h2 class="form-title">Pembayaran Pesanan</h2>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
                <p>Anda akan diarahkan ke detail pesanan...</p>
                <script>
                    setTimeout(function() {
                        window.location.href = 'detail.php?id=<?php echo intval($order_id); ?>';
                    }, 3000);
                </script>
            </div>
        <?php endif; ?>

        <?php if ($has_payment && !$success): ?>
            <div class="alert alert-info">
                Anda sudah melakukan pembayaran untuk pesanan ini.
                <a href="detail.php?id=<?php echo $order_id; ?>" class="link">Lihat status pembayaran</a>
            </div>
        <?php endif; ?>

        <!-- Order Summary -->
        <div class="order-summary">
            <h3 style="color: #007bff; margin-bottom: 20px;">Ringkasan Pesanan</h3>
            <div class="summary-item">
                <span>Kode Pesanan:</span>
                <span><?php echo $order['kode_pemesanan']; ?></span>
            </div>
            <div class="summary-item">
                <span>Paket:</span>
                <span><?php echo $order['nama_paket']; ?></span>
            </div>
            <div class="summary-item">
                <span>Tanggal Pemotretan:</span>
                <span><?php echo date('d/m/Y', strtotime($order['tanggal_pemotretan'])); ?></span>
            </div>
            <div class="summary-item">
                <span>Total Pembayaran:</span>
                <span style="color: #28a745; font-weight: bold;">
                    <?php echo formatRupiah($order['total_harga']); ?>
                </span>
            </div>
        </div>

        <?php if (!$has_payment): ?>
            <!-- Bank Transfer Information -->
            <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-group">
                <div class="payment-info-all">

                    <h4>Transfer Bank</h4>
                    <ul>
                        <li><strong>BCA</strong> — 1234567890 a.n Abim Media</li>
                        <li><strong>Mandiri</strong> — 0987654321 a.n Abim Media</li>
                        <li><strong>BRI</strong> — 1122334455 a.n Abim Media</li>
                        <li><strong>BNI</strong> — 5566778899 a.n Abim Media</li>
                    </ul>

                    <h4>E-Wallet</h4>
                    <ul>
                        <li><strong>DANA</strong> — 0812-3456-7890</li>
                        <li><strong>OVO</strong> — 0812-3456-7890</li>
                        <li><strong>GoPay</strong> — 0812-3456-7890</li>
                        <li><strong>ShopeePay</strong> — 0812-3456-7890</li>
                    </ul>

                    <p class="payment-note">
                        📌 <strong>Instruksi:</strong>
                        Silakan lakukan pembayaran sesuai total pesanan, lalu upload bukti pembayaran pada halaman konfirmasi.
                    </p>

                </div>
            </div>

            <div class="form-group">
                <label class="form-label" for="metode_pembayaran">Metode Pembayaran</label>
                <select id="metode_pembayaran" name="metode_pembayaran" class="form-input" required>
                    <option value="">-- Pilih Metode --</option>

                    <optgroup label="Transfer Bank">
                        <option value="Transfer BCA">Transfer BCA</option>
                        <option value="Transfer Mandiri">Transfer Mandiri</option>
                        <option value="Transfer BRI">Transfer BRI</option>
                        <option value="Transfer BNI">Transfer BNI</option>
                    </optgroup>

                    <optgroup label="E-Wallet">
                        <option value="DANA">DANA</option>
                        <option value="OVO">OVO</option>
                        <option value="GoPay">GoPay</option>
                        <option value="ShopeePay">ShopeePay</option>
                    </optgroup>
                </select>
            </div>


            <div class="form-group">
                <label class="form-label">Upload Bukti Pembayaran</label>
                <div class="file-upload" onclick="document.getElementById('bukti_pembayaran').click()">
                    <div class="upload-icon">📤</div>
                    <div>Klik untuk upload file</div>
                    <div style="font-size: 12px; color: #888888; margin-top: 10px;">
                        (Format: JPG, PNG, PDF | Maksimal: 5MB)
                    </div>
                    <input type="file" id="bukti_pembayaran" name="bukti_pembayaran"
                        onchange="previewFile()" required accept="image/*,.pdf">
                    <div id="file-name" class="file-name">Belum ada file dipilih</div>
                </div>
            </div>

            <div class="form-group" style="display: flex; gap: 10px;">
                <button type="submit" class="btn">Kirim Bukti Pembayaran</button>
                <a href="detail.php?id=<?php echo $order_id; ?>" class="btn"
                    style="background: linear-gradient(to right, #6c757d, #495057);">
                    Kembali
                </a>
            </div>
            </form>
        <?php else: ?>
            <div style="text-align: center; padding: 50px 20px;">
                <a href="detail.php?id=<?php echo $order_id; ?>" class="btn">Lihat Detail Pesanan</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
include_once '../includes/footer.php';
?>