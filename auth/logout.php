<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (isLoggedIn()) {
    logAktivitas($_SESSION['user_id'], 'Logout dari sistem');
}

session_destroy();
redirect('auth/login.php');
