<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirectIfNotLoggedIn();
redirectIfNotAdmin();

$error = '';
$success = '';

// Tambah paket baru
if (isset($_POST['add_package'])) {
    $nama_paket = $db->escape_string($_POST['nama_paket']);
    $deskripsi = $db->escape_string($_POST['deskripsi']);
    $harga = $db->escape_string($_POST['harga']);
    $durasi = $db->escape_string($_POST['durasi']);
    $jumlah_foto = $db->escape_string($_POST['jumlah_foto']);
    $include_cetak = isset($_POST['include_cetak']) ? 1 : 0;
    
    if (empty($nama_paket) || empty($harga)) {
        $error = "Nama paket dan harga harus diisi!";
    } else {
        $sql = "INSERT INTO paket (nama_paket, deskripsi, harga, durasi, jumlah_foto, include_cetak) 
                VALUES ('$nama_paket', '$deskripsi', '$harga', '$durasi', '$jumlah_foto', '$include_cetak')";
        
        if ($db->conn->query($sql)) {
            $success = "Paket berhasil ditambahkan!";
            header("refresh:2;url=packages.php");
        } else {
            $error = "Terjadi kesalahan: " . $db->conn->error;
        }
    }
}

// Hapus paket
if (isset($_GET['delete'])) {
    $id = $db->escape_string($_GET['delete']);
    
    // Cek apakah paket sedang digunakan
    $check_sql = "SELECT COUNT(*) as count FROM pemesanan WHERE paket_id = '$id'";
    $check_result = $db->conn->query($check_sql);
    $check = $check_result->fetch_assoc();
    
    if ($check['count'] > 0) {
        $error = "Paket tidak dapat dihapus karena sedang digunakan dalam pemesanan!";
    } else {
        $delete_sql = "DELETE FROM paket WHERE id = '$id'";
        if ($db->conn->query($delete_sql)) {
            $success = "Paket berhasil dihapus!";
            header("Location: packages.php");
            exit();
        }
    }
}

// Toggle status paket
if (isset($_GET['toggle'])) {
    $id = $db->escape_string($_GET['toggle']);
    $current_sql = "SELECT status FROM paket WHERE id = '$id'";
    $current_result = $db->conn->query($current_sql);
    $current = $current_result->fetch_assoc();
    
    $new_status = $current['status'] == 'active' ? 'inactive' : 'active';
    $update_sql = "UPDATE paket SET status = '$new_status' WHERE id = '$id'";
    
    if ($db->conn->query($update_sql)) {
        header("Location: packages.php");
        exit();
    }
}

// Ambil semua paket
$sql = "SELECT * FROM paket ORDER BY harga ASC";
$result = $db->conn->query($sql);

