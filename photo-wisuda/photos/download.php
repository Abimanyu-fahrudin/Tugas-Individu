<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirectIfNotLoggedIn();

$user_id = $_SESSION['user_id'];
$order_id = $db->escape_string($_GET['id']);

// Cek apakah order milik user dan sudah selesai
$sql = "SELECT p.*, u.nama_lengkap, pk.nama_paket
        FROM pemesanan p 
        JOIN users u ON p.user_id = u.id 
        JOIN paket pk ON p.paket_id = pk.id 
        WHERE p.id = '$order_id' AND p.user_id = '$user_id' 
        AND p.status_pemesanan = 'selesai'";

$result = $db->conn->query($sql);

if ($result->num_rows === 0) {
    header("Location: ../dashboard.php?error=Pesanan tidak ditemukan atau belum selesai!");
    exit();
}

$order = $result->fetch_assoc();

// Ambil foto-foto untuk order ini
$sql_photos = "SELECT * FROM foto WHERE pemesanan_id = '$order_id' ORDER BY uploaded_at DESC";
$result_photos = $db->conn->query($sql_photos);
$photos = [];

while ($photo = $result_photos->fetch_assoc()) {
    // Cek apakah file ada
    $full_path = "../" . $photo['path'];
    if (file_exists($full_path)) {
        $photo['file_exists'] = true;
        $photo['file_size'] = filesize($full_path);
    } else {
        $photo['file_exists'] = false;
        $photo['file_size'] = 0;
    }
    $photos[] = $photo;
}

// Download single photo
if (isset($_GET['download'])) {
    $photo_id = $db->escape_string($_GET['download']);
    
    $sql_photo = "SELECT * FROM foto WHERE id = '$photo_id' AND pemesanan_id = '$order_id'";
    $result_photo = $db->conn->query($sql_photo);
    
    if ($result_photo->num_rows === 1) {
        $photo = $result_photo->fetch_assoc();
        $file_path = "../" . $photo['path'];
        
        if (file_exists($file_path)) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($photo['nama_file']) . '"');
            header('Content-Length: ' . filesize($file_path));
            readfile($file_path);
            exit;
        }
    }
}

// Download all photos as ZIP
if (isset($_POST['download_all'])) {
    if (count($photos) > 0) {
        // Create ZIP file
        $zip = new ZipArchive();
        $zip_name = 'foto_wisuda_' . $order['kode_pemesanan'] . '.zip';
        $zip_path = '../uploads/temp/' . $zip_name;
        
        // Create temp directory if not exists
        if (!file_exists('../uploads/temp')) {
            mkdir('../uploads/temp', 0777, true);
        }
        
        if ($zip->open($zip_path, ZipArchive::CREATE) === TRUE) {
            foreach ($photos as $index => $photo) {
                $file_path = "../" . $photo['path'];
                if (file_exists($file_path)) {
                    $extension = pathinfo($photo['nama_file'], PATHINFO_EXTENSION);
                    $new_filename = ($index + 1) . '.' . $extension;
                    $zip->addFile($file_path, $new_filename);
                }
            }
            $zip->close();
            
            // Download ZIP
            if (file_exists($zip_path)) {
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $zip_name . '"');
                header('Content-Length: ' . filesize($zip_path));
                readfile($zip_path);
                
                // Delete temp file
                unlink($zip_path);
                exit;
            }
        }
    }
}

$page_title = "Download Foto";
$page_subtitle = "Download foto wisuda Anda";

// CSS khusus
$additional_css = '
.download-container {
    max-width: 1000px;
    margin: 0 auto;
}

