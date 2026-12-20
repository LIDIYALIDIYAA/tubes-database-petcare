# LAPORAN TUGAS BESAR BASIS DATA
## APLIKASI DATABASE: **PET-CARE**
*(Sistem Informasi Manajemen Klinik & Perawatan Hewan Peliharaan)*

---

### Identitas Tim (Maksimal 4 Mahasiswa)
| No | Nama Mahasiswa | NIM | Peran |
|----|----------------|-----|-------|
| 1  | *(Isi Nama Anggota 1)* | *(NIM)* | Database Designer & Backend |
| 2  | *(Isi Nama Anggota 2)* | *(NIM)* | Frontend & UI/UX |
| 3  | *(Isi Nama Anggota 3)* | *(NIM)* | SQL Query & Testing |
| 4  | *(Isi Nama Anggota 4)* | *(NIM)* | Penyusun Laporan |

**Mata Kuliah:** Basis Data / Praktikum Basis Data  
**Nama Database:** `pet_care`  
**DBMS:** MySQL 8.0 (Laragon)  
**Bahasa Pemrograman:** PHP 8.1 (PDO) + HTML/CSS  

---

## BAB I. PENDAHULUAN

### 1.1 Latar Belakang
Layanan klinik dan perawatan hewan peliharaan (*pet care*) mencakup pendaftaran pemilik hewan, pendataan pasien hewan, penjadwalan layanan (kesehatan, grooming, vaksinasi, dan penitipan), penugasan dokter/groomer, hingga pencatatan rekam medis. Pengelolaan data secara manual rentan menimbulkan duplikasi data, kesulitan melacak riwayat medis hewan, serta lamanya proses rekapitulasi pendapatan.

Oleh karena itu, dibangunlah aplikasi database **PET-CARE** berbasis web menggunakan **MySQL** dan **PHP (PDO)** agar seluruh data operasional tersimpan terstruktur, saling berelasi, dan mudah diakses secara *real-time*.

### 1.2 Rumusan Masalah
1. Bagaimana merancang skema basis data relasional `pet_care` yang mampu mengelola data pemilik, hewan peliharaan, tenaga medis, layanan, kunjungan, dan rekam medis secara terintegrasi?
2. Bagaimana mengimplementasikan perintah SQL (DDL, DML, Fungsi Agregat, dan `JOIN`) ke dalam aplikasi web yang mudah digunakan?

### 1.3 Tujuan
1. Membangun database `pet_care` dengan normalisasi dan relasi *Foreign Key* yang valid.
2. Membuat aplikasi web CRUD (*Create, Read, Update, Delete*) lengkap dengan dashboard statistik dan laporan otomatis.

---

## BAB II. PERANCANGAN BASIS DATA (`pet_care`)

### 2.1 Entity Relationship Diagram (ERD)
```mermaid
erDiagram
    OWNERS ||--o{ PETS : "memiliki"
    PETS ||--o{ APPOINTMENTS : "melakukan"
    STAFF ||--o{ APPOINTMENTS : "menangani"
    SERVICES ||--o{ APPOINTMENTS : "dipilih_pada"
    APPOINTMENTS ||--o| MEDICAL_RECORDS : "menghasilkan"

    OWNERS {
        int id_owner PK
        varchar nama_pemilik
        varchar no_hp
        varchar email
        text alamat
    }
    PETS {
        int id_pet PK
        int id_owner FK
        varchar nama_hewan
        enum jenis_hewan
        varchar ras
        enum jenis_kelamin
        int umur_bulan
        decimal berat_kg
    }
    STAFF {
        int id_staff PK
        varchar nama_staff
        enum jabatan
        varchar spesialisasi
        varchar no_hp
        enum status_aktif
    }
    SERVICES {
        int id_service PK
        varchar nama_layanan
        enum kategori
        decimal harga
        int durasi_menit
    }
    APPOINTMENTS {
        int id_appointment PK
        varchar kode_booking
        int id_pet FK
        int id_staff FK
        int id_service FK
        datetime tanggal_kunjungan
        enum status
        decimal total_biaya
    }
    MEDICAL_RECORDS {
        int id_record PK
        int id_appointment FK
        text diagnosa
        text tindakan
        varchar obat_resep
        date kontrol_berikutnya
    }
```

### 2.2 Struktur Tabel
1. **`owners`**: Menyimpan data pemilik hewan (`id_owner` sebagai Primary Key).
2. **`pets`**: Menyimpan data hewan peliharaan, berelasi *Many-to-One* ke `owners` melalui `id_owner` (`ON DELETE CASCADE`).
3. **`staff`**: Menyimpan data dokter hewan, groomer, dan perawat hewan.
4. **`services`**: Menyimpan katalog layanan (Kesehatan, Grooming, Vaksinasi, Penitipan) beserta tarif dan durasi.
5. **`appointments`**: Tabel transaksi kunjungan yang menghubungkan `pets`, `staff`, dan `services`.
6. **`medical_records`**: Menyimpan hasil diagnosa, tindakan, resep obat, dan jadwal kontrol berdasarkan `id_appointment` (`UNIQUE`).

