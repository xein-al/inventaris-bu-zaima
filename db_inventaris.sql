-- Database dan tabel untuk Sistem Inventaris Kelas
CREATE DATABASE IF NOT EXISTS db_inventaris;
USE db_inventaris;

DROP TABLE IF EXISTS barang;

CREATE TABLE barang (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(10) NOT NULL UNIQUE,
    nama_barang VARCHAR(100) NOT NULL,
    kategori VARCHAR(30) NOT NULL,
    jumlah INT NOT NULL,
    kondisi VARCHAR(20) NOT NULL,
    tanggal_masuk DATE NOT NULL,
    keterangan TEXT NULL
);

INSERT INTO barang (kode_barang, nama_barang, kategori, jumlah, kondisi, tanggal_masuk, keterangan) VALUES
('BRG001', 'Proyektor Epson', 'Elektronik', 2, 'Baik', '2026-01-10', 'Digunakan untuk presentasi di kelas'),
('BRG002', 'Papan Tulis', 'Furniture', 1, 'Baik', '2025-07-15', 'Papan tulis putih ukuran besar'),
('BRG003', 'Kursi Siswa', 'Furniture', 30, 'Rusak', '2024-08-20', 'Beberapa kursi kaki tidak stabil');
