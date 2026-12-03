<?php
/**
 * Modul Keamanan Aplikasi: Session, CSRF, XSS, Validasi Upload, Auth, & Activity Log
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';

/**
 * Memulai session secara aman.
 */
function init_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443)
        || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_SSL']) === 'on');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => BASE_URL . '/',
        'domain'   => '',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_name('PORTAL_DDA_2027_SESS');
    session_start();
}

/**
 * Mengirim header keamanan HTTP dasar.
 */
function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-XSS-Protection: 1; mode=block');
}

/**
 * Escape output HTML untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Menghasilkan dan menyimpan token CSRF di session.
 */
function csrf_token(): string
{
    init_secure_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Input hidden CSRF siap pakai pada form HTML.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verifikasi token CSRF dari POST atau header X-CSRF-Token.
 */
function verify_csrf(?string $token = null): bool
{
    init_secure_session();
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if ($sessionToken === '') {
        return false;
    }

    if ($token === null) {
        $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    }

    return is_string($token) && hash_equals($sessionToken, $token);
}

/**
 * Menghentikan eksekusi bila CSRF tidak valid.
 */
function require_csrf(bool $json = false): void
{
    if (!verify_csrf()) {
        if ($json) {
            http_response_code(403);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Token keamanan (CSRF) tidak valid atau sesi kedaluwarsa. Muat ulang halaman.']);
            exit;
        }
        http_response_code(403);
        die('Permintaan ditolak: Token keamanan (CSRF) tidak valid.');
    }
}

/**
 * Mengecek apakah user administrator sudah login.
 */
function is_admin_logged_in(): bool
{
    init_secure_session();
    return !empty($_SESSION['admin_user_id']) && ($_SESSION['admin_role'] ?? '') === 'admin';
}

/**
 * Mengambil data administrator saat ini.
 */
function current_admin(): ?array
{
    if (!is_admin_logged_in()) {
        return null;
    }
    return [
        'id'        => (int) $_SESSION['admin_user_id'],
        'username'  => (string) ($_SESSION['admin_username'] ?? 'admin'),
        'full_name' => (string) ($_SESSION['admin_full_name'] ?? 'Administrator'),
        'role'      => (string) ($_SESSION['admin_role'] ?? 'admin'),
    ];
}

/**
 * Memaksa autentikasi administrator untuk halaman atau endpoint terproteksi.
 */
function require_admin(bool $json = false): void
{
    if (!is_admin_logged_in()) {
        if ($json) {
            http_response_code(401);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['success' => false, 'message' => 'Akses ditolak. Silakan login sebagai administrator.']);
            exit;
        }
        header('Location: ' . BASE_URL . '/modules/admin/login.php');
        exit;
    }
}

/**
 * Mencatat aktivitas ke tabel activity_logs.
 */
function log_activity(string $action, ?string $targetType = null, ?int $targetId = null, ?string $details = null): void
{
    try {
        $admin = current_admin();
        $stmt = db()->prepare(
            'INSERT INTO activity_logs (user_id, username, action, target_type, target_id, details, ip_address)
             VALUES (:user_id, :username, :action, :target_type, :target_id, :details, :ip)'
        );
        $stmt->execute([
            ':user_id'     => $admin['id'] ?? null,
            ':username'    => $admin['username'] ?? 'publik',
            ':action'      => mb_substr($action, 0, 100),
            ':target_type' => $targetType !== null ? mb_substr($targetType, 0, 50) : null,
            ':target_id'   => $targetId,
            ':details'     => $details,
            ':ip'          => get_client_ip(),
        ]);
    } catch (Throwable $e) {
        error_log('Activity log failed: ' . $e->getMessage());
    }
}

/**
 * Mengambil IP klien dengan aman.
 */
function get_client_ip(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1'), 0, 45);
}

