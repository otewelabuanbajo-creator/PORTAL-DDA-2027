<?php
/**
 * Konfigurasi Koneksi Database PostgreSQL (PDO)
 * Kompatibel dengan PHP + Apache XAMPP (ekstensi pdo_pgsql)
 * Database: portal_dda_2027
 */

declare(strict_types=1);

// =============================================================================
// PENGATURAN KONEKSI DATABASE POSTGRESQL (Ubah sesuai instalasi lokal Anda)
// =============================================================================
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '5432');
define('DB_NAME', 'portal_dda_2027');
define('DB_USER', 'postgres');
define('DB_PASSWORD', 'Mandalika_123');
define('DB_PASS', DB_PASSWORD);
define('DB_CHARSET', 'UTF8');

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

    $dsn = sprintf(
        'pgsql:host=%s;port=%s;dbname=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME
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
                $maintenanceDsn = sprintf('pgsql:host=%s;port=%s;dbname=postgres', DB_HOST, DB_PORT);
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
