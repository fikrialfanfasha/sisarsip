<?php

require_once '../config/config.php';
require_once '../config/database.php';
$pageTitle = 'Edit Pengguna - ' . APP_NAME;
requireAdmin();

$db = Database::getInstance()->getConnection();
$error = '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch();

if (!$user) {
    redirect('users/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username']);
    $nama_lengkap = sanitize($_POST['nama_lengkap']);
    $role = sanitize($_POST['role']);
    $jabatan = sanitize($_POST['jabatan']);
    $email = sanitize($_POST['email']);
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    if (empty($username) || empty($nama_lengkap) || empty($role)) {
        $error = 'Username, nama lengkap, dan role wajib diisi';
    } elseif (!empty($password) && $password !== $password_confirm) {
        $error = 'Konfirmasi password tidak cocok';
    } elseif (!empty($password) && strlen($password) < 6) {
        $error = 'Password minimal 6 karakter';
    } else {
        // Check username exists (exclude current user)
        $stmt = $db->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$username, $id]);

        if ($stmt->fetch()) {
            $error = 'Username sudah digunakan';
        } else {
            try {
                if (!empty($password)) {
                    // Update dengan password baru
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $db->prepare("
                        UPDATE users SET
                        username = ?, password = ?, nama_lengkap = ?, role = ?, 
                        jabatan = ?, email = ?, is_active = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $username,
                        $hashedPassword,
                        $nama_lengkap,
                        $role,
                        $jabatan,
                        $email,
                        $is_active,
                        $id
                    ]);
                } else {
                    // Update tanpa password
                    $stmt = $db->prepare("
                        UPDATE users SET
                        username = ?, nama_lengkap = ?, role = ?, 
                        jabatan = ?, email = ?, is_active = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([
                        $username,
                        $nama_lengkap,
                        $role,
                        $jabatan,
                        $email,
                        $is_active,
                        $id
                    ]);
                }

                logAktivitas($_SESSION['user_id'], "Mengupdate pengguna: $username");

                redirect('users/index.php?success=edit');
            } catch (PDOException $e) {
                $error = 'Gagal mengupdate data: ' . $e->getMessage();
            }
        }
    }
} else {
    // Pre-fill form
    $_POST = $user;
}

include '../templates/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-user-edit"></i> Edit Pengguna</h1>
    <p>Update data pengguna</p>
</div>

<div class="content-section">
    <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= $error ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <div class="form-grid">
            <div class="form-group">
                <label for="username">
                    <i class="fas fa-user"></i> Username *
                </label>
                <input type="text" id="username" name="username" class="form-control" required
                    value="<?= $_POST['username'] ?? '' ?>">
            </div>

            <div class="form-group">
                <label for="nama_lengkap">
                    <i class="fas fa-id-card"></i> Nama Lengkap *
                </label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" class="form-control" required
                    value="<?= $_POST['nama_lengkap'] ?? '' ?>">
            </div>

            <div class="form-group">
                <label for="password">
                    <i class="fas fa-lock"></i> Password Baru
                </label>
                <input type="password" id="password" name="password" class="form-control"
                    placeholder="Kosongkan jika tidak ingin mengubah">
                <small style="color: var(--text-muted);">Minimal 6 karakter</small>
            </div>

            <div class="form-group">
                <label for="password_confirm">
                    <i class="fas fa-lock"></i> Konfirmasi Password
                </label>
                <input type="password" id="password_confirm" name="password_confirm" class="form-control"
                    placeholder="Ulangi password baru">
            </div>

            <div class="form-group">
                <label for="role">
                    <i class="fas fa-user-tag"></i> Role *
                </label>
                <select id="role" name="role" class="form-control" required>
                    <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin / TU</option>
                    <option value="pimpinan" <?= ($_POST['role'] ?? '') === 'pimpinan' ? 'selected' : '' ?>>Pimpinan</option>
                </select>
            </div>

            <div class="form-group">
                <label for="jabatan">
                    <i class="fas fa-briefcase"></i> Jabatan
                </label>
                <input type="text" id="jabatan" name="jabatan" class="form-control"
                    value="<?= $_POST['jabatan'] ?? '' ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="email">
                <i class="fas fa-envelope"></i> Email
            </label>
            <input type="email" id="email" name="email" class="form-control"
                value="<?= $_POST['email'] ?? '' ?>">
        </div>

        <div class="form-group">
            <label>
                <input type="checkbox" name="is_active" value="1" <?= ($_POST['is_active'] ?? 0) ? 'checked' : '' ?>>
                Aktif
            </label>
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn btn-success">
                <i class="fas fa-save"></i> Update
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </form>
</div>

<?php include '../templates/footer.php'; ?>