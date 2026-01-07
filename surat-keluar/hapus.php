<?php
require_once '../config/config.php';
require_once '../config/database.php';

requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id > 0) {
    $db = Database::getInstance()->getConnection();

    // Get file name
    $stmt = $db->prepare("SELECT nomor_surat, file_surat FROM surat_keluar WHERE id = ?");
    $stmt->execute([$id]);
    $surat = $stmt->fetch();

    if ($surat) {
        // Delete file
        if ($surat['file_surat']) {
            deleteFile($surat['file_surat']);
        }

        // Delete record
        $stmt = $db->prepare("DELETE FROM surat_keluar WHERE id = ?");
        $stmt->execute([$id]);

        logAktivitas($_SESSION['user_id'], "Menghapus surat keluar: " . $surat['nomor_surat']);
    }
}

redirect('surat-keluar/index.php?success=delete');
