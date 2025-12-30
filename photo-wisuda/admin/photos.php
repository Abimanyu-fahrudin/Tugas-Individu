<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirectIfNotLoggedIn();
redirectIfNotAdmin();

$error = '';
$success = '';
$selected_order_id = '';
$photos = [];
$orders = [];

// Ambil semua pesanan yang sudah diverifikasi (status diproses atau selesai)
$sql_orders = "SELECT p.id, p.kode_pemesanan, p.tanggal_pemotretan, 
               u.nama_lengkap, pk.nama_paket, p.status_pemesanan,
               (SELECT COUNT(*) FROM foto WHERE pemesanan_id = p.id) as jumlah_foto
               FROM pemesanan p 
               JOIN users u ON p.user_id = u.id 
               JOIN paket pk ON p.paket_id = pk.id 
               WHERE p.status_pemesanan IN ('diproses', 'selesai')
               ORDER BY p.tanggal_pemotretan DESC, p.created_at DESC";
$result_orders = $db->conn->query($sql_orders);

while ($order = $result_orders->fetch_assoc()) {
    $orders[] = $order;
}

// Jika ada order_id yang dipilih
if (isset($_GET['order_id']) && !empty($_GET['order_id'])) {
    $selected_order_id = $db->escape_string($_GET['order_id']);

    // Ambil detail order yang dipilih
    $sql_order_detail = "SELECT p.*, u.nama_lengkap, pk.nama_paket 
                        FROM pemesanan p 
                        JOIN users u ON p.user_id = u.id 
                        JOIN paket pk ON p.paket_id = pk.id 
                        WHERE p.id = '$selected_order_id'";
    $result_order_detail = $db->conn->query($sql_order_detail);

    if ($result_order_detail->num_rows === 1) {
        $selected_order = $result_order_detail->fetch_assoc();

        // Ambil foto yang sudah diupload
        $sql_photos = "SELECT * FROM foto WHERE pemesanan_id = '$selected_order_id' ORDER BY uploaded_at DESC";
        $result_photos = $db->conn->query($sql_photos);

        while ($photo = $result_photos->fetch_assoc()) {
            $photos[] = $photo;
        }

        // Tandai pesanan selesai tanpa upload (klik tombol "Selesaikan")
        if (isset($_POST['mark_completed']) && $_POST['mark_completed'] == '1') {
            $order_id = $selected_order_id;
            $update_status = "UPDATE pemesanan SET status_pemesanan = 'selesai' WHERE id = '$order_id'";
            $db->conn->query($update_status);
            $selected_order['status_pemesanan'] = 'selesai';
            $success = "Pesanan berhasil ditandai sebagai selesai.";
        }

        // Upload foto baru
        if (isset($_POST['upload_photos']) && isset($_FILES['photos'])) {
            $order_id = $selected_order_id;
            $uploaded_files = [];
            $file_count = count($_FILES['photos']['name']);
            $success_count = 0;

            if ($file_count > 0 && $_FILES['photos']['name'][0] != '') {
                // Buat folder untuk order di root/uploads/photos/
                $order_folder = "../uploads/photos/order_" . $order_id;
                if (!file_exists($order_folder)) {
                    mkdir($order_folder, 0777, true);
                }

                for ($i = 0; $i < $file_count; $i++) {
                    if ($_FILES['photos']['error'][$i] === 0) {
                        $file_name = uniqid() . '_' . basename($_FILES['photos']['name'][$i]);
                        $target_file = $order_folder . '/' . $file_name;
                        $file_type = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

                        // Validasi
                        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
                        $max_size = 10 * 1024 * 1024; // 10MB

                        if (!in_array($file_type, $allowed_types)) {
                            $error = "Hanya file JPG, JPEG, PNG, dan GIF yang diizinkan.";
                            continue;
                        }

                        if ($_FILES['photos']['size'][$i] > $max_size) {
                            $error = "File terlalu besar. Maksimal 10MB per file.";
                            continue;
                        }

                        // Upload file ke root/uploads/photos/
                        if (move_uploaded_file($_FILES['photos']['tmp_name'][$i], $target_file)) {
                            // Path untuk database (relatif dari root)
                            $db_path = "uploads/photos/order_" . $order_id . "/" . $file_name;

                            // Insert ke database
                            $insert_sql = "INSERT INTO foto (pemesanan_id, nama_file, path) 
                                           VALUES ('$order_id', '$file_name', '$db_path')";

                            if ($db->conn->query($insert_sql)) {
                                $success_count++;
                                $uploaded_files[] = $file_name;
                            }
                        }
                    }
                }

                if ($success_count > 0) {
                    $success = "Berhasil mengupload $success_count foto!";

                    // Update jumlah foto di pemesanan
                    $count_sql = "SELECT COUNT(*) as count FROM foto WHERE pemesanan_id = '$order_id'";
                    $count_result = $db->conn->query($count_sql);
                    $count = $count_result->fetch_assoc();

                    $update_sql = "UPDATE pemesanan SET jumlah_foto_upload = '{$count['count']}' WHERE id = '$order_id'";
                    $db->conn->query($update_sql);

                    // Update status menjadi selesai jika belum
                    if ($selected_order['status_pemesanan'] == 'diproses') {
                        $update_status = "UPDATE pemesanan SET status_pemesanan = 'selesai' WHERE id = '$order_id'";
                        $db->conn->query($update_status);
                        $selected_order['status_pemesanan'] = 'selesai';
                    }

                    // Refresh data foto
                    $result_photos = $db->conn->query($sql_photos);
                    $photos = [];
                    while ($photo = $result_photos->fetch_assoc()) {
                        $photos[] = $photo;
                    }
                } elseif (empty($error)) {
                    $error = "Tidak ada file yang berhasil diupload.";
                }
            } else {
                $error = "Harap pilih file foto untuk diupload!";
            }
        }

        // Hapus foto
        if (isset($_GET['delete_photo'])) {
            $photo_id = $db->escape_string($_GET['delete_photo']);

            // Ambil data foto
            $sql_photo = "SELECT * FROM foto WHERE id = '$photo_id' AND pemesanan_id = '$selected_order_id'";
            $result_photo = $db->conn->query($sql_photo);

            if ($result_photo->num_rows === 1) {
                $photo = $result_photo->fetch_assoc();

                // Hapus file fisik dari root/uploads/photos/
                $file_path = "../" . $photo['path'];
                if (file_exists($file_path)) {
                    unlink($file_path);
                }

                // Hapus dari database
                $delete_sql = "DELETE FROM foto WHERE id = '$photo_id'";
                if ($db->conn->query($delete_sql)) {
                    $success = "Foto berhasil dihapus!";

                    // Update jumlah foto di pemesanan
                    $count_sql = "SELECT COUNT(*) as count FROM foto WHERE pemesanan_id = '$selected_order_id'";
                    $count_result = $db->conn->query($count_sql);
                    $count = $count_result->fetch_assoc();

                    $update_sql = "UPDATE pemesanan SET jumlah_foto_upload = '{$count['count']}' WHERE id = '$selected_order_id'";
                    $db->conn->query($update_sql);

                    // Refresh data foto
                    $result_photos = $db->conn->query($sql_photos);
                    $photos = [];
                    while ($photo = $result_photos->fetch_assoc()) {
                        $photos[] = $photo;
                    }
                }
            }
        }
    } else {
        $error = "Pesanan tidak ditemukan!";
    }
}

