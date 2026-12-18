CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    no_hp VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('user', 'admin') NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE buses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_po VARCHAR(100) NOT NULL,
    kode_bus VARCHAR(20) NOT NULL UNIQUE,
    kelas ENUM('Ekonomi', 'Eksekutif', 'Sleeper') NOT NULL,
    kapasitas_kursi INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    bus_id INT NOT NULL,
    kota_asal VARCHAR(100) NOT NULL,
    kota_tujuan VARCHAR(100) NOT NULL,
    tgl_berangkat DATE NOT NULL,
    jam_berangkat TIME NOT NULL,
    harga INT NOT NULL,
    FOREIGN KEY (bus_id) REFERENCES buses(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_booking VARCHAR(30) NOT NULL UNIQUE,
    user_id INT NOT NULL,
    schedule_id INT NOT NULL,
    jumlah_kursi INT NOT NULL,
    nomor_kursi VARCHAR(100) NULL,
    total_harga INT NOT NULL,
    status ENUM('pending', 'menunggu_verifikasi', 'lunas', 'batal') NOT NULL DEFAULT 'pending',
    bukti_bayar VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (schedule_id) REFERENCES schedules(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO buses (nama_po, kode_bus, kelas, kapasitas_kursi) VALUES
('PO Nusantara Jaya', 'NJ-01', 'Eksekutif', 32),
('PO Senja Express', 'SE-02', 'Sleeper', 20);

INSERT INTO schedules (bus_id, kota_asal, kota_tujuan, tgl_berangkat, jam_berangkat, harga) VALUES
(1, 'Jakarta', 'Bandung', '2026-12-25', '08:00:00', 150000),
(1, 'Jakarta', 'Yogyakarta', '2026-12-26', '19:00:00', 320000),
(2, 'Jakarta', 'Surabaya', '2026-12-26', '18:30:00', 480000);