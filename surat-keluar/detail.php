<?php
$pageTitle = 'Detail Surat Keluar - ' . APP_NAME;
require_once '../config/config.php';
require_once '../config/database.php';

requireLogin();

$db = Database::getInstance()->getConnection();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get surat data
$stmt = $db->prepare("
    SELECT sk.*, u.nama_lengkap
    FROM surat_keluar sk
    LEFT JOIN users u ON sk.user_id = u.id
    WHERE sk.id = ?
");
$stmt->execute([$id]);
$surat = $stmt->fetch();

if (!$surat) {
    redirect('surat-keluar/index.php');
}

include '../templates/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-paper-plane"></i> Detail Surat Keluar</h1>
    <p>Informasi lengkap surat keluar</p>
</div>

<div class="detail-card">
    <div class="section-header">
        <h2>Informasi Surat</h2>
        <div class="flex gap-1">
            <?php if ($_SESSION['role'] === 'admin'): ?>
                <a href="edit.php?id=<?= $surat['id'] ?>" class="btn btn-sm btn-warning">
                    <i class="fas fa-edit"></i> Edit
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

        <div class="detail-label">Tujuan Surat</div>
        <div class="detail-value"><?= $surat['tujuan_surat'] ?></div>

        <div class="detail-label">Perihal</div>
        <div class="detail-value"><?= nl2br($surat['perihal']) ?></div>

        <div class="detail-label">Penandatangan</div>
        <div class="detail-value"><?= $surat['penandatangan'] ?></div>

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

<?php include '../templates/footer.php'; ?>