---

## BAB III. IMPLEMENTASI SQL

Seluruh skema dan data awal tersimpan pada file `database/pet_care.sql`.

### 3.1 Data Definition Language (DDL)
```sql
CREATE DATABASE IF NOT EXISTS `pet_care`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `pet_care`;
```
Setiap tabel dibuat menggunakan engine `InnoDB` untuk mendukung integritas referensial (`FOREIGN KEY`).

### 3.2 Data Manipulation Language (DML)
Aplikasi menerapkan `INSERT`, `SELECT`, `UPDATE`, dan `DELETE` menggunakan **PDO Prepared Statements** untuk mencegah *SQL Injection*.

### 3.3 Fungsi Agregat & JOIN Multi-Tabel
1. **Dashboard Statistik (`COUNT`, `SUM`, `COALESCE`)**:
   ```sql
   SELECT COALESCE(SUM(total_biaya), 0)
   FROM appointments
   WHERE status = 'Selesai';
   ```
2. **Statistik Jenis Hewan (`GROUP BY`, `AVG`)**:
   ```sql
   SELECT jenis_hewan, COUNT(*) AS jumlah, ROUND(AVG(umur_bulan), 1) AS rata_umur
   FROM pets
   GROUP BY jenis_hewan
   ORDER BY jumlah DESC;
   ```
3. **Laporan Kunjungan Lengkap (`INNER JOIN` 5 Tabel + `LEFT JOIN`)**:
   Menggabungkan tabel `appointments`, `pets`, `owners`, `services`, `staff`, dan `medical_records` untuk menampilkan informasi menyeluruh pada satu tampilan tabel.

---

## BAB IV. IMPLEMENTASI APLIKASI WEB

### 4.1 Struktur Direktori Proyek
```text
pet-care/
├── assets/
│   └── style.css                # Desain antarmuka responsif
├── config/
│   └── database.php             # Koneksi PDO & auto-inisialisasi database pet_care
├── database/
│   └── pet_care.sql             # Skema DDL & data dummy awal
├── includes/
│   ├── header.php               # Navigasi sidebar & layout atas
│   └── footer.php               # Penutup layout
├── index.php                    # Dashboard ringkasan & pencarian kunjungan
├── owners.php                   # CRUD Data Pemilik Hewan
├── pets.php                     # CRUD Data Hewan Peliharaan
├── services.php                 # CRUD Layanan & Staff
├── appointments.php             # CRUD Kunjungan, Status, & Rekam Medis
├── reports.php                  # Laporan Agregat & Riwayat Medis (siap cetak)
└── LAPORAN_APLIKASI_PET_CARE.md # Laporan Tugas Besar
```

### 4.2 Fitur Utama Aplikasi
1. **Auto-Setup Database**: Saat aplikasi pertama kali diakses dan MySQL aktif, `config/database.php` otomatis membuat database `pet_care` dan mengimpor `database/pet_care.sql` jika belum tersedia.
2. **Dashboard & Pencarian Cepat**: Menampilkan jumlah pemilik, jumlah hewan, jumlah kunjungan, total pendapatan selesai, serta pencarian kunjungan.
3. **Manajemen Pemilik & Hewan**: CRUD penuh dengan validasi relasi pemilik-hewan.
4. **Manajemen Layanan & Staff**: Pengelolaan katalog tarif layanan dan daftar dokter/groomer.
5. **Kunjungan & Rekam Medis**: Pendaftaran kunjungan dengan kode booking otomatis (`PC-YYYYMMDD-XXX`), ubah status langsung (`Terjadwal`, `Proses`, `Selesai`, `Batal`), serta form pengisian rekam medis.
6. **Laporan & Cetak**: Rekap pendapatan per kategori layanan, produktivitas petugas, dan riwayat rekam medis lengkap dengan tombol cetak.

### 4.3 Cara Menjalankan Aplikasi
1. Jalankan **MySQL** (melalui **Laragon** -> *Start All* atau *Start MySQL*).
2. Jalankan server PHP bawaan pada folder proyek:
   ```powershell
   D:\laragon\bin\php\php-8.1.10-Win32-vs16-x64\php.exe -S localhost:8000 -t "C:\Users\ASUS VIVOBOOK\pet-care"
   ```
3. Buka browser dan akses: **`http://localhost:8000`**.

---

## BAB V. PENUTUP

### 5.1 Kesimpulan
Aplikasi database **PET-CARE** berhasil mengintegrasikan perancangan basis data relasional MySQL (`pet_care`) dengan antarmuka web PHP yang fungsional. Seluruh kebutuhan pengelolaan data pemilik, hewan, layanan, transaksi kunjungan, hingga rekam medis dan laporan agregat dapat berjalan dengan baik.

### 5.2 Saran
Untuk pengembangan selanjutnya, aplikasi dapat ditambahkan fitur autentikasi login multi-role (Admin, Dokter, Kasir) serta ekspor laporan ke format PDF/Excel.
