<?php
require_once '../config/database.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

redirectIfNotLoggedIn();
redirectIfNotAdmin();

$error = '';
$success = '';

// Toggle status user
if (isset($_GET['toggle'])) {
    $user_id = $db->escape_string($_GET['toggle']);
    
    // Cek bukan admin sendiri
    if ($user_id == $_SESSION['user_id']) {
        $error = "Tidak dapat menonaktifkan akun sendiri!";
    } else {
        $current_sql = "SELECT status FROM users WHERE id = '$user_id'";
        $current_result = $db->conn->query($current_sql);
        $current = $current_result->fetch_assoc();
        
        $new_status = $current['status'] == 'active' ? 'inactive' : 'active';
        $update_sql = "UPDATE users SET status = '$new_status' WHERE id = '$user_id'";
        
        if ($db->conn->query($update_sql)) {
            $success = "Status user berhasil diubah!";
            header("refresh:2;url=users.php");
        }
    }
}

// Reset password user
if (isset($_POST['reset_password'])) {
    $user_id = $db->escape_string($_POST['user_id']);
    $new_password = $db->escape_string($_POST['new_password']);
    $confirm_password = $db->escape_string($_POST['confirm_password']);
    
    if (empty($new_password)) {
        $error = "Password baru harus diisi!";
    } elseif ($new_password !== $confirm_password) {
        $error = "Konfirmasi password tidak cocok!";
    } elseif (strlen($new_password) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_sql = "UPDATE users SET password = '$hashed_password' WHERE id = '$user_id'";
        
        if ($db->conn->query($update_sql)) {
            $success = "Password berhasil direset!";
            header("refresh:2;url=users.php");
        } else {
            $error = "Terjadi kesalahan: " . $db->conn->error;
        }
    }
}

// Filter dan pencarian
$filter = $_GET['filter'] ?? 'all';
$search = $_GET['search'] ?? '';
$role = $_GET['role'] ?? 'all';

// Query users
$sql = "SELECT * FROM users WHERE 1=1";

if ($filter !== 'all') {
    $sql .= " AND status = '$filter'";
}
if ($role !== 'all') {
    $sql .= " AND role = '$role'";
}
if (!empty($search)) {
    $sql .= " AND (username LIKE '%$search%' OR nama_lengkap LIKE '%$search%' OR email LIKE '%$search%')";
}

