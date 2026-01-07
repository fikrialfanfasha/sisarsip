<?php

require_once '../config/config.php';
require_once '../config/database.php';
$pageTitle = 'Surat Keluar - ' . APP_NAME;
requireLogin();

$db = Database::getInstance()->getConnection();

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

// Build query
$query = "SELECT sk.*, u.nama_lengkap
          FROM surat_keluar sk
          LEFT JOIN users u ON sk.user_id = u.id
          WHERE 1=1";

if ($search) {
    $query .= " AND (sk.nomor_surat LIKE :search OR sk.tujuan_surat LIKE :search OR sk.perihal LIKE :search)";
}

$query .= " ORDER BY sk.created_at DESC LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);

if ($search) {
    $stmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$suratKeluar = $stmt->fetchAll();

// Total records
$countQuery = "SELECT COUNT(*) as total FROM surat_keluar WHERE 1=1";
if ($search) $countQuery .= " AND (nomor_surat LIKE '%$search%' OR tujuan_surat LIKE '%$search%' OR perihal LIKE '%$search%')";

$totalRecords = $db->query($countQuery)->fetch()['total'];
$totalPages = ceil($totalRecords / $limit);

include '../templates/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-paper-plane"></i> Surat Keluar</h1>
    <p>Kelola data surat keluar</p>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <?php
        if ($_GET['success'] == 'add') echo 'Surat keluar berhasil ditambahkan';
        if ($_GET['success'] == 'edit') echo 'Surat keluar berhasil diupdate';
        if ($_GET['success'] == 'delete') echo 'Surat keluar berhasil dihapus';
        ?>
    </div>
<?php endif; ?>

<div class="content-section">
    <div class="section-header">
        <h2>Data Surat Keluar</h2>
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="tambah.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Tambah Surat Keluar
            </a>
        <?php endif; ?>
    </div>

    <!-- Search -->
    <div class="search-filter">
        <form method="GET" action="" class="flex gap-2" style="flex: 1;">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" name="search" placeholder="Cari nomor surat, tujuan, atau perihal..."
                    value="<?= $search ?>">
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-search"></i> Cari
            </button>

            <?php if ($search): ?>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-times"></i> Reset
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>No. Surat</th>
                    <th>Tgl Surat</th>
                    <th>Tujuan Surat</th>
                    <th>Perihal</th>
                    <th>Penandatangan</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($suratKeluar) > 0): ?>
                    <?php foreach ($suratKeluar as $i => $surat): ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td><?= $surat['nomor_surat'] ?></td>
                            <td><?= formatTanggal($surat['tanggal_surat']) ?></td>
                            <td><?= $surat['tujuan_surat'] ?></td>
                            <td><?= substr($surat['perihal'], 0, 50) ?><?= strlen($surat['perihal']) > 50 ? '...' : '' ?></td>
                            <td><?= $surat['penandatangan'] ?></td>
                            <td>
                                <div class="flex gap-1">
                                    <a href="detail.php?id=<?= $surat['id'] ?>" class="btn btn-sm btn-primary" title="Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?php if ($_SESSION['role'] === 'admin'): ?>
                                        <a href="edit.php?id=<?= $surat['id'] ?>" class="btn btn-sm btn-warning" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="hapus.php?id=<?= $surat['id'] ?>" class="btn btn-sm btn-danger btn-delete" title="Hapus">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center">Tidak ada data surat keluar</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="flex gap-1 mt-3" style="justify-content: center;">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?= $i ?><?= $search ? '&search=' . $search : '' ?>"
                    class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-secondary' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../templates/footer.php'; ?>