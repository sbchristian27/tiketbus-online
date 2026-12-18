<?php
require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/auth_check.php';

require_admin();

$pesan_sukses = '';
$pesan_error = '';
$edit_data = null;
$kelas_valid = ['Ekonomi', 'Eksekutif', 'Sleeper'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    if ($aksi === 'tambah' || $aksi === 'update') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $nama_po = trim($_POST['nama_po'] ?? '');
        $kode_bus = strtoupper(trim($_POST['kode_bus'] ?? ''));
        $kelas = trim($_POST['kelas'] ?? '');
        $kapasitas = filter_input(INPUT_POST, 'kapasitas_kursi', FILTER_VALIDATE_INT);

        if ($nama_po === '' || $kode_bus === '') {
            $pesan_error = 'Nama PO dan kode bus wajib diisi.';
        } elseif (strlen($kode_bus) > 20) {
            $pesan_error = 'Kode bus maksimal 20 karakter.';
        } elseif (!in_array($kelas, $kelas_valid, true)) {
            $pesan_error = 'Kelas bus tidak valid.';
        } elseif ($kapasitas === false || $kapasitas === null || $kapasitas < 1 || $kapasitas > 100) {
            $pesan_error = 'Kapasitas kursi harus antara 1 sampai 100.';
        } else {
            try {
                if ($aksi === 'tambah') {
                    $stmt = $conn->prepare('INSERT INTO buses (nama_po, kode_bus, kelas, kapasitas_kursi) VALUES (?, ?, ?, ?)');
                    $stmt->bind_param('sssi', $nama_po, $kode_bus, $kelas, $kapasitas);
                    $stmt->execute();
                    $stmt->close();
                    $pesan_sukses = "Armada {$nama_po} ({$kode_bus}) berhasil ditambahkan.";
                } elseif ($id) {
                    $stmt = $conn->prepare('UPDATE buses SET nama_po = ?, kode_bus = ?, kelas = ?, kapasitas_kursi = ? WHERE id = ?');
                    $stmt->bind_param('sssii', $nama_po, $kode_bus, $kelas, $kapasitas, $id);
                    $stmt->execute();
                    $stmt->close();
                    $pesan_sukses = "Data armada {$kode_bus} berhasil diperbarui.";
                } else {
                    $pesan_error = 'ID armada tidak valid.';
                }
            } catch (mysqli_sql_exception $e) {
                if ((int)$e->getCode() === 1062) {
                    $pesan_error = "Kode bus '{$kode_bus}' sudah dipakai armada lain.";
                } else {
                    $pesan_error = 'Gagal menyimpan data armada. Silakan coba lagi.';
                }
            }
        }

        if ($pesan_error !== '' && $aksi === 'update' && $id) {
            $edit_data = [
                'id' => $id,
                'nama_po' => $nama_po,
                'kode_bus' => $kode_bus,
                'kelas' => $kelas,
                'kapasitas_kursi' => $kapasitas ?: '',
            ];
        }
    } elseif ($aksi === 'hapus') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            try {
                $stmt = $conn->prepare('DELETE FROM buses WHERE id = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $deleted = $stmt->affected_rows;
                $stmt->close();

                if ($deleted > 0) {
                    $pesan_sukses = 'Armada bus berhasil dihapus.';
                } else {
                    $pesan_error = 'Armada tidak ditemukan.';
                }
            } catch (mysqli_sql_exception $e) {
                if ((int)$e->getCode() === 1451) {
                    $pesan_error = 'Armada tidak bisa dihapus karena masih dipakai oleh jadwal keberangkatan.';
                } else {
                    $pesan_error = 'Gagal menghapus armada.';
                }
            }
        }
    }
}

if ($edit_data === null && isset($_GET['edit'])) {
    $edit_id = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if ($edit_id) {
        $stmt = $conn->prepare('SELECT id, nama_po, kode_bus, kelas, kapasitas_kursi FROM buses WHERE id = ?');
        $stmt->bind_param('i', $edit_id);
        $stmt->execute();
        $edit_data = $stmt->get_result()->fetch_assoc() ?: null;
        $stmt->close();
    }
}

