# Panduan Deploy PORTAL DDA 2027 (Netlify, XAMPP, & Docker)

Website ini kini dibangun sebagai **portal statis (`index.html`) + Serverless Function (`netlify/functions/check-drive.js`)** tanpa database dan tanpa login, sehingga dapat langsung di-deploy ke **Netlify** maupun dijalankan di **Apache/XAMPP** dan **Docker**.

---

## Opsi 1: Deploy ke Netlify (Direkomendasikan — Gratis)

1. Push seluruh perubahan repo ini ke GitHub (`main`).
2. Buka [Netlify](https://app.netlify.com) -> **Add new site** -> **Import an existing project** -> pilih repo GitHub Anda.
3. Pada pengaturan build Netlify (sudah otomatis dibaca dari `netlify.toml`):
   - **Build command:** *(kosongkan)*
   - **Publish directory:** `.`
   - **Functions directory:** `netlify/functions`
4. Klik **Deploy site**.
5. Setelah live:
   - Halaman utama `/` otomatis memuat `index.html`.
   - Endpoint `/.netlify/functions/check-drive` otomatis memantau isi folder Google Drive & Spreadsheet berdasarkan `config/drive_links.json`.

> **Penting:** Jika Anda men-deploy ke Netlify dengan cara drag-and-drop folder (bukan via Git), Netlify Functions tidak selalu ter-deploy; gunakan **Import from GitHub** atau Netlify CLI (`netlify deploy --prod`) agar fungsi `netlify/functions/check-drive.js` aktif.

---

## Opsi 2: Deploy ke Railway / Render / VPS (Docker)

1. Push repo ke GitHub atau jalankan `docker compose up -d --build`.
2. Apache di dalam container akan menyajikan `index.html` dan endpoint `api/check-drive.php`.
