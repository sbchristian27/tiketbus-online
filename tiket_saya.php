<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth_check.php';

require_login();

$user_id = (int)$_SESSION['user_id'];

$pesan_sukses = $_SESSION['flash_sukses'] ?? '';
$pesan_error = $_SESSION['flash_error'] ?? '';
unset($_SESSION['flash_sukses'], $_SESSION['flash_error']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'batal') {
    $booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
    if ($booking_id) {
        $stmt = $conn->prepare("
            UPDATE bookings
            SET status = 'batal'
            WHERE id = ? AND user_id = ? AND status = 'pending'
        ");
        $stmt->bind_param('ii', $booking_id, $user_id);
        $stmt->execute();
        $terubah = $stmt->affected_rows;
        $stmt->close();

        if ($terubah > 0) {
            $pesan_sukses = 'Pesanan berhasil dibatalkan. Kursi otomatis dikembalikan ke jadwal.';
        } else {
            $pesan_error = 'Pesanan tidak dapat dibatalkan (mungkin sudah diproses atau tidak ditemukan).';
        }
    }
}

$kode_baru = trim($_GET['baru'] ?? '');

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
        s.kota_asal,
        s.kota_tujuan,
        s.tgl_berangkat,
        s.jam_berangkat,
        b.nama_po,
        b.kode_bus,
        b.kelas
    FROM bookings bk
    JOIN schedules s ON bk.schedule_id = s.id
    JOIN buses b ON s.bus_id = b.id
    WHERE bk.user_id = ?
    ORDER BY bk.created_at DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $user_id);
$stmt->execute();
$tickets = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$label_status = [
    'pending' => 'Menunggu Bayar',
    'menunggu_verifikasi' => 'Menunggu Verifikasi',
    'lunas' => 'Lunas',
    'batal' => 'Dibatalkan',
];