/**
 * Validasi dan sanitasi file upload untuk mencegah file berbahaya.
 *
 * @param array $file Element dari $_FILES
 * @param array $allowedMap Peta ekstensi => daftar MIME yang diizinkan
 * @param int $maxSize Ukuran maksimum byte
 * @return array{ok:bool, error?:string, ext?:string, mime?:string, safe_original?:string}
 */
function validate_uploaded_file(array $file, array $allowedMap, int $maxSize = MAX_UPLOAD_SIZE): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Parameter file tidak valid.'];
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['ok' => false, 'error' => 'Ukuran file melebihi batas maksimum yang diizinkan (' . round($maxSize / 1048576) . ' MB).'];
        case UPLOAD_ERR_NO_FILE:
            return ['ok' => false, 'error' => 'Tidak ada file yang dipilih.'];
        default:
            return ['ok' => false, 'error' => 'Terjadi kesalahan saat mengunggah file (kode ' . $file['error'] . ').'];
    }

    $tmpPath = $file['tmp_name'] ?? '';
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return ['ok' => false, 'error' => 'Sumber file upload tidak sah.'];
    }

    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxSize) {
        return ['ok' => false, 'error' => 'Ukuran file harus antara 1 byte hingga ' . round($maxSize / 1048576) . ' MB.'];
    }

    $originalName = basename((string) ($file['name'] ?? 'dokumen'));
    $originalName = preg_replace('/[^\p{L}\p{N}\s\.\-_()]/u', '_', $originalName) ?? 'dokumen';
    $originalName = trim($originalName);
    if ($originalName === '') {
        $originalName = 'dokumen';
    }

    // Tolak nama file mengandung ekstensi skrip berbahaya di bagian mana pun
    $dangerousTokens = ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'js', 'vbs', 'ps1', 'htaccess', 'asp', 'aspx', 'jsp'];
    $parts = explode('.', strtolower($originalName));
    if (count($parts) < 2) {
        return ['ok' => false, 'error' => 'File harus memiliki ekstensi yang valid.'];
    }
    $ext = array_pop($parts);
    foreach ($parts as $segment) {
        if (in_array($segment, $dangerousTokens, true)) {
            return ['ok' => false, 'error' => 'Nama file mengandung segmen ekstensi terlarang.'];
        }
    }

    if (!array_key_exists($ext, $allowedMap)) {
        return ['ok' => false, 'error' => 'Format file .' . $ext . ' tidak didukung. Format yang diizinkan: ' . implode(', ', array_keys($allowedMap)) . '.'];
    }

    // Verifikasi MIME type aktual menggunakan fileinfo
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $detectedMime = (string) $finfo->file($tmpPath);
    $allowedMimes = $allowedMap[$ext];

    if (!in_array($detectedMime, $allowedMimes, true)) {
        // Fallback khusus untuk file CSV/text Windows yang terkadang terdeteksi text/x-Algol atau text/plain
        if (!($ext === 'csv' && str_starts_with($detectedMime, 'text/'))) {
            return ['ok' => false, 'error' => 'Tipe konten file (' . $detectedMime . ') tidak sesuai dengan ekstensi .' . $ext . '.'];
        }
    }

    // Verifikasi tambahan untuk gambar
    if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
        if (@getimagesize($tmpPath) === false) {
            return ['ok' => false, 'error' => 'File gambar tidak valid atau rusak.'];
        }
    }

    return [
        'ok'            => true,
        'ext'           => $ext,
        'mime'          => $detectedMime,
        'safe_original' => mb_substr($originalName, 0, 240),
    ];
}

/**
 * Membuat nama file acak yang aman disimpan di disk.
 */
function generate_stored_filename(string $ext): string
{
    return date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . strtolower($ext);
}

/**
 * Validasi URL eksternal (hanya http:// atau https://).
 */
function validate_external_url(?string $url): ?string
{
    $url = trim((string) $url);
    if ($url === '') {
        return null;
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false ? null : ''; // caller checks is_valid_url_input
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return '';
    }
    return $url;
}
