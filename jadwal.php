<?php
require_once __DIR__ . '/config/koneksi.php';

$asal    = trim($_GET['asal'] ?? '');
$tujuan  = trim($_GET['tujuan'] ?? '');
$tanggal = trim($_GET['tanggal'] ?? '');

$tanggal_valid = '';
$pesan_tanggal = '';
if ($tanggal !== '') {
    $dt = DateTime::createFromFormat('Y-m-d', $tanggal);
    if ($dt && $dt->format('Y-m-d') === $tanggal) {
        $tanggal_valid = $tanggal;
    } else {
        $pesan_tanggal = 'Format tanggal tidak valid, filter tanggal diabaikan.';
    }
}

$sql = "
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
    WHERE 1=1
";

$types = '';
$params = [];

if ($asal !== '') {
    $sql .= ' AND s.kota_asal LIKE ?';
    $types .= 's';
    $params[] = '%' . $asal . '%';
}

if ($tujuan !== '') {
    $sql .= ' AND s.kota_tujuan LIKE ?';
    $types .= 's';
    $params[] = '%' . $tujuan . '%';
}

if ($tanggal_valid !== '') {
    $sql .= ' AND s.tgl_berangkat = ?';
    $types .= 's';
    $params[] = $tanggal_valid;
}

$sql .= "
    GROUP BY s.id, s.kota_asal, s.kota_tujuan, s.tgl_berangkat, s.jam_berangkat, s.harga, b.nama_po, b.kode_bus, b.kelas, b.kapasitas_kursi
    ORDER BY s.tgl_berangkat ASC, s.jam_berangkat ASC
";

$stmt = $conn->prepare($sql);
if ($types !== '') {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$schedules = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$kota_asal_list = [];
$res_asal = $conn->query('SELECT DISTINCT kota_asal FROM schedules ORDER BY kota_asal ASC');
while ($r = $res_asal->fetch_assoc()) {
    $kota_asal_list[] = $r['kota_asal'];
}

$kota_tujuan_list = [];
$res_tujuan = $conn->query('SELECT DISTINCT kota_tujuan FROM schedules ORDER BY kota_tujuan ASC');
while ($r = $res_tujuan->fetch_assoc()) {
    $kota_tujuan_list[] = $r['kota_tujuan'];
}

$page_title = 'Jadwal Keberangkatan - TiketBus Online';
require_once __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-title">
        <h1>Jadwal Keberangkatan</h1>
        <p>Ditemukan <strong><?= count($schedules) ?></strong> jadwal sesuai pencarianmu.</p>
    </div>

    <div class="search-card" style="margin-bottom: 24px;">
        <form action="<?= BASE_URL ?>jadwal.php" method="GET" class="search-form">
            <div class="form-group">
                <label for="asal">Kota Asal</label>
                <input type="text" id="asal" name="asal" list="list-asal"
                       value="<?= htmlspecialchars($asal, ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="Semua kota asal">
                <datalist id="list-asal">
                    <?php foreach ($kota_asal_list as $kota): ?>
                        <option value="<?= htmlspecialchars($kota, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div class="form-group">
                <label for="tujuan">Kota Tujuan</label>
                <input type="text" id="tujuan" name="tujuan" list="list-tujuan"
                       value="<?= htmlspecialchars($tujuan, ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="Semua kota tujuan">
                <datalist id="list-tujuan">
                    <?php foreach ($kota_tujuan_list as $kota): ?>
                        <option value="<?= htmlspecialchars($kota, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div class="form-group">
                <label for="tanggal">Tanggal Berangkat</label>
                <input type="date" id="tanggal" name="tanggal"
                       value="<?= htmlspecialchars($tanggal_valid, ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <button type="submit" class="btn btn-primary">Filter</button>
        </form>
    </div>

    <?php if ($pesan_tanggal !== ''): ?>
        <div class="alert alert-warning"><?= htmlspecialchars($pesan_tanggal, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <section class="section" style="padding-top: 0;">
        <?php if (empty($schedules)): ?>
            <div class="empty-state">
                <h3>Jadwal tidak ditemukan</h3>
                <p>Coba ubah kota asal, kota tujuan, atau kosongkan filter tanggal untuk melihat semua rute.</p>
                <a href="<?= BASE_URL ?>jadwal.php" class="btn btn-outline btn-sm">Reset Filter</a>
            </div>
        <?php else: ?>
            <div class="schedule-list">
                <?php foreach ($schedules as $row): ?>
                    <?php
                    $sisa_kursi = max(0, (int)$row['kapasitas_kursi'] - (int)$row['kursi_terpesan']);
                    $kelas_slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $row['kelas']));
                    if ($sisa_kursi === 0) {
                        $seat_class = 'seat-full';
                        $seat_text = 'Kursi penuh';
                    } elseif ($sisa_kursi <= 5) {
                        $seat_class = 'seat-low';
                        $seat_text = "Sisa {$sisa_kursi} kursi!";
                    } else {
                        $seat_class = 'seat-ok';
                        $seat_text = "Tersedia {$sisa_kursi} / " . (int)$row['kapasitas_kursi'] . " kursi";
                    }
                    ?>
                    <article class="schedule-card">
                        <div class="schedule-info">
                            <div class="po-line">
                                <span class="po-name"><?= htmlspecialchars($row['nama_po'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="badge badge-<?= $kelas_slug ?>"><?= htmlspecialchars($row['kelas'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="bus-code">(<?= htmlspecialchars($row['kode_bus'], ENT_QUOTES, 'UTF-8') ?>)</span>
                            </div>
                            <div class="route">
                                <?= htmlspecialchars($row['kota_asal'], ENT_QUOTES, 'UTF-8') ?>
                                <span class="route-arrow">&rarr;</span>
                                <?= htmlspecialchars($row['kota_tujuan'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                            <div class="schedule-meta">
                                <span>Tanggal: <?= date('d M Y', strtotime($row['tgl_berangkat'])) ?></span>
                                <span>Jam: <?= substr($row['jam_berangkat'], 0, 5) ?> WIB</span>
                            </div>
                        </div>

                        <div class="schedule-action">
                            <div class="price">
                                Rp <?= number_format((int)$row['harga'], 0, ',', '.') ?>
                                <span class="price-unit">/kursi</span>
                            </div>
                            <div class="seat-status <?= $seat_class ?>"><?= $seat_text ?></div>
                            <?php if ($sisa_kursi > 0): ?>
                                <a href="<?= BASE_URL ?>pesan.php?schedule_id=<?= (int)$row['id'] ?>" class="btn btn-primary btn-sm">Pesan Tiket</a>
                            <?php else: ?>
                                <span class="btn btn-disabled btn-sm">Habis</span>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>