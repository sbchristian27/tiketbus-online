# TiketBus Online

Aplikasi web pemesanan tiket bus antar kota (*full-stack*) yang dibangun dari nol menggunakan **PHP Native** dan **MySQL** tanpa *framework* maupun CMS. Proyek ini dibuat untuk mempelajari alur lengkap pengembangan web klasik—mulai dari perancangan database relasional, keamanan dasar backend, transaksi anti-*overbooking*, hingga proses *deployment* ke *live hosting* dan manajemen versi dengan Git/GitHub.

**Live Demo:** [https://tiketbus-tian.gt.tc](https://tiketbus-tian.gt.tc)

## Fitur Utama

### Penumpang
- **Autentikasi Akun:** Registrasi, login, dan logout penumpang.
- **Pencarian & Filter Jadwal:** Cari rute berdasarkan kota asal, kota tujuan, dan tanggal keberangkatan dengan info sisa kursi secara langsung.
- **Pemesanan Aman:** Hitung total harga otomatis di server, pembuatan kode booking unik (`BUS-YYYYMMDD-XXXXXX`), dan penguncian baris jadwal (*row-level locking*) untuk mencegah *overbooking*.
- **Upload Bukti Transfer:** Unggah foto bukti pembayaran (JPG/PNG/WEBP, maks. 2 MB) untuk diverifikasi admin.
- **Riwayat & Pembatalan:** Lihat daftar pesanan serta batalkan pesanan yang masih berstatus `pending` (kursi otomatis kembali tersedia).
- **Cetak E-Ticket:** Tampilan *boarding pass* siap cetak atau simpan ke PDF langsung dari browser (`Ctrl+P` / `window.print()`).

### Panel Admin (`role = 'admin'`)
- **Dashboard Ringkasan:** Statistik total pesanan, pesanan perlu diproses, master data, dan total omzet lunas.
- **CRUD Armada PO Bus:** Tambah, ubah, dan hapus data bus (`nama_po`, `kode_bus`, kelas, kapasitas kursi).
- **CRUD Rute & Jadwal:** Kelola jadwal keberangkatan, harga tiket, serta pantau kursi terpesan dan sisa kursi.
- **Verifikasi Pesanan:** Filter status pesanan, periksa bukti transfer yang diunggah penumpang, lalu tandai **Lunas** atau **Batalkan**.

## Teknologi & Tools

- **Backend:** PHP 8.x (Native / Vanilla, MySQLi)
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3, JavaScript (Vanilla)
- **Pengembangan Lokal:** XAMPP, VS Code
- **Deployment & Version Control:** InfinityFree, FileZilla (FTP), Git & GitHub

## Keamanan yang Diterapkan

- **Password Hashing:** `password_hash()` dan `password_verify()` untuk keamanan kata sandi.
- **Prepared Statements:** Seluruh *query* dengan input pengguna menggunakan MySQLi prepared statements untuk mencegah SQL Injection.
- **XSS Protection:** Output teks pengguna di-escape dengan `htmlspecialchars()`.
- **Session Fixation Protection:** Regenerasi ID sesi (`session_regenerate_id(true)`) saat login berhasil.
- **Anti-Price Tampering & Overbooking:** Perhitungan harga wajib di server menggunakan transaksi database (`begin_transaction` + `FOR UPDATE`).
- **Anti-IDOR & Hak Akses:** Cek kepemilikan `user_id` di halaman cetak tiket dan upload bukti, serta pembatasan halaman admin khusus `role = 'admin'`.
- **Validasi Upload File:** Cek ukuran, MIME type asli (`finfo` + `getimagesize`), penamaan file acak, dan proteksi eksekusi skrip di `uploads/.htaccess`.

## Struktur Folder

```text
tiketbus/
├── admin/                  # Panel admin (dashboard, CRUD bus, jadwal, pesanan)
├── assets/css/             # Stylesheet utama
├── config/
│   └── koneksi.example.php # Template koneksi database
├── database/
│   └── schema.sql          # Skema 4 tabel + data contoh bus & jadwal
├── includes/               # Header, footer, navigasi admin, middleware auth
├── uploads/                # Penyimpanan bukti transfer (+ .htaccess)
├── .gitignore
├── cetak_tiket.php         # Halaman cetak / PDF E-Ticket
├── index.php               # Beranda & pencarian cepat
├── jadwal.php              # Daftar & filter jadwal keberangkatan
├── login.php
├── logout.php
├── pesan.php               # Form & proses transaksi pemesanan
├── register.php
├── tiket_saya.php          # Riwayat tiket & form upload bukti
└── upload_bukti.php        # Handler validasi & upload gambar
```

## Cara Menjalankan di Lokal (XAMPP)

1. Clone repositori ini ke dalam folder `htdocs` XAMPP:
   ```bash
   git clone [https://github.com/sbchristian27/tiketbus-online.git](https://github.com/sbchristian27/tiketbus-online.git)
   ```
   *(atau sesuaikan nama foldernya dengan `BASE_URL` yang dipakai).*
2. Nyalakan **Apache** dan **MySQL** di XAMPP Control Panel.
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), buat database kosong bernama `db_tiketbus`, lalu **Import** file `database/schema.sql`.
4. Salin file `config/koneksi.example.php` menjadi `config/koneksi.php`, lalu sesuaikan `BASE_URL` dan kredensial database jika berbeda.
5. Pastikan folder `uploads/` memiliki izin tulis agar fitur upload bukti transfer berjalan.
6. Buka proyek di browser (contoh: `http://localhost/tiketbus-online/`).

### Membuat Akun Admin
1. Daftar akun baru lewat halaman `register.php`.
2. Buka phpMyAdmin → database `db_tiketbus` → tabel `users`.
3. Ubah kolom `role` akun tersebut dari `user` menjadi `admin`.
4. Logout lalu login kembali agar menu **Panel Admin** muncul di navbar.

## Catatan

- Rekening bank dan alur pembayaran di dalam aplikasi ini bersifat **simulasi (dummy)** untuk keperluan belajar.
- File kredensial asli (`config/koneksi.php`) dan file gambar di dalam `uploads/` sengaja diabaikan melalui `.gitignore`.
