<?php
/**
 * Endpoint API Lokal (Apache/XAMPP/Docker) untuk pengecekan langsung folder Google Drive & Spreadsheet.
 * Mengembalikan format JSON yang identik dengan /.netlify/functions/check-drive.
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/helpers.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$cfg = get_drive_config(true);
if (empty($cfg['enable_live_drive_check'])) {
    echo json_encode([
        'enabled' => false,
        'folders' => new stdClass(),
        'sheets'  => new stdClass(),
    ]);
    exit;
}

$forceRefresh = isset($_GET['refresh']) && $_GET['refresh'] === '1';

$folderIds = [];
$sheetIds  = [];
foreach (fetch_all_instansi() as $inst) {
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

$batch = fetch_google_resources_batch($folderIds, $sheetIds, $forceRefresh);

echo json_encode([
    'enabled'      => true,
    'generated_at' => gmdate('c'),
    'folders'      => !empty($batch['folders']) ? $batch['folders'] : new stdClass(),
    'sheets'       => !empty($batch['sheets']) ? $batch['sheets'] : new stdClass(),
], JSON_UNESCAPED_UNICODE);