$page_title = 'Tiket Saya - TiketBus Online';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-title">
        <h1>Tiket &amp; Riwayat Pesanan</h1>
        <p>Kelola pesanan tiket bus dan unggah bukti transfer di sini.</p>
    </div>

    <section class="section" style="padding-top: 0;">
        <?php if ($kode_baru !== ''): ?>
            <div class="alert alert-success">
                Pesanan berhasil dibuat! Kode booking kamu:
                <strong><?= htmlspecialchars($kode_baru, ENT_QUOTES, 'UTF-8') ?></strong>.
                Silakan transfer simulasi dan unggah buktinya di bawah ini.
            </div>
        <?php endif; ?>

        <?php if ($pesan_sukses !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($pesan_sukses, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($pesan_error !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($pesan_error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if (empty($tickets)): ?>
            <div class="empty-state">
                <h3>Belum ada pesanan tiket</h3>
                <p>Yuk cari rute keberangkatan dan pesan tiket pertamamu!</p>
                <a href="<?= BASE_URL ?>jadwal.php" class="btn btn-primary btn-sm">Cari Jadwal</a>
            </div>
        <?php else: ?>
            <div class="ticket-list">
                <?php foreach ($tickets as $t): ?>
                    <?php
                    $status_key = $t['status'];
                    $status_text = $label_status[$status_key] ?? $status_key;
                    $nomor_kursi = ($t['nomor_kursi'] !== null && $t['nomor_kursi'] !== '')
                        ? $t['nomor_kursi']
                        : 'Acak / saat naik';
                    $punya_bukti = !empty($t['bukti_bayar']);
                    $bukti_url = $punya_bukti
                        ? BASE_URL . 'uploads/' . rawurlencode(basename($t['bukti_bayar']))
                        : '';
                    ?>
                    <article class="ticket-card">
                        <div class="ticket-top">
                            <span class="booking-code"><?= htmlspecialchars($t['kode_booking'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="badge status-<?= htmlspecialchars($status_key, ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($status_text, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <div class="ticket-body">
                            <div class="schedule-info">
                                <div class="po-line">
                                    <span class="po-name"><?= htmlspecialchars($t['nama_po'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="bus-code">(<?= htmlspecialchars($t['kode_bus'], ENT_QUOTES, 'UTF-8') ?> &bull; <?= htmlspecialchars($t['kelas'], ENT_QUOTES, 'UTF-8') ?>)</span>
                                </div>
                                <div class="route">
                                    <?= htmlspecialchars($t['kota_asal'], ENT_QUOTES, 'UTF-8') ?>
                                    <span class="route-arrow">&rarr;</span>
                                    <?= htmlspecialchars($t['kota_tujuan'], ENT_QUOTES, 'UTF-8') ?>
                                </div>
                                <div class="schedule-meta">
                                    <span>Berangkat: <?= date('d M Y', strtotime($t['tgl_berangkat'])) ?>, <?= substr($t['jam_berangkat'], 0, 5) ?> WIB</span>
                                    <span><?= (int)$t['jumlah_kursi'] ?> kursi (<?= htmlspecialchars($nomor_kursi, ENT_QUOTES, 'UTF-8') ?>)</span>
                                </div>
                            </div>

                            <div class="schedule-action">
                                <div class="price">Rp <?= number_format((int)$t['total_harga'], 0, ',', '.') ?></div>
                                <div class="price-unit">Dipesan <?= date('d M Y H:i', strtotime($t['created_at'])) ?></div>
                            </div>
                        </div>

                        <?php if ($status_key === 'pending'): ?>
                            <div class="payment-note">
                                <strong>Instruksi Transfer (Dummy):</strong> Transfer tepat sebesar
                                <strong>Rp <?= number_format((int)$t['total_harga'], 0, ',', '.') ?></strong>
                                ke Bank Simulasi <strong>1234-5678-90</strong> a.n. <strong>TiketBus Online</strong>
                                dengan berita <strong><?= htmlspecialchars($t['kode_booking'], ENT_QUOTES, 'UTF-8') ?></strong>,
                                lalu unggah foto buktinya di bawah ini.
                            </div>
                        <?php endif; ?>

                        <?php if ($status_key === 'pending' || $status_key === 'menunggu_verifikasi'): ?>
                            <form method="POST" action="<?= BASE_URL ?>upload_bukti.php" enctype="multipart/form-data" class="upload-box">
                                <input type="hidden" name="booking_id" value="<?= (int)$t['id'] ?>">
                                <label class="upload-label" for="bukti_<?= (int)$t['id'] ?>">
                                    <?= $punya_bukti ? 'Ganti Bukti Transfer (JPG/PNG/WEBP, maks. 2 MB)' : 'Upload Bukti Transfer (JPG/PNG/WEBP, maks. 2 MB)' ?>
                                </label>
                                <div class="upload-row">
                                    <input type="file" id="bukti_<?= (int)$t['id'] ?>" name="bukti_bayar"
                                           accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
                                    <button type="submit" class="btn btn-accent btn-sm">
                                        <?= $punya_bukti ? 'Unggah Ulang' : 'Kirim Bukti' ?>
                                    </button>
                                </div>
                            </form>
                        <?php endif; ?>

                        <div class="ticket-actions">
                            <a href="<?= BASE_URL ?>cetak_tiket.php?id=<?= (int)$t['id'] ?>" target="_blank" class="btn btn-primary btn-sm">
                                <?= $status_key === 'lunas' ? 'Cetak E-Ticket' : 'Lihat / Cetak Bukti' ?>
                            </a>

                            <?php if ($punya_bukti): ?>
                                <a href="<?= htmlspecialchars($bukti_url, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-outline btn-sm">
                                    Lihat Bukti Transfer
                                </a>
                            <?php endif; ?>

                            <?php if ($status_key === 'pending'): ?>
                                <form method="POST" action="" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');">
                                    <input type="hidden" name="aksi" value="batal">
                                    <input type="hidden" name="booking_id" value="<?= (int)$t['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Batalkan Pesanan</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>