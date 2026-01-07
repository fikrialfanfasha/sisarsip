<?php

require_once '../config/config.php';
require_once '../config/database.php';
$pageTitle = 'Disposisi Surat - ' . APP_NAME;
requireLogin();

$db = Database::getInstance()->getConnection();

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filter
$filterStatus = isset($_GET['status']) ? sanitize($_GET['status']) : '';

// Build query
$query = "SELECT d.*, sm.nomor_surat, sm.perihal, sm.asal_surat, sm.sifat,
          u1.nama_lengkap as tujuan_nama, u2.nama_lengkap as pembuat_nama
          FROM disposisi d
          JOIN surat_masuk sm ON d.surat_masuk_id = sm.id
          JOIN users u1 ON d.tujuan_disposisi = u1.id
          JOIN users u2 ON d.dibuat_oleh = u2.id
          WHERE 1=1";

// Filter berdasarkan role
if ($_SESSION['role'] === 'pimpinan') {
    $query .= " AND d.tujuan_disposisi = " . $_SESSION['user_id'];
}

if ($filterStatus) {
    $query .= " AND d.status = :status";
}

$query .= " ORDER BY d.tanggal_disposisi DESC LIMIT :limit OFFSET :offset";

$stmt = $db->prepare($query);

if ($filterStatus) {
    $stmt->bindValue(':status', $filterStatus, PDO::PARAM_STR);
}
$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$disposisi = $stmt->fetchAll();

// Total records
$countQuery = "SELECT COUNT(*) as total FROM disposisi d WHERE 1=1";
if ($_SESSION['role'] === 'pimpinan') {
    $countQuery .= " AND d.tujuan_disposisi = " . $_SESSION['user_id'];
}
if ($filterStatus) $countQuery .= " AND d.status = '$filterStatus'";

$totalRecords = $db->query($countQuery)->fetch()['total'];
$totalPages = ceil($totalRecords / $limit);

include '../templates/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-exchange-alt"></i> Disposisi Surat</h1>
    <p>Kelola disposisi surat masuk</p>
</div>

<?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <?php
        if ($_GET['success'] == 'add') echo 'Disposisi berhasil dibuat';
        if ($_GET['success'] == 'update') echo 'Status disposisi berhasil diupdate';
        ?>
    </div>
<?php endif; ?>

<div class="content-section">
    <div class="section-header">
        <h2>Data Disposisi</h2>
        <?php if ($_SESSION['role'] === 'admin'): ?>
            <a href="../surat_masuk/" class="btn btn-primary">
                <i class="fas fa-plus"></i> Buat Disposisi Baru
            </a>
        <?php endif; ?>
    </div>

    <!-- Filter -->
    <div class="search-filter">
        <form method="GET" action="" class="flex gap-2">
            <select name="status" class="form-control" style="max-width: 200px;">
                <option value="">Semua Status</option>
                <option value="Menunggu" <?= $filterStatus === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                <option value="Diproses" <?= $filterStatus === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                <option value="Selesai" <?= $filterStatus === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
            </select>

            <button type="submit" class="btn btn-primary">
                <i class="fas fa-filter"></i> Filter
            </button>

            <?php if ($filterStatus): ?>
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
                    <th>Perihal</th>
                    <th>Asal Surat</th>
                    <th>Sifat</th>
                    <th>Tujuan Disposisi</th>
                    <th>Isi Disposisi</th>
                    <th>Status</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($disposisi) > 0): ?>
                    <?php foreach ($disposisi as $i => $disp): ?>
                        <tr>
                            <td><?= $offset + $i + 1 ?></td>
                            <td><?= $disp['nomor_surat'] ?></td>
                            <td><?= substr($disp['perihal'], 0, 40) ?>...</td>
                            <td><?= $disp['asal_surat'] ?></td>
                            <td><span class="badge badge-<?= strtolower($disp['sifat']) ?>"><?= $disp['sifat'] ?></span></td>
                            <td><?= $disp['tujuan_nama'] ?></td>
                            <td><?= substr($disp['isi_disposisi'], 0, 40) ?>...</td>
                            <td><span class="badge badge-status-<?= strtolower($disp['status']) ?>"><?= $disp['status'] ?></span></td>
                            <td><?= date('d/m/Y', strtotime($disp['tanggal_disposisi'])) ?></td>
                            <td>
                                <a href="detail.php?id=<?= $disp['id'] ?>" class="btn btn-sm btn-primary" title="Detail">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" class="text-center">Tidak ada data disposisi</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="flex gap-1 mt-3" style="justify-content: center;">
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?= $i ?><?= $filterStatus ? '&status=' . $filterStatus : '' ?>"
                    class="btn btn-sm <?= $i === $page ? 'btn-primary' : 'btn-secondary' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        </div>
    <?php endif; ?>
</div>

<?php include '../templates/footer.php'; ?>