<?php
$pageTitle = 'Detail Surat Masuk - ';
require_once '../config/config.php';
require_once '../config/database.php';

requireLogin();

$db = Database::getInstance()->getConnection();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get surat data
$stmt = $db->prepare("
    SELECT sm.*, u.nama_lengkap
    FROM surat_masuk sm
    LEFT JOIN users u ON sm.user_id = u.id
    WHERE sm.id = ?
");
$stmt->execute([$id]);
$surat = $stmt->fetch();

if (!$surat) {
    redirect('surat-masuk/index.php');
}

// Get disposisi
$disposisi = $db->prepare("
    SELECT d.*, u1.nama_lengkap as tujuan_nama, u2.nama_lengkap as pembuat_nama
    FROM disposisi d
    LEFT JOIN users u1 ON d.tujuan_disposisi = u1.id
    LEFT JOIN users u2 ON d.dibuat_oleh = u2.id
    WHERE d.surat_masuk_id = ?
    ORDER BY d.tanggal_disposisi DESC
");
$disposisi->execute([$id]);
$disposisi = $disposisi->fetchAll();

include '../templates/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-file-alt"></i> Detail Surat Masuk</h1>
    <p>Informasi lengkap surat masuk</p>
</div>

<div class="detail-card">
    <div class="section-header">
        <h2>Informasi Surat</h2>
        <div class="flex gap-1">
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="edit.php?id=<?= $surat['id'] ?>" class="btn btn-sm btn-warning">
                    <i class="fas fa-edit"></i> Edit
                </a>
                <a href="../disposisi/tambah.php?surat_id=<?= $surat['id'] ?>" class="btn btn-sm btn-primary">
                    <i class="fas fa-share"></i> Buat Disposisi
                </a>
            <?php endif; ?>
            <a href="index.php" class="btn btn-sm btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>

    <div class="detail-grid">
        <div class="detail-label">Nomor Surat</div>
        <div class="detail-value"><?= $surat['nomor_surat'] ?></div>

        <div class="detail-label">Tanggal Surat</div>
        <div class="detail-value"><?= formatTanggal($surat['tanggal_surat']) ?></div>

        <div class="detail-label">Tanggal Diterima</div>
        <div class="detail-value"><?= formatTanggal($surat['tanggal_diterima']) ?></div>

        <div class="detail-label">Asal Surat</div>
        <div class="detail-value"><?= $surat['asal_surat'] ?></div>

        <div class="detail-label">Sifat Surat</div>
        <div class="detail-value">
            <span class="badge badge-<?= strtolower($surat['sifat']) ?>"><?= $surat['sifat'] ?></span>
        </div>

        <div class="detail-label">Perihal</div>
        <div class="detail-value"><?= nl2br($surat['perihal']) ?></div>

        <?php if ($surat['keterangan']): ?>
            <div class="detail-label">Keterangan</div>
            <div class="detail-value"><?= nl2br($surat['keterangan']) ?></div>
        <?php endif; ?>

        <div class="detail-label">Dibuat Oleh</div>
        <div class="detail-value"><?= $surat['nama_lengkap'] ?></div>

        <div class="detail-label">Dibuat Pada</div>
        <div class="detail-value"><?= date('d/m/Y H:i', strtotime($surat['created_at'])) ?> WIB</div>
    </div>

    <?php if ($surat['file_surat']): ?>
        <div class="file-preview">
            <h3><i class="fas fa-file"></i> File Surat</h3>
            <?php
            $fileExt = strtolower(pathinfo($surat['file_surat'], PATHINFO_EXTENSION));
            $filePath = UPLOAD_URL . $surat['file_surat'];
            ?>

            <?php if ($fileExt === 'pdf'): ?>
                <iframe src="<?= $filePath ?>" type="application/pdf"></iframe>
            <?php else: ?>
                <img src="<?= $filePath ?>" alt="File Surat">
            <?php endif; ?>

            <div class="mt-2">
                <a href="<?= $filePath ?>" target="_blank" class="btn btn-sm btn-primary">
                    <i class="fas fa-download"></i> Download File
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Disposisi -->
<?php if (count($disposisi) > 0): ?>
    <div class="content-section">
        <div class="section-header">
            <h2><i class="fas fa-exchange-alt"></i> Riwayat Disposisi</h2>
        </div>

        <?php foreach ($disposisi as $disp): ?>
            <div class="detail-card" style="margin-bottom: 1rem;">
                <div class="detail-grid">
                    <div class="detail-label">Tujuan</div>
                    <div class="detail-value"><?= $disp['tujuan_nama'] ?></div>

                    <div class="detail-label">Isi Disposisi</div>
                    <div class="detail-value"><?= nl2br($disp['isi_disposisi']) ?></div>

                    <?php if ($disp['catatan_pimpinan']): ?>
                        <div class="detail-label">Catatan Pimpinan</div>
                        <div class="detail-value"><?= nl2br($disp['catatan_pimpinan']) ?></div>
                    <?php endif; ?>

                    <div class="detail-label">Status</div>
                    <div class="detail-value">
                        <span class="badge badge-status-<?= strtolower($disp['status']) ?>"><?= $disp['status'] ?></span>
                    </div>

                    <div class="detail-label">Tanggal Disposisi</div>
                    <div class="detail-value"><?= date('d/m/Y H:i', strtotime($disp['tanggal_disposisi'])) ?> WIB</div>

                    <div class="detail-label">Dibuat Oleh</div>
                    <div class="detail-value"><?= $disp['pembuat_nama'] ?></div>
                </div>

                <?php if ($_SESSION['role'] === 'pimpinan' && $_SESSION['user_id'] == $disp['tujuan_disposisi']): ?>
                    <div class="mt-2">
                        <a href="../disposisi/detail.php?id=<?= $disp['id'] ?>" class="btn btn-sm btn-primary">
                            <i class="fas fa-edit"></i> Kelola Disposisi
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include '../templates/footer.php'; ?>