<?php
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/auth_check.php';

require_login();

function redirect_tiket(string $type, string $message): void
{
    $_SESSION[$type === 'sukses' ? 'flash_sukses' : 'flash_error'] = $message;
    header('Location: ' . BASE_URL . 'tiket_saya.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_tiket('error', 'Metode akses tidak valid.');
}

// Menangani kasus file jauh melebihi post_max_size server
if (empty($_POST) && empty($_FILES)) {
    redirect_tiket('error', 'Ukuran file terlalu besar untuk diproses server. Maksimal 2 MB.');
}

$booking_id = filter_input(INPUT_POST, 'booking_id', FILTER_VALIDATE_INT);
if (!$booking_id) {
    redirect_tiket('error', 'ID pesanan tidak valid.');
}

$user_id = (int)$_SESSION['user_id'];

$stmt = $conn->prepare('
    SELECT id, status, bukti_bayar
    FROM bookings
    WHERE id = ? AND user_id = ?
');
$stmt->bind_param('ii', $booking_id, $user_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    redirect_tiket('error', 'Pesanan tidak ditemukan atau bukan milik akunmu.');
}

if (!in_array($booking['status'], ['pending', 'menunggu_verifikasi'], true)) {
    redirect_tiket('error', 'Bukti transfer tidak dapat diunggah untuk pesanan yang sudah lunas atau dibatalkan.');
}

if (!isset($_FILES['bukti_bayar'])) {
    redirect_tiket('error', 'Pilih file gambar bukti transfer terlebih dahulu.');
}

$file = $_FILES['bukti_bayar'];

if ($file['error'] !== UPLOAD_ERR_OK) {
    $pesan_err = match ($file['error']) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran file melebihi batas maksimal (2 MB).',
        UPLOAD_ERR_NO_FILE => 'Tidak ada file yang dipilih.',
        UPLOAD_ERR_PARTIAL => 'File hanya terunggah sebagian, silakan coba lagi.',
        default => 'Terjadi kesalahan saat mengunggah file.',
    };
    redirect_tiket('error', $pesan_err);
}

$max_bytes = 2 * 1024 * 1024; // 2 MB
if ($file['size'] <= 0 || $file['size'] > $max_bytes) {
    redirect_tiket('error', 'Ukuran file wajib antara 1 byte sampai maksimal 2 MB.');
}

if (!is_uploaded_file($file['tmp_name'])) {
    redirect_tiket('error', 'Upload tidak valid.');
}

$allowed_mimes = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];
$allowed_types = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP];

$img_info = @getimagesize($file['tmp_name']);
$mime = '';
if (class_exists('finfo')) {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']) ?: '';
} elseif ($img_info !== false) {
    $mime = $img_info['mime'] ?? '';
}

if ($img_info === false || !in_array($img_info[2], $allowed_types, true) || !isset($allowed_mimes[$mime])) {
    redirect_tiket('error', 'Format file harus berupa gambar JPG, PNG, atau WEBP yang valid.');
}

$ext = $allowed_mimes[$mime];
$upload_dir = __DIR__ . '/uploads/';
if (!is_dir($upload_dir) && !mkdir($upload_dir, 0755, true)) {
    redirect_tiket('error', 'Folder uploads gagal dibuat di server.');
}

$filename = 'bukti_' . $booking_id . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
$target_path = $upload_dir . $filename;

if (!move_uploaded_file($file['tmp_name'], $target_path)) {
    redirect_tiket('error', 'Gagal menyimpan file bukti transfer.');
}

try {
    $upd = $conn->prepare("
        UPDATE bookings
        SET bukti_bayar = ?, status = 'menunggu_verifikasi'
        WHERE id = ? AND user_id = ? AND status IN ('pending', 'menunggu_verifikasi')
    ");
    $upd->bind_param('sii', $filename, $booking_id, $user_id);
    $upd->execute();
    $berubah = $upd->affected_rows;
    $upd->close();

    if ($berubah > 0) {
        // Hapus file lama kalau user mengunggah ulang bukti baru
        $old_file = $booking['bukti_bayar'] ?? '';
        if ($old_file !== '' && $old_file !== $filename) {
            $old_path = $upload_dir . basename($old_file);
            if (is_file($old_path)) {
                @unlink($old_path);
            }
        }
        redirect_tiket('sukses', 'Bukti transfer berhasil diunggah! Status berubah menjadi Menunggu Verifikasi admin.');
    }

    @unlink($target_path);
    redirect_tiket('error', 'Status pesanan baru saja berubah, bukti tidak dapat disimpan.');
} catch (mysqli_sql_exception $e) {
    @unlink($target_path);
    redirect_tiket('error', 'Gagal menyimpan nama file bukti ke database.');
}