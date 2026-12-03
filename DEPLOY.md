# Panduan Deploy PORTAL DDA 2027 (Docker + PostgreSQL + Persistent Upload)

Proyek ini telah disiapkan untuk deploy berbasis **Docker (PHP 8.3 + Apache + `pdo_pgsql`)** agar seluruh fitur—termasuk upload berkas ke disk lokal (`uploads/`), proteksi `.htaccess`, session login admin, dan database PostgreSQL—berjalan tanpa perlu merombak kode aplikasi.

---

## Ringkasan File Konfigurasi Deploy
- `Dockerfile` — Image PHP 8.3 Apache + ekstensi `pdo_pgsql` / `pgsql`, batas upload `32M` / `64M`, serta `AllowOverride All` untuk `.htaccess`.
- `docker-entrypoint.sh` — Menyesuaikan port dinamis `${PORT:-80}`, membuat ulang struktur & proteksi `.htaccess` di folder `uploads/` saat persistent volume baru dipasang, lalu menjalankan Apache.
- `health.php` — Endpoint healthcheck ringan (`/health.php` mengembalikan `{"status":"ok"}`).
- `render.yaml` — Blueprint untuk **Render** (Docker Web Service + Persistent Disk + PostgreSQL).
- `railway.json` — Konfigurasi build & healthcheck untuk **Railway**.
- `docker-compose.yml` & `.env.example` — Konfigurasi siap pakai untuk **VPS / Docker lokal**.

> **Catatan Database Otomatis:** Skema dan data awal (`database/portal_dda_2027.sql`) akan dibuat otomatis pada kunjungan pertama ke aplikasi atau `/test_db.php` selama koneksi PostgreSQL sudah terkonfigurasi.

---

## Opsi 1: Deploy ke Railway (Docker + Volume + PostgreSQL)

1. Push perubahan repo ini ke GitHub (`main`).
2. Buka [Railway](https://railway.com) -> **New Project** -> **Deploy from GitHub repo** -> pilih `PORTAL-DDA-2027`.
   - Railway otomatis membaca `Dockerfile` dan `railway.json`.
3. Di project yang sama, klik **+ New** -> **Database** -> **Add PostgreSQL**.
4. Masuk ke service **PORTAL-DDA-2027** -> tab **Variables** -> tambahkan:
   - `DATABASE_URL` = `${{Postgres.DATABASE_URL}}`
5. Masuk ke tab **Settings** / **Volumes** -> **Add Volume**:
   - **Mount Path:** `/var/www/html/uploads`
6. Generate domain publik di **Settings -> Networking -> Generate Domain**, lalu buka `/test_db.php` untuk verifikasi koneksi database.

---

## Opsi 2: Deploy ke Render (Blueprint `render.yaml`)

1. Push perubahan repo ini ke GitHub (`main`).
2. Buka [Render](https://render.com) -> **New +** -> **Blueprint** -> hubungkan repo `PORTAL-DDA-2027`.
3. Render akan otomatis membaca `render.yaml` untuk membuat:
   - Web service Docker `portal-dda-2027` dengan persistent disk di `/var/www/html/uploads` (memerlukan paket `starter` karena persistent disk di Render tidak tersedia di paket gratis).
   - Database PostgreSQL `portal-dda-db` dengan `DATABASE_URL` terhubung otomatis.
4. Setelah status **Live**, buka `https://<nama-app>.onrender.com/test_db.php` untuk memastikan seluruh 6 tabel terbentuk.

---

## Opsi 3: Deploy ke VPS / Server Sendiri (Docker Compose)

1. Salin `.env.example` menjadi `.env` dan ubah `DB_PASSWORD`:
   ```bash
   cp .env.example .env
   ```
2. Jalankan container aplikasi dan PostgreSQL:
   ```bash
   docker compose up -d --build
   ```
3. Akses aplikasi di `http://<IP-SERVER>:8080/` (atau pasang reverse proxy Nginx/Caddy dengan HTTPS di depannya; `includes/security.php` sudah mendukung header `X-Forwarded-Proto`).

---

## Verifikasi Pasca-Deploy
1. Cek `/health.php` -> harus merespons `{"status":"ok"}`.
2. Cek `/test_db.php` -> pastikan seluruh 6 tabel (`users`, `instansi`, `data_uploads`, `surat_pengantar`, `website_settings`, `activity_logs`) berstatus ada.
3. Login ke `/modules/admin/login.php` dengan akun bawaan (`admin` / `Admin@Depok2027`), lalu **segera ubah password** melalui tab **E. Keamanan & Log**.
