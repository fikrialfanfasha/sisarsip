<?php
// Deteksi halaman aktif berdasarkan path
$current_page = $_SERVER['REQUEST_URI'];
$base_path = parse_url(BASE_URL, PHP_URL_PATH);

// Function untuk check apakah menu aktif
function isMenuActive($menu_path)
{
    global $current_page, $base_path;

    // Normalize paths
    $menu_path = rtrim($menu_path, '/');
    $current_clean = str_replace($base_path, '', $current_page);
    $current_clean = strtok($current_clean, '?'); // Remove query string

    // Check for exact match or subfolder
    if ($menu_path === '' || $menu_path === 'index.php') {
        // Dashboard - hanya aktif jika di root
        return ($current_clean === '' || $current_clean === '/' || $current_clean === 'index.php');
    } else {
        // Other pages - check if path starts with menu path
        return strpos($current_clean, $menu_path) === 0 || strpos($current_clean, '/' . $menu_path) === 0;
    }
}
// Function untuk format tanggal Indonesia dengan hari
function formatTanggalLengkap($date = null)
{
    $hari = [
        'Sunday' => 'Minggu',
        'Monday' => 'Senin',
        'Tuesday' => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday' => 'Kamis',
        'Friday' => 'Jumat',
        'Saturday' => 'Sabtu'
    ];

    $bulan = [
        'January' => 'Januari',
        'February' => 'Februari',
        'March' => 'Maret',
        'April' => 'April',
        'May' => 'Mei',
        'June' => 'Juni',
        'July' => 'Juli',
        'August' => 'Agustus',
        'September' => 'September',
        'October' => 'Oktober',
        'November' => 'November',
        'December' => 'Desember'
    ];

    $timestamp = $date ? strtotime($date) : time();
    $hari_eng = date('l', $timestamp);
    $bulan_eng = date('F', $timestamp);
    $tanggal = date('d', $timestamp);
    $tahun = date('Y', $timestamp);

    return $hari[$hari_eng] . ', ' . $tanggal . ' ' . $bulan[$bulan_eng] . ' ' . $tahun;
}

?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? APP_NAME ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <div class="app-container">
        <!-- Sidebar -->
        <aside class="sidebar" id="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <i class="fas fa-envelope-open-text"></i>
                    <span>Arsip Surat</span>
                </div>
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
            </div>

            <div class="sidebar-profile">
                <div class="profile-avatar">
                    <i class="fas fa-user-circle"></i>
                </div>
                <div class="profile-info">
                    <h4><?= $_SESSION['nama_lengkap'] ?></h4>
                    <p><?= $_SESSION['jabatan'] ?></p>
                    <span class="badge badge-<?= $_SESSION['role'] === 'admin' ? 'primary' : 'success' ?>">
                        <?= ucfirst($_SESSION['role']) ?>
                    </span>
                </div>
            </div>

            <nav class="sidebar-menu">
                <a href="<?= BASE_URL ?>index.php" class="menu-item <?= isMenuActive('') ? 'active' : '' ?>">
                    <i class="fas fa-chart-line"></i>
                    <span>Dashboard</span>
                </a>

                <a href="<?= BASE_URL ?>surat-masuk/" class="menu-item <?= isMenuActive('surat-masuk') ? 'active' : '' ?>">
                    <i class="fas fa-inbox"></i>
                    <span>Surat Masuk</span>
                </a>

                <a href="<?= BASE_URL ?>surat-keluar/" class="menu-item <?= isMenuActive('surat-keluar') ? 'active' : '' ?>">
                    <i class="fas fa-paper-plane"></i>
                    <span>Surat Keluar</span>
                </a>

                <a href="<?= BASE_URL ?>disposisi/" class="menu-item <?= isMenuActive('disposisi') ? 'active' : '' ?>">
                    <i class="fas fa-exchange-alt"></i>
                    <span>Disposisi</span>
                </a>

                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <div class="menu-divider"></div>

                    <a href="<?= BASE_URL ?>users/" class="menu-item <?= isMenuActive('users') ? 'active' : '' ?>">
                        <i class="fas fa-users"></i>
                        <span>Kelola Pengguna</span>
                    </a>
                <?php endif; ?>

                <div class="menu-divider"></div>

                <a href="<?= BASE_URL ?>auth/logout.php" class="menu-item" onclick="return confirm('Yakin ingin logout?')">
                    <i class="fas fa-sign-out-alt"></i>
                    <span>Logout</span>
                </a>
            </nav>
        </aside>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Topbar -->
            <header class="topbar">
                <button class="mobile-toggle" id="mobileToggle">
                    <i class="fas fa-bars"></i>
                </button>

                <div class="topbar-left">
                    <h2><?= SCHOOL_NAME ?></h2>
                </div>

                <div class="topbar-right">
                    <div class="topbar-item">
                        <i class="fas fa-calendar-alt"></i>
                        <span><?= formatTanggalLengkap() ?></span>
                    </div>

                    <div class="topbar-item">
                        <i class="fas fa-clock"></i>
                        <span id="currentTime"></span>
                    </div>
                </div>
            </header>

            <!-- Page Content -->
            <div class="page-content">