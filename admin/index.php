<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_admin();

$total_bus = (int)$conn->query('SELECT COUNT(*) AS jml FROM buses')->fetch_assoc()['jml'];
$total_jadwal = (int)$conn->query('SELECT COUNT(*) AS jml FROM schedules')->fetch_assoc()['jml'];
$total_user = (int)$conn->query("SELECT COUNT(*) AS jml FROM users WHERE role = 'user'")->fetch_assoc()['jml'];

$stats = $conn->query("
    SELECT
        COUNT(*) AS total_pesanan,
        COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS total_pending,
        COALESCE(SUM(CASE WHEN status = 'menunggu_verifikasi' THEN 1 ELSE 0 END), 0) AS total_verifikasi,
        COALESCE(SUM(CASE WHEN status = 'lunas' THEN 1 ELSE 0 END), 0) AS total_lunas,
        COALESCE(SUM(CASE WHEN status = 'batal' THEN 1 ELSE 0 END), 0) AS total_batal,
        COALESCE(SUM(CASE WHEN status = 'lunas' THEN total_harga ELSE 0 END), 0) AS total_omzet
    FROM bookings
")->fetch_assoc();

$recent_bookings = $conn->query("
    SELECT
        bk.id,
        bk.kode_booking,
        bk.jumlah_kursi,
        bk.total_harga,
        bk.status,
        bk.created_at,
        u.nama AS nama_penumpang,
        s.kota_asal,
        s.kota_tujuan,
        s.tgl_berangkat
    FROM bookings bk
    JOIN users u ON bk.user_id = u.id
    JOIN schedules s ON bk.schedule_id = s.id
    ORDER BY bk.created_at DESC
    LIMIT 5
")->fetch_all(MYSQLI_ASSOC);

$label_status = [
    'pending' => 'Menunggu Bayar',
    'menunggu_verifikasi' => 'Menunggu Verifikasi',
    'lunas' => 'Lunas',
    'batal' => 'Dibatalkan',
];

$page_title = 'Dashboard Admin - TiketBus Online';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="page-title">
        <h1>Panel Admin</h1>
        <p>Pantau armada, jadwal keberangkatan, pesanan tiket, dan total omzet.</p>
    </div>

    <?php require_once __DIR__ . '/../includes/admin_nav.php'; ?>

    <section class="section" style="padding-top: 0;">
        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-label">Total Omzet (Lunas)</div>
                <div class="stat-value stat-success">Rp <?= number_format((int)$stats['total_omzet'], 0, ',', '.') ?></div>
                <div class="stat-sub"><?= (int)$stats['total_lunas'] ?> pesanan lunas</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Perlu Diproses</div>
                <div class="stat-value stat-warning"><?= (int)$stats['total_pending'] + (int)$stats['total_verifikasi'] ?></div>
                <div class="stat-sub">
                    <?= (int)$stats['total_pending'] ?> pending &bull;
                    <?= (int)$stats['total_verifikasi'] ?> verifikasi
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Total Pesanan</div>
                <div class="stat-value stat-primary"><?= (int)$stats['total_pesanan'] ?></div>
                <div class="stat-sub"><?= (int)$stats['total_batal'] ?> dibatalkan</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Master Data</div>
                <div class="stat-value"><?= $total_bus ?> Bus</div>
                <div class="stat-sub"><?= $total_jadwal ?> jadwal &bull; <?= $total_user ?> penumpang</div>
            </div>
        </div>

        <div class="card">
            <div class="section-header" style="margin-bottom: 14px;">
                <h2 style="font-size: 1.15rem;">5 Pesanan Terbaru</h2>
                <a href="<?= BASE_URL ?>admin/bookings.php" class="btn btn-outline btn-sm">Lihat Semua Pesanan</a>
            </div>

            <?php if (empty($recent_bookings)): ?>
                <p class="text-muted">Belum ada pesanan masuk.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Kode Booking</th>
                                <th>Penumpang</th>
                                <th>Rute &amp; Tanggal</th>
                                <th>Kursi</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_bookings as $row): ?>
                                <tr>
                                    <td><span class="booking-code"><?= htmlspecialchars($row['kode_booking'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><?= htmlspecialchars($row['nama_penumpang'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td>
                                        <?= htmlspecialchars($row['kota_asal'], ENT_QUOTES, 'UTF-8') ?> &rarr;
                                        <?= htmlspecialchars($row['kota_tujuan'], ENT_QUOTES, 'UTF-8') ?>
                                        <div class="text-muted"><?= date('d M Y', strtotime($row['tgl_berangkat'])) ?></div>
                                    </td>
                                    <td><?= (int)$row['jumlah_kursi'] ?></td>
                                    <td><strong>Rp <?= number_format((int)$row['total_harga'], 0, ',', '.') ?></strong></td>
                                    <td>
                                        <span class="badge status-<?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($label_status[$row['status']] ?? $row['status'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="<?= BASE_URL ?>cetak_tiket.php?id=<?= (int)$row['id'] ?>" target="_blank" class="btn btn-outline btn-xs">
                                            E-Ticket
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>