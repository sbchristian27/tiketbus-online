<?php
$page_title = $page_title ?? 'TiketBus Online';
$is_logged_in = isset($_SESSION['user_id']);
$is_admin = ($is_logged_in && ($_SESSION['role'] ?? '') === 'admin');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= BASE_URL ?>assets/css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container nav-inner">
            <a href="<?= BASE_URL ?>index.php" class="brand">Tiket<span>Bus</span></a>
            <nav class="nav-links">
                <a href="<?= BASE_URL ?>index.php">Beranda</a>
                <a href="<?= BASE_URL ?>jadwal.php">Cari Jadwal</a>
                <?php if ($is_logged_in): ?>
                    <a href="<?= BASE_URL ?>tiket_saya.php">Tiket Saya</a>
                    <?php if ($is_admin): ?>
                        <a href="<?= BASE_URL ?>admin/index.php" class="nav-admin">Panel Admin</a>
                    <?php endif; ?>
                    <span class="nav-user">Halo, <?= htmlspecialchars($_SESSION['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                    <a href="<?= BASE_URL ?>logout.php" class="btn btn-outline btn-sm">Logout</a>
                <?php else: ?>
                    <a href="<?= BASE_URL ?>login.php">Login</a>
                    <a href="<?= BASE_URL ?>register.php" class="btn btn-primary btn-sm">Daftar</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="main-content">