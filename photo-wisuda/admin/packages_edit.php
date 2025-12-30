<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirectIfNotLoggedIn();
redirectIfNotAdmin();

$error = '';
$success = '';

// Ambil ID paket dari URL
$package_id = $db->escape_string($_GET['id']);

// Ambil data paket
$sql = "SELECT * FROM paket WHERE id = '$package_id'";
$result = $db->conn->query($sql);

if ($result->num_rows === 0) {
    die("Paket tidak ditemukan!");
}

$package = $result->fetch_assoc();

// Update paket
if (isset($_POST['update_package'])) {
    $nama_paket = $db->escape_string($_POST['nama_paket']);
    $deskripsi = $db->escape_string($_POST['deskripsi']);
    $harga = $db->escape_string($_POST['harga']);
    $durasi = $db->escape_string($_POST['durasi']);
    $jumlah_foto = $db->escape_string($_POST['jumlah_foto']);
    $include_cetak = isset($_POST['include_cetak']) ? 1 : 0;
    $status = $db->escape_string($_POST['status']);
    
    if (empty($nama_paket) || empty($harga)) {
        $error = "Nama paket dan harga harus diisi!";
    } else {
        $update_sql = "UPDATE paket SET 
                      nama_paket = '$nama_paket',
                      deskripsi = '$deskripsi',
                      harga = '$harga',
                      durasi = '$durasi',
                      jumlah_foto = '$jumlah_foto',
                      include_cetak = '$include_cetak',
                      status = '$status'
                      WHERE id = '$package_id'";
        
        if ($db->conn->query($update_sql)) {
            $success = "Paket berhasil diperbarui!";
            header("refresh:2;url=packages.php");
        } else {
            $error = "Terjadi kesalahan: " . $db->conn->error;
        }
    }
}
include_once '../includes/header.php';
?>

    <style>
        .edit-container {
            max-width: 600px;
            margin: 0 auto;
        }
        
        .form-group {
            margin-bottom: 25px;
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
        
        .form-textarea {
            width: 100%;
            padding: 12px 15px;
            background: rgba(26, 26, 26, 0.8);
            border: 1px solid #444444;
            border-radius: 5px;
            color: #ffffff;
            font-size: 16px;
            min-height: 100px;
            resize: vertical;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 15px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: 18px;
            height: 18px;
        }
        
        .radio-group {
            display: flex;
            gap: 20px;
            margin-bottom: 15px;
        }
        
        .radio-option {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn-block {
            flex: 1;
        }
    </style>

    <div class="container">
        <div class="edit-container">
            <h2>Edit Paket</h2>
            <p style="color: #888888; margin-bottom: 30px;">Ubah detail paket foto</p>
            
            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success">
                    <?php echo $success; ?>
                    <p>Mengalihkan ke halaman paket...</p>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="">
                <div class="form-group">
                    <label class="form-label" for="nama_paket">Nama Paket *</label>
                    <input type="text" id="nama_paket" name="nama_paket" class="form-input" 
                           value="<?php echo htmlspecialchars($package['nama_paket']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" class="form-textarea"><?php echo htmlspecialchars($package['deskripsi']); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="harga">Harga (Rp) *</label>
                    <input type="number" id="harga" name="harga" class="form-input" 
                           value="<?php echo $package['harga']; ?>" required min="0">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="durasi">Durasi Pemotretan</label>
                    <input type="text" id="durasi" name="durasi" class="form-input" 
                           value="<?php echo htmlspecialchars($package['durasi']); ?>" 
                           placeholder="Contoh: 2-3 jam">
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="jumlah_foto">Jumlah Foto</label>
                    <input type="number" id="jumlah_foto" name="jumlah_foto" class="form-input" 
                           value="<?php echo $package['jumlah_foto']; ?>" min="0">
                </div>
                
                <div class="form-group">
                    <div class="checkbox-group">
                        <input type="checkbox" id="include_cetak" name="include_cetak" value="1" 
                               <?php echo $package['include_cetak'] ? 'checked' : ''; ?>>
                        <label class="form-label" for="include_cetak" style="margin: 0;">
                            Include Cetak Foto
                        </label>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Status Paket</label>
                    <div class="radio-group">
                        <div class="radio-option">
                            <input type="radio" id="status_active" name="status" value="active" 
                                   <?php echo $package['status'] == 'active' ? 'checked' : ''; ?>>
                            <label for="status_active">Aktif</label>
                        </div>
                        <div class="radio-option">
                            <input type="radio" id="status_inactive" name="status" value="inactive" 
                                   <?php echo $package['status'] == 'inactive' ? 'checked' : ''; ?>>
                            <label for="status_inactive">Nonaktif</label>
                        </div>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <button type="submit" name="update_package" class="btn btn-block">
                        Simpan Perubahan
                    </button>
                    <a href="packages.php" class="btn btn-block" 
                       style="background: linear-gradient(to right, #6c757d, #495057);">
                        Batal
                    </a>
                </div>
            </form>
        </div>
    </div>

<?php
    include_once '../includes/footer.php';
?>