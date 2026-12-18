<?php
function require_login(): void
{
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE_URL . 'login.php');
        exit;
    }
}

function require_admin(): void
{
    require_login();
    if (($_SESSION['role'] ?? '') !== 'admin') {
        http_response_code(403);
        die('Akses ditolak. Halaman ini khusus admin. <a href="' . BASE_URL . 'index.php">Kembali ke Beranda</a>');
    }
}