<?php

require_once '../config/config.php';
require_once '../config/database.php';
$pageTitle = 'Tambah Surat Masuk -' . APP_NAME;
requireAdmin();

$db = Database::getInstance()->getConnection();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nomor_surat = sanitize($_POST['nomor_surat']);
    $tanggal_surat = sanitize($_POST['tanggal_surat']);
    $tanggal_diterima = sanitize($_POST['tanggal_diterima']);
    $asal_surat = sanitize($_POST['asal_surat']);
    $perihal = sanitize($_POST['perihal']);
    $sifat = sanitize($_POST['sifat']);
    $keterangan = sanitize($_POST['keterangan']);

    // Validasi
    if (empty($nomor_surat) || empty($tanggal_surat) || empty($tanggal_diterima) || empty($asal_surat) || empty($perihal)) {
        $error = 'Semua field wajib diisi kecuali file dan keterangan';
    } else {
        // Upload file jika ada
        $fileName = null;
        if (isset($_FILES['file_surat']) && $_FILES['file_surat']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadFile($_FILES['file_surat'], 'surat_masuk');
            if ($uploadResult['success']) {
                $fileName = $uploadResult['filename'];
            } else {
                $error = $uploadResult['message'];
            }
        }

        if (empty($error)) {
            try {
                $stmt = $db->prepare("
                    INSERT INTO surat_masuk 
                    (nomor_surat, tanggal_surat, tanggal_diterima, asal_surat, perihal, sifat, file_surat, keterangan, user_id)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $nomor_surat,
                    $tanggal_surat,
                    $tanggal_diterima,
                    $asal_surat,
                    $perihal,
                    $sifat,
                    $fileName,
                    $keterangan,
                    $_SESSION['user_id']
                ]);

                logAktivitas($_SESSION['user_id'], "Menambah surat masuk: $nomor_surat");

                redirect('surat-masuk/index.php?success=add');
            } catch (PDOException $e) {
                $error = 'Gagal menyimpan data: ' . $e->getMessage();
                if ($fileName) deleteFile($fileName);
            }
        }
    }
}

include '../templates/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-plus-circle"></i> Tambah Surat Masuk</h1>
    <p>Tambahkan data surat masuk baru</p>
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
                <input type="text" id="nomor_surat" name="nomor_surat" class="form-control"
                    placeholder="Contoh: 001/UN/2026" required
                    value="<?= $_POST['nomor_surat'] ?? '' ?>">
            </div>

            <div class="form-group">
                <label for="tanggal_surat">
                    <i class="fas fa-calendar"></i> Tanggal Surat *
                </label>
                <input type="date" id="tanggal_surat" name="tanggal_surat" class="form-control" required
                    value="<?= $_POST['tanggal_surat'] ?? '' ?>">
            </div>

            <div class="form-group">
                <label for="tanggal_diterima">
                    <i class="fas fa-calendar-check"></i> Tanggal Diterima *
                </label>
                <input type="date" id="tanggal_diterima" name="tanggal_diterima" class="form-control" required
                    value="<?= $_POST['tanggal_diterima'] ?? date('Y-m-d') ?>">
            </div>

            <div class="form-group">
                <label for="sifat">
                    <i class="fas fa-flag"></i> Sifat Surat *
                </label>
                <select id="sifat" name="sifat" class="form-control" required>
                    <option value="Biasa" <?= ($_POST['sifat'] ?? '') === 'Biasa' ? 'selected' : '' ?>>Biasa</option>
                    <option value="Penting" <?= ($_POST['sifat'] ?? '') === 'Penting' ? 'selected' : '' ?>>Penting</option>
                    <option value="Rahasia" <?= ($_POST['sifat'] ?? '') === 'Rahasia' ? 'selected' : '' ?>>Rahasia</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="asal_surat">
                <i class="fas fa-building"></i> Asal Surat *
            </label>
            <input type="text" id="asal_surat" name="asal_surat" class="form-control"
                placeholder="Contoh: Dinas Pendidikan Provinsi Jawa Barat" required
                value="<?= $_POST['asal_surat'] ?? '' ?>">
        </div>

        <div class="form-group">
            <label for="perihal">
                <i class="fas fa-file-alt"></i> Perihal *
            </label>
            <textarea id="perihal" name="perihal" class="form-control" rows="3"
                placeholder="Isi perihal surat..." required><?= $_POST['perihal'] ?? '' ?></textarea>
        </div>

        <div class="form-group">
            <label for="keterangan">
                <i class="fas fa-sticky-note"></i> Keterangan
            </label>
            <textarea id="keterangan" name="keterangan" class="form-control" rows="2"
                placeholder="Keterangan tambahan (opsional)"><?= $_POST['keterangan'] ?? '' ?></textarea>
        </div>

        <div class="form-group">
            <label for="file_surat">
                <i class="fas fa-paperclip"></i> File Surat (PDF/JPG/PNG, Max 5MB)
            </label>
            <input type="file" id="file_surat" name="file_surat" class="form-control"
                accept=".pdf,.jpg,.jpeg,.png">
        </div>

        <div class="flex gap-2">
            <button type="submit" class="btn btn-success">
                <i class="fas fa-save"></i> Simpan
            </button>
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </form>
</div>

<?php include '../templates/footer.php'; ?>