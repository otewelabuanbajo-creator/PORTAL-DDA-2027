<?php
/**
 * Fungsi Helper Umum, Pengaturan Website, Tautan Google Drive & Monitoring Upload
 * PORTAL DDA 2027 - KOTA DEPOK (Tanpa Database & Tanpa Login)
 */

declare(strict_types=1);

require_once __DIR__ . '/security.php';

/**
 * Mengambil seluruh pengaturan website dari config/app.php.
 */
function get_settings(): array
{
    return PORTAL_SETTINGS;
}

/**
 * Mengambil satu nilai pengaturan website.
 */
function setting(string $key, string $default = ''): string
{
    $all = get_settings();
    return $all[$key] ?? $default;
}

/**
 * Memuat konfigurasi tautan Google Drive & status monitoring dari config/drive_links.json (atau drive_links.php).
 */
function get_drive_config(bool $refresh = false): array
{
    static $config = null;
    if ($config !== null && !$refresh) {
        return $config;
    }

    $jsonPath = APP_ROOT . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'drive_links.json';
    $phpPath  = APP_ROOT . DIRECTORY_SEPARATOR . 'config' . DIRECTORY_SEPARATOR . 'drive_links.php';

    $loaded = [];
    if (is_file($jsonPath)) {
        $raw = @file_get_contents($jsonPath);
        $decoded = $raw !== false ? json_decode($raw, true) : null;
        if (is_array($decoded)) {
            $loaded = $decoded;
        }
    } elseif (is_file($phpPath)) {
        $phpLoaded = require $phpPath;
        if (is_array($phpLoaded)) {
            $loaded = $phpLoaded;
        }
    }

    $config = [
        'root_drive_url'          => validate_external_url((string) ($loaded['root_drive_url'] ?? '')),
        'root_spreadsheet_url'    => validate_external_url((string) ($loaded['root_spreadsheet_url'] ?? '')),
        'use_root_fallback'       => (bool) ($loaded['use_root_fallback'] ?? true),
        'enable_live_drive_check' => (bool) ($loaded['enable_live_drive_check'] ?? true),
        'quick_drive_links'       => is_array($loaded['quick_drive_links'] ?? null) ? $loaded['quick_drive_links'] : [],
        'instansi'                => is_array($loaded['instansi'] ?? null) ? $loaded['instansi'] : [],
    ];

    return $config;
}

/**
 * Mengembalikan URL folder utama Google Drive jika tersedia.
 */
function get_root_drive_url(): string
{
    $cfg = get_drive_config();
    return $cfg['root_drive_url'];
}

/**
 * Mengambil daftar tautan Google Drive pendukung dari config/drive_links.php.
 */
function fetch_quick_drive_links(): array
{
    $cfg = get_drive_config();
    return $cfg['quick_drive_links'];
}

/**
 * Menyelesaikan tautan Google Drive (folder Upload Dokumen) untuk dokumen atau instansi.
 *
 * @return array{url:string, is_specific:bool, is_fallback:bool, available:bool}
 */
function resolve_drive_link(?string $specificUrl): array
{
    $cfg = get_drive_config();
    $specific = validate_external_url($specificUrl);

    if ($specific !== '') {
        return [
            'url'         => $specific,
            'is_specific' => true,
            'is_fallback' => false,
            'available'   => true,
        ];
    }

    if ($cfg['use_root_fallback'] && $cfg['root_drive_url'] !== '') {
        return [
            'url'         => $cfg['root_drive_url'],
            'is_specific' => false,
            'is_fallback' => true,
            'available'   => true,
        ];
    }

    return [
        'url'         => '',
        'is_specific' => false,
        'is_fallback' => false,
        'available'   => false,
    ];
}

/**
 * Menyelesaikan tautan Google Spreadsheet (tombol "Isi Spreadsheet") untuk instansi.
 *
 * @return array{url:string, is_specific:bool, is_fallback:bool, available:bool}
 */
