<?php
require_once 'config/database.php';
require_once 'includes/header.php';
?>

    <div class="container">
        <div style="text-align: center; padding: 100px 20px;">
            <h1 style="font-size: 48px; margin-bottom: 20px;">Capture Your<br>Graduation Moment</h1>
            <p style="font-size: 18px; color: #cccccc; max-width: 600px; margin: 0 auto 40px;">
                Abadikan momen spesial wisuda Anda dengan foto profesional. 
                Paket lengkap dengan berbagai pilihan sesuai kebutuhan.
            </p>
            <div style="display: flex; gap: 20px; justify-content: center;">
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="register.php" class="btn">Mulai Pesan Sekarang</a>
                <?php else: ?>
                    <a href="dashboard.php" class="btn">Dashboard Saya</a>
                <?php endif; ?>
                <a href="#paket" class="btn" style="background: linear-gradient(to right, #6c757d, #495057);">Lihat Paket</a>
            </div>
        </div>

        <!-- Paket Section -->
        <section id="paket" style="margin: 100px 0;">
            <h2 style="text-align: center; font-size: 36px; margin-bottom: 50px;">Paket Foto Wisuda</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 30px;">
                <?php
                $sql = "SELECT * FROM paket WHERE status = 'active' ORDER BY harga";
                $result = $db->conn->query($sql);
                
                while ($paket = $result->fetch_assoc()):
                ?>
                <div class="package-card" style="background: rgba(51, 51, 51, 0.8); border-radius: 10px; padding: 30px; border: 1px solid #444444;">
                    <h3 style="color: #007bff; margin-bottom: 15px;"><?php echo $paket['nama_paket']; ?></h3>
                    <p style="color: #cccccc; margin-bottom: 20px;"><?php echo $paket['deskripsi']; ?></p>
                    <div style="font-size: 32px; font-weight: bold; color: #ffffff; margin-bottom: 20px;">
                        Rp <?php echo number_format($paket['harga'], 0, ',', '.'); ?>
                    </div>
                    <ul style="list-style: none; margin-bottom: 30px; color: #aaaaaa;">
                        <li>✓ <?php echo $paket['jumlah_foto']; ?> Foto Digital</li>
                        <li>✓ Durasi: <?php echo $paket['durasi']; ?></li>
                        <li>✓ Editing Profesional</li>
                        <?php if ($paket['include_cetak']): ?>
                        <li>✓ Include Cetak Foto</li>
                        <?php endif; ?>
                    </ul>
                    <?php if (!isset($_SESSION['user_id'])): ?>
                        <a href="register.php" class="btn btn-block">Pesan Sekarang</a>
                    <?php else: ?>
                        <a href="dashboard.php?action=order" class="btn btn-block">Pesan Sekarang</a>
                    <?php endif; ?>
                </div>
                <?php endwhile; ?>
            </div>
        </section>
    </div>

    <div id="tentang">
    <?php
        include_once 'includes/footer.php';
    ?>
    </div>