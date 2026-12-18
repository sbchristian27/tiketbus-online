<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth_check.php';

require_login();

$booking_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$booking_id) {
    die('ID tiket tidak valid. <a href="' . BASE_URL . 'tiket_saya.php">Kembali</a>');
}

$sql = "
    SELECT
        bk.id,
        bk.kode_booking,
        bk.user_id,
        bk.jumlah_kursi,
        bk.nomor_kursi,
        bk.total_harga,
        bk.status,
        bk.created_at,
        u.nama AS nama_penumpang,
        u.email,
        u.no_hp,
        s.kota_asal,
        s.kota_tujuan,
        s.tgl_berangkat,
        s.jam_berangkat,
        s.harga,
        b.nama_po,
        b.kode_bus,
        b.kelas
    FROM bookings bk
    JOIN users u ON bk.user_id = u.id
    JOIN schedules s ON bk.schedule_id = s.id
    JOIN buses b ON s.bus_id = b.id
    WHERE bk.id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param('i', $booking_id);
$stmt->execute();
$ticket = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$ticket) {
    http_response_code(404);
    die('Tiket tidak ditemukan. <a href="' . BASE_URL . 'tiket_saya.php">Kembali</a>');
}

// Proteksi anti-IDOR: hanya pemilik tiket atau admin yang boleh melihat
if ((int)$ticket['user_id'] !== (int)$_SESSION['user_id'] && ($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    die('Akses ditolak. Kamu tidak berhak membuka tiket ini.');
}

$status_map = [
    'pending' => ['BELUM LUNAS — BUKTI PEMESANAN', '#fef3c7', '#92400e'],
    'menunggu_verifikasi' => ['MENUNGGU VERIFIKASI ADMIN', '#dbeafe', '#1e40af'],
    'lunas' => ['LUNAS — E-TICKET SAH', '#dcfce7', '#166534'],
    'batal' => ['PESANAN DIBATALKAN', '#fee2e2', '#991b1b'],
];
[$status_label, $status_bg, $status_color] = $status_map[$ticket['status']] ?? [strtoupper($ticket['status']), '#e2e8f0', '#334155'];
$nomor_kursi = ($ticket['nomor_kursi'] !== null && $ticket['nomor_kursi'] !== '') ? $ticket['nomor_kursi'] : 'Ditentukan saat naik';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Ticket <?= htmlspecialchars($ticket['kode_booking'], ENT_QUOTES, 'UTF-8') ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
            background: #f1f5f9;
            color: #1e293b;
            padding: 28px 16px;
        }
        .toolbar {
            max-width: 720px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
        }
        .btn {
            display: inline-block;
            padding: 10px 18px;
            border-radius: 8px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #1e293b;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            font-size: 0.92rem;
        }
        .btn-primary {
            background: #0f52ba;
            border-color: #0f52ba;
            color: #ffffff;
        }
        .eticket {
            max-width: 720px;
            margin: 0 auto;
            background: #ffffff;
            border-radius: 14px;
            overflow: hidden;
            border: 1px solid #cbd5e1;
            box-shadow: 0 10px 25px rgba(15, 23, 42, 0.08);
        }
        .eticket-header {
            background: #0f52ba;
            color: #ffffff;
            padding: 22px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .eticket-brand {
            font-size: 1.45rem;
            font-weight: 800;
        }
        .eticket-brand span { color: #fb923c; }
        .code-box { text-align: right; }
        .code-box small { display: block; opacity: 0.85; font-size: 0.78rem; }
        .code-box strong {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 1.15rem;
            letter-spacing: 0.5px;
        }
        .status-bar {
            padding: 10px 28px;
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.4px;
            text-align: center;
            background: <?= $status_bg ?>;
            color: <?= $status_color ?>;
        }
        .eticket-body { padding: 26px 28px; }
        .route-banner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 18px 20px;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            margin-bottom: 22px;
        }
        .city-name { font-size: 1.35rem; font-weight: 800; color: #0f172a; }
        .city-label { font-size: 0.78rem; color: #64748b; text-transform: uppercase; }
        .arrow { font-size: 1.6rem; color: #f97316; font-weight: 800; }
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px 24px;
            margin-bottom: 20px;
        }
        .field small {
            display: block;
            color: #64748b;
            font-size: 0.78rem;
            margin-bottom: 2px;
        }
        .field strong { font-size: 0.98rem; color: #0f172a; }
        .total-strip {
            margin-top: 8px;
            padding-top: 16px;
            border-top: 2px dashed #cbd5e1;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .total-strip strong {
            font-size: 1.4rem;
            color: #0f52ba;
        }
        .eticket-footer {
            background: #f8fafc;
            padding: 14px 28px;
            font-size: 0.8rem;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
        }
        @media print {
            body { background: #ffffff; padding: 0; }
            .toolbar { display: none; }
            .eticket { border: 1px solid #94a3b8; box-shadow: none; max-width: 100%; }
        }
        @media (max-width: 560px) {
            .grid-2 { grid-template-columns: 1fr; }
            .code-box { text-align: left; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <a href="<?= BASE_URL ?>tiket_saya.php" class="btn">&larr; Kembali ke Tiket Saya</a>
        <button onclick="window.print()" class="btn btn-primary">Cetak / Simpan PDF</button>
    </div>

    <div class="eticket">
        <div class="eticket-header">
            <div class="eticket-brand">Tiket<span>Bus</span> Online</div>
            <div class="code-box">
                <small>KODE BOOKING</small>
                <strong><?= htmlspecialchars($ticket['kode_booking'], ENT_QUOTES, 'UTF-8') ?></strong>
            </div>
        </div>

        <div class="status-bar"><?= htmlspecialchars($status_label, ENT_QUOTES, 'UTF-8') ?></div>

        <div class="eticket-body">
            <div class="route-banner">
                <div>
                    <div class="city-label">Keberangkatan</div>
                    <div class="city-name"><?= htmlspecialchars($ticket['kota_asal'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
                <div class="arrow">&rarr;</div>
                <div style="text-align: right;">
                    <div class="city-label">Tujuan</div>
                    <div class="city-name"><?= htmlspecialchars($ticket['kota_tujuan'], ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>

            <div class="grid-2">
                <div class="field">
                    <small>Nama Penumpang</small>
                    <strong><?= htmlspecialchars($ticket['nama_penumpang'], ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div class="field">
                    <small>No. HP / Email</small>
                    <strong><?= htmlspecialchars($ticket['no_hp'], ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div class="field">
                    <small>Armada PO Bus</small>
                    <strong><?= htmlspecialchars($ticket['nama_po'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($ticket['kode_bus'], ENT_QUOTES, 'UTF-8') ?>)</strong>
                </div>
                <div class="field">
                    <small>Kelas Layanan</small>
                    <strong><?= htmlspecialchars($ticket['kelas'], ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
                <div class="field">
                    <small>Tanggal Berangkat</small>
                    <strong><?= date('d M Y', strtotime($ticket['tgl_berangkat'])) ?></strong>
                </div>
                <div class="field">
                    <small>Jam Berangkat</small>
                    <strong><?= substr($ticket['jam_berangkat'], 0, 5) ?> WIB</strong>
                </div>
                <div class="field">
                    <small>Jumlah Kursi</small>
                    <strong><?= (int)$ticket['jumlah_kursi'] ?> Kursi</strong>
                </div>
                <div class="field">
                    <small>Nomor Kursi</small>
                    <strong><?= htmlspecialchars($nomor_kursi, ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
            </div>

            <div class="total-strip">
                <span>Total Harga (<?= (int)$ticket['jumlah_kursi'] ?> &times; Rp <?= number_format((int)$ticket['harga'], 0, ',', '.') ?>)</span>
                <strong>Rp <?= number_format((int)$ticket['total_harga'], 0, ',', '.') ?></strong>
            </div>
        </div>

        <div class="eticket-footer">
            Dipesan pada <?= date('d M Y H:i', strtotime($ticket['created_at'])) ?> WIB.
            Dokumen ini dibuat sebagai proyek simulasi belajar web PHP &amp; MySQL.
        </div>
    </div>
</body>
</html>