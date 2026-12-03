# PORTAL DDA 2027 – KOTA DEPOK
**Tagline:** *"Kolaborasi Data, Mewujudkan Statistik Kota Depok yang Berkualitas"*

Aplikasi web resmi untuk mendukung kegiatan **Penyusunan Publikasi Kota Depok Dalam Angka 2027 (DDA 2027)** di **BPS Kota Depok**.

---

## 1. Struktur Folder Proyek
Lokasi proyek: `C:\xampp\htdocs\PORTAL-DDA-2027\`

- `index.php` — Halaman Beranda (Landing Page)
- `config/` — Konfigurasi aplikasi (`app.php`) dan koneksi PDO PostgreSQL (`database.php`)
- `includes/` — Keamanan (`security.php`), helper (`helpers.php`), `header.php`, `footer.php`
- `modules/instansi/` — Daftar 19 Instansi Sumber Data & Link Pengumpulan Data
- `modules/upload_data/` — Menu Upload Data DDA 2026 (Multi-file Drag & Drop)
- `modules/surat_pengantar/` — Menu Upload Surat Pengantar Data Siap Rilis (PDF/Word + Pratinjau)
- `modules/monitoring/` — Dashboard Monitoring Real-Time & Grafik Chart.js
- `modules/panduan/` — Panduan Pengisian Data
- `modules/admin/` — Panel Administrator (Manajemen Instansi, Dokumen, Monitoring, Pengaturan Website, Ekspor Excel, Backup Database, Log Aktivitas)
- `uploads/` — Penyimpanan file terproteksi (`.htaccess` memblokir akses HTTP langsung)
- `database/portal_dda_2027.sql` — Skrip SQL instalasi skema & data awal

---

## 2. Petunjuk Instalasi & Konfigurasi PostgreSQL + Apache XAMPP (Windows)

> Aplikasi ini **hanya menggunakan PostgreSQL** (`pdo_pgsql`) dan tidak memerlukan layanan MySQL maupun phpMyAdmin.

1. **Aktifkan Layanan Apache (XAMPP) & PostgreSQL**:
   - Di **XAMPP Control Panel**, cukup jalankan **Apache** (MySQL tidak perlu dijalankan).
   - Pastikan layanan **PostgreSQL** sudah berjalan pada port `5432`.
   - Pastikan di `C:\xampp\php\php.ini` ekstensi `extension=pdo_pgsql` dan `extension=pgsql` sudah aktif (tidak diawali `;`).
2. **Sesuaikan Password PostgreSQL**:
   - Edit `C:\xampp\htdocs\PORTAL-DDA-2027\config\database.php` pada konstanta `DB_HOST`, `DB_PORT` (`5432`), `DB_USER` (`postgres`), dan **`DB_PASSWORD`** sesuai password PostgreSQL Anda.
3. **Database & Skema Otomatis (atau Impor Manual)**:
   - Setelah `DB_PASSWORD` sesuai, database `portal_dda_2027` dan seluruh tabelnya akan dibuat otomatis saat halaman aplikasi/diagnostik pertama kali dibuka.
   - Atau impor manual melalui **pgAdmin** / terminal `psql`:
     ```sql
     CREATE DATABASE portal_dda_2027 ENCODING 'UTF8';
     ```
     ```bat
     psql -U postgres -d portal_dda_2027 -f "C:/xampp/htdocs/PORTAL-DDA-2027/database/portal_dda_2027.sql"
     ```
4. **Cek Konfigurasi Upload PHP (`C:\xampp\php\php.ini`)** *(opsional, untuk file besar hingga 25 MB)*:
   - Pastikan `upload_max_filesize = 32M` dan `post_max_size = 64M` (restart Apache setelah mengubah `php.ini`).
5. **Uji Koneksi Database & Akses Aplikasi**:
   - Uji koneksi PostgreSQL di **`http://localhost/PORTAL-DDA-2027/test_db.php`**
   - Kunjungi halaman utama aplikasi di **`http://localhost/PORTAL-DDA-2027/`**

---

## 3. Akun Administrator Bawaan

- **URL Login:** `http://localhost/PORTAL-DDA-2027/modules/admin/login.php`
- **Username:** `admin`
- **Password:** `Admin@Depok2027`

> **Penting:** Segera ubah password administrator setelah login pertama melalui tab **E. Keamanan & Log** di Panel Administrator.

---

## 4. Fitur Keamanan yang Diterapkan

- Autentikasi administrator menggunakan `password_hash(..., PASSWORD_BCRYPT)` & `password_verify()`, disertai regenerasi session ID saat login.
- Proteksi **CSRF** pada seluruh form dan endpoint `POST`.
- Proteksi **SQL Injection** menggunakan PDO Prepared Statements (`ATTR_EMULATE_PREPARES => false`).
- Proteksi **XSS** menggunakan helper `e()` (`htmlspecialchars` UTF-8) di seluruh output HTML.
- Proteksi **Upload Berkas**: validasi ekstensi, validasi MIME aktual via `finfo`, penolakan double-extension berbahaya (`.php`, `.exe`, `.htaccess`, dll.), dan penamaan ulang acak di disk.
- Folder `uploads/` dilindungi `.htaccess` (`Require all denied` + `php_flag engine off`) sehingga file hanya dapat diunduh/ditinjau melalui handler terkontrol.
- Pencatatan aktivitas (`activity_logs`) dan fitur **Backup Database (.sql)** sekali klik di menu Administrator.