$page_title = "Upload Foto Hasil";
$page_subtitle = "Upload foto hasil untuk pesanan yang sudah diverifikasi";

// CSS khusus
$additional_css = '
.photos-container {
    max-width: 1200px;
    margin: 0 auto;
}

.orders-list-section {
    background: rgba(51, 51, 51, 0.9);
    border-radius: 10px;
    padding: 25px;
    margin-bottom: 30px;
    border: 1px solid #444444;
}

.orders-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
    margin-top: 20px;
}

.order-card {
    background: rgba(26, 26, 26, 0.8);
    padding: 20px;
    border-radius: 8px;
    border: 1px solid #444444;
    cursor: pointer;
    transition: all 0.3s ease;
    text-decoration: none;
    color: inherit;
}

.order-card:hover {
    border-color: #007bff;
    transform: translateY(-3px);
}

.order-card.selected {
    border-color: #28a745;
    background: rgba(40, 167, 69, 0.1);
}

.order-code {
    font-size: 18px;
    font-weight: bold;
    color: #007bff;
    margin-bottom: 5px;
}

.order-customer {
    color: #cccccc;
    font-size: 14px;
    margin-bottom: 10px;
}

.order-info {
    display: flex;
    justify-content: space-between;
    font-size: 12px;
    color: #888888;
    margin-top: 10px;
}

