CREATE DATABASE IF NOT EXISTS pemweb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pemweb;

CREATE TABLE IF NOT EXISTS mahasiswa (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nim        VARCHAR(20)  NOT NULL UNIQUE,
    nama       VARCHAR(100) NOT NULL,
    prodi      VARCHAR(100) NOT NULL,
    foto       VARCHAR(100) NULL,            -- nama berkas di storage/uploads/foto
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS mata_kuliah (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    kode       VARCHAR(10)  NOT NULL UNIQUE,
    nama       VARCHAR(100) NOT NULL,
    sks        TINYINT UNSIGNED NOT NULL,
    silabus    VARCHAR(100) NULL,            -- nama berkas di storage/uploads/silabus
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(30)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,        -- hash bcrypt (password_hash)
    role       VARCHAR(20)  NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Akun demo: username "admin", password "admin123" (ganti setelah demo!)
INSERT IGNORE INTO users (username, password, role) VALUES
('admin', '$2y$10$PV54Pr7X1D2O2VtRdt9OVO3Xn8.6wb4EoM1ZcGDPIKqw1xwS0nVX2', 'admin');

INSERT IGNORE INTO mahasiswa (nim, nama, prodi) VALUES
('20240001', 'Contoh Mahasiswa', 'Informatika');
INSERT IGNORE INTO mata_kuliah (kode, nama, sks) VALUES
('IF101', 'Pemrograman Web', 3);
