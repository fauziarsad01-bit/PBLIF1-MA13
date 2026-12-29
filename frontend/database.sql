SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- =====================================================================
-- 1. DATABASE AKADEMIK
-- =====================================================================
CREATE DATABASE IF NOT EXISTS `akademik` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `akademik`;

DROP TABLE IF EXISTS `mahasiswa`, `dosen`, `pegawai`;

CREATE TABLE `mahasiswa` (
  `nim`      VARCHAR(20)  NOT NULL,
  `nama`     VARCHAR(100) NOT NULL,
  `jurusan`  VARCHAR(60)  NOT NULL,
  `angkatan` VARCHAR(10)  NOT NULL,
  PRIMARY KEY (`nim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `dosen` (
  `nidn`    VARCHAR(20)  NOT NULL,
  `nama`    VARCHAR(100) NOT NULL,
  `alamat`  VARCHAR(255) NOT NULL,
  `jabatan` VARCHAR(60)  NOT NULL,
  PRIMARY KEY (`nidn`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE `pegawai` (
  `nik`    VARCHAR(20)  NOT NULL,
  `nama`   VARCHAR(100) NOT NULL,
  `bagian` VARCHAR(60)  NOT NULL,
  PRIMARY KEY (`nik`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO `mahasiswa` (`nim`, `nama`, `jurusan`, `angkatan`) VALUES
('3312611115', 'Muhammad Fauzi Akbar Arsad', 'Teknik Informatika', '2026'),
('3312611116', 'Muhammad Fajar Nurdianto',   'Teknik Informatika', '2026');

INSERT INTO `dosen` (`nidn`, `nama`, `alamat`, `jabatan`) VALUES
('125331', 'Cyntia', 'Kepulauan Riau, Batam.', 'Dosen');

INSERT INTO `pegawai` (`nik`, `nama`, `bagian`) VALUES
('3312611115', 'ojik', 'Pamdal');


-- =====================================================================
-- 2. DATABASE TEMUAN BARANG HILANG (T&B Polibatam)
--    FR-01 kategori | FR-02/06 barang | FR-04 riwayat & klaim
--    FR-07 view rekap | Notifikasi dari riwayat
-- =====================================================================
CREATE DATABASE IF NOT EXISTS `temuan_barang_hilang` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `temuan_barang_hilang`;

DROP VIEW  IF EXISTS `v_rekap_bulanan`, `v_ringkasan_status`, `v_notifikasi`;
DROP TABLE IF EXISTS `klaim`, `riwayat`, `barang`, `lokasi`, `kategori`, `admin`;

-- Admin (verifikasi klaim, kelola kategori). Pengguna biasa tanpa login.
CREATE TABLE `admin` (
  `id`       INT AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(50)  NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL COMMENT 'hash password_hash() PHP',
  `nama`     VARCHAR(100) NOT NULL,
  `dibuat`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- FR-01 Kategori barang
CREATE TABLE `kategori` (
  `id`   INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Daftar lokasi kampus (dropdown Lokasi)
CREATE TABLE `lokasi` (
  `id`   INT AUTO_INCREMENT PRIMARY KEY,
  `nama` VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- FR-02 Laporan barang hilang / ditemukan
CREATE TABLE `barang` (
  `id`        INT AUTO_INCREMENT PRIMARY KEY,
  `status`    ENUM('Hilang','Ditemukan') NOT NULL COMMENT 'tipe laporan',
  `nama`      VARCHAR(100) NOT NULL,
  `kategori`  VARCHAR(50)  NOT NULL,
  `lokasi`    VARCHAR(100) NOT NULL,
  `tanggal`   DATE NOT NULL,
  `kontak`    VARCHAR(100) NOT NULL COMMENT 'WA 08xx / email',
  `deskripsi` TEXT NOT NULL COMMENT 'ciri-ciri',
  `foto`      VARCHAR(255) NOT NULL DEFAULT '',
  `progres`   ENUM('Aktif','Cocok / Ditemukan','Dikembalikan','Ditutup') NOT NULL DEFAULT 'Aktif',
  `dibuat`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_status` (`status`),
  INDEX `idx_progres` (`progres`),
  INDEX `idx_tanggal` (`tanggal`),
  CONSTRAINT `fk_barang_kategori` FOREIGN KEY (`kategori`) REFERENCES `kategori` (`nama`)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- FR-04 Riwayat perubahan status (juga sumber Notifikasi)
CREATE TABLE `riwayat` (
  `id`        INT AUTO_INCREMENT PRIMARY KEY,
  `barang_id` INT NOT NULL,
  `judul`     VARCHAR(50) NOT NULL,
  `tanggal`   DATE NOT NULL,
  INDEX `idx_barang` (`barang_id`),
  CONSTRAINT `fk_riwayat_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Klaim kepemilikan (diverifikasi admin)
CREATE TABLE `klaim` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `barang_id`   INT NOT NULL,
  `nama`        VARCHAR(100) NOT NULL,
  `nim`         VARCHAR(30)  NOT NULL COMMENT 'NIM / NIP',
  `kontak`      VARCHAR(100) NOT NULL,
  `bukti`       TEXT NOT NULL,
  `foto_bukti`  VARCHAR(255) NOT NULL DEFAULT '',
  `status`      ENUM('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
  `dibuat`      TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_barang` (`barang_id`),
  INDEX `idx_status` (`status`),
  CONSTRAINT `fk_klaim_barang` FOREIGN KEY (`barang_id`) REFERENCES `barang` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------- Data awal ----------
-- Login admin: admin / admin123
INSERT INTO `admin` (`username`, `password`, `nama`) VALUES
('admin', '$2y$10$RRcxMRGvUAwc.XEh3Hjt8uo8BmJvyy0g0UFlFGv1KwUvGGtxXYLzm', 'Administrator T&B');

INSERT INTO `kategori` (`nama`) VALUES
('Elektronik'), ('Dompet & Tas'), ('Dokumen'), ('Kunci'), ('Pakaian'), ('Lainnya');

INSERT INTO `lokasi` (`nama`) VALUES
('GU Lt.7'), ('Kantin'), ('Parkir'), ('Perpustakaan'), ('Masjid'), ('Lab Komputer'), ('Lainnya');

INSERT INTO `barang` (`id`, `status`, `nama`, `kategori`, `lokasi`, `tanggal`, `kontak`, `deskripsi`, `progres`) VALUES
(1, 'Hilang',    'Laptop ASUS Zenbook',  'Elektronik',   'GU Lt.7',      '2026-10-21', '0812-3456-7801', 'Warna abu-abu, stiker kucing di cover belakang.', 'Aktif'),
(2, 'Ditemukan', 'Dompet Kulit Cokelat', 'Dompet & Tas', 'Kantin',       '2026-10-19', '0857-1122-3344', 'Ada gantungan beruang, berisi kartu mahasiswa.',  'Cocok / Ditemukan'),
(3, 'Ditemukan', 'Kunci Motor Honda',    'Kunci',        'Parkir',       '2026-10-16', '0821-5566-7788', 'Gantungan karet biru bertuliskan Polibatam.',     'Dikembalikan'),
(4, 'Hilang',    'Payung Hitam Lipat',   'Lainnya',      'Perpustakaan', '2026-10-10', '0813-9900-1122', 'Gagang kayu, ada pita merah di bagian tali.',     'Ditutup'),
(5, 'Ditemukan', 'Kartu Tanda Mahasiswa','Dokumen',      'Masjid',       '2026-11-05', 'pamdal@polibatam.ac.id', 'KTM atas nama mahasiswa Informatika, casing bening.', 'Aktif');

INSERT INTO `riwayat` (`barang_id`, `judul`, `tanggal`) VALUES
(1, 'Dilaporkan', '2026-10-21'),
(2, 'Dilaporkan', '2026-10-19'), (2, 'Cocok / Ditemukan', '2026-10-20'),
(3, 'Dilaporkan', '2026-10-16'), (3, 'Dikembalikan',      '2026-10-17'),
(4, 'Dilaporkan', '2026-10-10'), (4, 'Ditutup',           '2026-10-12'),
(5, 'Dilaporkan', '2026-11-05');

INSERT INTO `klaim` (`barang_id`, `nama`, `nim`, `kontak`, `bukti`, `status`) VALUES
(2, 'Rani Putri',   '3312501001', '081200001111', 'Di dalam dompet ada foto keluarga dan struk kopi.', 'Menunggu'),
(3, 'Budi Santoso', '3312501002', '081200002222', 'Kunci punya gantungan karet biru, motor Honda Beat hitam.', 'Disetujui');

-- ---------- View ----------
-- Notifikasi (perubahan status terbaru)
CREATE VIEW `v_notifikasi` AS
SELECT r.id, b.nama AS barang,
       IF(r.judul = 'Dilaporkan', 'Laporan Baru Terkirim', CONCAT('Status berubah: ', r.judul)) AS judul,
       IF(r.judul = 'Dilaporkan', 'BARU', 'STATUS') AS tag,
       r.tanggal
FROM riwayat r JOIN barang b ON b.id = r.barang_id
ORDER BY r.id DESC;

-- FR-07 Rekapitulasi per bulan
CREATE VIEW `v_rekap_bulanan` AS
SELECT DATE_FORMAT(tanggal, '%Y-%m') AS periode,
       SUM(status = 'Hilang')         AS hilang,
       SUM(status = 'Ditemukan')      AS ditemukan,
       SUM(progres = 'Dikembalikan')  AS dikembalikan,
       COUNT(*)                       AS total
FROM barang
GROUP BY periode
ORDER BY periode DESC;

-- Ringkasan status (Aktif / Cocok / Dikembalikan / Ditutup)
CREATE VIEW `v_ringkasan_status` AS
SELECT progres, COUNT(*) AS jumlah FROM barang GROUP BY progres;

SET FOREIGN_KEY_CHECKS = 1;
