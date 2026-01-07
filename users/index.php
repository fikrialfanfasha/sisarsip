<?php

require_once '../config/config.php';
require_once '../config/database.php';
$pageTitle = 'Kelola Pengguna - ' . APP_NAME;

requireAdmin();

$db = Database::getInstance()->getConnection();

// Get all users
$users = $db->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();

include '../templates/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-users"></i> Kelola Pengguna</h1>
    <p>Manajemen user sistem</p>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <?php
        if ($_GET['success'] == 'add') echo 'Pengguna berhasil ditambahkan';
        if ($_GET['success'] == 'edit') echo 'Pengguna berhasil diupdate';
        if ($_GET['success'] == 'delete') echo 'Pengguna berhasil dihapus';
        ?>
    </div>
<?php endif; ?>

<div class="content-section">
    <div class="section-header">
        <h2>Daftar Pengguna</h2>
        <a href="tambah.php" class="btn btn-primary">
            <i class="fas fa-user-plus"></i> Tambah Pengguna
        </a>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Username</th>
                    <th>Nama Lengkap</th>
                    <th>Jabatan</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $i => $user): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= $user['username'] ?></td>
                        <td><?= $user['nama_lengkap'] ?></td>
                        <td><?= $user['jabatan'] ?></td>
                        <td><?= $user['email'] ?? '-' ?></td>
                        <td>
                            <span class="badge badge-<?= $user['role'] === 'admin' ? 'primary' : 'success' ?>">
                                <?= ucfirst($user['role']) ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($user['is_active']): ?>
                                <span class="badge badge-success">Aktif</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">Nonaktif</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="flex gap-1">
                                <a href="edit.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <a href="hapus.php?id=<?= $user['id'] ?>" class="btn btn-sm btn-danger btn-delete" title="Hapus">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '../templates/footer.php'; ?>