.order-info {
    background: linear-gradient(to right, #1a1a1a, #2d2d2d);
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 30px;
    border: 1px solid #28a745;
}

.order-code {
    font-size: 22px;
    font-weight: bold;
    color: #007bff;
    margin-bottom: 10px;
}

.download-options {
    background: rgba(51, 51, 51, 0.9);
    border-radius: 10px;
    padding: 25px;
    margin-bottom: 30px;
    border: 1px solid #444444;
}

.option-card {
    background: rgba(26, 26, 26, 0.8);
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 20px;
    border: 1px solid #444444;
}

.option-card h4 {
    color: #007bff;
    margin-bottom: 15px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.photos-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.photo-item {
    background: rgba(26, 26, 26, 0.8);
    border-radius: 8px;
    overflow: hidden;
    border: 1px solid #444444;
}

.photo-item img {
    width: 100%;
    height: 150px;
    object-fit: cover;
}

.photo-info {
    padding: 12px;
}

.photo-actions {
    padding: 10px;
    display: flex;
    gap: 8px;
}

.btn-small {
    padding: 6px 10px;
    font-size: 12px;
    width: 100%;
    min-width: 0;
    text-align: center;
    white-space: nowrap;
}

.no-photos {
    text-align: center;
    padding: 40px 20px;
    color: #888888;
}

.photo-counter {
    display: inline-block;
    padding: 2px 8px;
    background: #007bff;
    color: white;
    border-radius: 12px;
    font-size: 12px;
    margin-left: 8px;
}

.download-all-btn {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 12px 25px;
    font-size: 16px;
}

.back-btn {
    background: linear-gradient(to right, #6c757d, #495057);
}

.photo-actions .btn {
    width: 100%;
    padding: 6px 8px;
    font-size: 12px;
    text-align: center;
    white-space: nowrap;
}
';

include '../includes/header.php';
?>

<div class="container">
    <div class="download-container">
        <!-- Order Info -->
        <div class="order-info">
            <div class="order-code"><?php echo $order['kode_pemesanan']; ?></div>
            <h2><?php echo $order['nama_paket']; ?></h2>
            <p style="color: #cccccc; margin-top: 10px;">
                Customer: <?php echo $order['nama_lengkap']; ?>
            </p>
            <div style="margin-top: 15px; color: #888888; font-size: 14px;">
                Total foto tersedia: <strong><?php echo count($photos); ?> foto</strong>
            </div>
        </div>
        
        <!-- Download Options -->
        <div class="download-options">
            <h3 style="color: #007bff; margin-bottom: 20px;">Pilihan Download</h3>
            
            <!-- Option 1: Download All as ZIP -->
            <div class="option-card">
                <h4>📦 Download Semua Foto (ZIP)</h4>
                <p style="color: #cccccc; margin-bottom: 15px;">
                    Download semua foto dalam satu file ZIP. Direkomendasikan untuk kemudahan.
                </p>
                <form method="POST" action="" style="margin: 0;">
                    <button type="submit" name="download_all" class="btn download-all-btn">
                        📥 Download ZIP (<?php echo count($photos); ?> foto)
                    </button>
                </form>
            </div>
            
            <!-- Option 2: Download Per Foto -->
            <div class="option-card">
                <h4>🖼️ Download Foto per Item</h4>
                <p style="color: #cccccc; margin-bottom: 15px;">
                    Pilih dan download foto satu per satu.
                </p>
                
                <?php if (count($photos) > 0): ?>
                <div class="photos-grid">
                    <?php foreach ($photos as $index => $photo): ?>
                    <div class="photo-item">
                        <?php if ($photo['file_exists']): ?>
                        <img src="../<?php echo $photo['path']; ?>" 
                             alt="Foto <?php echo $index + 1; ?>"
                             onclick="window.open('../<?php echo $photo['path']; ?>', '_blank')">
                        <?php else: ?>
                        <div style="width: 100%; height: 150px; background: rgba(220, 53, 69, 0.1); 
                                    display: flex; align-items: center; justify-content: center; color: #dc3545;">
                            <div>File tidak ditemukan</div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="photo-info">
                            <div style="font-weight: bold;">Foto <?php echo $index + 1; ?></div>
                            <div style="color: #888888; font-size: 11px; margin-top: 5px;">
                                <?php echo date('d/m/Y', strtotime($photo['uploaded_at'])); ?>
                            </div>
                        </div>
                        
                        <div class="photo-actions">
                            <?php if ($photo['file_exists']): ?>
                            <a href="../<?php echo $photo['path']; ?>" 
                               target="_blank" 
                               class="btn btn-small">
                                👁️ Lihat
                            </a>
                            <a href="download.php?id=<?php echo $order_id; ?>&download=<?php echo $photo['id']; ?>" 
                               class="btn btn-small" 
                               style="background: linear-gradient(to right, #28a745, #1e7e34);">
                                📥 Download
                            </a>
                            <?php else: ?>
                            <button class="btn btn-small" disabled style="opacity: 0.6;">
                                ⚠️ Tidak tersedia
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="no-photos">
                    <div style="font-size: 36px; margin-bottom: 10px;">🖼️</div>
                    <p>Belum ada foto yang tersedia.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Back Button -->
        <div style="text-align: center; margin-top: 30px;">
            <a href="../dashboard.php" class="btn back-btn">
                ← Kembali ke Dashboard
            </a>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>