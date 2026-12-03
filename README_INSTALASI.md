# PORTAL DDA 2027 – KOTA DEPOK
**Tagline:** *"Kolaborasi Data, Mewujudkan Statistik Kota Depok yang Berkualitas"*

Portal direktori dokumen digital dan monitoring upload resmi untuk mendukung kegiatan **Penyusunan Publikasi Kota Depok Dalam Angka 2027 (DDA 2027)** di **BPS Kota Depok**, berbasis **tautan Google Drive & Google Spreadsheet** tanpa database dan tanpa sistem login pengguna.

---

## 1. Struktur Folder Proyek
- `index.html` — Halaman Beranda (Landing Page, Ringkasan Monitoring & Akses Cepat Google Drive)
- `modules/instansi/index.html` — Halaman direktori **19 Instansi / Perangkat Daerah** dengan 2 tombol utama (**Isi Spreadsheet** dan **Upload Dokumen**)
- `modules/monitoring/index.html` — Halaman **Monitoring Upload** (membaca isi folder Google Drive & status Link Spreadsheet)
- `modules/panduan/index.html` — Panduan akses Google Drive, Spreadsheet, dan pengelolaan konfigurasi
- `config/drive_links.json` — **Satu-satunya file konfigurasi utama** untuk tautan Google Drive (`drive_url`), Google Spreadsheet (`spreadsheet_url`), identitas portal, dan status monitoring
- `netlify.toml` & `netlify/functions/check-drive.js` — Konfigurasi deploy **Netlify** + fungsi serverless pemantau Google Drive & Spreadsheet
- `api/check-drive.php` — Endpoint pemantau Google Drive & Spreadsheet untuk **Apache/XAMPP/Docker**

---

## 2. Cara Mengelola Tautan & Monitoring Upload

Seluruh tautan dan status dikelola melalui satu file: **`config/drive_links.json`**.

1. Isi **`root_drive_url`** dengan tautan folder induk Google Drive PORTAL DDA 2027.
2. Pada masing-masing dari 19 **`instansi`**:
   - **`spreadsheet_url`**: Tautan Google Spreadsheet instansi untuk tombol **Isi Spreadsheet**.
   - **`drive_url`**: Tautan folder Google Drive instansi untuk tombol **Upload Dokumen** dan pemantauan otomatis **Monitoring Upload**.
3. Pastikan izin berbagi folder Google Drive dibuka (*"Siapa saja yang memiliki link"*) agar **Monitoring Upload** otomatis mendeteksi berkas yang diunggah.
4. Simpan dan push ke GitHub (bila menggunakan Netlify) agar pembaruan otomatis ter-deploy.
