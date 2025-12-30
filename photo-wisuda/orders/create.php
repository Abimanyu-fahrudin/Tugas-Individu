<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirectIfNotLoggedIn();

$error = '';
$success = '';

// Ambil data user
$user_id = $_SESSION['user_id'];

// Proses form pemesanan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $paket_id = $db->escape_string($_POST['paket_id']);
    $tanggal_pemotretan = $db->escape_string($_POST['tanggal_pemotretan']);
    $lokasi = $db->escape_string($_POST['lokasi']);
    $jumlah_orang = $db->escape_string($_POST['jumlah_orang']);
    $request_khusus = $db->escape_string($_POST['request_khusus']);
    
    // Validasi
    if (empty($paket_id) || empty($tanggal_pemotretan)) {
        $error = "Paket dan tanggal pemotretan harus diisi!";
    } else {
        // Ambil data paket untuk harga
        $sql_paket = "SELECT harga FROM paket WHERE id = '$paket_id'";
        $result_paket = $db->conn->query($sql_paket);
        
        if ($result_paket->num_rows === 1) {
            $paket = $result_paket->fetch_assoc();
            $harga_paket = $paket['harga'];
            
            // Generate kode pemesanan
            $kode_pemesanan = generateOrderCode();
            $tanggal_pemesanan = date('Y-m-d');
            
            // Insert ke database
            $sql = "INSERT INTO pemesanan 
                    (user_id, paket_id, kode_pemesanan, tanggal_pemesanan, 
                     tanggal_pemotretan, lokasi, jumlah_orang, request_khusus, total_harga) 
                    VALUES ('$user_id', '$paket_id', '$kode_pemesanan', '$tanggal_pemesanan',
                            '$tanggal_pemotretan', '$lokasi', '$jumlah_orang', '$request_khusus', '$harga_paket')";
            
            if ($db->conn->query($sql)) {
                $order_id = $db->conn->insert_id;
                $success = "Pemesanan berhasil dibuat! Kode: $kode_pemesanan";
                
                // Redirect ke halaman pembayaran setelah 3 detik
                header("refresh:3;url=payment.php?id=$order_id");
            } else {
                $error = "Terjadi kesalahan: " . $db->conn->error;
            }
        } else {
            $error = "Paket tidak valid!";
        }
    }
}
include_once '../includes/header.php';
?>

    <style>
        .form-container-large {
            max-width: 600px;
        }
        
        .package-info {
            background: rgba(26, 26, 26, 0.8);
            border: 1px solid #444444;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .price-display {
            font-size: 24px;
            font-weight: bold;
            color: #007bff;
            text-align: center;
            margin: 20px 0;
            padding: 15px;
            background: rgba(0, 123, 255, 0.1);
            border-radius: 5px;
            border: 1px solid #007bff;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
    <script>
        function updatePrice() {
            const packageSelect = document.getElementById('paket_id');
            const selectedOption = packageSelect.options[packageSelect.selectedIndex];
            const harga = selectedOption.getAttribute('data-harga');
            
            if (harga) {
                const formatter = new Intl.NumberFormat('id-ID', {
                    style: 'currency',
                    currency: 'IDR'
                });
                document.getElementById('price-display').innerHTML = formatter.format(harga);
            }
        }
        
        function setMinDate() {
            const today = new Date();
            const tomorrow = new Date(today);
            tomorrow.setDate(today.getDate() + 1);
            
            const yyyy = tomorrow.getFullYear();
            const mm = String(tomorrow.getMonth() + 1).padStart(2, '0');
            const dd = String(tomorrow.getDate()).padStart(2, '0');
            
            const minDate = `${yyyy}-${mm}-${dd}`;
            document.getElementById('tanggal_pemotretan').min = minDate;
        }
        
        window.onload = function() {
            updatePrice();
            setMinDate();
        };
    </script>

    <div class="container">
        <div class="form-container form-container-large">
            <h2 class="form-title">Buat Pesanan Foto</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                    <p>Anda akan diarahkan ke halaman pembayaran...</p>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label" for="paket_id">Pilih Paket *</label>
                    <select id="paket_id" name="paket_id" class="form-input" required onchange="updatePrice()">
                        <option value="">-- Pilih Paket --</option>
                        <?php echo getPackageOptions($db); ?>
                    </select>
                </div>
                
                <div class="package-info">
                    <h3 style="color: #007bff; margin-bottom: 10px;">Detail Paket</h3>
                    <div id="price-display" class="price-display">Rp 0</div>
                    <p style="color: #cccccc; font-size: 14px;">
                        * Harga sudah termasuk foto digital dan editing profesional
                    </p>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label" for="tanggal_pemotretan">Tanggal Pemotretan *</label>
                        <input type="date" id="tanggal_pemotretan" name="tanggal_pemotretan" 
                               class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="jumlah_orang">Jumlah Orang</label>
                        <input type="number" id="jumlah_orang" name="jumlah_orang" 
                               class="form-input" value="1" min="1">
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="lokasi">Lokasi Pemotretan</label>
                    <input type="text" id="lokasi" name="lokasi" class="form-input" 
                           placeholder="Contoh: Kampus Universitas, Studio Foto, dll.">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="request_khusus">Request Khusus</label>
                    <textarea id="request_khusus" name="request_khusus" class="form-input" 
                              rows="4" placeholder="Tulis request khusus jika ada..."></textarea>
                </div>
                
                <div class="form-group" style="display: flex; gap: 10px;">
                    <button type="submit" class="btn">Buat Pesanan</button>
                    <a href="../dashboard.php" class="btn" style="background: linear-gradient(to right, #6c757d, #495057);">Batal</a>
                </div>
            </form>
        </div>
    </div>

<?php
        include_once '../includes/footer.php';
?>