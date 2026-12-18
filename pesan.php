<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth_check.php';

require_login();

$schedule_id = filter_input(INPUT_GET, 'schedule_id', FILTER_VALIDATE_INT);
if (!$schedule_id) {
    $schedule_id = filter_input(INPUT_POST, 'schedule_id', FILTER_VALIDATE_INT);
}

$schedule = null;
$sisa_kursi = 0;

if ($schedule_id) {
    $sql_jadwal = "
        SELECT
            s.id,
            s.kota_asal,
            s.kota_tujuan,
            s.tgl_berangkat,
            s.jam_berangkat,
            s.harga,
            b.nama_po,
            b.kode_bus,
            b.kelas,
            b.kapasitas_kursi,
            COALESCE(SUM(bk.jumlah_kursi), 0) AS kursi_terpesan
        FROM schedules s
        JOIN buses b ON s.bus_id = b.id
        LEFT JOIN bookings bk ON bk.schedule_id = s.id AND bk.status <> 'batal'
        WHERE s.id = ?
        GROUP BY s.id, s.kota_asal, s.kota_tujuan, s.tgl_berangkat, s.jam_berangkat, s.harga, b.nama_po, b.kode_bus, b.kelas, b.kapasitas_kursi
    ";
    $stmt = $conn->prepare($sql_jadwal);
    $stmt->bind_param('i', $schedule_id);
    $stmt->execute();
    $schedule = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($schedule) {
        $sisa_kursi = max(0, (int)$schedule['kapasitas_kursi'] - (int)$schedule['kursi_terpesan']);
    }
}

$booking_error = '';
$jumlah_input = 1;
$kursi_input = '';

