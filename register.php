<?php
require_once __DIR__ . '/config/koneksi.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ' . BASE_URL . 'index.php');
    exit;
}

$error = '';
$sukses = '';
$nama = '';
$email = '';
$no_hp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $password = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi_password'] ?? '';

    if ($nama === '' || $email === '' || $no_hp === '' || $password === '') {
        $error = 'Semua kolom wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Format email tidak valid.';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter.';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        $cek = $conn->prepare('SELECT id FROM users WHERE email = ?');
        $cek->bind_param('s', $email);
        $cek->execute();
        $cek->store_result();

        if ($cek->num_rows > 0) {
            $error = 'Email sudah terdaftar. Silakan gunakan email lain atau login.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare(
                'INSERT INTO users (nama, email, no_hp, password) VALUES (?, ?, ?, ?)'
            );
            $stmt->bind_param('ssss', $nama, $email, $no_hp, $hash);
            $stmt->execute();
            $stmt->close();

            $sukses = 'Registrasi berhasil! Silakan login dengan akun barumu.';
            $nama = '';
            $email = '';
            $no_hp = '';
        }
        $cek->close();
    }
}

$page_title = 'Daftar Akun - TiketBus Online';
require_once __DIR__ . '/includes/header.php';
?>

<div class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Daftar Akun Penumpang</h1>
            <p>Buat akun gratis dalam hitungan detik untuk mulai pesan tiket.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($sukses !== ''): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($sukses, ENT_QUOTES, 'UTF-8') ?>
                <a href="<?= BASE_URL ?>login.php" style="font-weight: 700; text-decoration: underline;">Masuk di sini</a>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="form-stack">
            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input type="text" id="nama" name="nama"
                       value="<?= htmlspecialchars($nama, ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="Contoh: Budi Santoso" required>
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email"
                       value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="nama@email.com" required>
            </div>

            <div class="form-group">
                <label for="no_hp">No. HP / WhatsApp</label>
                <input type="text" id="no_hp" name="no_hp"
                       value="<?= htmlspecialchars($no_hp, ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="Contoh: 081234567890" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password"
                       minlength="6" placeholder="Minimal 6 karakter" required>
            </div>

            <div class="form-group">
                <label for="konfirmasi_password">Konfirmasi Password</label>
                <input type="password" id="konfirmasi_password" name="konfirmasi_password"
                       minlength="6" placeholder="Ulangi password" required>
            </div>

            <button type="submit" class="btn btn-primary btn-block">Daftar Akun</button>
        </form>

        <div class="auth-footer">
            Sudah punya akun? <a href="<?= BASE_URL ?>login.php">Login di sini</a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>