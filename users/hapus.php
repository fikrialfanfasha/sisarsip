<?php
require_once '../config/config.php';
require_once '../config/database.php';

requireAdmin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Tidak bisa hapus diri sendiri
if ($id > 0 && $id != $_SESSION['user_id']) {
    $db = Database::getInstance()->getConnection();

    // Get username
    $stmt = $db->prepare("SELECT username FROM users WHERE id = ?");
    $stmt->execute([$id]);
    $user = $stmt->fetch();

    if ($user) {
        // Delete user
        $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
        $stmt->execute([$id]);

        logAktivitas($_SESSION['user_id'], "Menghapus pengguna: " . $user['username']);
    }
}

redirect('users/index.php?success=delete');