include_once '../includes/header.php';
?>
    <style>
        .admin-container {
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
        }
        
        @media (max-width: 1024px) {
            .admin-container {
                grid-template-columns: 1fr;
            }
        }
        
        .sidebar {
            background: rgba(51, 51, 51, 0.9);
            border-radius: 10px;
            padding: 25px;
            height: fit-content;
            border: 1px solid #444444;
        }
        
        .sidebar h3 {
            color: #007bff;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid #444444;
        }
        
        .main-content {
            flex: 1;
        }
        
        .packages-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }
        
        .package-card {
            background: rgba(51, 51, 51, 0.9);
            border-radius: 10px;
            padding: 25px;
            border: 1px solid #444444;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .package-card:hover {
            border-color: #007bff;
            transform: translateY(-5px);
        }
        
        .package-card.inactive {
            opacity: 0.7;
            background: rgba(51, 51, 51, 0.6);
        }
        
        .package-status {
            position: absolute;
            top: 15px;
            right: 15px;
            padding: 5px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-active {
            background: #28a745;
            color: white;
        }
        
        .status-inactive {
            background: #6c757d;
            color: white;
        }
        
        .package-price {
            font-size: 28px;
            font-weight: bold;
            color: #28a745;
            margin: 15px 0;
        }
        
        .package-features {
            list-style: none;
            margin: 20px 0;
            color: #cccccc;
        }
        
        .package-features li {
            margin-bottom: 8px;
            padding-left: 25px;
            position: relative;
        }
        
        .package-features li:before {
            content: "✓";
            position: absolute;
            left: 0;
            color: #007bff;
            font-weight: bold;
        }
        
        .package-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .btn-small {
            padding: 8px 15px;
            font-size: 12px;
            flex: 1;
        }
        
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: #888888;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #cccccc;
            font-weight: 500;
        }
        
        .form-input {
            width: 100%;
            padding: 12px 15px;
            background: rgba(26, 26, 26, 0.8);
            border: 1px solid #444444;
            border-radius: 5px;
            color: #ffffff;
            font-size: 16px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
        }
    </style>

    <div class="container">
        <h2>Kelola Paket Foto</h2>
        <p style="color: #888888; margin-bottom: 30px;">Tambah, edit, dan hapus paket foto wisuda</p>
        
        <?php if ($error): ?>
            <div class="alert alert-error">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="alert alert-success">
                <?php echo $success; ?>
            </div>
        <?php endif; ?>
        
        <div class="admin-container">
            <!-- Sidebar Form -->
            <div class="sidebar">
                <h3>Tambah Paket Baru</h3>
                <form method="POST" action="">
                    <div class="form-group">
                        <label class="form-label" for="nama_paket">Nama Paket *</label>
                        <input type="text" id="nama_paket" name="nama_paket" class="form-input" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="deskripsi">Deskripsi</label>
                        <textarea id="deskripsi" name="deskripsi" class="form-input" rows="3"></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="harga">Harga (Rp) *</label>
                        <input type="number" id="harga" name="harga" class="form-input" required min="0">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="durasi">Durasi Pemotretan</label>
                        <input type="text" id="durasi" name="durasi" class="form-input" placeholder="Contoh: 2-3 jam">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="jumlah_foto">Jumlah Foto</label>
                        <input type="number" id="jumlah_foto" name="jumlah_foto" class="form-input" min="0">
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" id="include_cetak" name="include_cetak" value="1">
                            <label class="form-label" for="include_cetak" style="margin: 0;">Include Cetak Foto</label>
                        </div>
                    </div>
                    
                    <button type="submit" name="add_package" class="btn btn-block">
                        Tambah Paket
                    </button>
                </form>
            </div>
            
            <!-- Main Content -->
            <div class="main-content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px;">
                    <h3>Daftar Paket</h3>
                    <div style="color: #888888; font-size: 14px;">
                        Total: <?php echo $result->num_rows; ?> paket
                    </div>
                </div>
                
                <?php if ($result->num_rows > 0): ?>
                <div class="packages-grid">
                    <?php while ($package = $result->fetch_assoc()): ?>
                    <div class="package-card <?php echo $package['status'] == 'inactive' ? 'inactive' : ''; ?>">
                        <div class="package-status <?php echo $package['status'] == 'active' ? 'status-active' : 'status-inactive'; ?>">
                            <?php echo ucfirst($package['status']); ?>
                        </div>
                        
                        <h3 style="color: #007bff; margin-bottom: 10px; padding-right: 80px;">
                            <?php echo $package['nama_paket']; ?>
                        </h3>
                        
                        <?php if ($package['deskripsi']): ?>
                        <p style="color: #cccccc; margin-bottom: 15px; font-size: 14px;">
                            <?php echo $package['deskripsi']; ?>
                        </p>
                        <?php endif; ?>
                        
                        <div class="package-price">
                            Rp <?php echo number_format($package['harga'], 0, ',', '.'); ?>
                        </div>
                        
                        <ul class="package-features">
                            <?php if ($package['durasi']): ?>
                            <li>Durasi: <?php echo $package['durasi']; ?></li>
                            <?php endif; ?>
                            
                            <?php if ($package['jumlah_foto']): ?>
                            <li><?php echo $package['jumlah_foto']; ?> foto digital</li>
                            <?php endif; ?>
                            
                            <?php if ($package['include_cetak']): ?>
                            <li>Include cetak foto</li>
                            <?php endif; ?>
                            
                            <li>Editing profesional</li>
                        </ul>
                        
                        <div class="package-actions">
                            <a href="packages_edit.php?id=<?php echo $package['id']; ?>" 
                               class="btn btn-small">Edit</a>
                            
                            <a href="?toggle=<?php echo $package['id']; ?>" 
                               class="btn btn-small" 
                               style="background: linear-gradient(to right, #ffc107, #e0a800);">
                                <?php echo $package['status'] == 'active' ? 'Nonaktifkan' : 'Aktifkan'; ?>
                            </a>
                            
                            <a href="?delete=<?php echo $package['id']; ?>" 
                               class="btn btn-small" 
                               style="background: linear-gradient(to right, #dc3545, #c82333);"
                               onclick="return confirm('Hapus paket ini?')">
                                Hapus
                            </a>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <div style="font-size: 48px; margin-bottom: 20px;">📦</div>
                    <h3>Belum ada paket</h3>
                    <p>Mulai tambah paket pertama Anda menggunakan form di samping.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php
    include_once '../includes/footer.php';
?>