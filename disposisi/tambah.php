<?php

require_once '../config/config.php';
require_once '../config/database.php';
$pageTitle = 'Buat Disposisi - ' . APP_NAME;
requireAdmin();

$db = Database::getInstance()->getConnection();
$error = '';
$suratId = isset($_GET['surat_id']) ? (int)$_GET['surat_id'] : 0;

// Get surat data
$stmt = $db->prepare("SELECT * FROM surat_masuk WHERE id = ?");
$stmt->execute([$suratId]);
$surat = $stmt->fetch();

if (!$surat) {
    redirect('surat_masuk/index.php');
}

// Get daftar pimpinan
$pimpinan = $db->query("SELECT id, nama_lengkap, jabatan FROM users WHERE role = 'pimpinan' AND is_active = 1 ORDER BY nama_lengkap")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tujuan_disposisi = (int)$_POST['tujuan_disposisi'];
    $isi_disposisi = sanitize($_POST['isi_disposisi']);

    if (empty($tujuan_disposisi) || empty($isi_disposisi)) {
        $error = 'Tujuan disposisi dan isi disposisi wajib diisi';
    } else {
        try {
            $stmt = $db->prepare("
                INSERT INTO disposisi 
                (surat_masuk_id, tujuan_disposisi, isi_disposisi, dibuat_oleh)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->execute([
                $suratId,
                $tujuan_disposisi,
                $isi_disposisi,
                $_SESSION['user_id']
            ]);

            logAktivitas($_SESSION['user_id'], "Membuat disposisi untuk surat: " . $surat['nomor_surat']);

            redirect('disposisi/index.php?success=add');
        } catch (PDOException $e) {
            $error = 'Gagal membuat disposisi: ' . $e->getMessage();
        }
    }
}

include '../templates/header.php';
?>

<div class="page-header">
    <h1><i class="fas fa-share"></i> Buat Disposisi</h1>
    <p>Disposisi surat kepada pimpinan</p>
</div>

<div class="content-section">
    <div class="section-header">
        <h2>Informasi Surat</h2>
    </div>

    <div class="detail-grid">
        <div class="detail-label">Nomor Surat</div>
        <div class="detail-value"><?= $surat['nomor_surat'] ?></div>

        <div class="detail-label">Tanggal Surat</div>
        <div class="detail-value"><?= formatTanggal($surat['tanggal_surat']) ?></div>

        <div class="detail-label">Asal Surat</div>
        <div class="detail-value"><?= $surat['asal_surat'] ?></div>

        <div class="detail-label">Perihal</div>
        <div class="detail-value"><?= nl2br($surat['perihal']) ?></div>

        <div class="detail-label">Sifat</div>
        <div class="detail-value">
            <span class="badge badge-<?= strtolower($surat['sifat']) ?>"><?= $surat['sifat'] ?></span>
        </div>
    </div>
</div>

<div class="content-section">
    <div class="section-header">
        <h2>Form Disposisi</h2>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i>
            <?= $error ?>
        </div>
    <?php endif; ?>

    <?php if (count($pimpinan) === 0): ?>
        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle"></i>
            Tidak ada pimpinan yang aktif. Silakan tambahkan user dengan role pimpinan terlebih dahulu.
        </div>
    <?php else: ?>

        <form method="POST">
            <div class="form-group">
                <label for="tujuan_disposisi">
                    <i class="fas fa-user"></i> Tujuan Disposisi *
                </label>
                <select id="tujuan_disposisi" name="tujuan_disposisi" class="form-control" required>
                    <option value="">-- Pilih Pimpinan --</option>
                    <?php foreach ($pimpinan as $p): ?>
                        <option value="<?= $p['id'] ?>" <?= ($_POST['tujuan_disposisi'] ?? '') == $p['id'] ? 'selected' : '' ?>>
                            <?= $p['nama_lengkap'] ?> (<?= $p['jabatan'] ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="isi_disposisi">
                    <i class="fas fa-edit"></i> Isi Disposisi *
                </label>
                <textarea id="isi_disposisi" name="isi_disposisi" class="form-control" rows="5"
                    placeholder="Tuliskan instruksi disposisi..." required><?= $_POST['isi_disposisi'] ?? '' ?></textarea>
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn btn-success">
                    <i class="fas fa-paper-plane"></i> Kirim Disposisi
                </button>
                <a href="../surat_masuk/detail.php?id=<?= $suratId ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </form>

    <?php endif; ?>
</div>

<?php include '../templates/footer.php'; ?>