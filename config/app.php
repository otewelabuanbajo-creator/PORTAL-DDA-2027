<?php
/**
 * Konfigurasi Utama Aplikasi PORTAL DDA 2027 - KOTA DEPOK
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

$__uploadRootEnv = getenv('UPLOAD_ROOT');
define(
    'UPLOAD_ROOT',
    ($__uploadRootEnv !== false && $__uploadRootEnv !== '')
        ? rtrim($__uploadRootEnv, '\\/')
        : (APP_ROOT . DIRECTORY_SEPARATOR . 'uploads')
);
unset($__uploadRootEnv);
define('UPLOAD_DATA_DIR', UPLOAD_ROOT . DIRECTORY_SEPARATOR . 'data_dda_2026');
define('UPLOAD_SURAT_DIR', UPLOAD_ROOT . DIRECTORY_SEPARATOR . 'surat_pengantar');
define('ASSET_IMG_DIR', APP_ROOT . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'img');

define('MAX_UPLOAD_SIZE', 25 * 1024 * 1024); // 25 MB per file

define('ALLOWED_DATA_EXTENSIONS', [
    'xlsx' => [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/zip',
        'application/octet-stream',
    ],
    'xls' => [
        'application/vnd.ms-excel',
        'application/octet-stream',
        'application/cdfv2',
    ],
    'csv' => [
        'text/csv',
        'text/plain',
        'application/csv',
        'application/vnd.ms-excel',
    ],
    'pdf' => [
        'application/pdf',
    ],
    'docx' => [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip',
        'application/octet-stream',
    ],
    'doc' => [
        'application/msword',
        'application/octet-stream',
        'application/cdfv2',
    ],
    'zip' => [
        'application/zip',
        'application/x-zip-compressed',
        'application/octet-stream',
    ],
]);

define('ALLOWED_SURAT_EXTENSIONS', [
    'pdf' => ['application/pdf'],
    'docx' => [
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/zip',
        'application/octet-stream',
    ],
    'doc' => [
        'application/msword',
        'application/octet-stream',
        'application/cdfv2',
    ],
]);

define('ALLOWED_IMAGE_EXTENSIONS', [
    'png'  => ['image/png'],
    'jpg'  => ['image/jpeg'],
    'jpeg' => ['image/jpeg'],
    'webp' => ['image/webp'],
]);

define('STATUS_PENGUMPULAN_LIST', [
    'Belum Mengirim',
    'Sudah Mengirim',
    'Dalam Pemeriksaan',
    'Perlu Perbaikan',
    'Lengkap',
]);

define('STATUS_DOKUMEN_LIST', [
    'Belum Diupload',
    'Sudah Diupload',
    'Dalam Pemeriksaan',
    'Perlu Perbaikan',
    'Lengkap',
]);

define('STATUS_VERIFIKASI_LIST', [
    'Sudah Diupload',
    'Dalam Pemeriksaan',
    'Perlu Perbaikan',
    'Lengkap',
]);
