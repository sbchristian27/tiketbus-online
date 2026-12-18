<?php
require_once __DIR__ . '/config/koneksi.php';

// Ambil daftar kota unik dari database untuk saran input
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

// Ambil maksimal 6 jadwal terdekat sekaligus hitung sisa kursinya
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
    WHERE s.tgl_berangkat >= CURDATE()
    GROUP BY s.id, s.kota_asal, s.kota_tujuan, s.tgl_berangkat, s.jam_berangkat, s.harga, b.nama_po, b.kode_bus, b.kelas, b.kapasitas_kursi
    ORDER BY s.tgl_berangkat ASC, s.jam_berangkat ASC
    LIMIT 6
";
$jadwal_terdekat = $conn->query($sql)->fetch_all(MYSQLI_ASSOC);

$page_title = 'Beranda - TiketBus Online';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <h1>Pesan Tiket Bus Antar Kota dengan Mudah</h1>
        <p>Cari rute, cek sisa kursi secara langsung, dan pesan tiket PO bus favoritmu dalam beberapa klik.</p>
    </div>
</section>

<div class="container">
    <div class="search-card search-card-overlap">
        <form action="<?= BASE_URL ?>jadwal.php" method="GET" class="search-form">
            <div class="form-group">
                <label for="asal">Kota Asal</label>
                <input type="text" id="asal" name="asal" list="list-asal" placeholder="Contoh: Jakarta">
                <datalist id="list-asal">
                    <?php foreach ($kota_asal_list as $kota): ?>
                        <option value="<?= htmlspecialchars($kota, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div class="form-group">
                <label for="tujuan">Kota Tujuan</label>
                <input type="text" id="tujuan" name="tujuan" list="list-tujuan" placeholder="Contoh: Bandung">
                <datalist id="list-tujuan">
                    <?php foreach ($kota_tujuan_list as $kota): ?>
                        <option value="<?= htmlspecialchars($kota, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endforeach; ?>
                </datalist>
            </div>

            <div class="form-group">
                <label for="tanggal">Tanggal Berangkat</label>
                <input type="date" id="tanggal" name="tanggal">
            </div>

            <button type="submit" class="btn btn-accent">Cari Jadwal</button>
        </form>
    </div>

    <section class="section">
        <div class="section-header">
            <h2>Jadwal Keberangkatan Terdekat</h2>
            <a href="<?= BASE_URL ?>jadwal.php" class="btn btn-outline btn-sm">Lihat Semua</a>
        </div>

        <?php if (empty($jadwal_terdekat)): ?>
            <div class="empty-state">
                <h3>Belum ada jadwal tersedia</h3>
                <p>Pastikan data dummy di tabel <code>buses</code> dan <code>schedules</code> sudah dimasukkan lewat phpMyAdmin.</p>
            </div>
        <?php else: ?>
            <div class="schedule-list">
                <?php foreach ($jadwal_terdekat as $row): ?>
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
                        $seat_text = "Tersedia {$sisa_kursi} kursi";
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