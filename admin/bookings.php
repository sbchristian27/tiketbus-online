<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_admin();

$pesan_sukses = '';
$pesan_error = '';
$status_whitelist = ['pending', 'menunggu_verifikasi', 'lunas', 'batal'];

$filter_status = trim($_GET['status'] ?? '');
if (!in_array($filter_status, $status_whitelist, true)) {
    $filter_status = '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
    $status_baru = trim($_POST['status_baru'] ?? '');

    if ($booking_id && in_array($status_baru, ['lunas', 'batal'], true)) {
        if ($status_baru === 'lunas') {
            $stmt = $conn->prepare("
                UPDATE bookings
                SET status = 'lunas'
                WHERE id = ? AND status IN ('pending', 'menunggu_verifikasi')
            ");
        } else {
            $stmt = $conn->prepare("
                UPDATE bookings
                SET status = 'batal'
                WHERE id = ? AND status IN ('pending', 'menunggu_verifikasi', 'lunas')
            ");
        }
        $stmt->bind_param('i', $booking_id);
        $stmt->execute();
        $berubah = $stmt->affected_rows;
        $stmt->close();

        if ($berubah > 0) {
            $pesan_sukses = ($status_baru === 'lunas')
                ? 'Pesanan berhasil ditandai LUNAS. E-ticket penumpang kini sah.'
                : 'Pesanan berhasil dibatalkan. Kursi otomatis kembali tersedia di jadwal.';
        } else {
            $pesan_error = 'Status pesanan tidak bisa diubah (mungkin sudah berstatus sama atau sudah dibatalkan).';
        }
    } else {
        $pesan_error = 'Permintaan perubahan status tidak valid.';
    }
}

$sql = "
    SELECT
        bk.id,
        bk.kode_booking,
        bk.jumlah_kursi,
        bk.nomor_kursi,
        bk.total_harga,
        bk.status,
        bk.bukti_bayar,
        bk.created_at,
        u.nama AS nama_penumpang,
        u.no_hp,
        s.kota_asal,
        s.kota_tujuan,
        s.tgl_berangkat,
        s.jam_berangkat,
        b.nama_po,
        b.kode_bus
    FROM bookings bk
    JOIN users u ON bk.user_id = u.id
    JOIN schedules s ON bk.schedule_id = s.id
    JOIN buses b ON s.bus_id = b.id
";

if ($filter_status !== '') {
    $sql .= ' WHERE bk.status = ?';
}
$sql .= ' ORDER BY bk.created_at DESC';

$stmt = $conn->prepare($sql);
if ($filter_status !== '') {
    $stmt->bind_param('s', $filter_status);
}
$stmt->execute();
$bookings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$label_status = [
    'pending' => 'Menunggu Bayar',
    'menunggu_verifikasi' => 'Menunggu Verifikasi',
    'lunas' => 'Lunas',
    'batal' => 'Dibatalkan',
];

$page_title = 'Kelola Pesanan - Panel Admin';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="page-title">
        <h1>Kelola Semua Pesanan</h1>
        <p>Verifikasi pembayaran dan perbarui status tiket penumpang.</p>
    </div>

    <?php require_once __DIR__ . '/../includes/admin_nav.php'; ?>

    <section class="section" style="padding-top: 0;">
        <?php if ($pesan_sukses !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($pesan_sukses, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($pesan_error !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($pesan_error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="filter-pills">
            <a href="<?= BASE_URL ?>admin/bookings.php" class="pill <?= $filter_status === '' ? 'active' : '' ?>">Semua</a>
            <?php foreach ($label_status as $key => $text): ?>
                <a href="<?= BASE_URL ?>admin/bookings.php?status=<?= $key ?>" class="pill <?= $filter_status === $key ? 'active' : '' ?>">
                    <?= htmlspecialchars($text, ENT_QUOTES, 'UTF-8') ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="card">
            <?php if (empty($bookings)): ?>
                <p class="text-muted">Tidak ada pesanan untuk filter ini.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Kode &amp; Waktu</th>
                                <th>Penumpang</th>
                                <th>Rute &amp; Armada</th>
                                <th>Kursi</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($bookings as $bk): ?>
                                <?php $action_url = BASE_URL . 'admin/bookings.php' . ($filter_status !== '' ? '?status=' . urlencode($filter_status) : ''); ?>
                                <tr>
                                    <td>
                                        <span class="booking-code"><?= htmlspecialchars($bk['kode_booking'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <div class="text-muted"><?= date('d M Y H:i', strtotime($bk['created_at'])) ?></div>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($bk['nama_penumpang'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <div class="text-muted"><?= htmlspecialchars($bk['no_hp'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($bk['kota_asal'], ENT_QUOTES, 'UTF-8') ?> &rarr;
                                        <?= htmlspecialchars($bk['kota_tujuan'], ENT_QUOTES, 'UTF-8') ?>
                                        <div class="text-muted">
                                            <?= htmlspecialchars($bk['nama_po'] . ' (' . $bk['kode_bus'] . ')', ENT_QUOTES, 'UTF-8') ?> &bull;
                                            <?= date('d M Y', strtotime($bk['tgl_berangkat'])) ?> <?= substr($bk['jam_berangkat'], 0, 5) ?>
                                        </div>
                                    </td>
                                    <td>
                                        <?= (int)$bk['jumlah_kursi'] ?>
                                        <?php if (!empty($bk['nomor_kursi'])): ?>
                                            <div class="text-muted"><?= htmlspecialchars($bk['nomor_kursi'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong>Rp <?= number_format((int)$bk['total_harga'], 0, ',', '.') ?></strong></td>
                                    <td>
                                        <span class="badge status-<?= htmlspecialchars($bk['status'], ENT_QUOTES, 'UTF-8') ?>">
                                            <?= htmlspecialchars($label_status[$bk['status']] ?? $bk['status'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <?php if (!empty($bk['bukti_bayar'])): ?>
                                            <div>
                                                <a href="<?= BASE_URL ?>uploads/<?= rawurlencode(basename($bk['bukti_bayar'])) ?>"
                                                   target="_blank" class="proof-link">
                                                    Lihat Bukti
                                                </a>
                                            </div>
                                        <?php elseif ($bk['status'] === 'pending'): ?>
                                            <div class="text-muted">Belum upload</div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="inline-actions">
                                            <a href="<?= BASE_URL ?>cetak_tiket.php?id=<?= (int)$bk['id'] ?>" target="_blank" class="btn btn-outline btn-xs">
                                                E-Ticket
                                            </a>

                                            <?php if ($bk['status'] === 'pending' || $bk['status'] === 'menunggu_verifikasi'): ?>
                                                <form method="POST" action="<?= htmlspecialchars($action_url, ENT_QUOTES, 'UTF-8') ?>">
                                                    <input type="hidden" name="booking_id" value="<?= (int)$bk['id'] ?>">
                                                    <input type="hidden" name="status_baru" value="lunas">
                                                    <button type="submit" class="btn btn-success btn-xs">Set Lunas</button>
                                                </form>
                                            <?php endif; ?>

                                            <?php if ($bk['status'] !== 'batal'): ?>
                                                <form method="POST" action="<?= htmlspecialchars($action_url, ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('Batalkan pesanan ini?');">
                                                    <input type="hidden" name="booking_id" value="<?= (int)$bk['id'] ?>">
                                                    <input type="hidden" name="status_baru" value="batal">
                                                    <button type="submit" class="btn btn-danger btn-xs">Batal</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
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