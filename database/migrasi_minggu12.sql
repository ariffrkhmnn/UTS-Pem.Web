-- Jalankan HANYA jika database `pemweb` sudah ada dari tugas sebelumnya (UTS).
-- Untuk instalasi baru cukup import schema.sql.
USE pemweb;

ALTER TABLE mahasiswa   ADD COLUMN foto    VARCHAR(100) NULL AFTER prodi;
ALTER TABLE mata_kuliah ADD COLUMN silabus VARCHAR(100) NULL AFTER sks;

CREATE TABLE IF NOT EXISTS users (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    username   VARCHAR(30)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    role       VARCHAR(20)  NOT NULL DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
-- Buat akun lewat halaman /register atau POST /api/register.
