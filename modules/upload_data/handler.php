<?php
/**
 * Handler Upload, Download, dan Hapus Data DDA 2026
 * PORTAL DDA 2027 - KOTA DEPOK
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/helpers.php';

init_secure_session();
send_security_headers();

$action = $_REQUEST['action'] ?? '';

if ($action === 'download') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        exit('ID dokumen tidak valid.');
    }

    $stmt = db()->prepare('SELECT * FROM data_uploads WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $doc = $stmt->fetch();

    if (!$doc) {
        http_response_code(404);
        exit('Dokumen tidak ditemukan.');
    }

    $filePath = UPLOAD_DATA_DIR . DIRECTORY_SEPARATOR . basename($doc['stored_filename']);
    if (!is_file($filePath)) {
        http_response_code(404);
        exit('File fisik dokumen tidak ditemukan di server.');
    }

    header('Content-Description: File Transfer');
    header('Content-Type: ' . ($doc['mime_type'] ?: 'application/octet-stream'));
    header('Content-Disposition: attachment; filename="' . str_replace('"', '', $doc['original_filename']) . '"');
    header('Content-Length: ' . filesize($filePath));
    header('Cache-Control: private, must-revalidate');
    readfile($filePath);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metode tidak diizinkan.']);
    exit;
}

require_csrf(true);

if ($action === 'upload') {
    $instansiId    = (int) ($_POST['instansi_id'] ?? 0);
    $tahunData     = (int) ($_POST['tahun_data'] ?? 2026);
    $namaDokumen   = trim((string) ($_POST['nama_dokumen'] ?? ''));
    $keterangan    = trim((string) ($_POST['keterangan'] ?? ''));
    $tanggalUpload = trim((string) ($_POST['tanggal_upload'] ?? date('Y-m-d')));

    if ($instansiId <= 0) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Silakan pilih nama instansi pengirim.']);
        exit;
    }

    $chk = db()->prepare('SELECT id, kode_instansi, nama_instansi, status_pengumpulan FROM instansi WHERE id = :id LIMIT 1');
    $chk->execute([':id' => $instansiId]);
    $instansi = $chk->fetch();
    if (!$instansi) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Instansi tidak ditemukan di database.']);
        exit;
    }

    if ($tahunData < 2000 || $tahunData > 2099) {
        $tahunData = 2026;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalUpload)) {
        $tanggalUpload = date('Y-m-d');
    }

    if (empty($_FILES['files']) || !is_array($_FILES['files']['name'])) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Tidak ada file yang dikirim.']);
        exit;
    }

    if (!is_dir(UPLOAD_DATA_DIR)) {
        mkdir(UPLOAD_DATA_DIR, 0755, true);
    }

    $fileCount = count($_FILES['files']['name']);
    $uploadedCount = 0;
    $errors = [];

    $insertStmt = db()->prepare(
        'INSERT INTO data_uploads
         (instansi_id, tahun_data, nama_dokumen, original_filename, stored_filename, file_ext, mime_type, file_size, keterangan, tanggal_upload, status_verifikasi, uploaded_by_ip)
         VALUES
         (:instansi_id, :tahun_data, :nama_dokumen, :original_filename, :stored_filename, :file_ext, :mime_type, :file_size, :keterangan, :tanggal_upload, :status_verifikasi, :ip)
         RETURNING id'
    );

    for ($i = 0; $i < $fileCount; $i++) {
        $singleFile = [
            'name'     => $_FILES['files']['name'][$i] ?? '',
            'type'     => $_FILES['files']['type'][$i] ?? '',
            'tmp_name' => $_FILES['files']['tmp_name'][$i] ?? '',
            'error'    => $_FILES['files']['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size'     => $_FILES['files']['size'][$i] ?? 0,
        ];

        $check = validate_uploaded_file($singleFile, ALLOWED_DATA_EXTENSIONS);
        if (!$check['ok']) {
            $errors[] = ($singleFile['name'] ?: 'File #' . ($i + 1)) . ': ' . $check['error'];
            continue;
        }

        $storedName = generate_stored_filename($check['ext']);
        $destPath = UPLOAD_DATA_DIR . DIRECTORY_SEPARATOR . $storedName;

        if (!move_uploaded_file($singleFile['tmp_name'], $destPath)) {
            $errors[] = $check['safe_original'] . ': Gagal menyimpan file ke server.';
            continue;
        }

        $docLabel = $namaDokumen !== ''
            ? ($fileCount > 1 ? $namaDokumen . ' (' . $check['safe_original'] . ')' : $namaDokumen)
            : pathinfo($check['safe_original'], PATHINFO_FILENAME);

        $insertStmt->execute([
            ':instansi_id'       => $instansiId,
            ':tahun_data'        => $tahunData,
            ':nama_dokumen'      => mb_substr($docLabel, 0, 250),
            ':original_filename' => $check['safe_original'],
            ':stored_filename'   => $storedName,
            ':file_ext'          => $check['ext'],
            ':mime_type'         => $check['mime'],
            ':file_size'         => (int) $singleFile['size'],
            ':keterangan'        => $keterangan !== '' ? $keterangan : null,
            ':tanggal_upload'    => $tanggalUpload,
            ':status_verifikasi' => 'Sudah Diupload',
            ':ip'                => get_client_ip(),
        ]);

        $newId = (int) $insertStmt->fetchColumn();
        log_activity('upload_data_dda', 'data_uploads', $newId, $instansi['kode_instansi'] . ' - ' . $check['safe_original']);
        $uploadedCount++;
    }

    if ($uploadedCount > 0) {
        $newStatus = $instansi['status_pengumpulan'] === 'Belum Mengirim' ? 'Sudah Mengirim' : $instansi['status_pengumpulan'];
        $upd = db()->prepare('UPDATE instansi SET status_pengumpulan = :st, last_submission_at = NOW() WHERE id = :id');
        $upd->execute([':st' => $newStatus, ':id' => $instansiId]);

        $msg = $uploadedCount . ' file data berhasil diunggah untuk ' . $instansi['kode_instansi'] . '.';
        if (!empty($errors)) {
            $msg .= ' Beberapa file dilewati: ' . implode(' | ', $errors);
        }
        echo json_encode(['success' => true, 'uploaded' => $uploadedCount, 'message' => $msg]);
        exit;
    }

    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' | ', $errors) ?: 'Tidak ada file yang berhasil diunggah.']);
    exit;
}

if ($action === 'delete') {
    require_admin(true);
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID dokumen tidak valid.']);
        exit;
    }

    $stmt = db()->prepare('SELECT * FROM data_uploads WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $doc = $stmt->fetch();

    if (!$doc) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Dokumen tidak ditemukan.']);
        exit;
    }

    $filePath = UPLOAD_DATA_DIR . DIRECTORY_SEPARATOR . basename($doc['stored_filename']);
    if (is_file($filePath)) {
        @unlink($filePath);
    }

    db()->prepare('DELETE FROM data_uploads WHERE id = :id')->execute([':id' => $id]);
    log_activity('delete_data_dda', 'data_uploads', $id, 'Menghapus ' . $doc['original_filename']);

    echo json_encode(['success' => true, 'message' => 'Dokumen berhasil dihapus.']);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenali.']);
