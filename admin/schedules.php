<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_admin();

$pesan_sukses = '';
$pesan_error = '';
$edit_data = null;

$bus_list = $conn->query('SELECT id, nama_po, kode_bus, kelas, kapasitas_kursi FROM buses ORDER BY nama_po ASC')->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'update') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $bus_id = filter_input(INPUT_POST, 'bus_id', FILTER_VALIDATE_INT);
        $kota_asal = trim($_POST['kota_asal'] ?? '');
        $kota_tujuan = trim($_POST['kota_tujuan'] ?? '');
        $tgl_berangkat = trim($_POST['tgl_berangkat'] ?? '');
        $jam_berangkat = trim($_POST['jam_berangkat'] ?? '');
        $harga = filter_input(INPUT_POST, 'harga', FILTER_VALIDATE_INT);

        $dt = DateTime::createFromFormat('Y-m-d', $tgl_berangkat);
        $tgl_valid = ($dt && $dt->format('Y-m-d') === $tgl_berangkat);
        $jam_valid = (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $jam_berangkat);

        if (!$bus_id) {
            $pesan_error = 'Pilih armada bus terlebih dahulu.';
        } elseif ($kota_asal === '' || $kota_tujuan === '') {
            $pesan_error = 'Kota asal dan kota tujuan wajib diisi.';
        } elseif (!$tgl_valid) {
            $pesan_error = 'Format tanggal keberangkatan tidak valid.';
        } elseif (!$jam_valid) {
            $pesan_error = 'Format jam keberangkatan tidak valid.';
        } elseif ($harga === false || $harga === null || $harga < 1) {
            $pesan_error = 'Harga tiket harus berupa angka lebih dari 0.';
        } else {
            try {
                if ($aksi === 'tambah') {
                    $stmt = $conn->prepare('
                        INSERT INTO schedules (bus_id, kota_asal, kota_tujuan, tgl_berangkat, jam_berangkat, harga)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ');
                    $stmt->bind_param('issssi', $bus_id, $kota_asal, $kota_tujuan, $tgl_berangkat, $jam_berangkat, $harga);
                    $stmt->execute();
                    $stmt->close();
                    $pesan_sukses = "Jadwal {$kota_asal} → {$kota_tujuan} berhasil ditambahkan.";
                } elseif ($id) {
                    $stmt = $conn->prepare('
                        UPDATE schedules
                        SET bus_id = ?, kota_asal = ?, kota_tujuan = ?, tgl_berangkat = ?, jam_berangkat = ?, harga = ?
                        WHERE id = ?
                    ');
                    $stmt->bind_param('issssii', $bus_id, $kota_asal, $kota_tujuan, $tgl_berangkat, $jam_berangkat, $harga, $id);
                    $stmt->execute();
                    $stmt->close();
                    $pesan_sukses = 'Jadwal keberangkatan berhasil diperbarui.';
                } else {
                    $pesan_error = 'ID jadwal tidak valid.';
                }
            } catch (mysqli_sql_exception $e) {
                $pesan_error = 'Gagal menyimpan jadwal. Pastikan armada bus yang dipilih masih tersedia.';
            }
        }

        if ($pesan_error !== '' && $aksi === 'update' && $id) {
            $edit_data = [
                'id' => $id,
                'bus_id' => $bus_id,
                'kota_asal' => $kota_asal,
                'kota_tujuan' => $kota_tujuan,
                'tgl_berangkat' => $tgl_berangkat,
                'jam_berangkat' => $jam_berangkat,
                'harga' => $harga ?: '',
            ];
        }
    } elseif ($aksi === 'hapus') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            try {
                $stmt = $conn->prepare('DELETE FROM schedules WHERE id = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $deleted = $stmt->affected_rows;
                $stmt->close();

                if ($deleted > 0) {
                    $pesan_sukses = 'Jadwal berhasil dihapus.';
                } else {
                    $pesan_error = 'Jadwal tidak ditemukan.';
                }
            } catch (mysqli_sql_exception $e) {
                if ((int)$e->getCode() === 1451) {
                    $pesan_error = 'Jadwal tidak bisa dihapus karena sudah memiliki data pesanan tiket.';
                } else {
                    $pesan_error = 'Gagal menghapus jadwal.';
                }
            }
        }
    }
}

if ($edit_data === null && isset($_GET['edit'])) {
    $edit_id = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if ($edit_id) {
        $stmt = $conn->prepare('SELECT id, bus_id, kota_asal, kota_tujuan, tgl_berangkat, jam_berangkat, harga FROM schedules WHERE id = ?');
        $stmt->bind_param('i', $edit_id);
        $stmt->execute();
        $edit_data = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }
}