if ($schedule && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $parsed_jumlah = filter_input(INPUT_POST, 'jumlah_kursi', FILTER_VALIDATE_INT);
    $kursi_input = trim($_POST['nomor_kursi'] ?? '');

    if ($parsed_jumlah === false || $parsed_jumlah === null || $parsed_jumlah < 1) {
        $booking_error = 'Jumlah kursi harus berupa angka minimal 1.';
        $jumlah_input = 1;
    } elseif (strlen($kursi_input) > 100) {
        $booking_error = 'Nomor kursi maksimal 100 karakter.';
        $jumlah_input = $parsed_jumlah;
    } else {
        $jumlah_input = $parsed_jumlah;
        $sisa_terbaru = null;

        $conn->begin_transaction();
        try {
            // 1. Kunci baris jadwal agar tidak terjadi bentrok / overbooking
            $lock = $conn->prepare("
                SELECT s.id, s.harga, b.kapasitas_kursi
                FROM schedules s
                JOIN buses b ON s.bus_id = b.id
                WHERE s.id = ?
                FOR UPDATE
            ");
            $lock->bind_param('i', $schedule_id);
            $lock->execute();
            $locked_row = $lock->get_result()->fetch_assoc();
            $lock->close();

            if (!$locked_row) {
                throw new RuntimeException('Jadwal tidak ditemukan.');
            }

            // 2. Hitung ulang sisa kursi terbaru di dalam transaksi
            $cek = $conn->prepare("
                SELECT COALESCE(SUM(jumlah_kursi), 0) AS terpesan
                FROM bookings
                WHERE schedule_id = ? AND status <> 'batal'
            ");
            $cek->bind_param('i', $schedule_id);
            $cek->execute();
            $terpesan = (int)$cek->get_result()->fetch_assoc()['terpesan'];
            $cek->close();

            $sisa_terbaru = max(0, (int)$locked_row['kapasitas_kursi'] - $terpesan);

            if ($sisa_terbaru <= 0) {
                throw new RuntimeException('Maaf, kursi untuk jadwal ini baru saja penuh.');
            }
            if ($jumlah_input > $sisa_terbaru) {
                throw new RuntimeException("Sisa kursi hanya {$sisa_terbaru}. Kurangi jumlah kursi pesananmu.");
            }

            // 3. Hitung total harga wajib di server (ambil langsung dari DB)
            $total_harga = (int)$locked_row['harga'] * $jumlah_input;
            $user_id = (int)$_SESSION['user_id'];
            $nomor_kursi_db = ($kursi_input !== '') ? $kursi_input : null;

            // 4. Generate kode booking unik & simpan pesanan
            $kode_booking = 'BUS-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $ins = $conn->prepare("
                INSERT INTO bookings (kode_booking, user_id, schedule_id, jumlah_kursi, nomor_kursi, total_harga, status)
                VALUES (?, ?, ?, ?, ?, ?, 'pending')
            ");
            $ins->bind_param('siiisi', $kode_booking, $user_id, $schedule_id, $jumlah_input, $nomor_kursi_db, $total_harga);
            $ins->execute();
            $ins->close();

            $conn->commit();
            header('Location: ' . BASE_URL . 'tiket_saya.php?baru=' . urlencode($kode_booking));
            exit;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            $booking_error = 'Terjadi gangguan database saat menyimpan pesanan. Silakan coba lagi.';
        } catch (RuntimeException $e) {
            $conn->rollback();
            $booking_error = $e->getMessage();
            if ($sisa_terbaru !== null) {
                $sisa_kursi = $sisa_terbaru;
            }
        }
    }
}

$page_title = 'Pesan Tiket - TiketBus Online';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-title">
        <h1>Konfirmasi Pemesanan Tiket</h1>
        <p>Periksa detail perjalananmu sebelum membuat kode booking.</p>
    </div>

    <section class="section" style="padding-top: 0;">
        <?php if (!$schedule): ?>
            <div class="empty-state">
                <h3>Jadwal tidak ditemukan</h3>
                <p>Jadwal yang kamu pilih tidak valid atau sudah dihapus.</p>
                <a href="<?= BASE_URL ?>jadwal.php" class="btn btn-primary btn-sm">Cari Jadwal Lain</a>
            </div>
        <?php else: ?>
            <?php
            $kelas_slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $schedule['kelas']));
            $harga_satuan = (int)$schedule['harga'];
            $preview_total = $harga_satuan * max(1, (int)$jumlah_input);
            ?>

            <div class="booking-grid">
                <div class="card">
                    <div class="po-line">
                        <span class="po-name"><?= htmlspecialchars($schedule['nama_po'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="badge badge-<?= $kelas_slug ?>"><?= htmlspecialchars($schedule['kelas'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="route" style="margin-top: 8px;">
                        <?= htmlspecialchars($schedule['kota_asal'], ENT_QUOTES, 'UTF-8') ?>
                        <span class="route-arrow">&rarr;</span>
                        <?= htmlspecialchars($schedule['kota_tujuan'], ENT_QUOTES, 'UTF-8') ?>
                    </div>

                    <div class="summary-list">
                        <div class="summary-row">
                            <span class="summary-label">Kode Bus</span>
                            <strong><?= htmlspecialchars($schedule['kode_bus'], ENT_QUOTES, 'UTF-8') ?></strong>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Tanggal Berangkat</span>
                            <strong><?= date('d M Y', strtotime($schedule['tgl_berangkat'])) ?></strong>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Jam Berangkat</span>
                            <strong><?= substr($schedule['jam_berangkat'], 0, 5) ?> WIB</strong>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Harga per Kursi</span>
                            <strong>Rp <?= number_format($harga_satuan, 0, ',', '.') ?></strong>
                        </div>
                        <div class="summary-row">
                            <span class="summary-label">Sisa Kursi</span>
                            <strong class="<?= $sisa_kursi === 0 ? 'seat-full' : ($sisa_kursi <= 5 ? 'seat-low' : 'seat-ok') ?>">
                                <?= $sisa_kursi ?> / <?= (int)$schedule['kapasitas_kursi'] ?> kursi
                            </strong>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <h2>Data Pemesanan</h2>

                    <?php if ($booking_error !== ''): ?>
                        <div class="alert alert-danger" style="margin-top: 12px;">
                            <?= htmlspecialchars($booking_error, ENT_QUOTES, 'UTF-8') ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($sisa_kursi === 0): ?>
                        <div class="alert alert-danger" style="margin-top: 12px;">
                            Kursi untuk jadwal ini sudah penuh. Silakan pilih jadwal lain.
                        </div>
                        <a href="<?= BASE_URL ?>jadwal.php" class="btn btn-outline btn-sm">Kembali ke Jadwal</a>
                    <?php else: ?>
                        <form method="POST" action="<?= BASE_URL ?>pesan.php?schedule_id=<?= (int)$schedule['id'] ?>" class="form-stack">
                            <input type="hidden" name="schedule_id" value="<?= (int)$schedule['id'] ?>">

                            <div class="form-group">
                                <label for="jumlah_kursi">Jumlah Kursi</label>
                                <input type="number" id="jumlah_kursi" name="jumlah_kursi"
                                       min="1" max="<?= $sisa_kursi ?>"
                                       value="<?= (int)$jumlah_input ?>" required>
                                <span class="form-hint">Maksimal <?= $sisa_kursi ?> kursi tersedia.</span>
                            </div>

                            <div class="form-group">
                                <label for="nomor_kursi">Permintaan Nomor Kursi (Opsional)</label>
                                <input type="text" id="nomor_kursi" name="nomor_kursi"
                                       maxlength="100"
                                       value="<?= htmlspecialchars($kursi_input, ENT_QUOTES, 'UTF-8') ?>"
                                       placeholder="Contoh: 1A, 1B">
                                <span class="form-hint">Sementara ketik manual dulu (boleh dikosongkan).</span>
                            </div>

                            <div class="total-box">
                                <span class="total-label">Estimasi Total Bayar</span>
                                <span class="total-amount" id="total-preview">
                                    Rp <?= number_format($preview_total, 0, ',', '.') ?>
                                </span>
                            </div>

                            <button type="submit" class="btn btn-accent">Buat Pesanan Sekarang</button>
                            <a href="<?= BASE_URL ?>jadwal.php" class="btn btn-outline btn-sm">Batal &amp; Kembali</a>
                        </form>

                        <script>
                            (function () {
                                const inputJumlah = document.getElementById('jumlah_kursi');
                                const totalEl = document.getElementById('total-preview');
                                const hargaSatuan = <?= $harga_satuan ?>;

                                function updateTotal() {
                                    const qty = Math.max(1, parseInt(inputJumlah.value, 10) || 1);
                                    const total = qty * hargaSatuan;
                                    totalEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
                                }

                                inputJumlah.addEventListener('input', updateTotal);
                                updateTotal();
                            })();
                        </script>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>