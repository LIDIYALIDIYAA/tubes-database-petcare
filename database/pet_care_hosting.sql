-- ============================================================
-- DATABASE HOSTING VERSION: pet_care
-- Gunakan file ini saat impor ke phpMyAdmin shared hosting
-- (InfinityFree / Alwaysdata / cPanel) karena tanpa perintah
-- CREATE DATABASE dan USE.
-- ============================================================

-- 1. Tabel Pemilik Hewan (owners)
CREATE TABLE IF NOT EXISTS `owners` (
  `id_owner` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_pemilik` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `email` VARCHAR(100) NULL,
  `alamat` TEXT NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Tabel Hewan Peliharaan (pets) -> Relasi Many-to-One ke owners
CREATE TABLE IF NOT EXISTS `pets` (
  `id_pet` INT AUTO_INCREMENT PRIMARY KEY,
  `id_owner` INT NOT NULL,
  `nama_hewan` VARCHAR(80) NOT NULL,
  `jenis_hewan` VARCHAR(80) NOT NULL,
  `ras` VARCHAR(80) NOT NULL DEFAULT '-',
  `jenis_kelamin` ENUM('Jantan', 'Betina') NOT NULL,
  `umur_bulan` INT NOT NULL DEFAULT 1,
  `berat_kg` DECIMAL(5,2) NOT NULL DEFAULT 1.00,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_pets_owner`
    FOREIGN KEY (`id_owner`) REFERENCES `owners`(`id_owner`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Tabel Dokter / Groomer (staff)
CREATE TABLE IF NOT EXISTS `staff` (
  `id_staff` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_staff` VARCHAR(100) NOT NULL,
  `jabatan` ENUM('Dokter Hewan', 'Groomer', 'Perawat Hewan') NOT NULL,
  `spesialisasi` VARCHAR(100) NOT NULL DEFAULT 'Umum',
  `no_hp` VARCHAR(20) NOT NULL,
  `status_aktif` ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Tabel Layanan Perawatan (services)
CREATE TABLE IF NOT EXISTS `services` (
  `id_service` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_layanan` VARCHAR(100) NOT NULL,
  `kategori` ENUM('Kesehatan', 'Grooming', 'Vaksinasi', 'Penitipan') NOT NULL,
  `harga` DECIMAL(12,2) NOT NULL,
  `durasi_menit` INT NOT NULL DEFAULT 30,
  `deskripsi` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Tabel Kunjungan / Transaksi Perawatan (appointments)
CREATE TABLE IF NOT EXISTS `appointments` (
  `id_appointment` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_booking` VARCHAR(20) NOT NULL UNIQUE,
  `id_pet` INT NOT NULL,
  `id_staff` INT NOT NULL,
  `id_service` INT NOT NULL,
  `tanggal_kunjungan` DATETIME NOT NULL,
  `keluhan_catatan` TEXT NULL,
  `status` ENUM('Terjadwal', 'Proses', 'Selesai', 'Batal') NOT NULL DEFAULT 'Terjadwal',
  `total_biaya` DECIMAL(12,2) NOT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_app_pet`
    FOREIGN KEY (`id_pet`) REFERENCES `pets`(`id_pet`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_app_staff`
    FOREIGN KEY (`id_staff`) REFERENCES `staff`(`id_staff`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_app_service`
    FOREIGN KEY (`id_service`) REFERENCES `services`(`id_service`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Tabel Rekam Medis & Catatan Perawatan (medical_records)
CREATE TABLE IF NOT EXISTS `medical_records` (
  `id_record` INT AUTO_INCREMENT PRIMARY KEY,
  `id_appointment` INT NOT NULL UNIQUE,
  `diagnosa` TEXT NOT NULL,
  `tindakan` TEXT NOT NULL,
  `obat_resep` VARCHAR(255) NULL,
  `kontrol_berikutnya` DATE NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_med_app`
    FOREIGN KEY (`id_appointment`) REFERENCES `appointments`(`id_appointment`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DATA DUMMY AWAL (DML - INSERT)
-- ============================================================

INSERT INTO `owners` (`nama_pemilik`, `no_hp`, `email`, `alamat`) VALUES
('Andi Pratama', '081234567890', 'andi.pratama@email.com', 'Jl. Soekarno Hatta No. 12, Palu'),
('Siti Rahmawati', '082198765432', 'siti.rahma@email.com', 'Jl. Ahmad Yani No. 45, Palu'),
('Budi Santoso', '085211223344', 'budi.santoso@email.com', 'Jl. Sam Ratulangi No. 8, Palu'),
('Dewi Lestari', '081355667788', 'dewi.lestari@email.com', 'Jl. Towua No. 21, Palu');

INSERT INTO `pets` (`id_owner`, `nama_hewan`, `jenis_hewan`, `ras`, `jenis_kelamin`, `umur_bulan`, `berat_kg`) VALUES
(1, 'Mochi', 'Kucing', 'Persian', 'Betina', 14, 3.80),
(1, 'Oreo', 'Kucing', 'Domestik', 'Jantan', 8, 2.90),
(2, 'Bruno', 'Anjing', 'Golden Retriever', 'Jantan', 24, 26.50),
(3, 'Snowy', 'Kelinci', 'Anggora', 'Betina', 10, 1.85),
(4, 'Coco', 'Anjing', 'Poodle', 'Betina', 18, 5.40);

INSERT INTO `staff` (`nama_staff`, `jabatan`, `spesialisasi`, `no_hp`, `status_aktif`) VALUES
('drh. Rina Wijaya', 'Dokter Hewan', 'Penyakit Dalam & Bedah Minor', '081144556677', 'Aktif'),
('drh. Hendra Kusuma', 'Dokter Hewan', 'Vaksinasi & Nutrisi', '081277889900', 'Aktif'),
('Fajar Nugroho', 'Groomer', 'Styling & Anti-Jamur', '085399887766', 'Aktif'),
('Nadia Putri', 'Perawat Hewan', 'Rawat Inap & Penitipan', '082233445566', 'Aktif');

INSERT INTO `services` (`nama_layanan`, `kategori`, `harga`, `durasi_menit`, `deskripsi`) VALUES
('Pemeriksaan Kesehatan Umum', 'Kesehatan', 100000.00, 30, 'Cek fisik lengkap, suhu tubuh, detak jantung, dan konsultasi dokter hewan.'),
('Grooming Lengkap & Mandi Jamur', 'Grooming', 120000.00, 60, 'Mandi shampoo anti-jamur/kutu, potong kuku, bersihkan telinga, dan blow dry.'),
('Vaksinasi Tahunan (Rabies / F3)', 'Vaksinasi', 250000.00, 25, 'Pemberian vaksin inti beserta buku catatan vaksin resmi.'),
('Penitipan Harian (Pet Hotel)', 'Penitipan', 85000.00, 1440, 'Penitipan ber-AC, pakan 2x sehari, dan laporan foto harian.'),
('Sterilisasi / Tindakan Medis Ringan', 'Kesehatan', 450000.00, 90, 'Tindakan medis terstandar oleh dokter hewan berpengalaman.');

INSERT INTO `appointments` (`kode_booking`, `id_pet`, `id_staff`, `id_service`, `tanggal_kunjungan`, `keluhan_catatan`, `status`, `total_biaya`) VALUES
('PC-20261201-01', 1, 3, 2, '2026-12-01 10:00:00', 'Bulu kusut di bagian leher', 'Selesai', 120000.00),
('PC-20261203-02', 3, 1, 1, '2026-12-03 14:30:00', 'Nafsu makan berkurang sejak kemarin', 'Selesai', 100000.00),
('PC-20261205-03', 2, 2, 3, '2026-12-05 09:00:00', 'Vaksinasi rutin pertama', 'Selesai', 250000.00),
('PC-20261208-04', 4, 3, 2, '2026-12-08 11:00:00', 'Grooming rutin bulanan', 'Proses', 120000.00),
('PC-20261209-05', 5, 1, 1, '2026-12-09 15:00:00', 'Cek kesehatan sebelum penitipan', 'Terjadwal', 100000.00);

INSERT INTO `medical_records` (`id_appointment`, `diagnosa`, `tindakan`, `obat_resep`, `kontrol_berikutnya`) VALUES
(1, 'Kulit sehat, terdapat sedikit ketombe ringan', 'Grooming anti-jamur dan penyisiran bulu mati', 'Vitamin bulu Omega-3', NULL),
(2, 'Gangguan pencernaan ringan', 'Pemberian probiotik dan observasi suhu tubuh', 'Probiotik PetCare 2x1, Vitamin B-Complex', '2026-12-10'),
(3, 'Kondisi sehat, layak vaksin', 'Injeksi vaksin F3 dosis pertama', 'Tidak ada (observasi 15 menit pasca vaksin)', '2027-01-05');
