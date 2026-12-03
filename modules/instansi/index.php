<?php
/**
 * Menu Daftar Perangkat Daerah / Instansi Sumber Data
 * PORTAL DDA 2027 - KOTA DEPOK
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/helpers.php';

$pageTitle = 'Daftar Perangkat Daerah';
$activeNav = 'instansi';

$search       = trim((string) ($_GET['q'] ?? ''));
$filterKode   = trim((string) ($_GET['kode'] ?? ''));
$filterStatus = trim((string) ($_GET['status'] ?? ''));

$allInstansi = fetch_all_instansi();

// Filter di PHP atau query terparameter; menggunakan query terparameter untuk kebersihan
$sql = 'SELECT * FROM instansi WHERE 1=1';
$params = [];

if ($search !== '') {
    $sql .= ' AND (nama_instansi ILIKE :q1 OR kode_instansi ILIKE :q2)';
    $params[':q1'] = '%' . $search . '%';
    $params[':q2'] = '%' . $search . '%';
}
if ($filterKode !== '') {
    $sql .= ' AND kode_instansi = :kode';
    $params[':kode'] = $filterKode;
}
if ($filterStatus !== '' && in_array($filterStatus, STATUS_PENGUMPULAN_LIST, true)) {
    $sql .= ' AND status_pengumpulan = :status';
    $params[':status'] = $filterStatus;
}

$sql .= ' ORDER BY nomor_urut ASC, id ASC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$instansiList = $stmt->fetchAll();

$isAdmin = is_admin_logged_in();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-8 fade-in-up">
    <!-- Page Header -->
    <div class="glass-card p-6 sm:p-8 mb-6 relative overflow-hidden">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-5 relative z-10">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-[11px] font-bold uppercase tracking-wider mb-2.5">
                    <i data-lucide="building-2" class="w-3.5 h-3.5"></i>
                    <span>Direktori Instansi Sumber Data (<?= count($allInstansi) ?> Instansi)</span>
                </div>
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-navy-900 tracking-tight">
                    DAFTAR INSTANSI SUMBER DATA KOTA DEPOK DALAM ANGKA 2027
                </h1>
                <p class="mt-2 text-sm text-slate-600 max-w-3xl">
                    Pilih instansi atau perangkat daerah di bawah ini untuk membuka tautan pengumpulan data masing-masing. URL pengumpulan data dikelola secara resmi oleh Administrator BPS Kota Depok.
                </p>
            </div>
            <div class="flex flex-wrap gap-2.5 shrink-0">
                <a href="<?= e(url('modules/upload_data/index.php')) ?>"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-colors">
                    <i data-lucide="cloud-upload" class="w-4 h-4"></i> Upload Data DDA 2026
                </a>
                <?php if ($isAdmin): ?>
                    <a href="<?= e(url('modules/admin/index.php?tab=instansi')) ?>"
                       class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 text-xs sm:text-sm font-semibold transition-colors">
                        <i data-lucide="settings-2" class="w-4 h-4"></i> Kelola Link Instansi
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Search & Filter Bar -->
    <form method="GET" action="" class="glass-card p-4 sm:p-5 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
            <div class="md:col-span-5">
                <label for="searchInstansi" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Cari Nama atau Kode Instansi
                </label>
                <div class="relative">
                    <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="text" id="searchInstansi" name="q" value="<?= e($search) ?>"
                           placeholder="Contoh: Dinas Kesehatan, DISDUKCAPIL, PLN..."
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                </div>
            </div>

            <div class="md:col-span-3">
                <label for="filterKode" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Filter Kode Instansi
                </label>
                <select id="filterKode" name="kode"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Kode Instansi</option>
                    <?php foreach ($allInstansi as $item): ?>
                        <option value="<?= e($item['kode_instansi']) ?>" <?= $filterKode === $item['kode_instansi'] ? 'selected' : '' ?>>
                            <?= e($item['kode_instansi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="md:col-span-2">
                <label for="filterStatus" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">
                    Status
                </label>
                <select id="filterStatus" name="status"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="">Semua Status</option>
                    <?php foreach (STATUS_PENGUMPULAN_LIST as $st): ?>
                        <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="md:col-span-2 flex gap-2">
                <button type="submit"
                        class="flex-1 inline-flex items-center justify-center gap-1.5 px-4 py-2.5 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-sm font-semibold transition-colors">
                    <i data-lucide="filter" class="w-4 h-4"></i> Terapkan
                </button>
                <?php if ($search !== '' || $filterKode !== '' || $filterStatus !== ''): ?>
                    <a href="<?= e(url('modules/instansi/index.php')) ?>"
                       class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-sm font-semibold" title="Reset Filter">
                        <i data-lucide="rotate-ccw" class="w-4 h-4"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <!-- Cards Grid -->
    <?php if (empty($instansiList)): ?>
        <div class="glass-card p-12 text-center">
            <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                <i data-lucide="search-x" class="w-7 h-7"></i>
            </div>
            <h3 class="font-display font-bold text-lg text-navy-900">Instansi Tidak Ditemukan</h3>
            <p class="text-sm text-slate-500 mt-1">Tidak ada instansi yang cocok dengan kriteria pencarian atau filter Anda.</p>
            <a href="<?= e(url('modules/instansi/index.php')) ?>" class="inline-flex items-center gap-2 mt-4 px-4 py-2 rounded-xl bg-navy-900 text-white text-xs font-semibold">
                Tampilkan Semua Instansi
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            <?php foreach ($instansiList as $inst): ?>
                <?php
                $hasUrl = !empty(trim((string) $inst['collection_url']));
                $urlVal = trim((string) ($inst['collection_url'] ?? ''));
                $lastUpdate = $inst['last_submission_at'] ?: $inst['updated_at'];
                ?>
                <article class="agency-card p-5 sm:p-6 flex flex-col justify-between">
                    <div>
                        <!-- Top Row: Number + Code + Status -->
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-blue-50 to-sky-50 border border-blue-100 text-blue-700 flex items-center justify-center shrink-0">
                                    <i data-lucide="<?= e($inst['ikon'] ?: 'building-2') ?>" class="w-5 h-5"></i>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-[11px] font-extrabold text-slate-400">#<?= str_pad((string) $inst['nomor_urut'], 2, '0', STR_PAD_LEFT) ?></span>
                                        <span class="px-2.5 py-0.5 rounded-lg bg-navy-900 text-white text-[11px] font-bold tracking-wide">
                                            <?= e($inst['kode_instansi']) ?>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <span class="status-badge <?= status_badge_class($inst['status_pengumpulan']) ?>">
                                <?= e($inst['status_pengumpulan']) ?>
                            </span>
                        </div>

                        <!-- Nama Instansi -->
                        <h2 class="mt-4 font-display font-bold text-base sm:text-[17px] text-navy-900 leading-snug">
                            <?= e($inst['nama_instansi']) ?>
                        </h2>

                        <?php if (!empty($inst['keterangan'])): ?>
                            <p class="mt-2 text-xs text-slate-500 line-clamp-2"><?= e($inst['keterangan']) ?></p>
                        <?php endif; ?>

                        <!-- Info Pembaruan & Ketersediaan Link -->
                        <div class="mt-4 pt-3.5 border-t border-slate-100 space-y-1.5 text-xs">
                            <div class="flex items-center justify-between text-slate-500">
                                <span class="inline-flex items-center gap-1.5">
                                    <i data-lucide="clock" class="w-3.5 h-3.5 text-slate-400"></i>
                                    Pembaruan terakhir
                                </span>
                                <span class="font-semibold text-slate-700"><?= e(format_date_id($lastUpdate, true)) ?></span>
                            </div>
                            <div class="flex items-center justify-between text-slate-500">
                                <span class="inline-flex items-center gap-1.5">
                                    <i data-lucide="link" class="w-3.5 h-3.5 text-slate-400"></i>
                                    Status tautan
                                </span>
                                <?php if ($hasUrl): ?>
                                    <span class="font-semibold text-emerald-700 inline-flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Tersedia
                                    </span>
                                <?php else: ?>
                                    <span class="font-semibold text-amber-700">Link belum tersedia</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Actions -->
                    <div class="mt-5 pt-4 border-t border-slate-100 flex items-center gap-2">
                        <?php if ($hasUrl): ?>
                            <a href="<?= e($urlVal) ?>" target="_blank" rel="noopener noreferrer"
                               class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-xs font-semibold transition-colors shadow-sm">
                                <span>Buka Link Pengumpulan Data</span>
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                            </a>
                            <button type="button" data-copy-text="<?= e($urlVal) ?>" title="Salin Link Pengumpulan Data"
                                    class="inline-flex items-center justify-center gap-1.5 px-3 py-2.5 rounded-xl bg-slate-100 hover:bg-blue-50 text-slate-700 hover:text-blue-700 text-xs font-semibold transition-colors">
                                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                                <span class="hidden sm:inline">Salin</span>
                            </button>
                        <?php else: ?>
                            <button type="button" onclick="showToast('Link pengumpulan data untuk <?= e(addslashes($inst['kode_instansi'])) ?> belum tersedia. Silakan hubungi BPS Kota Depok atau isi melalui halaman Administrator.', 'warning')"
                                    class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-100 text-slate-500 text-xs font-semibold cursor-not-allowed">
                                <i data-lucide="link-2-off" class="w-3.5 h-3.5"></i>
                                <span>Link belum tersedia</span>
                            </button>
                            <button type="button" data-copy-text="" title="Link belum tersedia"
                                    class="inline-flex items-center justify-center px-3 py-2.5 rounded-xl bg-slate-100 text-slate-400 text-xs font-semibold">
                                <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                            </button>
                        <?php endif; ?>

                        <?php if ($isAdmin): ?>
                            <a href="<?= e(url('modules/admin/index.php?tab=instansi&edit_id=' . (int) $inst['id'])) ?>"
                               title="Edit Instansi & Link di Admin"
                               class="inline-flex items-center justify-center p-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 transition-colors">
                                <i data-lucide="pencil" class="w-3.5 h-3.5"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