function resolve_spreadsheet_link(?string $specificUrl): array
{
    $cfg = get_drive_config();
    $specific = validate_external_url($specificUrl);

    if ($specific !== '') {
        return [
            'url'         => $specific,
            'is_specific' => true,
            'is_fallback' => false,
            'available'   => true,
        ];
    }

    if ($cfg['root_spreadsheet_url'] !== '') {
        return [
            'url'         => $cfg['root_spreadsheet_url'],
            'is_specific' => false,
            'is_fallback' => true,
            'available'   => true,
        ];
    }

    return [
        'url'         => '',
        'is_specific' => false,
        'is_fallback' => false,
        'available'   => false,
    ];
}

/**
 * Mengambil seluruh instansi berurutan dari config/drive_links.php.
 */
function fetch_all_instansi(): array
{
    $cfg = get_drive_config();
    $list = $cfg['instansi'];
    usort($list, static function (array $a, array $b): int {
        return ((int) ($a['nomor_urut'] ?? 0)) <=> ((int) ($b['nomor_urut'] ?? 0));
    });
    return $list;
}

/**
 * Mengambil daftar sektor instansi unik untuk pengelompokan/filter.
 */
function fetch_instansi_sectors(): array
{
    $sectors = [];
    foreach (fetch_all_instansi() as $inst) {
        $sec = trim((string) ($inst['sektor'] ?? ''));
        if ($sec !== '' && !in_array($sec, $sectors, true)) {
            $sectors[] = $sec;
        }
    }
    return $sectors;
}

/**
 * Mengekstrak ID Folder Google Drive dari URL folder.
 */
function extract_gdrive_folder_id(?string $url): string
{
    $url = trim((string) $url);
    if ($url === '' || stripos($url, 'drive.google.com') === false) {
        return '';
    }

    if (preg_match('~drive\.google\.com/(?:drive/(?:u/\d+/)?)?folders/([A-Za-z0-9_-]{10,})~i', $url, $m)) {
        return $m[1];
    }

    if (preg_match('~[?&]id=([A-Za-z0-9_-]{10,})~i', $url, $m)) {
        return $m[1];
    }

    return '';
}

/**
 * Mengekstrak ID Google Spreadsheet dari URL Spreadsheet.
 */
function extract_gsheet_id(?string $url): string
{
    $url = trim((string) $url);
    if ($url === '' || stripos($url, 'docs.google.com/spreadsheets') === false) {
        return '';
    }

    if (preg_match('~docs\.google\.com/spreadsheets/d/([A-Za-z0-9_-]{10,})~i', $url, $m)) {
        return $m[1];
    }

    return '';
}

/**
 * Mencari file CA bundle pada sistem (mendukung XAMPP Windows dan Linux).
 */
function find_ssl_ca_bundle(): string
{
    $candidates = [
        (string) ini_get('curl.cainfo'),
        (string) ini_get('openssl.cafile'),
        'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt',
        'C:\\xampp\\php\\extras\\ssl\\cacert.pem',
        '/etc/ssl/certs/ca-certificates.crt',
        '/etc/pki/tls/certs/ca-bundle.crt',
    ];
    foreach ($candidates as $path) {
        $path = trim($path);
        if ($path !== '' && is_file($path)) {
            return $path;
        }
    }
    return '';
}

/**
 * Mengambil beberapa URL eksternal secara paralel (tahan terhadap keterbatasan CA bundle di XAMPP Windows).
 *
 * @param array<string, string> $urlMap key => url
 * @return array<string, array{ok:bool, http_code:int, effective_url:string, body:string, error:string}>
 */
