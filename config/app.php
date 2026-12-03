<?php
/**
 * Konfigurasi Utama Aplikasi PORTAL DDA 2027 - KOTA DEPOK
 * Portal Direktori Dokumen Digital & Monitoring Upload Berbasis Tautan Google Drive
 * (Tanpa Database & Tanpa Autentikasi Pengguna)
 */

declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

define('APP_ROOT', dirname(__DIR__));

/**
 * Deteksi BASE_URL otomatis agar aplikasi bekerja baik di subfolder Apache/XAMPP
 * (mis. http://localhost/PORTAL-DDA-2027/) maupun di root server (mis. http://localhost:8000/).
 */
function detect_base_url(): string
{
    if (PHP_SAPI === 'cli') {
        return '';
    }

    $appRoot = realpath(APP_ROOT);
    if ($appRoot === false) {
        return '';
    }
    $appRootNorm = str_replace('\\', '/', rtrim($appRoot, '\\/'));

    $docRootRaw = $_SERVER['DOCUMENT_ROOT'] ?? '';
    $docRoot = $docRootRaw !== '' ? realpath($docRootRaw) : false;
    if ($docRoot !== false) {
        $docRootNorm = str_replace('\\', '/', rtrim($docRoot, '\\/'));
        if (strcasecmp($appRootNorm, $docRootNorm) === 0) {
            return '';
        }
        $prefix = $docRootNorm . '/';
        if (strncasecmp($appRootNorm, $prefix, strlen($prefix)) === 0) {
            $rel = substr($appRootNorm, strlen($docRootNorm));
            return '/' . trim($rel, '/');
        }
    }

    $scriptFileRaw = $_SERVER['SCRIPT_FILENAME'] ?? '';
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
    $scriptFile = $scriptFileRaw !== '' ? realpath($scriptFileRaw) : false;
    if ($scriptFile !== false && $scriptName !== '') {
        $scriptFileNorm = str_replace('\\', '/', $scriptFile);
        $prefix = $appRootNorm . '/';
        if (strncasecmp($scriptFileNorm, $prefix, strlen($prefix)) === 0) {
            $relScript = substr($scriptFileNorm, strlen($appRootNorm));
            if (strlen($scriptName) >= strlen($relScript)) {
                $tail = substr($scriptName, -strlen($relScript));
                if (strcasecmp($tail, $relScript) === 0) {
                    $base = substr($scriptName, 0, strlen($scriptName) - strlen($relScript));
                    return rtrim($base, '/');
                }
            }
        }
    }

    return '';
}

define('BASE_URL', detect_base_url());

/**
 * Daftar status standar untuk Monitoring Upload (tanpa database).
 */
define('STATUS_UPLOAD_LIST', [
    'Belum Mengirim',
    'Sudah Mengirim',
    'Dalam Pemeriksaan',
    'Perlu Perbaikan',
    'Lengkap',
]);

define('STATUS_SURAT_LIST', [
    'Belum Diupload',
    'Sudah Diupload',
    'Dalam Pemeriksaan',
    'Perlu Perbaikan',
    'Lengkap',
]);

/**
 * Pengaturan Identitas & Teks Portal (Dapat diperbarui langsung tanpa database).
 */
define('PORTAL_SETTINGS', [
    'app_name'               => 'PORTAL DDA 2027 – KOTA DEPOK',
    'tagline'                => 'Kolaborasi Data, Mewujudkan Statistik Kota Depok yang Berkualitas',
    'logo_path'              => 'assets/img/logo-bps.png',
    'hero_image_path'        => 'assets/img/depok-hero.jpg',
    'hero_label'             => 'BADAN PUSAT STATISTIK KOTA DEPOK',
    'hero_title'             => 'KOTA DEPOK DALAM ANGKA 2027',
    'hero_subtitle'          => 'Portal Direktori Dokumen & Monitoring Upload Google Drive',
    'hero_description'       => 'Pusat informasi, akses folder Google Drive perangkat daerah, dan pemantauan progres upload penyusunan publikasi Kota Depok Dalam Angka 2027 tanpa perlu login.',
    'tahun_publikasi'        => '2027',
    'tahun_data'             => '2026',
    'instansi_penyelenggara' => 'BPS Kota Depok',
    'jenis_kegiatan'         => 'Direktori Google Drive & Monitoring Upload Sektoral',
    'status_kegiatan'        => 'Sedang Berlangsung',
    'periode_kegiatan'       => 'Desember 2026 – Februari 2027',
    'show_carousel'          => '1',
    'show_info_panel'        => '1',
    'contact_address'        => 'Jl. Boulevard Grand Depok City, Kota Depok, Jawa Barat 16413',
    'contact_phone'          => '(021) 7710370',
    'contact_email'          => 'bps3276@bps.go.id',
    'contact_website'        => 'https://depokkota.bps.go.id',
]);
