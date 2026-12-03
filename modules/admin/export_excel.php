<?php
/**
 * Ekspor Rekap Monitoring Pengumpulan Data ke Excel (.xls)
 * PORTAL DDA 2027 - KOTA DEPOK
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/helpers.php';

init_secure_session();
require_admin(false);

$rows = db()->query(
    "SELECT i.*,
            (SELECT COUNT(*) FROM data_uploads d WHERE d.instansi_id = i.id) AS jumlah_data,
            (SELECT COUNT(*) FROM surat_pengantar s WHERE s.instansi_id = i.id) AS jumlah_surat,
            (SELECT s.status_dokumen FROM surat_pengantar s WHERE s.instansi_id = i.id ORDER BY s.created_at DESC LIMIT 1) AS status_surat
     FROM instansi i
     ORDER BY i.nomor_urut ASC, i.id ASC"
)->fetchAll();

log_activity('export_excel_monitoring', 'instansi', null, 'Ekspor rekap Excel monitoring (' . count($rows) . ' instansi)');

$filename = 'Rekap_Monitoring_DDA_2027_Depok_' . date('Ymd_His') . '.xls';
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

echo "\xEF\xBB\xBF";
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<style>
    table { border-collapse: collapse; font-family: Calibri, Arial, sans-serif; font-size: 11pt; }
    th, td { border: 1px solid #334155; padding: 6px 10px; vertical-align: middle; }
    th { background-color: #0B1F3A; color: #FFFFFF; font-weight: bold; }
    .title { font-size: 14pt; font-weight: bold; border: none; }
    .sub { font-size: 10pt; border: none; color: #475569; }
</style>
</head>
<body>
<table>
    <tr><td colspan="9" class="title">REKAP MONITORING PENGUMPULAN DATA KOTA DEPOK DALAM ANGKA 2027</td></tr>
    <tr><td colspan="9" class="sub">BPS Kota Depok · Diekspor pada <?= e(date('d-m-Y H:i:s')) ?> WIB</td></tr>
    <tr><td colspan="9" class="sub"></td></tr>
    <thead>
        <tr>
            <th>No</th>
            <th>Kode Instansi</th>
            <th>Nama Instansi</th>
            <th>URL Pengumpulan Data</th>
            <th>Status Pengumpulan</th>
            <th>Jumlah File Data DDA 2026</th>
            <th>Jumlah Surat Pengantar</th>
            <th>Status Surat Pengantar</th>
            <th>Pembaruan Terakhir</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td align="center"><?= (int) $r['nomor_urut'] ?></td>
                <td><?= e($r['kode_instansi']) ?></td>
                <td><?= e($r['nama_instansi']) ?></td>
                <td><?= e($r['collection_url'] ?: 'Link belum tersedia') ?></td>
                <td><?= e($r['status_pengumpulan']) ?></td>
                <td align="center"><?= (int) $r['jumlah_data'] ?></td>
                <td align="center"><?= (int) $r['jumlah_surat'] ?></td>
                <td><?= e($r['status_surat'] ?: 'Belum Diupload') ?></td>
                <td><?= e($r['last_submission_at'] ?: $r['updated_at']) ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
</body>
</html>