function fetch_external_urls_parallel(array $urlMap): array
{
    $results = [];
    if (empty($urlMap)) {
        return $results;
    }

    $caBundle = find_ssl_ca_bundle();
    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/126.0.0.0 Safari/537.36';

    if (function_exists('curl_multi_init')) {
        $runBatch = static function (array $batchMap, bool $verifySsl) use ($caBundle, $ua): array {
            $batchOut = [];
            $mh = curl_multi_init();
            $handles = [];

            foreach ($batchMap as $key => $targetUrl) {
                $ch = curl_init($targetUrl);
                if ($ch === false) {
                    continue;
                }
                $opts = [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_FOLLOWLOCATION => true,
                    CURLOPT_MAXREDIRS      => 5,
                    CURLOPT_CONNECTTIMEOUT => 4,
                    CURLOPT_TIMEOUT        => 7,
                    CURLOPT_USERAGENT      => $ua,
                    CURLOPT_SSL_VERIFYPEER => $verifySsl,
                    CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
                ];
                if ($verifySsl && $caBundle !== '') {
                    $opts[CURLOPT_CAINFO] = $caBundle;
                }
                curl_setopt_array($ch, $opts);
                curl_multi_add_handle($mh, $ch);
                $handles[$key] = $ch;
            }

            $running = null;
            do {
                $status = curl_multi_exec($mh, $running);
                if ($running > 0) {
                    curl_multi_select($mh, 0.5);
                }
            } while ($running > 0 && $status === CURLM_OK);

            foreach ($handles as $key => $ch) {
                $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                $effectiveUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
                $body = curl_multi_getcontent($ch);
                $curlErrNo = curl_errno($ch);
                $curlErr = curl_error($ch);
                curl_multi_remove_handle($mh, $ch);
                curl_close($ch);

                $batchOut[$key] = [
                    'ok'            => ($curlErr === '' && $httpCode >= 200 && $httpCode < 400 && is_string($body)),
                    'http_code'     => $httpCode,
                    'effective_url' => $effectiveUrl,
                    'body'          => is_string($body) ? $body : '',
                    'error'         => $curlErr,
                    'errno'         => $curlErrNo,
                ];
            }

            curl_multi_close($mh);
            return $batchOut;
        };

        $firstPass = $runBatch($urlMap, true);
        $retryMap = [];

        foreach ($firstPass as $key => $res) {
            $errLower = strtolower($res['error']);
            $isSslCertErr = in_array($res['errno'], [60, 77, 35, 51], true)
                || str_contains($errLower, 'ssl')
                || str_contains($errLower, 'certificate');
            if (!$res['ok'] && $isSslCertErr) {
                $retryMap[$key] = $urlMap[$key];
            } else {
                unset($res['errno']);
                $results[$key] = $res;
            }
        }

        if (!empty($retryMap)) {
            $secondPass = $runBatch($retryMap, false);
            foreach ($secondPass as $key => $res) {
                unset($res['errno']);
                $results[$key] = $res;
            }
        }

        return $results;
    }

    if (filter_var((string) ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN)) {
        foreach ($urlMap as $key => $targetUrl) {
            $ctxOpts = [
                'http' => [
                    'method'        => 'GET',
                    'timeout'       => 5,
                    'ignore_errors' => true,
                    'header'        => "User-Agent: {$ua}\r\n",
                ],
                'ssl' => [
                    'verify_peer'      => $caBundle !== '',
                    'verify_peer_name' => $caBundle !== '',
                ],
            ];
            if ($caBundle !== '') {
                $ctxOpts['ssl']['cafile'] = $caBundle;
            }
            $ctx = stream_context_create($ctxOpts);
            $body = @file_get_contents($targetUrl, false, $ctx);
            $results[$key] = [
                'ok'            => is_string($body) && $body !== '',
                'http_code'     => is_string($body) ? 200 : 0,
                'effective_url' => $targetUrl,
                'body'          => is_string($body) ? $body : '',
                'error'         => is_string($body) ? '' : 'Gagal mengambil URL eksternal',
            ];
        }
    }

    return $results;
}

/**
 * Mem-parsing HTML Google Drive embeddedfolderview menjadi daftar file/folder.
 *
 * @return array{accessible:bool, file_count:int, files:array<int, array{name:string, url:string, modified:string, is_folder:bool}>, latest_modified:string, error:string}
 */
