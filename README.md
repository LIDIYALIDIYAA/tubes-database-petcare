# PET-CARE — Sistem Informasi Manajemen Klinik & Perawatan Hewan

Aplikasi web berbasis **PHP 8 (PDO)** dan **MySQL** untuk mengelola data pemilik hewan, pasien hewan peliharaan, layanan perawatan, tenaga medis/groomer, jadwal kunjungan, rekam medis, hingga laporan pendapatan.

> **Live Demo:** _(isi URL setelah deploy, mis. `https://namasite.infinityfreeapp.com/`)_

---

## Fitur Utama

- **Dashboard Ringkasan**: Statistik jumlah pemilik, hewan, kunjungan, total pendapatan selesai, dan pencarian cepat.
- **CRUD Pemilik (`owners.php`)**: Kelola data pemilik hewan peliharaan.
- **CRUD Hewan (`pets.php`)**: Kelola data hewan yang terhubung ke pemilik (`FOREIGN KEY`).
- **CRUD Layanan & Staff (`services.php`)**: Kelola daftar layanan, tarif, durasi, serta dokter/groomer/perawat.
- **Kunjungan & Rekam Medis (`appointments.php`)**: Pendaftaran kunjungan dengan kode booking otomatis (`PC-YYYYMMDD-XX`), pembaruan status (`Terjadwal`, `Proses`, `Selesai`, `Batal`), dan pencatatan rekam medis.
- **Laporan (`reports.php`)**: Rekapitulasi pendapatan, statistik jenis hewan, produktivitas staff, dan riwayat medis siap cetak.

## Teknologi

- **Backend:** PHP 8.0+ (PDO Prepared Statements)
- **Database:** MySQL / MariaDB (`InnoDB`, `utf8mb4`)
- **Frontend:** HTML5 & CSS3 responsif

## Struktur Proyek

```text
pet-care/
├── assets/                          # CSS dan gambar
├── config/
│   ├── database.php                 # Koneksi PDO & auto-setup lokal
│   └── database.local.php.example   # Template kredensial database hosting
├── database/
│   ├── pet_care.sql                 # Skema + data dummy (untuk lokal / auto-setup)
│   └── pet_care_hosting.sql         # Skema + data dummy (tanpa CREATE DATABASE/USE)
├── includes/
│   ├── header.php                   # Navigasi & header
│   └── footer.php                   # Footer
├── index.php                        # Dashboard
├── owners.php                       # CRUD Pemilik
├── pets.php                         # CRUD Hewan
├── services.php                     # CRUD Layanan & Staff
├── appointments.php                 # CRUD Kunjungan & Rekam Medis
└── reports.php                      # Laporan & cetak
```

## Cara Menjalankan di Lokal (Laragon / XAMPP)

1. Jalankan service **MySQL** (port `3306`).
2. Pastikan menggunakan **PHP 8.0+**.
3. Jalankan server PHP bawaan di folder proyek:
   ```powershell
   php -S localhost:8000
   ```
4. Buka `http://localhost:8000` di browser.  
   Database `pet_care` dan data dummy akan dibuat otomatis dari `database/pet_care.sql` jika belum ada.

## Cara Deploy ke Hosting (InfinityFree / Alwaysdata / cPanel)

1. Buat database MySQL baru di panel hosting (catat Host, Nama DB, User, Password).
2. Buka **phpMyAdmin** di hosting, pilih database yang dibuat, lalu impor `database/pet_care_hosting.sql`.
3. Upload semua file proyek (kecuali `.git`) ke folder web root (`htdocs/` atau `public_html/`).
4. Salin `config/database.local.php.example` menjadi `config/database.local.php` **langsung di server**, lalu isi kredensial database hosting (atau atur environment variable `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`).
5. Pastikan versi PHP hosting diatur ke **PHP 8.0 atau lebih baru**.