.status-badge {
    padding: 3px 10px;
    border-radius: 15px;
    font-size: 11px;
    font-weight: bold;
    display: inline-block;
}

.status-diproses {
    background: #17a2b8;
    color: white;
}

.status-selesai {
    background: #28a745;
    color: white;
}

.upload-section {
    background: rgba(51, 51, 51, 0.9);
    border-radius: 10px;
    padding: 25px;
    margin-bottom: 30px;
    border: 1px solid #007bff;
}

.selected-order-info {
    background: rgba(26, 26, 26, 0.8);
    padding: 20px;
    border-radius: 8px;
    margin-bottom: 25px;
    border: 1px solid #444444;
}

.info-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
    margin-top: 15px;
}

.info-item {
    display: flex;
    justify-content: space-between;
    padding: 8px 0;
    border-bottom: 1px solid #444444;
}

.file-upload-area {
    border: 2px dashed #444444;
    border-radius: 10px;
    padding: 40px;
    text-align: center;
    margin: 20px 0;
    cursor: pointer;
    transition: all 0.3s ease;
}

.file-upload-area:hover {
    border-color: #007bff;
    background: rgba(0, 123, 255, 0.05);
}

.upload-icon {
    font-size: 48px;
    color: #007bff;
    margin-bottom: 15px;
}

.file-list {
    margin-top: 20px;
    max-height: 150px;
    overflow-y: auto;
}

.file-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px;
    background: rgba(26, 26, 26, 0.8);
    margin-bottom: 5px;
    border-radius: 5px;
}

.photos-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
    gap: 15px;
    margin-top: 30px;
}

.photo-card {
    background: rgba(26, 26, 26, 0.8);
    border-radius: 10px;
    overflow: hidden;
    border: 1px solid #444444;
    transition: all 0.3s ease;
}

.photo-card:hover {
    border-color: #007bff;
    transform: translateY(-3px);
}

.photo-card img {
    width: 100%;
    height: 150px;
    object-fit: cover;
    cursor: pointer;
}

.photo-actions {
    padding: 10px;
    display: flex;
    gap: 5px;
    border-top: 1px solid #444444;
    flex-wrap: wrap;
}

.btn-tiny {
    padding: 4px 6px;
    font-size: 11px;
    flex: 1;
    white-space: nowrap;
    min-width: 0;
}

.modal {
    display: none;
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0, 0, 0, 0.95);
    z-index: 1000;
    align-items: center;
    justify-content: center;
}

.modal-content {
    max-width: 90%;
    max-height: 90%;
}

.modal-content img {
    max-width: 100%;
    max-height: 100%;
    border-radius: 5px;
}

.upload-actions {
    display: flex;
    gap: 15px;
    margin-top: 20px;
}

.no-order-selected {
    text-align: center;
    padding: 50px 20px;
    color: #888888;
}

.no-photos {
    text-align: center;
    padding: 30px 20px;
    color: #888888;
}

.photo-count-badge {
    background: #007bff;
    color: white;
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 11px;
    margin-left: 5px;
}

.upload-stats {
    display: flex;
    gap: 20px;
    margin-top: 15px;
    padding: 10px;
    background: rgba(26, 26, 26, 0.8);
    border-radius: 5px;
}

.stat-item {
    text-align: center;
    flex: 1;
}

.stat-number {
    font-size: 20px;
    font-weight: bold;
    color: #28a745;
}

.stat-label {
    font-size: 12px;
    color: #888888;
}
';