$schedules = $conn->query("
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
    GROUP BY s.id, s.kota_asal, s.kota_tujuan, s.tgl_berangkat, s.jam_berangkat, s.harga, b.nama_po, b.kode_bus, b.kelas, b.kapasitas_kursi
    ORDER BY s.tgl_berangkat ASC, s.jam_berangkat ASC
")->fetch_all(MYSQLI_ASSOC);

$page_title = 'Kelola Jadwal - Panel Admin';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="page-title">
        <h1>Kelola Rute &amp; Jadwal</h1>
        <p>Atur kota asal, tujuan, jam keberangkatan, dan harga tiket per kursi.</p>
    </div>

    <?php require_once __DIR__ . '/../includes/admin_nav.php'; ?>

    <section class="section" style="padding-top: 0;">
        <?php if ($pesan_sukses !== ''): ?>
            <div class="alert alert-success"><?= htmlspecialchars($pesan_sukses, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($pesan_error !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($pesan_error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="card mb-20">
            <h2 style="font-size: 1.15rem; margin-bottom: 14px;">
                <?= $edit_data ? 'Edit Jadwal Keberangkatan' : 'Tambah Jadwal Baru' ?>
            </h2>

            <?php if (empty($bus_list)): ?>
                <div class="alert alert-warning">
                    Belum ada armada bus. <a href="<?= BASE_URL ?>admin/buses.php">Tambah armada bus dulu di sini</a>.
                </div>
            <?php else: ?>
                <form method="POST" action="<?= BASE_URL ?>admin/schedules.php">
                    <input type="hidden" name="aksi" value="<?= $edit_data ? 'update' : 'tambah' ?>">
                    <?php if ($edit_data): ?>
                        <input type="hidden" name="id" value="<?= (int)$edit_data['id'] ?>">
                    <?php endif; ?>

                    <div class="form-grid-3" style="margin-bottom: 14px;">
                        <div class="form-group">
                            <label for="bus_id">Armada Bus</label>
                            <select id="bus_id" name="bus_id" required>
                                <?php foreach ($bus_list as $b): ?>
                                    <option value="<?= (int)$b['id'] ?>" <?= ((int)($edit_data['bus_id'] ?? 0) === (int)$b['id']) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($b['nama_po'] . ' (' . $b['kode_bus'] . ' - ' . $b['kelas'] . ')', ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="kota_asal">Kota Asal</label>
                            <input type="text" id="kota_asal" name="kota_asal" required
                                   value="<?= htmlspecialchars($edit_data['kota_asal'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="Contoh: Jakarta">
                        </div>
                        <div class="form-group">
                            <label for="kota_tujuan">Kota Tujuan</label>
                            <input type="text" id="kota_tujuan" name="kota_tujuan" required
                                   value="<?= htmlspecialchars($edit_data['kota_tujuan'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="Contoh: Semarang">
                        </div>
                    </div>

                    <div class="form-grid-3">
                        <div class="form-group">
                            <label for="tgl_berangkat">Tanggal Berangkat</label>
                            <input type="date" id="tgl_berangkat" name="tgl_berangkat" required
                                   value="<?= htmlspecialchars($edit_data['tgl_berangkat'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="form-group">
                            <label for="jam_berangkat">Jam Berangkat</label>
                            <input type="time" id="jam_berangkat" name="jam_berangkat" required
                                   value="<?= htmlspecialchars(substr($edit_data['jam_berangkat'] ?? '', 0, 5), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="form-group">
                            <label for="harga">Harga per Kursi (Rp)</label>
                            <input type="number" id="harga" name="harga" min="1" required
                                   value="<?= htmlspecialchars((string)($edit_data['harga'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="Contoh: 250000">
                        </div>
                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <?= $edit_data ? 'Simpan Perubahan' : 'Tambah Jadwal' ?>
                        </button>
                        <?php if ($edit_data): ?>
                            <a href="<?= BASE_URL ?>admin/schedules.php" class="btn btn-outline btn-sm">Batal Edit</a>
                        <?php endif; ?>
                    </div>
                </form>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2 style="font-size: 1.15rem; margin-bottom: 14px;">Daftar Jadwal (<?= count($schedules) ?>)</h2>
            <?php if (empty($schedules)): ?>
                <p class="text-muted">Belum ada jadwal keberangkatan.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Armada</th>
                                <th>Rute</th>
                                <th>Jadwal</th>
                                <th>Harga</th>
                                <th>Sisa Kursi</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($schedules as $s): ?>
                                <?php $sisa = max(0, (int)$s['kapasitas_kursi'] - (int)$s['kursi_terpesan']); ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars($s['nama_po'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <div class="text-muted"><?= htmlspecialchars($s['kode_bus'] . ' • ' . $s['kelas'], ENT_QUOTES, 'UTF-8') ?></div>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($s['kota_asal'], ENT_QUOTES, 'UTF-8') ?> &rarr;
                                        <?= htmlspecialchars($s['kota_tujuan'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td>
                                        <?= date('d M Y', strtotime($s['tgl_berangkat'])) ?>
                                        <div class="text-muted"><?= substr($s['jam_berangkat'], 0, 5) ?> WIB</div>
                                    </td>
                                    <td><strong>Rp <?= number_format((int)$s['harga'], 0, ',', '.') ?></strong></td>
                                    <td>
                                        <?= $sisa ?> / <?= (int)$s['kapasitas_kursi'] ?>
                                        <div class="text-muted"><?= (int)$s['kursi_terpesan'] ?> terpesan</div>
                                    </td>
                                    <td>
                                        <div class="inline-actions">
                                            <a href="<?= BASE_URL ?>admin/schedules.php?edit=<?= (int)$s['id'] ?>" class="btn btn-outline btn-xs">Edit</a>
                                            <form method="POST" action="<?= BASE_URL ?>admin/schedules.php" onsubmit="return confirm('Hapus jadwal ini?');">
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                                <button type="submit" class="btn btn-danger btn-xs">Hapus</button>
                                            </form>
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