<?php
/**
 * Menu Upload Data DDA 2026
 * PORTAL DDA 2027 - KOTA DEPOK
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/helpers.php';

$pageTitle = 'Upload Data DDA 2026';
$activeNav = 'upload_data';

$instansiList = fetch_all_instansi();
$isAdmin      = is_admin_logged_in();

$search         = trim((string) ($_GET['q'] ?? ''));
$filterInstansi = (int) ($_GET['instansi_id'] ?? 0);

$sql = 'SELECT d.*, i.kode_instansi, i.nama_instansi
        FROM data_uploads d
        JOIN instansi i ON i.id = d.instansi_id
        WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (d.nama_dokumen ILIKE :q1 OR d.original_filename ILIKE :q2 OR i.nama_instansi ILIKE :q3 OR i.kode_instansi ILIKE :q4)';
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
    $params[':q3'] = '%' . $search . '%';
    $params[':q4'] = '%' . $search . '%';
}
if ($filterInstansi > 0) {
    $sql .= ' AND d.instansi_id = :inst_id';
    $params[':inst_id'] = $filterInstansi;
}

$sql .= ' ORDER BY d.created_at DESC LIMIT 100';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$uploads = $stmt->fetchAll();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-8 fade-in-up">
    <!-- Header -->
    <div class="glass-card p-6 sm:p-8 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-[11px] font-bold uppercase tracking-wider mb-2.5">
                    <i data-lucide="cloud-upload" class="w-3.5 h-3.5"></i>
                    <span>Pengumpulan Data Statistik Sektoral</span>
                </div>
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-navy-900 tracking-tight">
                    UPLOAD DATA DDA 2026
                </h1>
                <p class="mt-2 text-sm text-slate-600 max-w-3xl">
                    Silakan unggah dokumen dan data dukung untuk penyusunan publikasi Kota Depok Dalam Angka 2027. Mendukung unggah banyak file sekaligus (Excel, CSV, PDF, Word, dan ZIP).
                </p>
            </div>
            <a href="<?= e(url('modules/surat_pengantar/index.php')) ?>"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 text-xs sm:text-sm font-semibold transition-colors shrink-0">
                <i data-lucide="file-check-2" class="w-4 h-4"></i> Lanjut Upload Surat Pengantar
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Form Upload & Drag-Drop -->
        <div class="lg:col-span-5">
            <form id="dataUploadForm" class="glass-card p-6 space-y-4">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="upload">

                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h2 class="font-display font-bold text-lg text-navy-900">Formulir Upload Data</h2>
                    <span class="text-[11px] font-semibold text-slate-400">Maks. 25 MB/file</span>
                </div>

                <div>
                    <label for="instansi_id" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Nama Instansi / Perangkat Daerah <span class="text-rose-500">*</span>
                    </label>
                    <select id="instansi_id" name="instansi_id" required
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">-- Pilih Instansi Pengirim --</option>
                        <?php foreach ($instansiList as $inst): ?>
                            <option value="<?= (int) $inst['id'] ?>">
                                <?= (int) $inst['nomor_urut'] ?>. [<?= e($inst['kode_instansi']) ?>] <?= e($inst['nama_instansi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="tahun_data" class="block text-xs font-bold text-slate-700 mb-1.5">Tahun Data</label>
                        <input type="number" id="tahun_data" name="tahun_data" value="<?= e(setting('tahun_data', '2026')) ?>" min="2020" max="2035" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="tanggal_upload" class="block text-xs font-bold text-slate-700 mb-1.5">Tanggal Upload</label>
                        <input type="date" id="tanggal_upload" name="tanggal_upload" value="<?= date('Y-m-d') ?>" required
                               class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div>
                    <label for="nama_dokumen" class="block text-xs font-bold text-slate-700 mb-1.5">
                        Nama Dokumen / Judul Tabel Data
                    </label>
                    <input type="text" id="nama_dokumen" name="nama_dokumen"
                           placeholder="Contoh: Data Jumlah Tenaga Kesehatan Kota Depok 2026"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>

                <div>
                    <label for="keterangan" class="block text-xs font-bold text-slate-700 mb-1.5">Keterangan</label>
                    <textarea id="keterangan" name="keterangan" rows="2"
                              placeholder="Catatan tambahan terkait sumber atau cakupan data (opsional)..."
                              class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"></textarea>
                </div>

                <!-- Drag and Drop Area -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">
                        Berkas Dokumen <span class="text-rose-500">*</span>
                    </label>
                    <div id="dataDropzone" class="dropzone-area p-6 text-center cursor-pointer">
                        <input type="file" id="dataFileInput" name="files[]" multiple class="hidden"
                               accept=".xlsx,.xls,.csv,.pdf,.docx,.doc,.zip">
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center mx-auto mb-3">
                            <i data-lucide="upload-cloud" class="w-6 h-6"></i>
                        </div>
                        <p class="text-sm font-bold text-navy-900">Seret & lepas file di sini</p>
                        <p class="text-xs text-slate-500 mt-1">Format: .xlsx, .xls, .csv, .pdf, .docx, .doc, .zip</p>
                        <button type="button" id="pickDataFileBtn"
                                class="mt-3.5 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-200 hover:border-blue-500 text-xs font-bold text-navy-900 shadow-sm transition-colors">
                            <i data-lucide="folder-open" class="w-3.5 h-3.5 text-blue-600"></i> Pilih File
                        </button>
                    </div>

                    <div id="selectedDataFiles" class="hidden mt-3 space-y-2"></div>
                </div>

                <!-- Progress Bar -->
                <div id="dataProgressWrap" class="hidden space-y-1.5">
                    <div class="flex items-center justify-between text-xs font-semibold text-blue-700">
                        <span id="dataProgressText">Menyiapkan upload...</span>
                    </div>
                    <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                        <div id="dataProgressBar" class="h-full bg-gradient-to-r from-blue-600 to-sky-500 rounded-full transition-all duration-200" style="width: 0%"></div>
                    </div>
                </div>

                <button type="submit" id="submitDataUploadBtn"
                        class="w-full inline-flex items-center justify-center gap-2 py-3 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-sm font-semibold shadow-md transition-colors">
                    <i data-lucide="send" class="w-4 h-4"></i>
                    <span>Unggah Data Sekarang</span>
                </button>
            </form>
        </div>

        <!-- Daftar Riwayat Upload -->
        <div class="lg:col-span-7 space-y-4">
            <!-- Search & Filter Riwayat -->
            <form method="GET" action="" class="glass-card p-4 flex flex-col sm:flex-row gap-3">
                <div class="flex-1 relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="text" name="q" value="<?= e($search) ?>"
                           placeholder="Cari nama file, judul dokumen, atau instansi..."
                           class="w-full pl-10 pr-4 py-2 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
                <select name="instansi_id"
                        class="sm:w-52 px-3 py-2 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Instansi</option>
                    <?php foreach ($instansiList as $inst): ?>
                        <option value="<?= (int) $inst['id'] ?>" <?= $filterInstansi === (int) $inst['id'] ? 'selected' : '' ?>>
                            <?= e($inst['kode_instansi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit"
                        class="px-4 py-2 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold transition-colors">
                    Cari
                </button>
            </form>

            <!-- Tabel File Terunggah -->
            <div class="glass-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-display font-bold text-lg text-navy-900">Riwayat Dokumen Data DDA 2026</h2>
                        <p class="text-xs text-slate-500">Menampilkan <?= count($uploads) ?> dokumen terbaru tersimpan di server</p>
                    </div>
                </div>

                <?php if (empty($uploads)): ?>
                    <div class="p-12 text-center">
                        <div class="w-12 h-12 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                            <i data-lucide="inbox" class="w-6 h-6"></i>
                        </div>
                        <p class="text-sm font-semibold text-slate-700">Belum ada dokumen data yang diunggah.</p>
                        <p class="text-xs text-slate-500 mt-1">Gunakan formulir di sebelah kiri untuk mengunggah file data dukung.</p>
                    </div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($uploads as $doc): ?>
                            <div class="p-4 sm:p-5 hover:bg-slate-50/80 transition-colors">
                                <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                            <span class="px-2 py-0.5 rounded-md bg-navy-900 text-white text-[10px] font-bold">
                                                <?= e($doc['kode_instansi']) ?>
                                            </span>
                                            <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 text-[10px] font-bold uppercase">
                                                .<?= e($doc['file_ext']) ?>
                                            </span>
                                            <span class="status-badge <?= status_badge_class($doc['status_verifikasi']) ?>">
                                                <?= e($doc['status_verifikasi']) ?>
                                            </span>
                                        </div>

                                        <h3 class="font-bold text-sm text-navy-900 break-words">
                                            <?= e($doc['nama_dokumen']) ?>
                                        </h3>
                                        <p class="text-xs text-slate-500 mt-0.5 truncate" title="<?= e($doc['original_filename']) ?>">
                                            File: <span class="font-medium text-slate-700"><?= e($doc['original_filename']) ?></span>
                                            · <?= e(format_bytes((int) $doc['file_size'])) ?>
                                            · Tahun <?= e((string) $doc['tahun_data']) ?>
                                        </p>
                                        <p class="text-[11px] text-slate-400 mt-1">
                                            <?= e($doc['nama_instansi']) ?> · Diunggah <?= e(format_date_id($doc['created_at'], true)) ?>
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
                                        <a href="<?= e(url('modules/upload_data/handler.php?action=download&id=' . (int) $doc['id'])) ?>"
                                           class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold transition-colors">
                                            <i data-lucide="download" class="w-3.5 h-3.5"></i> Unduh
                                        </a>
                                        <?php if ($isAdmin): ?>
                                            <button type="button" onclick="deleteDataUpload(<?= (int) $doc['id'] ?>)"
                                                    class="inline-flex items-center justify-center p-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 transition-colors" title="Hapus Dokumen (Admin)">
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
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    setupPortalUploader({
        formId: 'dataUploadForm',
        dropzoneId: 'dataDropzone',
        fileInputId: 'dataFileInput',
        pickBtnId: 'pickDataFileBtn',
        fileListId: 'selectedDataFiles',
        progressWrapId: 'dataProgressWrap',
        progressBarId: 'dataProgressBar',
        progressTextId: 'dataProgressText',
        submitBtnId: 'submitDataUploadBtn',
        endpoint: '<?= e(url('modules/upload_data/handler.php')) ?>',
        allowedExts: ['xlsx', 'xls', 'csv', 'pdf', 'docx', 'doc', 'zip']
    });
});

async function deleteDataUpload(id) {
    if (!confirm('Hapus dokumen data ini secara permanen dari server dan database?')) return;
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const fd = new FormData();
    fd.append('action', 'delete');
    fd.append('id', id);
    fd.append('csrf_token', csrf);

    const res = await fetch('<?= e(url('modules/upload_data/handler.php')) ?>', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.success) {
        showToast(data.message, 'success');
        setTimeout(() => window.location.reload(), 600);
    } else {
        showToast(data.message || 'Gagal menghapus dokumen.', 'error');
    }
}
</script>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
