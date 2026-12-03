<?php
/**
 * Konfigurasi Koneksi Database PostgreSQL (PDO)
 * Kompatibel dengan PHP + Apache XAMPP (ekstensi pdo_pgsql)
 * Database: portal_dda_2027
 */

declare(strict_types=1);

// =============================================================================
// PENGATURAN KONEKSI DATABASE POSTGRESQL
// Prioritas: DATABASE_URL -> Env Vars (DB_* / PG*) -> Default Lokal XAMPP/Windows
// =============================================================================
$__dbUrl = getenv('DATABASE_URL') ?: '';
$__parsedDb = $__dbUrl !== '' ? parse_url($__dbUrl) : false;
$__parsedQuery = [];
if (is_array($__parsedDb) && !empty($__parsedDb['query'])) {
    parse_str($__parsedDb['query'], $__parsedQuery);
}

$__envFirst = static function (array $keys, string $default = ''): string {
    foreach ($keys as $key) {
        $val = getenv($key);
        if ($val !== false && $val !== '') {
            return (string) $val;
        }
    }
    return $default;
};

define('DB_HOST', (is_array($__parsedDb) && !empty($__parsedDb['host']))
    ? (string) $__parsedDb['host']
    : $__envFirst(['DB_HOST', 'PGHOST'], '127.0.0.1'));
define('DB_PORT', (is_array($__parsedDb) && !empty($__parsedDb['port']))
    ? (string) $__parsedDb['port']
    : $__envFirst(['DB_PORT', 'PGPORT'], '5432'));
define('DB_NAME', (is_array($__parsedDb) && !empty($__parsedDb['path']))
    ? ltrim((string) $__parsedDb['path'], '/')
    : $__envFirst(['DB_NAME', 'PGDATABASE'], 'portal_dda_2027'));
define('DB_USER', (is_array($__parsedDb) && isset($__parsedDb['user']))
    ? rawurldecode((string) $__parsedDb['user'])
    : $__envFirst(['DB_USER', 'PGUSER'], 'postgres'));
define('DB_PASSWORD', (is_array($__parsedDb) && isset($__parsedDb['pass']))
    ? rawurldecode((string) $__parsedDb['pass'])
    : $__envFirst(['DB_PASSWORD', 'PGPASSWORD'], 'Mandalika_123'));
define('DB_PASS', DB_PASSWORD);
define('DB_SSLMODE', !empty($__parsedQuery['sslmode'])
    ? (string) $__parsedQuery['sslmode']
    : $__envFirst(['DB_SSLMODE', 'PGSSLMODE'], ''));
define('DB_CHARSET', 'UTF8');

unset($__dbUrl, $__parsedDb, $__parsedQuery, $__envFirst);

/**
 * Mengembalikan instance PDO PostgreSQL singleton dan otomatis membuat database
 * serta mengimpor skema awal dari database/portal_dda_2027.sql bila belum ada.
 */
function db(bool $throwOnError = false): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!extension_loaded('pdo_pgsql')) {
        $msg = 'Ekstensi PHP pdo_pgsql belum aktif. Aktifkan extension=pdo_pgsql dan extension=pgsql di C:\\xampp\\php\\php.ini lalu restart Apache.';
        if ($throwOnError) {
            throw new RuntimeException($msg);
        }
        http_response_code(500);
        die($msg);
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    $sslSuffix = DB_SSLMODE !== '' ? ';sslmode=' . DB_SSLMODE : '';
    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        $sslSuffix
    );

    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, $options);
        $pdo->exec("SET CLIENT_ENCODING TO '" . DB_CHARSET . "'");
        $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
        ensure_pgsql_schema($pdo);
    } catch (PDOException $e) {
        $errMsg = $e->getMessage();
        $isMissingDb = stripos($errMsg, 'does not exist') !== false
            && stripos($errMsg, DB_NAME) !== false;

        if ($isMissingDb) {
            try {
                $maintenanceDsn = sprintf('pgsql:host=%s;port=%s;dbname=postgres%s', DB_HOST, DB_PORT, $sslSuffix);
                $setupPdo = new PDO($maintenanceDsn, DB_USER, DB_PASSWORD, $options);
                $dbIdent = '"' . str_replace('"', '""', DB_NAME) . '"';
                $setupPdo->exec("CREATE DATABASE {$dbIdent} ENCODING 'UTF8'");

                $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, $options);
                $pdo->exec("SET CLIENT_ENCODING TO '" . DB_CHARSET . "'");
                $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
                ensure_pgsql_schema($pdo);
                return $pdo;
            } catch (PDOException $setupEx) {
                error_log('PostgreSQL auto-setup error: ' . $setupEx->getMessage());
                if ($throwOnError) {
                    throw $setupEx;
                }
                http_response_code(500);
                die('Gagal membuat database PostgreSQL portal_dda_2027 secara otomatis: ' . htmlspecialchars($setupEx->getMessage(), ENT_QUOTES, 'UTF-8'));
            }
        }

        error_log('PostgreSQL connection error: ' . $errMsg);
        if ($throwOnError) {
            throw $e;
        }

        http_response_code(500);
        if (stripos($errMsg, 'password') !== false || stripos($errMsg, 'authentication') !== false) {
            die('Autentikasi PostgreSQL gagal. Isi password user "' . htmlspecialchars(DB_USER, ENT_QUOTES, 'UTF-8') . '" pada konstanta DB_PASSWORD di config/database.php.');
        }
        die('Koneksi database PostgreSQL gagal. Pastikan layanan PostgreSQL aktif (port ' . htmlspecialchars(DB_PORT, ENT_QUOTES, 'UTF-8') . ') dan konfigurasi pada config/database.php sudah sesuai.');
    }

    return $pdo;
}

/**
 * Memastikan seluruh tabel inti tersedia di PostgreSQL; mengimpor skema awal
 * dari database/portal_dda_2027.sql apabila tabel belum dibuat.
 */
function ensure_pgsql_schema(PDO $pdo): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $hasUsers = $pdo->query("SELECT to_regclass('public.users')")->fetchColumn();
    $hasInstansi = $pdo->query("SELECT to_regclass('public.instansi')")->fetchColumn();
    if ($hasUsers !== null && $hasInstansi !== null) {
        return;
    }

    $sqlFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'portal_dda_2027.sql';
    if (!is_file($sqlFile)) {
        return;
    }

    $sql = (string) file_get_contents($sqlFile);
    if (trim($sql) !== '') {
        $pdo->exec($sql);
    }
}