// JavaScript
$custom_script = '
let dt = new DataTransfer();

function previewFile() {
    const fileInput = document.getElementById("photos");
    const fileList = document.getElementById("fileList");
    const totalFiles = document.getElementById("totalFiles");
    const totalSize = document.getElementById("totalSize");

    // Jika pemilihan lewat dialog, tambahkan file baru ke DataTransfer (append)
    if (fileInput.files.length > 0) {
        for (let i = 0; i < fileInput.files.length; i++) {
            dt.items.add(fileInput.files[i]);
        }
        fileInput.files = dt.files;
    }

    fileList.innerHTML = "";
    let totalSizeBytes = 0;

    if (dt.files.length > 0) {
        totalFiles.textContent = dt.files.length;

        for (let i = 0; i < dt.files.length; i++) {
            const file = dt.files[i];
            const fileItem = document.createElement("div");
            fileItem.className = "file-item";

            totalSizeBytes += file.size;

            fileItem.innerHTML = `
                <div class="file-name">${file.name}</div>
                <div class="file-size">${formatBytes(file.size)}</div>
            `;

            fileList.appendChild(fileItem);
        }

        totalSize.textContent = formatBytes(totalSizeBytes);

        document.querySelector(".file-upload-area").style.borderColor = "#28a745";
        document.querySelector(".file-upload-area").style.background = "rgba(40, 167, 69, 0.05)";
    } else {
        totalFiles.textContent = "0";
        totalSize.textContent = "0 Bytes";
    }
}

function formatBytes(bytes, decimals = 2) {
    if (bytes === 0) return "0 Bytes";

    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ["Bytes", "KB", "MB", "GB"];

    const i = Math.floor(Math.log(bytes) / Math.log(k));

    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + " " + sizes[i];
}

function openPhotoModal(photoSrc) {
    document.getElementById("modalPhoto").src = photoSrc;
    document.getElementById("photoModal").style.display = "flex";
}

function closePhotoModal() {
    document.getElementById("photoModal").style.display = "none";
}

function selectOrder(orderId) {
    window.location.href = "photos.php?order_id=" + orderId;
}

function clearSelection() {
    window.location.href = "photos.php";
}

function markAsCompleted() {
    if (confirm("Tandai pesanan ini sebagai SELESAI?\\n\\nSetelah ditandai selesai, customer bisa langsung download foto.")) {
        document.querySelector("input[name=\'mark_completed\']").value = "1";
        document.querySelector("form").submit();
    }
}

// Close modal when clicking outside
document.getElementById("photoModal").addEventListener("click", function(e) {
    if (e.target === this) {
        closePhotoModal();
    }
});

// Drag and drop functionality: tambahkan file ke DataTransfer, jangan replace
document.addEventListener("DOMContentLoaded", function() {
    const dropArea = document.querySelector(".file-upload-area");
    const fileInput = document.getElementById("photos");

    if (dropArea && fileInput) {
        ["dragenter", "dragover", "dragleave", "drop"].forEach(eventName => {
            dropArea.addEventListener(eventName, preventDefaults, false);
        });

        function preventDefaults(e) {
            e.preventDefault();
            e.stopPropagation();
        }

        ["dragenter", "dragover"].forEach(eventName => {
            dropArea.addEventListener(eventName, highlight, false);
        });

        ["dragleave", "drop"].forEach(eventName => {
            dropArea.addEventListener(eventName, unhighlight, false);
        });

        function highlight() {
            dropArea.style.borderColor = "#28a745";
            dropArea.style.background = "rgba(40, 167, 69, 0.1)";
        }

        function unhighlight() {
            dropArea.style.borderColor = "#444444";
            dropArea.style.background = "transparent";
        }

        dropArea.addEventListener("drop", handleDrop, false);

        function handleDrop(e) {
            const dtFiles = e.dataTransfer.files;
            for (let i = 0; i < dtFiles.length; i++) {
                dt.items.add(dtFiles[i]);
            }
            fileInput.files = dt.files;
            previewFile();
        }
    }
});
';

include '../includes/header.php';
?>

