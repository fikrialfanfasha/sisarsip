<?php

require_once '../config/config.php';
require_once '../config/database.php';
$pageTitle = 'Surat Masuk - ' . APP_NAME;
requireLogin();

$db = Database::getInstance()->getConnection();

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Search & Filter
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$filterSifat = isset($_GET['sifat']) ? sanitize($_GET['sifat']) : '';

// Build query
$query = "SELECT sm.*, u.nama_lengkap, 
          (SELECT COUNT(*) FROM disposisi WHERE surat_masuk_id = sm.id) as jml_disposisi
          FROM surat_masuk sm
          LEFT JOIN users u ON sm.user_id = u.id
          WHERE 1=1";

if ($search) {
    $query .= " AND (sm.nomor_surat LIKE :search OR sm.asal_surat LIKE :search OR sm.perihal LIKE :search)";
}

if ($filterSifat) {
    $query .= " AND sm.sifat = :sifat";
}

$query .= " ORDER BY sm.created_at DESC LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);

if ($search) {
    $stmt->bindValue(':search', "%$search%", PDO::PARAM_STR);
}
if ($filterSifat) {
    $stmt->bindValue(':sifat', $filterSifat, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$suratMasuk = $stmt->fetchAll();

// Total records
$countQuery = "SELECT COUNT(*) as total FROM surat_masuk WHERE 1=1";
if ($search) $countQuery .= " AND (nomor_surat LIKE '%$search%' OR asal_surat LIKE '%$search%' OR perihal LIKE '%$search%')";
if ($filterSifat) $countQuery .= " AND sifat = '$filterSifat'";

$totalRecords = $db->query($countQuery)->fetch()['total'];
$totalPages = ceil($totalRecords / $limit);

include '../templates/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-inbox"></i> Surat Masuk</h1>
    <p>Kelola data surat masuk</p>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <?php
        if ($_GET['success'] == 'add') echo 'Surat masuk berhasil ditambahkan';
        if ($_GET['success'] == 'edit') echo 'Surat masuk berhasil diupdate';
        if ($_GET['success'] == 'delete') echo 'Surat masuk berhasil dihapus';
        ?>
    </div>
<?php endif; ?>

<div class="content-section">
    <div class="section-header">
        <h2>Data Surat Masuk</h2>
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="tambah.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Tambah Surat Masuk
            </a>
        <?php endif; ?>
    </div>

    <!-- Search & Filter -->
    <div class="search-filter">
        <form method="GET" action="" class="flex gap-2" style="flex: 1;">
            <div class="search-box">
                <i class="fas fa-search"></i>
                <input type="text" name="search" placeholder="Cari nomor surat, asal, atau perihal..."
                    value="<?= $search ?>">
            </div>

            <select name="sifat" class="form-control" style="max-width: 200px;">
                <option value="">Semua Sifat</option>
                <option value="Biasa" <?= $filterSifat === 'Biasa' ? 'selected' : '' ?>>Biasa</option>
                <option value="Penting" <?= $filterSifat === 'Penting' ? 'selected' : '' ?>>Penting</option>
                <option value="Rahasia" <?= $filterSifat === 'Rahasia' ? 'selected' : '' ?>>Rahasia</option>
            </select>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-filter"></i> Filter
            </button>

            <?php if ($search || $filterSifat): ?>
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
                    <th>Tgl Diterima</th>
                    <th>Asal Surat</th>
                    <th>Perihal</th>
                    <th>Sifat</th>
                    <th>Disposisi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($suratMasuk) > 0): ?>
                    <?php foreach ($suratMasuk as $i => $surat): ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td><?= $surat['nomor_surat'] ?></td>
                            <td><?= formatTanggal($surat['tanggal_surat']) ?></td>
                            <td><?= formatTanggal($surat['tanggal_diterima']) ?></td>
                            <td><?= $surat['asal_surat'] ?></td>
                            <td><?= substr($surat['perihal'], 0, 50) ?><?= strlen($surat['perihal']) > 50 ? '...' : '' ?></td>
                            <td><span class="badge badge-<?= strtolower($surat['sifat']) ?>"><?= $surat['sifat'] ?></span></td>
                            <td>
                                <?php if ($surat['jml_disposisi'] > 0): ?>
                                    <span class="badge badge-info"><?= $surat['jml_disposisi'] ?> Disposisi</span>
                                <?php else: ?>
                                    <span class="badge badge-secondary">Belum</span>
                                <?php endif; ?>
                            </td>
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
                        <td colspan="9" class="text-center">Tidak ada data surat masuk</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="flex gap-1 mt-3" style="justify-content: center;">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?= $i ?><?= $search ? '&search=' . $search : '' ?><?= $filterSifat ? '&sifat=' . $filterSifat : '' ?>"
                    class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-secondary' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../templates/footer.php'; ?>