$sql .= " ORDER BY created_at DESC";
$result = $db->conn->query($sql);
include_once '../includes/header.php';
?>

    <style>
        .users-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 20px;
        }
        
        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .filter-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .filter-select {
            padding: 8px 15px;
            background: rgba(26, 26, 26, 0.8);
            border: 1px solid #444444;
            color: #ffffff;
            border-radius: 5px;
            min-width: 150px;
        }
        
        .search-box {
            flex: 1;
            max-width: 400px;
        }
        
        .search-input {
            width: 100%;
            padding: 12px 15px;
            background: rgba(26, 26, 26, 0.8);
            border: 1px solid #444444;
            border-radius: 5px;
            color: #ffffff;
            margin-bottom: 20px;
        }
        
        .users-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .users-table th {
            background: rgba(51, 51, 51, 0.9);
            padding: 15px;
            text-align: left;
            color: #007bff;
            border-bottom: 2px solid #444444;
        }
        
        .users-table td {
            padding: 15px;
            border-bottom: 1px solid #444444;
            color: #cccccc;
        }
        
        .users-table tr:hover {
            background: rgba(255, 255, 255, 0.05);
        }
        
        .user-role {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        .role-admin {
            background: #007bff;
            color: white;
        }
        
        .role-pembeli {
            background: #6c757d;
            color: white;
        }
        
        .user-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }
        
        .status-active {
            background: #28a745;
            color: white;
        }
        
        .status-inactive {
            background: #dc3545;
            color: white;
        }
        
        .user-actions {
            display: flex;
            gap: 5px;
        }
        
        .btn-small {
            padding: 5px 10px;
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
        }
        
        .modal-content {
            background: #1a1a1a;
            padding: 30px;
            border-radius: 10px;
            max-width: 400px;
            width: 90%;
            border: 1px solid #007bff;
        }
        
        .modal-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
            justify-content: flex-end;
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #2d2d2d, #1a1a1a);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid #444444;
            text-decoration: none;
            color: inherit;
        }
        
        .stat-card:hover {
            border-color: #007bff;
        }
        
        .stat-number {
            font-size: 32px;
            font-weight: bold;
            color: #007bff;
            margin-bottom: 10px;
        }
    </style>

    <div class="container">
        <div class="users-header">
            <h2>Kelola Users</h2>
            <div style="color: #888888;">
                Total: <?php echo $result->num_rows; ?> users
            </div>
        </div>
        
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
        
        <!-- Stats Cards -->
        <div class="stats-cards">
            <?php
            $stats_sql = "SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
                SUM(CASE WHEN role = 'pembeli' THEN 1 ELSE 0 END) as pembeli,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
                SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive
                FROM users";
            $stats_result = $db->conn->query($stats_sql);
            $stats = $stats_result->fetch_assoc();
            ?>
            
            <a href="?filter=all&role=all" class="stat-card">
                <div class="stat-number"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Total Users</div>
            </a>
            
            <a href="?filter=all&role=admin" class="stat-card">
                <div class="stat-number"><?php echo $stats['admins']; ?></div>
                <div class="stat-label">Admin</div>
            </a>
            
            <a href="?filter=all&role=pembeli" class="stat-card">
                <div class="stat-number"><?php echo $stats['pembeli']; ?></div>
                <div class="stat-label">Pembeli</div>
            </a>
            
            <a href="?filter=active&role=all" class="stat-card">
                <div class="stat-number"><?php echo $stats['active']; ?></div>
                <div class="stat-label">Active</div>
            </a>
            
            <a href="?filter=inactive&role=all" class="stat-card">
                <div class="stat-number"><?php echo $stats['inactive']; ?></div>
                <div class="stat-label">Inactive</div>
            </a>
        </div>
        
        <!-- Search and Filters -->
        <div class="search-box">
            <form method="GET" action="">
                <input type="text" name="search" class="search-input" 
                       placeholder="Cari username, nama, atau email..." 
                       value="<?php echo htmlspecialchars($search); ?>">
            </form>
        </div>
        
        <div class="filters">
            <div class="filter-group">
                <label>Status:</label>
                <select class="filter-select" onchange="window.location.href = this.value">
                    <option value="?filter=all&role=<?php echo $role; ?>" 
                            <?php echo $filter == 'all' ? 'selected' : ''; ?>>Semua Status</option>
                    <option value="?filter=active&role=<?php echo $role; ?>" 
                            <?php echo $filter == 'active' ? 'selected' : ''; ?>>Active</option>
                    <option value="?filter=inactive&role=<?php echo $role; ?>" 
                            <?php echo $filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                </select>
            </div>
            
            <div class="filter-group">
                <label>Role:</label>
                <select class="filter-select" onchange="window.location.href = this.value">
                    <option value="?filter=<?php echo $filter; ?>&role=all" 
                            <?php echo $role == 'all' ? 'selected' : ''; ?>>Semua Role</option>
                    <option value="?filter=<?php echo $filter; ?>&role=admin" 
                            <?php echo $role == 'admin' ? 'selected' : ''; ?>>Admin</option>
                    <option value="?filter=<?php echo $filter; ?>&role=pembeli" 
                            <?php echo $role == 'pembeli' ? 'selected' : ''; ?>>Pembeli</option>
                </select>
            </div>
        </div>
        
        <!-- Users Table -->
        <?php if ($result->num_rows > 0): ?>
        <div style="overflow-x: auto;">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Nama Lengkap</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th>Bergabung</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($user = $result->fetch_assoc()): ?>
                    <tr>
                        <td>
                            <strong><?php echo $user['username']; ?></strong><br>
                        </td>
                        <td><?php echo htmlspecialchars($user['nama_lengkap']); ?></td>
                        <td><?php echo $user['email'] ?: '-'; ?></td>
                        <td>
                            <span class="user-role <?php echo 'role-' . $user['role']; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="user-status <?php echo 'status-' . $user['status']; ?>">
                                <?php echo ucfirst($user['status']); ?>
                            </span>
                        </td>
                        <td>
                            <?php echo date('d/m/Y', strtotime($user['created_at'])); ?><br>
                            <small style="color: #888888;">
                                <?php echo date('H:i', strtotime($user['created_at'])); ?>
                            </small>
                        </td>
                        <td>
                            <div class="user-actions">
                                <button onclick="openResetModal(<?php echo $user['id']; ?>, '<?php echo $user['username']; ?>')" 
                                        class="btn btn-small" 
                                        style="background: linear-gradient(to right, #ffc107, #e0a800);">
                                    Reset Pass
                                </button>
                                
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                <a href="?toggle=<?php echo $user['id']; ?>&filter=<?php echo $filter; ?>&role=<?php echo $role; ?>&search=<?php echo urlencode($search); ?>" 
                                   class="btn btn-small" 
                                   style="background: linear-gradient(to right, #<?php echo $user['status'] == 'active' ? 'dc3545' : '28a745'; ?>, #<?php echo $user['status'] == 'active' ? 'c82333' : '1e7e34'; ?>);">
                                    <?php echo $user['status'] == 'active' ? 'Nonaktifkan' : 'Aktifkan'; ?>
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <div style="text-align: center; padding: 50px 20px; color: #888888;">
            <div style="font-size: 48px; margin-bottom: 20px;">👥</div>
            <h3>Tidak ada user</h3>
            <p>Tidak ada user yang ditemukan dengan filter ini.</p>
        </div>
        <?php endif; ?>
    </div>

    <!-- Modal Reset Password -->
    <div id="resetModal" class="modal">
        <div class="modal-content">
            <h3>Reset Password User</h3>
            <p id="modalUsername" style="color: #cccccc; margin: 10px 0 20px;"></p>
            
            <form method="POST" action="">
                <input type="hidden" id="modalUserId" name="user_id">
                
                <div class="form-group">
                    <label class="form-label" for="new_password">Password Baru</label>
                    <input type="password" id="new_password" name="new_password" class="form-input" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="confirm_password">Konfirmasi Password</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-input" required>
                </div>
                
                <div class="modal-actions">
                    <button type="button" onclick="closeResetModal()" class="btn" 
                            style="background: linear-gradient(to right, #6c757d, #495057);">
                        Batal
                    </button>
                    <button type="submit" name="reset_password" class="btn">
                        Reset Password
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openResetModal(userId, username) {
            document.getElementById('modalUserId').value = userId;
            document.getElementById('modalUsername').textContent = 'Username: ' + username;
            document.getElementById('resetModal').style.display = 'flex';
        }
        
        function closeResetModal() {
            document.getElementById('resetModal').style.display = 'none';
            document.getElementById('new_password').value = '';
            document.getElementById('confirm_password').value = '';
        }
        
        // Close modal when clicking outside
        document.getElementById('resetModal').addEventListener('click', function(e) {
            if (e.target === this) {
                closeResetModal();
            }
        });
    </script>

<?php
    include_once '../includes/footer.php';
?>