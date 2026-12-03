<?php
/**
 * Menu Upload Surat Pengantar Data Siap Rilis
 * PORTAL DDA 2027 - KOTA DEPOK
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/helpers.php';

$pageTitle = 'Surat Pengantar Data Siap Rilis';
$activeNav = 'surat_pengantar';

$instansiList = fetch_all_instansi();
$isAdmin      = is_admin_logged_in();

$search         = trim((string) ($_GET['q'] ?? ''));
$filterStatus   = trim((string) ($_GET['status'] ?? ''));

$sql = 'SELECT s.*, i.kode_instansi, i.nama_instansi
        FROM surat_pengantar s
        JOIN instansi i ON i.id = s.instansi_id
        WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (s.nomor_surat ILIKE :q1 OR s.original_filename ILIKE :q2 OR i.nama_instansi ILIKE :q3 OR i.kode_instansi ILIKE :q4)';
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
    $params[':q4'] = '%' . $search . '%';
}
if ($filterStatus !== '' && in_array($filterStatus, STATUS_DOKUMEN_LIST, true)) {
    $sql .= ' AND s.status_dokumen = :status';
    $params[':status'] = $filterStatus;
}

$sql .= ' ORDER BY s.created_at DESC LIMIT 100';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$suratList = $stmt->fetchAll();

// Ambil status surat pengantar ringkas per instansi (untuk visibilitas "Belum Diupload" vs lainnya)
$instansiStatusRows = db()->query(
    "SELECT i.id, i.kode_instansi, i.nama_instansi,
            COALESCE((SELECT s.status_dokumen FROM surat_pengantar s WHERE s.instansi_id = i.id ORDER BY s.created_at DESC LIMIT 1), 'Belum Diupload') AS status_surat
     FROM instansi i
     ORDER BY i.nomor_urut ASC"
)->fetchAll();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-8 fade-in-up">
    <!-- Header & Instruksi Jelas -->
    <div class="glass-card p-6 sm:p-8 mb-6 border-l-4 border-l-blue-700">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-[11px] font-bold uppercase tracking-wider mb-2.5">
                    <i data-lucide="file-check-2" class="w-3.5 h-3.5"></i>
                    <span>Dokumen Legalitas Rilis Data</span>
                </div>
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-navy-900 tracking-tight">
                    SURAT PENGANTAR DATA SIAP RILIS
                </h1>
                <p class="mt-2.5 text-base sm:text-lg font-bold text-blue-800">
                    Silakan Upload Surat Pengantar Data Siap Rilis Disini....
                </p>
                <p class="mt-1 text-sm text-slate-600 max-w-3xl">
                    Unggah dokumen surat pengantar resmi yang telah ditandatangani pimpinan perangkat daerah dalam format PDF atau Word (.doc, .docx).
                </p>
            </div>
            <a href="<?= e(url('modules/monitoring/index.php')) ?>"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold transition-colors shrink-0">
                <i data-lucide="bar-chart-3" class="w-4 h-4"></i> Cek Monitoring Kelengkapan
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Form Upload Surat Pengantar -->
        <div class="lg:col-span-5">
            <form id="suratUploadForm" class="glass-card p-6 space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="upload">

                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="font-display font-bold text-lg text-navy-900">Upload Surat Pengantar</h2>
                    <span class="text-[11px] font-semibold text-blue-700 bg-blue-50 px-2.5 py-0.5 rounded-full">PDF / Word</span>
                </div>

                <div>
                    <label for="surat_instansi_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Nama Instansi Pengirim <span class="text-rose-500">*</span>
                    </label>
                    <select id="surat_instansi_id" name="instansi_id" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pilih Instansi Pengirim --</option>
                        <?php foreach ($instansiList as $inst): ?>
                            <option value="<?= (int) $inst['id'] ?>">
                                <?= (int) $inst['nomor_urut'] ?>. [<?= e($inst['kode_instansi']) ?>] <?= e($inst['nama_instansi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label for="nomor_surat" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Nomor Surat <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="nomor_surat" name="nomor_surat" required
                               placeholder="Contoh: 005/124/Dinkes/2027"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="tanggal_surat" class="block text-xs font-bold text-slate-700 mb-1.5">
                            Tanggal Surat <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" id="tanggal_surat" name="tanggal_surat" value="<?= date('Y-m-d') ?>" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label for="surat_tahun_data" class="block text-xs font-bold text-slate-700 mb-1.5">Tahun Data</label>
                    <input type="number" id="surat_tahun_data" name="tahun_data" value="<?= e(setting('tahun_data', '2026')) ?>" min="2020" max="2035" required
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="surat_keterangan" class="block text-xs font-bold text-slate-700 mb-1.5">Keterangan Tambahan</label>
                    <textarea id="surat_keterangan" name="keterangan" rows="2"
                              placeholder="Perihal surat atau keterangan tambahan (opsional)..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>

                <!-- Drag and Drop Area -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        File Surat Pengantar (Dapat memilih beberapa dokumen) <span class="text-rose-500">*</span>
                    </label>
                    <div id="suratDropzone" class="dropzone-area p-6 text-center cursor-pointer">
                        <input type="file" id="suratFileInput" name="files[]" multiple class="hidden"
                               accept=".pdf,.doc,.docx">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center mx-auto mb-3">
                            <i data-lucide="file-up" class="w-6 h-6"></i>
                        </div>
                        <p class="text-sm font-bold text-navy-900">Seret & lepas file surat di sini</p>
                        <p class="text-xs text-slate-500 mt-1">Format didukung: PDF (.pdf) dan Word (.doc, .docx)</p>
                        <button type="button" id="pickSuratFileBtn"
                                class="mt-3.5 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 hover:border-blue-500 text-xs font-bold text-navy-900 shadow-sm transition-colors">
                            <i data-lucide="folder-open" class="w-3.5 h-3.5 text-blue-600"></i> Pilih Dokumen
                        </button>
                    </div>
                    <div id="selectedSuratFiles" class="hidden mt-3 space-y-2"></div>
                </div>

                <div id="suratProgressWrap" class="hidden space-y-1.5">
                    <div class="flex items-center justify-between text-xs font-semibold text-blue-700">
                        <span id="suratProgressText">Mengunggah surat pengantar...</span>
                    </div>
                    <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                        <div id="suratProgressBar" class="h-full bg-gradient-to-r from-blue-600 to-sky-500 rounded-full transition-all duration-200" style="width: 0%"></div>
                    </div>
                </div>

                <button type="submit" id="submitSuratUploadBtn"
                        class="w-full inline-flex items-center justify-center gap-2 py-3 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-sm font-semibold shadow-md transition-colors">
                    <i data-lucide="send" class="w-4 h-4"></i>
                    <span>Kirim Surat Pengantar</span>
                </button>
            </form>
        </div>

        <!-- Riwayat Surat Pengantar & Status Per Instansi -->
        <div class="lg:col-span-7 space-y-5">
            <!-- Filter -->
            <form method="GET" action="" class="glass-card p-4 flex flex-col sm:flex-row gap-3">
                <div class="flex-1 relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="text" name="q" value="<?= e($search) ?>"
                           placeholder="Cari nomor surat, nama file, atau instansi..."
                           class="w-full pl-10 pr-4 py-2 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <select name="status"
                        class="sm:w-48 px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Status</option>
                    <?php foreach (STATUS_DOKUMEN_LIST as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold transition-colors">
                    Filter
                </button>
            </form>

            <!-- Riwayat Dokumen Surat Pengantar -->
            <div class="glass-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-display font-bold text-lg text-navy-900">Riwayat Surat Pengantar Terunggah</h2>
                        <p class="text-xs text-slate-500">Total <?= count($suratList) ?> dokumen tercatat</p>
                    </div>
                </div>

                <?php if (empty($suratList)): ?>
                    <div class="p-10 text-center">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                            <i data-lucide="file-text" class="w-6 h-6"></i>
                        </div>
                        <p class="text-sm font-semibold text-slate-700">Belum ada surat pengantar yang diunggah.</p>
                        <p class="text-xs text-slate-500 mt-1">Silakan unggah surat pengantar melalui formulir di samping.</p>
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($suratList as $doc): ?>
                            <?php $isPdf = strtolower($doc['file_ext']) === 'pdf'; ?>
                            <div class="p-4 sm:p-5 hover:bg-slate-50/80 transition-colors">
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                            <span class="px-2 py-0.5 rounded-md bg-navy-900 text-white text-[10px] font-bold">
                                                <?= e($doc['kode_instansi']) ?>
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-bold uppercase">
                                                .<?= e($doc['file_ext']) ?>
                                            </span>
                                            <span class="status-badge <?= status_badge_class($doc['status_dokumen']) ?>">
                                                <?= e($doc['status_dokumen']) ?>
                                            </span>
                                        </div>

                                        <h3 class="font-bold text-sm text-navy-900">
                                            Nomor Surat: <?= e($doc['nomor_surat']) ?>
                                        </h3>
                                        <p class="text-xs text-slate-600 mt-0.5">
                                            <?= e($doc['nama_instansi']) ?> · Tanggal Surat: <strong><?= e(format_date_id($doc['tanggal_surat'])) ?></strong> · Tahun Data <?= e((string) $doc['tahun_data']) ?>
                                        </p>
                                        <p class="text-[11px] text-slate-400 mt-1">
                                            File: <?= e($doc['original_filename']) ?> (<?= e(format_bytes((int) $doc['file_size'])) ?>) · Diunggah <?= e(format_date_id($doc['created_at'], true)) ?>
                                        </p>

                                        <?php if (!empty($doc['keterangan'])): ?>
                                            <p class="mt-2 text-xs text-slate-600 bg-slate-50 rounded-lg px-3 py-1.5 border border-slate-100">
                                                <?= e($doc['keterangan']) ?>
                                            </p>
                                        <?php endif; ?>
                                        <?php if (!empty($doc['catatan_perbaikan'])): ?>
                                            <p class="mt-2 text-xs text-rose-700 bg-rose-50 rounded-lg px-3 py-1.5 border border-rose-100">
                                                <strong>Catatan Pemeriksa:</strong> <?= e($doc['catatan_perbaikan']) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>

                                    <div class="flex items-center gap-2 shrink-0">
                                        <?php if ($isPdf): ?>
                                            <button type="button"
                                                    onclick="openPdfPreview('<?= e(url('modules/surat_pengantar/handler.php?action=preview&id=' . (int) $doc['id'])) ?>', '<?= e(addslashes($doc['nomor_surat'])) ?>')"
                                                    class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold transition-colors">
                                                <i data-lucide="eye" class="w-3.5 h-3.5"></i> Lihat
                                            </button>
                                        <?php endif; ?>
                                        <a href="<?= e(url('modules/surat_pengantar/handler.php?action=download&id=' . (int) $doc['id'])) ?>"
                                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition-colors">
                                            <i data-lucide="download" class="w-3.5 h-3.5"></i> Unduh
                                        </a>
                                        <?php if ($isAdmin): ?>
                                            <button type="button" onclick="deleteSurat(<?= (int) $doc['id'] ?>)"
                                                    class="inline-flex items-center justify-center p-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 transition-colors" title="Hapus Surat (Admin)">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Matriks Ringkas Status Surat Pengantar 19 Instansi -->
            <div class="glass-card p-5">
                <h3 class="font-display font-bold text-sm text-navy-900 mb-3">Status Surat Pengantar Per Instansi</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    <?php foreach ($instansiStatusRows as $row): ?>
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-100">
                            <span class="font-semibold text-navy-900 truncate"><?= e($row['kode_instansi']) ?></span>
                            <span class="status-badge <?= status_badge_class($row['status_surat']) ?>">
                                <?= e($row['status_surat']) ?>
                            </span>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Modal Preview PDF -->
<div id="pdfPreviewModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-4xl h-[85vh] flex flex-col overflow-hidden">
        <div class="px-5 py-3.5 border-b border-slate-200 flex items-center justify-between">
            <h3 id="pdfModalTitle" class="font-display font-bold text-base text-navy-900">Pratinjau Surat Pengantar</h3>
            <button type="button" onclick="closePdfPreview()" class="p-1.5 rounded-lg hover:bg-slate-100 text-slate-500">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <iframe id="pdfModalFrame" src="" class="w-full flex-1 border-0 bg-slate-100"></iframe>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    setupPortalUploader({
        formId: 'suratUploadForm',
        dropzoneId: 'suratDropzone',
        fileInputId: 'suratFileInput',
        pickBtnId: 'pickSuratFileBtn',
        fileListId: 'selectedSuratFiles',
        progressWrapId: 'suratProgressWrap',
        progressBarId: 'suratProgressBar',
        progressTextId: 'suratProgressText',
        submitBtnId: 'submitSuratUploadBtn',
        endpoint: '<?= e(url('modules/surat_pengantar/handler.php')) ?>',
        allowedExts: ['pdf', 'doc', 'docx']
    });
});

function openPdfPreview(srcUrl, nomor) {
    document.getElementById('pdfModalTitle').textContent = 'Pratinjau Surat Pengantar: ' + nomor;
    document.getElementById('pdfModalFrame').src = srcUrl;
    document.getElementById('pdfPreviewModal').classList.remove('hidden');
}

function closePdfPreview() {
    document.getElementById('pdfPreviewModal').classList.add('hidden');
    document.getElementById('pdfModalFrame').src = '';
}

async function deleteSurat(id) {
    if (!confirm('Hapus surat pengantar ini secara permanen?')) return;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);
    fd.append('csrf_token', csrf);

    const res = await fetch('<?= e(url('modules/surat_pengantar/handler.php')) ?>', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => window.location.reload(), 600);
    } else {
        showToast(data.message || 'Gagal menghapus surat.', 'error');
    }
}
</script>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
