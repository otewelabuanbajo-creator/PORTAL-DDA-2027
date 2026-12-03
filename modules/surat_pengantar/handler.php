<?php
/**
 * Handler Upload, Preview, Download, dan Hapus Surat Pengantar Data Siap Rilis
 * PORTAL DDA 2027 - KOTA DEPOK
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/helpers.php';

init_secure_session();
send_security_headers();

$action = $_REQUEST['action'] ?? '';

if ($action === 'download' || $action === 'preview') {
    $id = (int) ($_GET['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        exit('ID surat pengantar tidak valid.');
    }

    $stmt = db()->prepare('SELECT * FROM surat_pengantar WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $doc = $stmt->fetch();

    if (!$doc) {
        http_response_code(404);
        exit('Surat pengantar tidak ditemukan.');
    }

    $filePath = UPLOAD_SURAT_DIR . DIRECTORY_SEPARATOR . basename($doc['stored_filename']);
    if (!is_file($filePath)) {
        http_response_code(404);
        exit('File fisik surat pengantar tidak ditemukan di server.');
    }

    $isPreview = ($action === 'preview' && strtolower($doc['file_ext']) === 'pdf');
    $disposition = $isPreview ? 'inline' : 'attachment';

    header('Content-Type: ' . ($doc['mime_type'] ?: 'application/octet-stream'));
    header('Content-Disposition: ' . $disposition . '; filename="' . str_replace('"', '', $doc['original_filename']) . '"');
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
    $instansiId   = (int) ($_POST['instansi_id'] ?? 0);
    $tahunData    = (int) ($_POST['tahun_data'] ?? 2026);
    $nomorSurat   = trim((string) ($_POST['nomor_surat'] ?? ''));
    $tanggalSurat = trim((string) ($_POST['tanggal_surat'] ?? date('Y-m-d')));
    $keterangan   = trim((string) ($_POST['keterangan'] ?? ''));

    if ($instansiId <= 0) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Silakan pilih nama instansi pengirim.']);
        exit;
    }
    if ($nomorSurat === '') {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Nomor surat pengantar wajib diisi.']);
        exit;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalSurat)) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Format tanggal surat tidak valid.']);
        exit;
    }

    $chk = db()->prepare('SELECT id, kode_instansi, nama_instansi, status_pengumpulan FROM instansi WHERE id = :id LIMIT 1');
    $chk->execute([':id' => $instansiId]);
    $instansi = $chk->fetch();
    if (!$instansi) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Instansi tidak ditemukan.']);
        exit;
    }

    if ($tahunData < 2000 || $tahunData > 2099) {
        $tahunData = 2026;
    }

    if (empty($_FILES['files']) || !is_array($_FILES['files']['name'])) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Silakan pilih file PDF atau Word terlebih dahulu.']);
        exit;
    }

    if (!is_dir(UPLOAD_SURAT_DIR)) {
        mkdir(UPLOAD_SURAT_DIR, 0755, true);
    }

    $fileCount = count($_FILES['files']['name']);
    $uploadedCount = 0;
    $errors = [];

    $insertStmt = db()->prepare(
        'INSERT INTO surat_pengantar
         (instansi_id, tahun_data, nomor_surat, tanggal_surat, original_filename, stored_filename, file_ext, mime_type, file_size, keterangan, status_dokumen, uploaded_by_ip)
         VALUES
         (:instansi_id, :tahun_data, :nomor_surat, :tanggal_surat, :original_filename, :stored_filename, :file_ext, :mime_type, :file_size, :keterangan, :status_dokumen, :ip)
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

        $check = validate_uploaded_file($singleFile, ALLOWED_SURAT_EXTENSIONS);
        if (!$check['ok']) {
            $errors[] = ($singleFile['name'] ?: 'File #' . ($i + 1)) . ': ' . $check['error'];
            continue;
        }

        $storedName = generate_stored_filename($check['ext']);
        $destPath = UPLOAD_SURAT_DIR . DIRECTORY_SEPARATOR . $storedName;

        if (!move_uploaded_file($singleFile['tmp_name'], $destPath)) {
            $errors[] = $check['safe_original'] . ': Gagal menyimpan file ke server.';
            continue;
        }

        $insertStmt->execute([
            ':instansi_id'       => $instansiId,
            ':tahun_data'        => $tahunData,
            ':nomor_surat'       => mb_substr($nomorSurat, 0, 120),
            ':tanggal_surat'     => $tanggalSurat,
            ':original_filename' => $check['safe_original'],
            ':stored_filename'   => $storedName,
            ':file_ext'          => $check['ext'],
            ':mime_type'         => $check['mime'],
            ':file_size'         => (int) $singleFile['size'],
            ':keterangan'        => $keterangan !== '' ? $keterangan : null,
            ':status_dokumen'    => 'Sudah Diupload',
            ':ip'                => get_client_ip(),
        ]);

        $newId = (int) $insertStmt->fetchColumn();
        log_activity('upload_surat_pengantar', 'surat_pengantar', $newId, $instansi['kode_instansi'] . ' - No. ' . $nomorSurat);
        $uploadedCount++;
    }

    if ($uploadedCount > 0) {
        $newStatus = $instansi['status_pengumpulan'] === 'Belum Mengirim' ? 'Sudah Mengirim' : $instansi['status_pengumpulan'];
        $upd = db()->prepare('UPDATE instansi SET status_pengumpulan = :st, last_submission_at = NOW() WHERE id = :id');
        $upd->execute([':st' => $newStatus, ':id' => $instansiId]);

        $msg = $uploadedCount . ' dokumen surat pengantar berhasil diunggah untuk ' . $instansi['kode_instansi'] . '.';
        if (!empty($errors)) {
            $msg .= ' Sebagian dilewati: ' . implode(' | ', $errors);
        }
        echo json_encode(['success' => true, 'uploaded' => $uploadedCount, 'message' => $msg]);
        exit;
    }

    http_response_code(422);
    echo json_encode(['success' => false, 'message' => implode(' | ', $errors) ?: 'Gagal mengunggah surat pengantar.']);
    exit;
}

if ($action === 'delete') {
    require_admin(true);
    $id = (int) ($_POST['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ID surat tidak valid.']);
        exit;
    }

    $stmt = db()->prepare('SELECT * FROM surat_pengantar WHERE id = :id LIMIT 1');
    $stmt->execute([':id' => $id]);
    $doc = $stmt->fetch();

    if (!$doc) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Dokumen surat pengantar tidak ditemukan.']);
        exit;
    }

    $filePath = UPLOAD_SURAT_DIR . DIRECTORY_SEPARATOR . basename($doc['stored_filename']);
    if (is_file($filePath)) {
        @unlink($filePath);
    }

    db()->prepare('DELETE FROM surat_pengantar WHERE id = :id')->execute([':id' => $id]);
    log_activity('delete_surat_pengantar', 'surat_pengantar', $id, 'Menghapus surat No. ' . $doc['nomor_surat']);

    echo json_encode(['success' => true, 'message' => 'Surat pengantar berhasil dihapus.']);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Aksi tidak dikenali.']);