<div class="container">
    <div class="photos-container">
        <h1>Upload Foto Hasil</h1>
        <p style="color: #888888; margin-bottom: 30px;">Pilih pesanan dan upload foto hasil pemotretan ke <code>/uploads/photos/</code></p>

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

        <!-- Daftar Pesanan -->
        <div class="orders-list-section">
            <h3 style="color: #007bff; margin-bottom: 20px;">Pilih Pesanan untuk Upload Foto</h3>
            <p style="color: #888888; margin-bottom: 15px; font-size: 14px;">
                Hanya menampilkan pesanan dengan status "Diproses" atau "Selesai"
            </p>

            <?php if (count($orders) > 0): ?>
                <div class="orders-grid">
                    <?php foreach ($orders as $order): ?>
                        <div class="order-card <?php echo $selected_order_id == $order['id'] ? 'selected' : ''; ?>"
                            onclick="selectOrder(<?php echo $order['id']; ?>)">
                            <div class="order-code"><?php echo $order['kode_pemesanan']; ?></div>
                            <div class="order-customer"><?php echo $order['nama_lengkap']; ?></div>
                            <div style="color: #cccccc; font-size: 14px;">
                                <?php echo $order['nama_paket']; ?>
                            </div>
                            <div class="order-info">
                                <div>
                                    📅 <?php echo date('d/m/Y', strtotime($order['tanggal_pemotretan'])); ?>
                                </div>
                                <div>
                                    <span class="status-badge status-<?php echo $order['status_pemesanan']; ?>">
                                        <?php echo ucfirst($order['status_pemesanan']); ?>
                                    </span>
                                    <span class="photo-count-badge">
                                        📸 <?php echo $order['jumlah_foto']; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div style="margin-top: 20px; color: #888888; font-size: 14px; text-align: center;">
                    Total: <?php echo count($orders); ?> pesanan siap upload
                </div>

            <?php else: ?>
                <div class="no-order-selected">
                    <div style="font-size: 48px; margin-bottom: 20px;">📋</div>
                    <h3>Tidak ada pesanan siap upload</h3>
                    <p>Belum ada pesanan dengan status "Diproses" atau "Selesai".</p>
                    <p style="margin-top: 10px; font-size: 14px;">
                        <a href="orders.php?filter=diproses" class="link">Cek halaman pesanan</a> untuk mengupdate status.
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Upload Section (hanya tampil jika ada order yang dipilih) -->
        <?php if (!empty($selected_order_id) && isset($selected_order)): ?>
            <div class="upload-section">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <div>
                        <h3 style="color: #007bff; margin-bottom: 5px;">Upload Foto untuk Pesanan</h3>
                        <p style="color: #888888; font-size: 14px;">
                            File akan disimpan di: <code>/uploads/photos/order_<?php echo $selected_order_id; ?>/</code>
                        </p>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <button onclick="clearSelection()" class="btn btn-small"
                            style="background: linear-gradient(to right, #6c757d, #495057);">
                            Pilih Pesanan Lain
                        </button>
                        <?php if ($selected_order['status_pemesanan'] == 'diproses'): ?>
                            <button onclick="markAsCompleted()" class="btn btn-small"
                                style="background: linear-gradient(to right, #28a745, #1e7e34);">
                                Tandai Selesai
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Info Pesanan -->
                <div class="selected-order-info">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <div>
                            <strong style="font-size: 20px; color: #007bff;"><?php echo $selected_order['kode_pemesanan']; ?></strong>
                            <div style="color: #cccccc; margin-top: 5px;">
                                👤 <?php echo $selected_order['nama_lengkap']; ?> • 📦 <?php echo $selected_order['nama_paket']; ?>
                            </div>
                        </div>
                        <div>
                            <span class="status-badge status-<?php echo $selected_order['status_pemesanan']; ?>">
                                <?php echo ucfirst($selected_order['status_pemesanan']); ?>
                            </span>
                        </div>
                    </div>

                    <div class="info-grid">
                        <div class="info-item">
                            <span>Tanggal Pemotretan:</span>
                            <span><?php echo date('d/m/Y', strtotime($selected_order['tanggal_pemotretan'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span>Lokasi:</span>
                            <span><?php echo $selected_order['lokasi'] ?: '-'; ?></span>
                        </div>
                        <div class="info-item">
                            <span>Total Foto:</span>
                            <span style="font-weight: bold; color: #28a745;">
                                <?php echo count($photos); ?> foto (dari <?php echo $selected_order['jumlah_foto_upload']; ?>)
                            </span>
                        </div>
                        <div class="info-item">
                            <span>Request Khusus:</span>
                            <span style="color: #ffc107;"><?php echo $selected_order['request_khusus'] ?: '-'; ?></span>
                        </div>
                    </div>

                    <?php if ($selected_order['request_khusus']): ?>
                        <div style="margin-top: 15px; padding: 10px; background: rgba(255, 193, 7, 0.1); border-radius: 5px; border-left: 3px solid #ffc107;">
                            <div style="color: #ffc107; font-weight: bold; margin-bottom: 5px;">⚠️ Request Khusus:</div>
                            <div style="color: #ffc107;"><?php echo nl2br($selected_order['request_khusus']); ?></div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Form Upload -->
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="order_id" value="<?php echo $selected_order_id; ?>">
                    <input type="hidden" name="mark_completed" id="mark_completed" value="0">

                    <div class="file-upload-area" onclick="document.getElementById('photos').click()">
                        <div class="upload-icon">📤</div>
                        <div style="font-size: 18px; margin-bottom: 10px;">Klik atau drag & drop file foto</div>
                        <div style="font-size: 12px; color: #888888; margin-bottom: 15px;">
                            Format: JPG, JPEG, PNG, GIF | Maksimal: 10MB per file<br>
                            Dapat memilih multiple file (drag & drop supported)
                        </div>
                        <input type="file" name="photos[]" multiple required id="photos"
                            onchange="previewFile()" multiple accept="image/*" style="display: none;">
                        <div class="btn"
                            style="
                                    display: inline-flex;
                                    align-items: center;
                                    justify-content: center;
                                    height: 40px;
                                    padding: 0 20px;
                                ">
                            Pilih File
                        </div>

                    </div>

                    <!-- Upload Stats -->
                    <div class="upload-stats">
                        <div class="stat-item">
                            <div class="stat-number" id="totalFiles">0</div>
                            <div class="stat-label">Total File</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number" id="totalSize">0 Bytes</div>
                            <div class="stat-label">Total Ukuran</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-number"><?php echo count($photos); ?></div>
                            <div class="stat-label">Foto Terupload</div>
                        </div>
                    </div>

                    <div id="fileList" class="file-list"></div>

                    <div class="upload-actions">
                        <button type="submit" name="upload_photos" class="btn">
                            📤 Upload Foto
                        </button>

                        <?php if ($selected_order['status_pemesanan'] == 'diproses'): ?>
                            <button type="submit" name="complete" class="btn"
                                style="background: linear-gradient(to right, #28a745, #1e7e34);"
                                onclick="document.getElementById('mark_completed').value='1';">
                                ✅ Selesaikan
                            </button>
                        <?php endif; ?>
                    </div>
                </form>

                <!-- Foto yang Sudah Diupload -->
                <?php if (count($photos) > 0): ?>
                    <div style="margin-top: 40px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                            <h4 style="color: #007bff; margin: 0;">
                                Foto yang Sudah Diupload <span style="color: #28a745;">(<?php echo count($photos); ?>)</span>
                            </h4>
                            <div style="color: #888888; font-size: 12px;">
                                Lokasi: /uploads/photos/order_<?php echo $selected_order_id; ?>/
                            </div>
                        </div>

                        <div class="photos-grid">
                            <?php foreach ($photos as $index => $photo):
                                $full_path = "../" . $photo['path'];
                                $file_exists = file_exists($full_path);
                            ?>
                                <div class="photo-card">
                                    <?php if ($file_exists): ?>
                                        <img src="../<?php echo $photo['path']; ?>"
                                            alt="Foto <?php echo $index + 1; ?>"
                                            onclick="openPhotoModal('../<?php echo $photo['path']; ?>')">
                                    <?php else: ?>
                                        <div style="width: 100%; height: 150px; background: rgba(220, 53, 69, 0.1); 
                                    display: flex; align-items: center; justify-content: center; color: #dc3545;">
                                            <div style="text-align: center;">
                                                <div style="font-size: 24px;">⚠️</div>
                                                <div style="font-size: 11px;">File tidak ditemukan</div>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <div style="padding: 10px; color: #cccccc; font-size: 12px;">
                                        <div>Foto <?php echo $index + 1; ?></div>
                                        <div style="color: #888888; margin-top: 2px;">
                                            <?php echo date('d/m/Y H:i', strtotime($photo['uploaded_at'])); ?>
                                        </div>
                                        <?php if (!$file_exists): ?>
                                            <div style="color: #dc3545; font-size: 10px; margin-top: 2px;">
                                                ⚠️ File hilang
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="photo-actions">
                                        <?php if ($file_exists): ?>
                                            <button onclick="openPhotoModal('../<?php echo $photo['path']; ?>')"
                                                class="btn btn-tiny">👁️ Preview</button>
                                        <?php endif; ?>
                                        <a href="?order_id=<?php echo $selected_order_id; ?>&delete_photo=<?php echo $photo['id']; ?>"
                                            class="btn btn-tiny"
                                            style="background: linear-gradient(to right, #dc3545, #c82333);"
                                            onclick="
                                            localStorage.setItem('photo_scroll', window.scrollY);
                                            return confirm('Hapus foto ini dari sistem?\n\nFile fisik juga akan dihapus.');
                                            ">
                                            🗑️ Hapus
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- File Location Info -->
                        <div style="margin-top: 20px; padding: 15px; background: rgba(26, 26, 26, 0.8); border-radius: 5px; border-left: 3px solid #007bff;">
                            <div style="color: #007bff; font-weight: bold; margin-bottom: 5px;">📍 Lokasi Penyimpanan File:</div>
                            <div style="color: #cccccc; font-family: monospace; font-size: 13px;">
                                /wisuda-photo-order/uploads/photos/order_<?php echo $selected_order_id; ?>/
                            </div>
                            <div style="color: #888888; font-size: 12px; margin-top: 5px;">
                                Total file: <?php echo count($photos); ?> foto |
                                <?php
                                $total_size = 0;
                                foreach ($photos as $photo) {
                                    $full_path = "../" . $photo['path'];
                                    if (file_exists($full_path)) {
                                        $total_size += filesize($full_path);
                                    }
                                }
                                echo formatBytes($total_size);
                                ?>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="no-photos">
                        <div style="font-size: 36px; margin-bottom: 10px;">🖼️</div>
                        <p>Belum ada foto yang diupload untuk pesanan ini.</p>
                        <p style="color: #888888; font-size: 14px; margin-top: 5px;">
                            Foto akan disimpan di: <code>/uploads/photos/order_<?php echo $selected_order_id; ?>/</code>
                        </p>
                    </div>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="no-order-selected">
                <div style="font-size: 48px; margin-bottom: 20px;">📸</div>
                <h3>Pilih pesanan terlebih dahulu</h3>
                <p>Klik pada salah satu pesanan di atas untuk mulai upload foto.</p>
                <p style="color: #888888; margin-top: 10px; font-size: 14px;">
                    Semua foto akan disimpan di folder <code>/uploads/photos/</code>
                </p>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Modal Photo Preview -->
<div id="photoModal" class="modal">
    <div class="modal-content">
        <img id="modalPhoto" src="" alt="Foto">
        <button onclick="closePhotoModal()" style="
            position: absolute;
            top: 20px;
            right: 20px;
            background: rgba(0, 0, 0, 0.7);
            border: none;
            color: #ffffff;
            font-size: 24px;
            cursor: pointer;
            padding: 5px 15px;
            border-radius: 5px;">
            ✕
        </button>
    </div>
</div>

<script src="../assets/js/script.js"></script>

<?php include '../includes/footer.php'; ?>