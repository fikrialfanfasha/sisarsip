<?php

require_once '../config/config.php';
require_once '../config/database.php';
$pageTitle = 'Detail Disposisi - ' . APP_NAME;
requireLogin();

$db = Database::getInstance()->getConnection();
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get disposisi data
$stmt = $db->prepare("
    SELECT d.*, sm.*, 
           u1.nama_lengkap as tujuan_nama, u1.jabatan as tujuan_jabatan,
           u2.nama_lengkap as pembuat_nama
    FROM disposisi d
    JOIN surat_masuk sm ON d.surat_masuk_id = sm.id
    JOIN users u1 ON d.tujuan_disposisi = u1.id
    JOIN users u2 ON d.dibuat_oleh = u2.id
    WHERE d.id = ?
");
$stmt->execute([$id]);
$disp = $stmt->fetch();

if (!$disp) {
    redirect('disposisi/index.php');
}

// Check access
if ($_SESSION['role'] === 'pimpinan' && $_SESSION['user_id'] != $disp['tujuan_disposisi']) {
    redirect('disposisi/index.php');
}

include '../templates/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-exchange-alt"></i> Detail Disposisi</h1>
    <p>Informasi lengkap disposisi surat</p>
</div>

<!-- Informasi Surat -->
<div class="detail-card">
    <div class="section-header">
        <h2>Informasi Surat Masuk</h2>
        <a href="../surat_masuk/detail.php?id=<?= $disp['surat_masuk_id'] ?>" class="btn btn-sm btn-primary">
            <i class="fas fa-eye"></i> Lihat Detail Surat
        </a>
    </div>

    <div class="detail-grid">
        <div class="detail-label">Nomor Surat</div>
        <div class="detail-value"><?= $disp['nomor_surat'] ?></div>

        <div class="detail-label">Tanggal Surat</div>
        <div class="detail-value"><?= formatTanggal($disp['tanggal_surat']) ?></div>

        <div class="detail-label">Asal Surat</div>
        <div class="detail-value"><?= $disp['asal_surat'] ?></div>

        <div class="detail-label">Perihal</div>
        <div class="detail-value"><?= nl2br($disp['perihal']) ?></div>

        <div class="detail-label">Sifat</div>
        <div class="detail-value">
            <span class="badge badge-<?= strtolower($disp['sifat']) ?>"><?= $disp['sifat'] ?></span>
        </div>
    </div>

    <?php if ($disp['file_surat']): ?>
        <div class="file-preview">
            <h3><i class="fas fa-file"></i> File Surat</h3>
            <?php
            $fileExt = strtolower(pathinfo($disp['file_surat'], PATHINFO_EXTENSION));
            $filePath = UPLOAD_URL . $disp['file_surat'];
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

<!-- Informasi Disposisi -->
<div class="detail-card">
    <div class="section-header">
        <h2>Informasi Disposisi</h2>
    </div>

    <div class="detail-grid">
        <div class="detail-label">Tujuan Disposisi</div>
        <div class="detail-value"><?= $disp['tujuan_nama'] ?> (<?= $disp['tujuan_jabatan'] ?>)</div>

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
</div>

<!-- Form Update Status (Hanya untuk Pimpinan yang menjadi tujuan) -->
<?php if ($_SESSION['role'] === 'pimpinan' && $_SESSION['user_id'] == $disp['tujuan_disposisi']): ?>
    <div class="content-section">
        <div class="section-header">
            <h2>Update Status Disposisi</h2>
        </div>

        <form method="POST" action="update_status.php">
            <input type="hidden" name="disposisi_id" value="<?= $disp['id'] ?>">

            <div class="form-group">
                <label for="status">
                    <i class="fas fa-tasks"></i> Status *
                </label>
                <select id="status" name="status" class="form-control" required>
                    <option value="Menunggu" <?= $disp['status'] === 'Menunggu' ? 'selected' : '' ?>>Menunggu</option>
                    <option value="Diproses" <?= $disp['status'] === 'Diproses' ? 'selected' : '' ?>>Diproses</option>
                    <option value="Selesai" <?= $disp['status'] === 'Selesai' ? 'selected' : '' ?>>Selesai</option>
                </select>
            </div>

            <div class="form-group">
                <label for="catatan_pimpinan">
                    <i class="fas fa-sticky-note"></i> Catatan Pimpinan
                </label>
                <textarea id="catatan_pimpinan" name="catatan_pimpinan" class="form-control" rows="4"
                    placeholder="Tambahkan catatan atau instruksi lanjutan..."><?= $disp['catatan_pimpinan'] ?></textarea>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-save"></i> Update Status
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </form>
    </div>
<?php else: ?>
    <div class="flex gap-2 mt-3">
        <a href="index.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>
<?php endif; ?>

<?php include '../templates/footer.php'; ?>