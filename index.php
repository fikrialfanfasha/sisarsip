<?php
require_once 'config/config.php';
require_once 'config/database.php';

requireLogin();

$db = Database::getInstance()->getConnection();

// Statistik
$stats = [
    'surat_masuk' => $db->query("SELECT COUNT(*) as total FROM surat_masuk")->fetch()['total'],
    'surat_keluar' => $db->query("SELECT COUNT(*) as total FROM surat_keluar")->fetch()['total'],
    'disposisi_pending' => $db->query("SELECT COUNT(*) as total FROM disposisi WHERE status = 'Menunggu'")->fetch()['total'],
    'disposisi_proses' => $db->query("SELECT COUNT(*) as total FROM disposisi WHERE status = 'Diproses'")->fetch()['total']
];

// Surat masuk terbaru
$suratMasukTerbaru = $db->query("
    SELECT sm.*, u.nama_lengkap, 
           (SELECT COUNT(*) FROM disposisi WHERE surat_masuk_id = sm.id) as jml_disposisi
    FROM surat_masuk sm
    LEFT JOIN users u ON sm.user_id = u.id
    ORDER BY sm.created_at DESC
    LIMIT 5
")->fetchAll();

// Disposisi untuk pimpinan
$disposisiSaya = [];
if ($_SESSION['role'] === 'pimpinan') {
    $disposisiSaya = $db->prepare("
        SELECT d.*, sm.nomor_surat, sm.perihal, sm.asal_surat, sm.sifat,
               u.nama_lengkap as pembuat
        FROM disposisi d
        JOIN surat_masuk sm ON d.surat_masuk_id = sm.id
        JOIN users u ON d.dibuat_oleh = u.id
        WHERE d.tujuan_disposisi = ?
        ORDER BY d.tanggal_disposisi DESC
        LIMIT 5
    ");
    $disposisiSaya->execute([$_SESSION['user_id']]);
    $disposisiSaya = $disposisiSaya->fetchAll();
}

include 'templates/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-chart-line"></i> Dashboard</h1>
    <p>Selamat datang, <strong><?= $_SESSION['nama_lengkap'] ?></strong></p>
</div>

<!-- Statistik Cards -->
<div class="stats-grid">
    <div class="stat-card stat-primary">
        <div class="stat-icon">
            <i class="fas fa-inbox"></i>
        </div>
        <div class="stat-content">
            <h3><?= $stats['surat_masuk'] ?></h3>
            <p>Surat Masuk</p>
        </div>
    </div>

    <div class="stat-card stat-success">
        <div class="stat-icon">
            <i class="fas fa-paper-plane"></i>
        </div>
        <div class="stat-content">
            <h3><?= $stats['surat_keluar'] ?></h3>
            <p>Surat Keluar</p>
        </div>
    </div>

    <div class="stat-card stat-warning">
        <div class="stat-icon">
            <i class="fas fa-clock"></i>
        </div>
        <div class="stat-content">
            <h3><?= $stats['disposisi_pending'] ?></h3>
            <p>Disposisi Menunggu</p>
        </div>
    </div>

    <div class="stat-card stat-info">
        <div class="stat-icon">
            <i class="fas fa-tasks"></i>
        </div>
        <div class="stat-content">
            <h3><?= $stats['disposisi_proses'] ?></h3>
            <p>Disposisi Diproses</p>
        </div>
    </div>
</div>

<?php if ($_SESSION['role'] === 'pimpinan' && count($disposisiSaya) > 0): ?>
    <!-- Disposisi Untuk Saya -->
    <div class="content-section">
        <div class="section-header">
            <h2><i class="fas fa-envelope-open-text"></i> Disposisi Untuk Saya</h2>
            <a href="<?= BASE_URL ?>disposisi/" class="btn btn-sm">Lihat Semua</a>
        </div>

        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No. Surat</th>
                        <th>Perihal</th>
                        <th>Asal Surat</th>
                        <th>Sifat</th>
                        <th>Isi Disposisi</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($disposisiSaya as $disp): ?>
                        <tr>
                            <td><?= $disp['nomor_surat'] ?></td>
                            <td><?= substr($disp['perihal'], 0, 50) ?>...</td>
                            <td><?= $disp['asal_surat'] ?></td>
                            <td><span class="badge badge-<?= strtolower($disp['sifat']) ?>"><?= $disp['sifat'] ?></span></td>
                            <td><?= substr($disp['isi_disposisi'], 0, 40) ?>...</td>
                            <td><span class="badge badge-status-<?= strtolower($disp['status']) ?>"><?= $disp['status'] ?></span></td>
                            <td>
                                <a href="<?= BASE_URL ?>disposisi/detail.php?id=<?= $disp['id'] ?>" class="btn btn-sm btn-primary">
                                    <i class="fas fa-eye"></i> Detail
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Surat Masuk Terbaru -->
<div class="content-section">
    <div class="section-header">
        <h2><i class="fas fa-envelope"></i> Surat Masuk Terbaru</h2>
        <a href="<?= BASE_URL ?>surat-masuk/" class="btn btn-sm">Lihat Semua</a>
    </div>

    <div class="table-responsive">
        <table class="data-table">
            <thead>
                <tr>
                    <th>No. Surat</th>
                    <th>Tanggal Surat</th>
                    <th>Asal Surat</th>
                    <th>Perihal</th>
                    <th>Sifat</th>
                    <th>Disposisi</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($suratMasukTerbaru as $surat): ?>
                    <tr>
                        <td><?= $surat['nomor_surat'] ?></td>
                        <td><?= formatTanggal($surat['tanggal_surat']) ?></td>
                        <td><?= $surat['asal_surat'] ?></td>
                        <td><?= substr($surat['perihal'], 0, 50) ?>...</td>
                        <td><span class="badge badge-<?= strtolower($surat['sifat']) ?>"><?= $surat['sifat'] ?></span></td>
                        <td>
                            <?php if ($surat['jml_disposisi'] > 0): ?>
                                <span class="badge badge-info"><?= $surat['jml_disposisi'] ?> Disposisi</span>
                            <?php else: ?>
                                <span class="badge badge-secondary">Belum</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="<?= BASE_URL ?>surat-masuk/detail.php?id=<?= $surat['id'] ?>" class="btn btn-sm btn-primary">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include 'templates/footer.php'; ?>