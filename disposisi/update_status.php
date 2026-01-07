<?php
require_once '../config/config.php';
require_once '../config/database.php';

requireLogin();

if ($_SESSION['role'] !== 'pimpinan') {
    redirect('disposisi/index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db = Database::getInstance()->getConnection();

    $disposisi_id = (int)$_POST['disposisi_id'];
    $status = sanitize($_POST['status']);
    $catatan_pimpinan = sanitize($_POST['catatan_pimpinan']);

    // Verify disposisi ownership
    $stmt = $db->prepare("SELECT * FROM disposisi WHERE id = ? AND tujuan_disposisi = ?");
    $stmt->execute([$disposisi_id, $_SESSION['user_id']]);
    $disp = $stmt->fetch();

    if ($disp) {
        try {
            $stmt = $db->prepare("
                UPDATE disposisi SET
                status = ?, catatan_pimpinan = ?
                WHERE id = ?
            ");

            $stmt->execute([$status, $catatan_pimpinan, $disposisi_id]);

            logAktivitas($_SESSION['user_id'], "Mengupdate status disposisi ID: $disposisi_id menjadi $status");

            redirect('disposisi/index.php?success=update');
        } catch (PDOException $e) {
            redirect('disposisi/detail.php?id=' . $disposisi_id . '&error=update');
        }
    }
}

redirect('disposisi/index.php');
