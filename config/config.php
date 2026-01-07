<?php

date_default_timezone_set('Asia/Jakarta');

define('BASE_URL', 'http://localhost/arsip-surat/');

define('UPLOAD_PATH', __DIR__ . '/../uploads/');
define('UPLOAD_URL', BASE_URL . 'uploads/');

define('MAX_FILE_SIZE', 5 * 1024 * 1024);

define('ALLOWED_EXTENSIONS', ['pdf', 'jpg', 'jpeg', 'png']);

define('APP_NAME', 'Sistem Pengarsipan Surat');
define('SCHOOL_NAME', 'SMKN 1 Maja');

ini_set('session.cookie_httponly', 1);
ini_set('session.use_only_cookies', 1);
ini_set('session.cookie_secure', 0); // Set 1 jika menggunakan HTTPS

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function sanitize($data)
{
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

function redirect($url)
{
    header("Location: " . BASE_URL . $url);
    exit();
}

function isLoggedIn()
{
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function requireLogin()
{
    if (!isLoggedIn()) {
        redirect('auth/login.php');
    }
}

function requireAdmin()
{
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        redirect('index.php');
    }
}

function formatTanggal($tanggal)
{
    $bulan = [
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    ];

    $split = explode('-', $tanggal);
    return $split[2] . ' ' . $bulan[(int)$split[1]] . ' ' . $split[0];
}

function logAktivitas($userId, $aktivitas)
{
    $db = Database::getInstance()->getConnection();
    $ip = $_SERVER['REMOTE_ADDR'];

    $stmt = $db->prepare("INSERT INTO log_aktivitas (user_id, aktivitas, ip_address) VALUES (?, ?, ?)");
    $stmt->execute([$userId, $aktivitas, $ip]);
}

function uploadFile($file, $prefix = '')
{
    // Validasi file
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'Error upload file'];
    }

    if ($file['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => 'Ukuran file terlalu besar (max 5MB)'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ALLOWED_EXTENSIONS)) {
        return ['success' => false, 'message' => 'Format file tidak diizinkan'];
    }

    // Generate nama file unik
    $fileName = $prefix . '_' . time() . '_' . uniqid() . '.' . $ext;
    $uploadPath = UPLOAD_PATH . $fileName;

    // Buat folder jika belum ada
    if (!is_dir(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0755, true);
    }

    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        return ['success' => true, 'filename' => $fileName];
    }

    return ['success' => false, 'message' => 'Gagal menyimpan file'];
}

function deleteFile($filename)
{
    $filePath = UPLOAD_PATH . $filename;
    if (file_exists($filePath)) {
        unlink($filePath);
    }
}
