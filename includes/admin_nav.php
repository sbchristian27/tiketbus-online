<?php
$current_admin_page = basename($_SERVER['PHP_SELF']);
$admin_tabs = [
    'index.php' => 'Ringkasan',
    'buses.php' => 'Kelola Armada Bus',
    'schedules.php' => 'Kelola Jadwal',
    'bookings.php' => 'Kelola Pesanan',
];
?>
<nav class="admin-nav">
    <?php foreach ($admin_tabs as $file => $label): ?>
        <a href="<?= BASE_URL ?>admin/<?= $file ?>"
           class="admin-tab <?= $current_admin_page === $file ? 'active' : '' ?>">
            <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
        </a>
    <?php endforeach; ?>
</nav>