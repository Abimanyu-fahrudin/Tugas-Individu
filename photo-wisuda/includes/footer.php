    <div class="footer">
        <div class="container">
            <div class="footer-content">
                <div>
                    <h4>Abim Media</h4>
                    <p>Jasa foto wisuda profesional dengan kualitas terbaik dan harga terjangkau.</p>
                </div>
                <div>
                    <h4>Kontak & Sosial Media</h4>
                    <div style="display: flex; flex-direction: column; gap: 8px;">
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="color: #007bff;">📱</span>
                            <span>0812-3456-7890</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="color: #007bff;">✉️</span>
                            <span>abim.media@gmail.com</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="color: #E4405F;">📸</span>
                            <span>@abimmedia</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <span style="color: #1877F2;">👍</span>
                            <span>Abim_Media</span>
                        </div>
                    </div>
                </div>
                <div>
    <h4>Cara Pemesanan</h4>
    <div style="display: flex; flex-direction: column; gap: 10px;">
        <div style="display: flex; align-items: center; gap: 10px;">
            <span style="background: #007bff; color: white; width: 24px; height: 24px; 
                   border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                1
            </span>
            <span>Register/Login</span>
        </div>
        <div style="display: flex; align-items: center; gap: 10px;">
            <span style="background: #007bff; color: white; width: 24px; height: 24px; 
                   border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                2
            </span>
            <span>Pilih paket & tanggal</span>
        </div>
        <div style="display: flex; align-items: center; gap: 10px;">
            <span style="background: #007bff; color: white; width: 24px; height: 24px; 
                   border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                3
            </span>
            <span>Bayar & upload bukti</span>
        </div>
        <div style="display: flex; align-items: center; gap: 10px;">
            <span style="background: #007bff; color: white; width: 24px; height: 24px; 
                   border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px;">
                4
            </span>
            <span>Download foto hasil</span>
        </div>
    </div>
</div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Abim Media. All rights reserved.</p>
                <?php if (isset($_SESSION['username'])): ?>
                <p style="margin-top: 5px; font-size: 12px; color: #666;">
                    Login sebagai: <?php echo $_SESSION['username']; ?> 
                    (<?php echo isset($_SESSION['role']) ? $_SESSION['role'] : 'guest'; ?>)
                </p>
                <?php endif; ?>
            </div>
        </div>
    </div>