function parse_gdrive_embedded_folder_html(string $html, string $effectiveUrl = ''): array
{
    if (trim($html) === '') {
        return [
            'accessible'      => false,
            'file_count'      => 0,
            'files'           => [],
            'latest_modified' => '',
            'error'           => 'Respon kosong dari Google Drive',
        ];
    }

    if (
        ($effectiveUrl !== '' && stripos($effectiveUrl, 'accounts.google.com') !== false)
        || stripos($html, 'accounts.google.com/ServiceLogin') !== false
        || stripos($html, 'Sign in - Google Accounts') !== false
    ) {
        return [
            'accessible'      => false,
            'file_count'      => 0,
            'files'           => [],
            'latest_modified' => '',
            'error'           => 'Folder Google Drive memerlukan login / belum dibuka akses link-nya',
        ];
    }

    $hasValidMarker = stripos($html, 'flip-entries') !== false
        || stripos($html, 'flip-empty-folder') !== false
        || stripos($html, 'flip-entry') !== false;

    if (!$hasValidMarker) {
        return [
            'accessible'      => false,
            'file_count'      => 0,
            'files'           => [],
            'latest_modified' => '',
            'error'           => 'Struktur folder Google Drive tidak terbaca atau folder tidak tersedia',
        ];
    }

    $files = [];
    $latestModified = '';

    if (class_exists('DOMDocument')) {
        $prevErrors = libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($prevErrors);

        $xpath = new DOMXPath($dom);
        $entries = $xpath->query("//*[contains(concat(' ', normalize-space(@class), ' '), ' flip-entry ')]");

        if ($entries instanceof DOMNodeList) {
            foreach ($entries as $entry) {
                $titleNode = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' flip-entry-title ')]", $entry)->item(0);
                $name = $titleNode ? trim($titleNode->textContent) : '';
                if ($name === '') {
                    continue;
                }

                $linkNode = $xpath->query('.//a[@href]', $entry)->item(0);
                $href = $linkNode instanceof DOMElement ? trim($linkNode->getAttribute('href')) : '';
                if ($href !== '' && str_starts_with($href, '/')) {
                    $href = 'https://drive.google.com' . $href;
                }
                $safeHref = validate_external_url($href);

                $modNode = $xpath->query(".//*[contains(concat(' ', normalize-space(@class), ' '), ' flip-entry-last-modified ')]", $entry)->item(0);
                $modified = $modNode ? trim(preg_replace('/\s+/u', ' ', $modNode->textContent) ?? '') : '';
                if ($latestModified === '' && $modified !== '') {
                    $latestModified = $modified;
                }

                $files[] = [
                    'name'      => $name,
                    'url'       => $safeHref,
                    'modified'  => $modified,
                    'is_folder' => $safeHref !== '' && stripos($safeHref, '/folders/') !== false,
                ];
            }
        }
    }

    // Fallback regex bila DOMDocument tidak tersedia atau gagal mem-parsing flip-entry
    if (empty($files) && stripos($html, 'flip-entry-title') !== false) {
        if (preg_match_all('~<a[^>]+href="([^"]+)"[^>]*>.*?class="flip-entry-title"[^>]*>(.*?)</div>~is', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $name = trim(html_entity_decode(strip_tags($m[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($name === '') {
                    continue;
                }
                $href = html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (str_starts_with($href, '/')) {
                    $href = 'https://drive.google.com' . $href;
                }
                $safeHref = validate_external_url($href);
                $files[] = [
                    'name'      => $name,
                    'url'       => $safeHref,
                    'modified'  => '',
                    'is_folder' => $safeHref !== '' && stripos($safeHref, '/folders/') !== false,
                ];
            }
        }
    }

    return [
        'accessible'      => true,
        'file_count'      => count($files),
        'files'           => $files,
        'latest_modified' => $latestModified,
        'error'           => '',
    ];
}

/**
 * Mem-parsing respon CSV dari Google Sheets gviz untuk mengetahui apakah sheet terbaca dan jumlah barisnya.
 *
 * @return array{accessible:bool, row_count:int, error:string}
 */
function parse_gsheet_csv_response(string $body, string $effectiveUrl = ''): array
{
    if (trim($body) === '') {
        return ['accessible' => false, 'row_count' => 0, 'error' => 'Respon kosong'];
    }
    if (
        ($effectiveUrl !== '' && stripos($effectiveUrl, 'accounts.google.com') !== false)
        || stripos($body, '<!DOCTYPE html') !== false
        || stripos($body, '<html') !== false
    ) {
        return ['accessible' => false, 'row_count' => 0, 'error' => 'Spreadsheet belum dibuka akses view-nya'];
    }

    $lines = preg_split('/\r\n|\r|\n/', trim($body)) ?: [];
    $nonEmpty = 0;
    foreach ($lines as $line) {
        $clean = trim(str_replace([',', '"'], '', $line));
        if ($clean !== '') {
            $nonEmpty++;
        }
    }

    return [
        'accessible' => true,
        'row_count'  => $nonEmpty,
        'error'      => '',
    ];
}

/**
 * Mengambil isi folder Google Drive & status Google Spreadsheet secara paralel (cache 15 detik).
 *
 * @param array<int, string> $folderIds
 * @param array<int, string> $sheetIds
 * @return array{folders:array<string, array>, sheets:array<string, array>}
 */
function fetch_google_resources_batch(array $folderIds, array $sheetIds = [], bool $forceRefresh = false): array
{
    $folders = [];
    $sheets  = [];
    $urlMap  = [];
    $cacheMap = [];

    $cacheDir = rtrim(sys_get_temp_dir(), '\\/');

    foreach (array_unique(array_filter($folderIds)) as $fid) {
        $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . 'portal_dda_gdrive_' . md5($fid) . '.json';
        if (!$forceRefresh && is_file($cacheFile)) {
            $raw = @file_get_contents($cacheFile);
            $decoded = $raw !== false ? json_decode($raw, true) : null;
            if (is_array($decoded) && isset($decoded['cached_at'], $decoded['data']) && !empty($decoded['data']['accessible'])) {
                if ((time() - (int) $decoded['cached_at']) < 15) {
                    $folders[$fid] = $decoded['data'];
                    continue;
                }
            }
        }
        $key = 'folder:' . $fid;
        $urlMap[$key] = 'https://drive.google.com/embeddedfolderview?id=' . rawurlencode($fid) . '#list';
        $cacheMap[$key] = $cacheFile;
    }

    foreach (array_unique(array_filter($sheetIds)) as $sid) {
        $cacheFile = $cacheDir . DIRECTORY_SEPARATOR . 'portal_dda_gsheet_' . md5($sid) . '.json';
        if (!$forceRefresh && is_file($cacheFile)) {
            $raw = @file_get_contents($cacheFile);
            $decoded = $raw !== false ? json_decode($raw, true) : null;
            if (is_array($decoded) && isset($decoded['cached_at'], $decoded['data']) && !empty($decoded['data']['accessible'])) {
                if ((time() - (int) $decoded['cached_at']) < 30) {
                    $sheets[$sid] = $decoded['data'];
                    continue;
                }
            }
        }
        $key = 'sheet:' . $sid;
        $urlMap[$key] = 'https://docs.google.com/spreadsheets/d/' . rawurlencode($sid) . '/gviz/tq?tqx=out:csv';
        $cacheMap[$key] = $cacheFile;
    }

    if (!empty($urlMap)) {
        $responses = fetch_external_urls_parallel($urlMap);
        foreach ($responses as $key => $resp) {
            if (str_starts_with($key, 'folder:')) {
                $fid = substr($key, 7);
                $parsed = $resp['ok']
                    ? parse_gdrive_embedded_folder_html($resp['body'], $resp['effective_url'])
                    : [
                        'accessible'      => false,
                        'file_count'      => 0,
                        'files'           => [],
                        'latest_modified' => '',
                        'error'           => $resp['error'] !== '' ? $resp['error'] : ('HTTP ' . $resp['http_code']),
                    ];
                $folders[$fid] = $parsed;
                if ($parsed['accessible'] && isset($cacheMap[$key])) {
                    @file_put_contents($cacheMap[$key], json_encode([
                        'cached_at' => time(),
                        'data'      => $parsed,
                    ], JSON_UNESCAPED_UNICODE));
                }
            } elseif (str_starts_with($key, 'sheet:')) {
                $sid = substr($key, 6);
                $parsed = $resp['ok']
                    ? parse_gsheet_csv_response($resp['body'], $resp['effective_url'])
                    : [
                        'accessible' => false,
                        'row_count'  => 0,
                        'error'      => $resp['error'] !== '' ? $resp['error'] : ('HTTP ' . $resp['http_code']),
                    ];
                $sheets[$sid] = $parsed;
                if ($parsed['accessible'] && isset($cacheMap[$key])) {
                    @file_put_contents($cacheMap[$key], json_encode([
                        'cached_at' => time(),
                        'data'      => $parsed,
                    ], JSON_UNESCAPED_UNICODE));
                }
            }
        }
    }

    return ['folders' => $folders, 'sheets' => $sheets];
}

/**
 * Menggabungkan data 19 instansi dengan hasil pembacaan langsung folder Google Drive & Spreadsheet masing-masing.
 */
function get_instansi_with_drive_status(bool $forceRefresh = false): array
{
    static $memo = null;
    if ($memo !== null && !$forceRefresh) {
        return $memo;
    }

    $cfg = get_drive_config();
    $instansiList = fetch_all_instansi();

    $folderIds = [];
    $sheetIds  = [];
    foreach ($instansiList as $inst) {
        $fid = extract_gdrive_folder_id((string) ($inst['drive_url'] ?? ''));
        if ($fid !== '') {
            $folderIds[] = $fid;
        }
        $spRaw = (string) ($inst['spreadsheet_url'] ?? ($inst['drive_data_url'] ?? ''));
        $sid = extract_gsheet_id($spRaw);
        if ($sid !== '') {
            $sheetIds[] = $sid;
        }
    }

    $batch = ($cfg['enable_live_drive_check'] && (!empty($folderIds) || !empty($sheetIds)))
        ? fetch_google_resources_batch($folderIds, $sheetIds, $forceRefresh)
        : ['folders' => [], 'sheets' => []];

    $driveScans = $batch['folders'];
    $sheetScans = $batch['sheets'];

    $enriched = [];
    foreach ($instansiList as $inst) {
        $specificDriveUrl = validate_external_url((string) ($inst['drive_url'] ?? ''));
        $folderId = extract_gdrive_folder_id($specificDriveUrl);

        $spreadsheetRaw = (string) ($inst['spreadsheet_url'] ?? ($inst['drive_data_url'] ?? ''));
        $specificSheetUrl = validate_external_url($spreadsheetRaw);
        $sheetId = extract_gsheet_id($specificSheetUrl);

        $manualStatus   = (string) ($inst['status_upload'] ?? 'Belum Mengirim');
        $manualDokCount = max(0, (int) ($inst['jumlah_dokumen'] ?? 0));
        $manualSurat    = (string) ($inst['status_surat'] ?? 'Belum Diupload');
        $manualUpdated  = trim((string) ($inst['terakhir_diperbarui'] ?? ''));

        $driveFiles      = [];
        $driveFileCount  = 0;
        $driveAccessible = false;
        $driveSource     = 'unconfigured';
        $driveError      = '';
        $latestMod       = '';

        if ($folderId !== '' && isset($driveScans[$folderId])) {
            $scan = $driveScans[$folderId];
            if (!empty($scan['accessible'])) {
                $driveAccessible = true;
                $driveSource     = 'live';
                $driveFiles      = is_array($scan['files'] ?? null) ? $scan['files'] : [];
                $driveFileCount  = (int) ($scan['file_count'] ?? count($driveFiles));
                $latestMod       = trim((string) ($scan['latest_modified'] ?? ''));
            } else {
                $driveSource = 'restricted';
                $driveError  = (string) ($scan['error'] ?? '');
            }
        } elseif ($specificDriveUrl !== '') {
            $driveSource = 'restricted';
        }

        // Info Spreadsheet
        $sheetConfigured = $specificSheetUrl !== '';
        $sheetAccessible = false;
        $sheetRows       = 0;
        if ($sheetId !== '' && isset($sheetScans[$sheetId])) {
            $sh = $sheetScans[$sheetId];
            if (!empty($sh['accessible'])) {
                $sheetAccessible = true;
                $sheetRows       = (int) ($sh['row_count'] ?? 0);
            }
        }

        // Hitung jumlah dokumen & status efektif
        $effectiveCount = $driveSource === 'live' ? $driveFileCount : $manualDokCount;

        $reviewLockedStatuses = ['Dalam Pemeriksaan', 'Perlu Perbaikan', 'Lengkap'];
        if (in_array($manualStatus, $reviewLockedStatuses, true)) {
            $effectiveStatus = $manualStatus;
        } elseif ($driveSource === 'live') {
            $effectiveStatus = $driveFileCount > 0 ? 'Sudah Mengirim' : 'Belum Mengirim';
        } else {
            $effectiveStatus = $manualStatus;
        }

        // Deteksi otomatis surat pengantar bila ada file bernama surat/pengantar di folder Drive
        $effectiveSurat = $manualSurat;
        if ($driveSource === 'live' && ($effectiveSurat === '' || $effectiveSurat === 'Belum Diupload')) {
            foreach ($driveFiles as $df) {
                $fname = (string) ($df['name'] ?? '');
                if (stripos($fname, 'surat') !== false || stripos($fname, 'pengantar') !== false) {
                    $effectiveSurat = 'Sudah Diupload';
                    break;
                }
            }
        }

        $effectiveUpdated = ($driveSource === 'live' && $latestMod !== '') ? $latestMod : $manualUpdated;

        $inst['spreadsheet_url_raw']     = $spreadsheetRaw;
        $inst['spreadsheet_configured']  = $sheetConfigured;
        $inst['spreadsheet_accessible']  = $sheetAccessible;
        $inst['spreadsheet_rows']        = $sheetRows;
        $inst['drive_folder_id']         = $folderId;
        $inst['drive_source']            = $driveSource;
        $inst['drive_accessible']        = $driveAccessible;
        $inst['drive_files']             = $driveFiles;
        $inst['drive_error']             = $driveError;
        $inst['effective_dokumen']       = $effectiveCount;
        $inst['effective_status']        = $effectiveStatus;
        $inst['effective_surat']         = $effectiveSurat;
        $inst['effective_updated']       = $effectiveUpdated;

        $enriched[] = $inst;
    }

    $memo = $enriched;
    return $memo;
}

/**
 * Format tanggal Indonesia yang rapi (atau kembalikan teks asli dari Drive seperti "15:20" / "3 Des").
 */
function format_date_id(?string $date): string
{
    $date = trim((string) $date);
    if ($date === '') {
        return '—';
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}/', $date)) {
        return $date;
    }
    try {
        $dt = new DateTimeImmutable($date);
    } catch (Throwable $e) {
        return $date;
    }

    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $m = $months[(int) $dt->format('n')] ?? $dt->format('M');
    return $dt->format('d') . ' ' . $m . ' ' . $dt->format('Y');
}

/**
 * Kelas CSS badge untuk status upload & surat pengantar.
 */
function status_badge_class(string $status): string
{
    return match ($status) {
        'Lengkap'           => 'badge-emerald',
        'Sudah Mengirim',
        'Sudah Diupload'    => 'badge-blue',
        'Dalam Pemeriksaan' => 'badge-amber',
        'Perlu Perbaikan'   => 'badge-rose',
        default             => 'badge-slate',
    };
}

/**
 * Warna hex untuk Chart.js berdasarkan status upload.
 */
function status_chart_color(string $status): string
{
    return match ($status) {
        'Belum Mengirim'    => '#94A3B8',
        'Sudah Mengirim'    => '#2563EB',
        'Dalam Pemeriksaan' => '#D97706',
        'Perlu Perbaikan'   => '#E11D48',
        'Lengkap'           => '#059669',
        default             => '#64748B',
    };
}

/**
 * Menghitung ringkasan Monitoring Upload dari folder Google Drive & Spreadsheet setiap perangkat daerah.
 */
function get_monitoring_summary(bool $forceRefresh = false): array
{
    $instansiList  = get_instansi_with_drive_status($forceRefresh);
    $totalInstansi = count($instansiList);

    $statusCounts      = array_fill_keys(STATUS_UPLOAD_LIST, 0);
    $sudahSurat        = 0;
    $sudahSpreadsheet  = 0;
    $totalDokumen      = 0;
    $perluPerbaikan    = 0;
    $folderTerbaca     = 0;
    $folderKhusus      = 0;

    foreach ($instansiList as $inst) {
        $st = (string) ($inst['effective_status'] ?? 'Belum Mengirim');
        if (!array_key_exists($st, $statusCounts)) {
            $st = 'Belum Mengirim';
        }
        $statusCounts[$st]++;

        $surat = (string) ($inst['effective_surat'] ?? 'Belum Diupload');
        if ($surat !== '' && $surat !== 'Belum Diupload') {
            $sudahSurat++;
        }

        if (!empty($inst['spreadsheet_configured'])) {
            $sudahSpreadsheet++;
        }

        $totalDokumen += max(0, (int) ($inst['effective_dokumen'] ?? 0));

        if ($st === 'Perlu Perbaikan' || $surat === 'Perlu Perbaikan') {
            $perluPerbaikan++;
        }

        if (($inst['drive_source'] ?? '') === 'live') {
            $folderTerbaca++;
        }
        if (validate_external_url((string) ($inst['drive_url'] ?? '')) !== '') {
            $folderKhusus++;
        }
    }

    $belumMengirim  = $statusCounts['Belum Mengirim'];
    $sudahMengirim  = max(0, $totalInstansi - $belumMengirim);
    $persenTerkirim = $totalInstansi > 0 ? round(($sudahMengirim / $totalInstansi) * 100, 1) : 0.0;
    $persenLengkap  = $totalInstansi > 0 ? round(($statusCounts['Lengkap'] / $totalInstansi) * 100, 1) : 0.0;

    return [
        'total_instansi'    => $totalInstansi,
        'sudah_mengirim'    => $sudahMengirim,
        'belum_mengirim'    => $belumMengirim,
        'sudah_surat'       => $sudahSurat,
        'sudah_spreadsheet' => $sudahSpreadsheet,
        'total_dokumen'     => $totalDokumen,
        'perlu_perbaikan'   => $perluPerbaikan,
        'folder_terbaca'    => $folderTerbaca,
        'folder_khusus'     => $folderKhusus,
        'status_counts'     => $statusCounts,
        'persen_terkirim'   => $persenTerkirim,
        'persen_lengkap'    => $persenLengkap,
        'root_drive_url'    => get_root_drive_url(),
    ];
}

/**
 * Menghitung rekap progres upload per sektor untuk grafik batang Monitoring Upload.
 */
function get_sector_monitoring_breakdown(bool $forceRefresh = false): array
{
    $breakdown = [];
    foreach (get_instansi_with_drive_status($forceRefresh) as $inst) {
        $sec = trim((string) ($inst['sektor'] ?? 'Lainnya'));
        if (!isset($breakdown[$sec])) {
            $breakdown[$sec] = [
                'sektor'        => $sec,
                'total'         => 0,
                'sudah_kirim'   => 0,
                'belum_kirim'   => 0,
                'total_dokumen' => 0,
            ];
        }
        $breakdown[$sec]['total']++;
        $st = (string) ($inst['effective_status'] ?? 'Belum Mengirim');
        if ($st !== 'Belum Mengirim') {
            $breakdown[$sec]['sudah_kirim']++;
        } else {
            $breakdown[$sec]['belum_kirim']++;
        }
        $breakdown[$sec]['total_dokumen'] += max(0, (int) ($inst['effective_dokumen'] ?? 0));
    }
    return array_values($breakdown);
}

/**
 * Pencarian teks sederhana (case-insensitive, mendukung UTF-8).
 */
function text_matches(string $haystack, string $needle): bool
{
    if ($needle === '') {
        return true;
    }
    return mb_stripos($haystack, $needle, 0, 'UTF-8') !== false;
}

/**
 * Helper URL relatif terhadap BASE_URL.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '/');
}
