<?php

require_once '../config/config.php';
require_once '../config/database.php';
$pageTitle = 'Edit Surat Keluar - ' . APP_NAME;
requireAdmin();

$db = Database::getInstance()->getConnection();
$error = '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get data
$stmt = $db->prepare("SELECT * FROM surat_keluar WHERE id = ?");
$stmt->execute([$id]);
$surat = $stmt->fetch();

if (!$surat) {
    redirect('surat-keluar/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomor_surat = sanitize($_POST['nomor_surat']);
    $tanggal_surat = sanitize($_POST['tanggal_surat']);
    $tujuan_surat = sanitize($_POST['tujuan_surat']);
    $perihal = sanitize($_POST['perihal']);
    $penandatangan = sanitize($_POST['penandatangan']);
    $keterangan = sanitize($_POST['keterangan']);

    if (empty($nomor_surat) || empty($tanggal_surat) || empty($tujuan_surat) || empty($perihal) || empty($penandatangan)) {
        $error = 'Semua field wajib diisi kecuali file dan keterangan';
    } else {
        $fileName = $surat['file_surat'];

        // Upload file baru jika ada
        if (isset($_FILES['file_surat']) && $_FILES['file_surat']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadFile($_FILES['file_surat'], 'surat_keluar');
            if ($uploadResult['success']) {
                // Hapus file lama
                if ($fileName) deleteFile($fileName);
                $fileName = $uploadResult['filename'];
            } else {
                $error = $uploadResult['message'];
            }
        }

        if (empty($error)) {
            try {
                $stmt = $db->prepare("
                    UPDATE surat_keluar SET
                    nomor_surat = ?, tanggal_surat = ?, tujuan_surat = ?, 
                    perihal = ?, penandatangan = ?, file_surat = ?, keterangan = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $nomor_surat,
                    $tanggal_surat,
                    $tujuan_surat,
                    $perihal,
                    $penandatangan,
                    $fileName,
                    $keterangan,
                    $id
                ]);

                logAktivitas($_SESSION['user_id'], "Mengupdate surat keluar: $nomor_surat");

                redirect('surat-keluar/index.php?success=edit');
            } catch (PDOException $e) {
                $error = 'Gagal mengupdate data: ' . $e->getMessage();
            }
        }
    }
} else {
    // Pre-fill form
    $_POST = $surat;
}

include '../templates/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-edit"></i> Edit Surat Keluar</h1>
    <p>Update data surat keluar</p>
</div>

<div class="content-section">
    <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= $error ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-grid">
            <div class="form-group">
                <label for="nomor_surat">
                    <i class="fas fa-hashtag"></i> Nomor Surat *
                </label>
                <input type="text" id="nomor_surat" name="nomor_surat" class="form-control" required
                    value="<?= $_POST['nomor_surat'] ?? '' ?>">
            </div>

            <div class="form-group">
                <label for="tanggal_surat">
                    <i class="fas fa-calendar"></i> Tanggal Surat *
                </label>
                <input type="date" id="tanggal_surat" name="tanggal_surat" class="form-control" required
                    value="<?= $_POST['tanggal_surat'] ?? '' ?>">
            </div>
        </div>

        <div class="form-group">
            <label for="tujuan_surat">
                <i class="fas fa-building"></i> Tujuan Surat *
            </label>
            <input type="text" id="tujuan_surat" name="tujuan_surat" class="form-control" required
                value="<?= $_POST['tujuan_surat'] ?? '' ?>">
        </div>

        <div class="form-group">
            <label for="perihal">
                <i class="fas fa-file-alt"></i> Perihal *
            </label>
            <textarea id="perihal" name="perihal" class="form-control" rows="3" required><?= $_POST['perihal'] ?? '' ?></textarea>
        </div>

        <div class="form-group">
            <label for="penandatangan">
                <i class="fas fa-user-tie"></i> Penandatangan *
            </label>
            <input type="text" id="penandatangan" name="penandatangan" class="form-control" required
                value="<?= $_POST['penandatangan'] ?? '' ?>">
        </div>

        <div class="form-group">
            <label for="keterangan">
                <i class="fas fa-sticky-note"></i> Keterangan
            </label>
            <textarea id="keterangan" name="keterangan" class="form-control" rows="2"><?= $_POST['keterangan'] ?? '' ?></textarea>
        </div>

        <div class="form-group">
            <label for="file_surat">
                <i class="fas fa-paperclip"></i> File Surat (PDF/JPG/PNG, Max 5MB)
            </label>
            <?php if ($surat['file_surat']): ?>
                <p style="color: var(--success); font-size: 0.875rem; margin-bottom: 0.5rem;">
                    <i class="fas fa-check-circle"></i> File saat ini: <?= $surat['file_surat'] ?>
                </p>
            <?php endif; ?>
            <input type="file" id="file_surat" name="file_surat" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
            <small style="color: var(--text-muted);">Kosongkan jika tidak ingin mengubah file</small>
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