$buses = $conn->query("
    SELECT
        b.id,
        b.nama_po,
        b.kode_bus,
        b.kelas,
        b.kapasitas_kursi,
        COUNT(s.id) AS jumlah_jadwal
    FROM buses b
    LEFT JOIN schedules s ON s.bus_id = b.id
    GROUP BY b.id, b.nama_po, b.kode_bus, b.kelas, b.kapasitas_kursi
    ORDER BY b.id DESC
")->fetch_all(MYSQLI_ASSOC);

$page_title = 'Kelola Armada Bus - Panel Admin';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="container">
    <div class="page-title">
        <h1>Kelola Armada PO Bus</h1>
        <p>Tambah, ubah, atau hapus daftar armada bus yang beroperasi.</p>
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
                <?= $edit_data ? 'Edit Armada Bus' : 'Tambah Armada Baru' ?>
            </h2>
            <form method="POST" action="<?= BASE_URL ?>admin/buses.php">
                <input type="hidden" name="aksi" value="<?= $edit_data ? 'update' : 'tambah' ?>">
                <?php if ($edit_data): ?>
                    <input type="hidden" name="id" value="<?= (int)$edit_data['id'] ?>">
                <?php endif; ?>

                <div class="form-grid-2" style="margin-bottom: 14px;">
                    <div class="form-group">
                        <label for="nama_po">Nama PO Bus</label>
                        <input type="text" id="nama_po" name="nama_po" required
                               value="<?= htmlspecialchars($edit_data['nama_po'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="Contoh: PO Sinar Pagi">
                    </div>
                    <div class="form-group">
                        <label for="kode_bus">Kode Bus (Unik)</label>
                        <input type="text" id="kode_bus" name="kode_bus" maxlength="20" required
                               value="<?= htmlspecialchars($edit_data['kode_bus'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="Contoh: SP-01">
                    </div>
                </div>

                <div class="form-grid-2">
                    <div class="form-group">
                        <label for="kelas">Kelas Layanan</label>
                        <select id="kelas" name="kelas" required>
                            <?php foreach ($kelas_valid as $k): ?>
                                <option value="<?= $k ?>" <?= (($edit_data['kelas'] ?? '') === $k) ? 'selected' : '' ?>>
                                    <?= $k ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="kapasitas_kursi">Kapasitas Kursi</label>
                        <input type="number" id="kapasitas_kursi" name="kapasitas_kursi" min="1" max="100" required
                               value="<?= htmlspecialchars((string)($edit_data['kapasitas_kursi'] ?? '32'), ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary btn-sm">
                        <?= $edit_data ? 'Simpan Perubahan' : 'Tambah Armada' ?>
                    </button>
                    <?php if ($edit_data): ?>
                        <a href="<?= BASE_URL ?>admin/buses.php" class="btn btn-outline btn-sm">Batal Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="card">
            <h2 style="font-size: 1.15rem; margin-bottom: 14px;">Daftar Armada (<?= count($buses) ?>)</h2>
            <?php if (empty($buses)): ?>
                <p class="text-muted">Belum ada data armada.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Nama PO Bus</th>
                                <th>Kelas</th>
                                <th>Kapasitas</th>
                                <th>Dipakai di Jadwal</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($buses as $b): ?>
                                <?php $kelas_slug = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $b['kelas'])); ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($b['kode_bus'], ENT_QUOTES, 'UTF-8') ?></strong></td>
                                    <td><?= htmlspecialchars($b['nama_po'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td><span class="badge badge-<?= $kelas_slug ?>"><?= htmlspecialchars($b['kelas'], ENT_QUOTES, 'UTF-8') ?></span></td>
                                    <td><?= (int)$b['kapasitas_kursi'] ?> kursi</td>
                                    <td><?= (int)$b['jumlah_jadwal'] ?> jadwal</td>
                                    <td>
                                        <div class="inline-actions">
                                            <a href="<?= BASE_URL ?>admin/buses.php?edit=<?= (int)$b['id'] ?>" class="btn btn-outline btn-xs">Edit</a>
                                            <form method="POST" action="<?= BASE_URL ?>admin/buses.php" onsubmit="return confirm('Hapus armada <?= htmlspecialchars($b['kode_bus'], ENT_QUOTES, 'UTF-8') ?>?');">
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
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