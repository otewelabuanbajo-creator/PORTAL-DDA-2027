<?php
/**
 * Halaman Beranda (Landing Page)
 * Komposisi Editorial Mengacu Langsung pada Video Referensi
 * PORTAL DDA 2027 - KOTA DEPOK
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$settings = get_settings();
$summary  = get_monitoring_summary();

$pageTitle = 'Beranda';
$activeNav = 'beranda';
$isLanding = true;

// Format judul hero menjadi 2 baris: baris atas ringan, baris bawah tebal tegas (seperti di video)
$rawHeroTitle = trim($settings['hero_title']);
$titleLine1 = '';
$titleLine2 = $rawHeroTitle;
if (stripos($rawHeroTitle, 'DALAM ANGKA') !== false) {
    $pos = stripos($rawHeroTitle, 'DALAM ANGKA');
    $titleLine1 = trim(substr($rawHeroTitle, 0, $pos));
    $titleLine2 = trim(substr($rawHeroTitle, $pos));
}

$statusKegiatan = $settings['status_kegiatan'];
$statusColorDot = match (strtolower($statusKegiatan)) {
    'selesai', 'dirilis' => 'bg-emerald-500',
    'ditunda', 'berhenti' => 'bg-rose-500',
    default => 'bg-blue-600',
};

$carouselItems = [
    [
        'num'      => '01',
        'tag'      => $settings['hero_label'],
        'line1'    => $titleLine1 ?: 'PORTAL RESMI',
        'line2'    => $titleLine2,
        'subtitle' => $settings['hero_subtitle'],
        'desc'     => $settings['hero_description'],
        'title'    => 'Pengumpulan Data Perangkat Daerah',
        'short'    => 'Direktori 19 Instansi',
        'icon'     => 'building-2',
        'href'     => url('modules/instansi/index.php'),
        'arcColor' => 'rgba(191, 219, 254, 0.38)',
    ],
    [
        'num'      => '02',
        'tag'      => 'LAYANAN UPLOAD DATA SEKTORAL',
        'line1'    => 'UPLOAD DATA',
        'line2'    => 'DDA ' . $settings['tahun_data'],
        'subtitle' => 'Pengumpulan Dokumen & Tabel Data Pendukung',
        'desc'     => 'Unggah banyak berkas data statistik dalam format Excel, CSV, PDF, Word, maupun ZIP dengan pelacakan progres otomatis.',
        'title'    => 'Upload Data DDA 2026',
        'short'    => 'Excel, CSV, PDF, Word',
        'icon'     => 'cloud-upload',
        'href'     => url('modules/upload_data/index.php'),
        'arcColor' => 'rgba(186, 230, 253, 0.42)',
    ],
    [
        'num'      => '03',
        'tag'      => 'LEGALITAS & VALIDASI RILIS',
        'line1'    => 'SURAT PENGANTAR',
        'line2'    => 'DATA SIAP RILIS',
        'subtitle' => 'Pengiriman Dokumen Pengantar Resmi Perangkat Daerah',
        'desc'     => 'Kirimkan surat pengantar resmi dalam format PDF atau Word lengkap dengan nomor dan tanggal surat untuk verifikasi BPS.',
        'title'    => 'Upload Surat Pengantar Data Siap Rilis',
        'short'    => 'Dokumen PDF & Word',
        'icon'     => 'file-check-2',
        'href'     => url('modules/surat_pengantar/index.php'),
        'arcColor' => 'rgba(167, 243, 208, 0.36)',
    ],
    [
        'num'      => '04',
        'tag'      => 'DASHBOARD PROGRES REAL-TIME',
        'line1'    => 'MONITORING',
        'line2'    => 'KELENGKAPAN DATA',
        'subtitle' => 'Pemantauan Capaian 19 Instansi Sumber Data',
        'desc'     => 'Visualisasi grafik status pengumpulan, progres surat pengantar, dan rekap perkembangan pengumpulan data secara aktual.',
        'title'    => 'Monitoring Kelengkapan Data',
        'short'    => 'Grafik & Tabel Aktual',
        'icon'     => 'bar-chart-3',
        'href'     => url('modules/monitoring/index.php'),
        'arcColor' => 'rgba(199, 210, 254, 0.42)',
    ],
    [
        'num'      => '05',
        'tag'      => 'PETUNJUK TEKNIS PENYUSUNAN',
        'line1'    => 'PANDUAN',
        'line2'    => 'PENGISIAN DATA',
        'subtitle' => 'Standar Format, Alur Kerja, dan Layanan Bantuan',
        'desc'     => 'Pelajari tata cara penyiapan tabel statistik, ketentuan berkas, serta kontak koordinasi tim BPS Kota Depok.',
        'title'    => 'Panduan Pengisian Data',
        'short'    => 'Alur & Ketentuan Teknis',
        'icon'     => 'book-open-check',
        'href'     => url('modules/panduan/index.php'),
        'arcColor' => 'rgba(221, 214, 254, 0.38)',
    ],
];

require_once __DIR__ . '/includes/header.php';
?>

<!-- FULL-BLEED EDITORIAL STUDIO CANVAS (Mengacu langsung pada komposisi video) -->
<section class="video-hero-canvas">
    <div class="hero-backdrop-photo" style="background-image: url('<?= e(url($settings['hero_image_path'])) ?>');"></div>
    <div id="heroSweepArc" class="studio-sweep-arc"></div>
    <div class="studio-sweep-arc-secondary"></div>

    <div class="relative z-10 max-w-[1400px] w-full mx-auto px-4 sm:px-6 lg:px-10 pt-6 sm:pt-10 pb-8 flex-1 flex flex-col justify-between">

        <!-- BARIS UTAMA HERO: Kiri (Visual Lingkaran Besar Kota Depok + Judul Besar) & Kanan (Panel Informasi Mengambang) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center my-auto py-2">

            <!-- KIRI + TENGAH (Col 1-8): Visual Lingkaran + Tipografi Editorial -->
            <div class="<?= $settings['show_info_panel'] === '1' ? 'lg:col-span-8' : 'lg:col-span-12' ?> flex flex-col md:flex-row items-center gap-6 lg:gap-7 xl:gap-9 min-w-0">

                <!-- Elemen Visual Utama Berbentuk Lingkaran Besar di Sisi Kiri-Atas -->
                <div id="heroOrbWheelSlot" class="video-orb-wheel-slot">
                    <div id="heroOrbStage" class="video-orb-stage">
                        <div id="heroOrbOuter" class="video-orb-outer">
                            <div class="video-orb-inner">
                                <img src="<?= e(url($settings['hero_image_path'])) ?>"
                                     alt="Kawasan Pemerintahan dan Perkotaan Kota Depok">
                            </div>
                        </div>
                        <!-- Logo Resmi BPS Kota Depok di Sudut Lingkaran -->
                        <div class="absolute -top-2 -left-2 bg-white/95 backdrop-blur-md border border-slate-200/80 shadow-lg rounded-2xl px-3 py-2 flex items-center gap-2">
                            <img src="<?= e(url($settings['logo_path'])) ?>" alt="Logo BPS Kota Depok" class="w-6 h-6 object-contain">
                            <span class="text-[10px] font-extrabold tracking-widest uppercase text-navy-900">BPS Kota Depok</span>
                        </div>
                    </div>
                </div>

                <!-- Blok Tipografi Besar Editorial -->
                <div class="flex-1 min-w-0 w-full text-center md:text-left">
                    <div id="heroTextStage" class="hero-text-stage">
                        <div class="inline-flex flex-wrap items-center justify-center md:justify-start gap-x-2.5 gap-y-1 mb-3">
                            <span id="heroEyebrowNum" class="text-xs font-extrabold text-blue-700 shrink-0">#01</span>
                            <span id="heroEyebrowLabel" class="text-[11px] sm:text-xs font-bold tracking-[0.12em] uppercase text-slate-600 leading-snug">
                                <?= e($settings['hero_label']) ?>
                            </span>
                        </div>

                        <h1 id="heroTitleBlock" class="video-hero-title uppercase">
                            <span id="heroTitleLine1" class="block font-light text-slate-700 text-2xl sm:text-3xl lg:text-[1.95rem] xl:text-[2.35rem] 2xl:text-[2.65rem] leading-[1.15] tracking-tight mb-1.5">
                                <?= e($titleLine1 ?: 'PORTAL RESMI') ?>
                            </span>
                            <span id="heroTitleLine2" class="block font-black text-navy-900 text-3xl sm:text-4xl lg:text-[2.2rem] xl:text-[2.65rem] 2xl:text-[3.05rem] leading-[1.08] tracking-tight">
                                <?= e($titleLine2) ?>
                            </span>
                        </h1>

                        <p id="heroSubtitleEl" class="mt-3.5 text-sm sm:text-base font-bold text-blue-800 leading-snug">
                            <?= e($settings['hero_subtitle']) ?>
                        </p>

                        <p id="heroDescEl" class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed max-w-md mx-auto md:mx-0">
                            <?= e($settings['hero_description']) ?>
                        </p>
                    </div>

                    <!-- Tombol Aksi Editorial (gaya link/tombol bersih di bawah judul seperti di video) -->
                    <div class="mt-6 flex flex-wrap items-center justify-center md:justify-start gap-4 sm:gap-5">
                        <a href="<?= e(url('modules/upload_data/index.php')) ?>"
                           class="inline-flex items-center gap-2.5 px-5 py-3 rounded-full bg-navy-900 hover:bg-blue-700 text-white font-semibold text-xs sm:text-sm shadow-lg shadow-navy-900/20 hover:-translate-y-0.5 transition-all">
                            <span class="w-5 h-5 rounded-full bg-white/15 flex items-center justify-center">
                                <i data-lucide="play" class="w-3 h-3 fill-current"></i>
                            </span>
                            <span>Mulai Pengumpulan Data</span>
                        </a>

                        <a href="<?= e(url('modules/instansi/index.php')) ?>"
                           class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-white/80 hover:bg-white text-navy-900 border border-slate-200/90 hover:border-blue-500 font-semibold text-xs sm:text-sm shadow-sm hover:-translate-y-0.5 transition-all">
                            <i data-lucide="building-2" class="w-4 h-4 text-blue-700"></i>
                            <span>Lihat Daftar Perangkat Daerah</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- KANAN (Col 9-12): Panel Informasi Glassmorphism Mengambang (Persis Siluet Kartu Kanan di Video) -->
            <?php if ($settings['show_info_panel'] === '1'): ?>
                <div class="lg:col-span-4">
                    <div class="video-overview-card p-6 sm:p-7">
                        <!-- Tabs Atas Kartu: Informasi | Progres -->
                        <div class="flex items-center gap-6 border-b border-slate-200/70 pb-3 mb-5">
                            <button type="button" data-panel-tab="info"
                                    class="text-xs sm:text-sm pb-1.5 border-b-2 border-navy-900 text-navy-900 font-bold transition-colors">
                                Informasi
                            </button>
                            <button type="button" data-panel-tab="progres"
                                    class="text-xs sm:text-sm pb-1.5 border-b-2 border-transparent text-slate-400 font-medium hover:text-slate-700 transition-colors">
                                Progres Live
                            </button>
                        </div>

                        <!-- Tab 1: Informasi Publikasi & Status Kegiatan -->
                        <div data-panel-pane="info">
                            <div class="flex items-start justify-between gap-3 mb-5">
                                <div class="featured-stat-badge">
                                    <span class="featured-stat-capsule"></span>
                                    <span class="featured-stat-dot"></span>
                                    <span class="relative z-10 font-display font-extrabold text-5xl text-navy-900 tracking-tight leading-none">
                                        <?= e($settings['tahun_publikasi']) ?>
                                    </span>
                                </div>
                                <div class="text-right">
                                    <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Tahun Data</span>
                                    <span class="inline-block mt-1 px-3 py-1 rounded-full bg-slate-100 text-navy-900 font-display font-bold text-sm">
                                        <?= e($settings['tahun_data']) ?>
                                    </span>
                                </div>
                            </div>

                            <div class="font-display font-bold text-base text-navy-900">
                                <?= e($settings['instansi_penyelenggara']) ?>
                            </div>
                            <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                                <?= e($settings['jenis_kegiatan']) ?>
                            </p>

                            <div class="mt-4 pt-4 border-t border-slate-100 space-y-2.5 text-xs">
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500">Tahun Publikasi</span>
                                    <span class="font-bold text-navy-900"><?= e($settings['tahun_publikasi']) ?></span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500">Tahun Data</span>
                                    <span class="font-bold text-navy-900"><?= e($settings['tahun_data']) ?></span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-slate-500">Status Kegiatan</span>
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200 text-blue-800 font-bold text-[11px]">
                                        <span class="w-1.5 h-1.5 rounded-full <?= $statusColorDot ?> animate-pulse"></span>
                                        <?= e($statusKegiatan) ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Footer Ikon Indikator (mengacu ikon jempol/reaksi pada kartu kanan video) -->
                            <div class="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between text-[11px] font-semibold text-slate-500">
                                <span class="inline-flex items-center gap-1.5">
                                    <i data-lucide="building-2" class="w-3.5 h-3.5 text-blue-700"></i>
                                    <?= (int) $summary['total_instansi'] ?> Instansi
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <i data-lucide="check-circle-2" class="w-3.5 h-3.5 text-emerald-600"></i>
                                    <?= (int) $summary['sudah_mengirim'] ?> Terkirim
                                </span>
                            </div>
                        </div>

                        <!-- Tab 2: Progres Live dari Database -->
                        <div data-panel-pane="progres" class="hidden">
                            <div class="flex items-baseline justify-between mb-3">
                                <div>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Partisipasi Instansi</span>
                                    <div class="font-display font-black text-4xl text-navy-900 mt-0.5">
                                        <?= (int) $summary['sudah_mengirim'] ?><span class="text-lg text-slate-400 font-semibold">/<?= (int) $summary['total_instansi'] ?></span>
                                    </div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-bold">
                                    <?= e((string) $summary['persen_terkirim']) ?>%
                                </span>
                            </div>

                            <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden mb-4">
                                <div class="h-full bg-gradient-to-r from-blue-600 to-sky-500 rounded-full transition-all duration-700"
                                     style="width: <?= e((string) $summary['persen_terkirim']) ?>%"></div>
                            </div>

                            <div class="grid grid-cols-2 gap-2.5 text-xs mb-4">
                                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                                    <div class="text-slate-500 text-[11px]">Dokumen Masuk</div>
                                    <div class="font-display font-bold text-lg text-navy-900 mt-0.5"><?= (int) $summary['total_dokumen'] ?></div>
                                </div>
                                <div class="p-3 rounded-2xl bg-slate-50 border border-slate-100">
                                    <div class="text-slate-500 text-[11px]">Surat Pengantar</div>
                                    <div class="font-display font-bold text-lg text-navy-900 mt-0.5"><?= (int) $summary['sudah_surat'] ?> Instansi</div>
                                </div>
                            </div>

                            <a href="<?= e(url('modules/monitoring/index.php')) ?>"
                               class="w-full inline-flex items-center justify-center gap-2 py-2.5 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-xs font-semibold transition-colors">
                                <span>Lihat Dashboard Monitoring</span>
                                <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- BAGIAN BAWAH HERO: Carousel 5 Menu Utama + Dock Navigasi Mengambang (Sesuai Video) -->
        <div class="space-y-5 mt-4">
            <?php if ($settings['show_carousel'] === '1'): ?>
                <div class="relative flex items-center gap-3">
                    <!-- Panah Kiri -->
                    <button type="button" id="carouselPrevBtn" aria-label="Menu Sebelumnya"
                            class="hidden sm:flex w-9 h-9 rounded-full bg-white/85 hover:bg-navy-900 text-navy-900 hover:text-white border border-white shadow-md items-center justify-center shrink-0 transition-all">
                        <i data-lucide="chevron-left" class="w-4 h-4"></i>
                    </button>

                    <!-- 5 Kartu Carousel -->
                    <div id="heroCarouselTrack"
                         class="flex-1 grid grid-flow-col auto-cols-[72%] sm:auto-cols-[36%] lg:grid-flow-row lg:grid-cols-5 gap-3.5 sm:gap-4 overflow-x-auto pt-4 pb-2 snap-x snap-mandatory">
                        <?php foreach ($carouselItems as $idx => $item): ?>
                            <a href="<?= e($item['href']) ?>"
                               class="video-carousel-card snap-center <?= $idx === 0 ? 'is-active' : '' ?>"
                               data-carousel-index="<?= $idx ?>"
                               data-tag="<?= e($item['tag']) ?>"
                               data-line1="<?= e($item['line1']) ?>"
                               data-line2="<?= e($item['line2']) ?>"
                               data-subtitle="<?= e($item['subtitle']) ?>"
                               data-desc="<?= e($item['desc']) ?>"
                               data-arc="<?= e($item['arcColor']) ?>">
                                <div class="video-carousel-orb">
                                    <i data-lucide="<?= e($item['icon']) ?>" class="w-5 h-5"></i>
                                </div>
                                <h3 class="font-display font-bold text-xs sm:text-[13px] text-navy-900 leading-snug line-clamp-2">
                                    <?= e($item['title']) ?>
                                </h3>
                                <span class="mt-1 text-[11px] text-slate-400 font-medium">
                                    <?= e($item['short']) ?>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <!-- Panah Kanan -->
                    <button type="button" id="carouselNextBtn" aria-label="Menu Berikutnya"
                            class="hidden sm:flex w-9 h-9 rounded-full bg-white/85 hover:bg-navy-900 text-navy-900 hover:text-white border border-white shadow-md items-center justify-center shrink-0 transition-all">
                        <i data-lucide="chevron-right" class="w-4 h-4"></i>
                    </button>
                </div>
            <?php endif; ?>

            <!-- Bottom Floating Dock (Siluet Dock Bawah di Video + Tombol Aksi Bulat Kanan) -->
            <div class="flex flex-wrap items-center justify-between gap-4 pt-1">
                <div class="video-bottom-dock px-2 py-1.5 inline-flex items-center gap-1 overflow-x-auto max-w-full">
                    <a href="<?= e(url('index.php')) ?>" class="dock-item is-current" title="Beranda">
                        <i data-lucide="home" class="w-4 h-4"></i>
                        <span class="hidden md:inline">Beranda</span>
                    </a>
                    <a href="<?= e(url('modules/instansi/index.php')) ?>" class="dock-item" title="Daftar Perangkat Daerah">
                        <i data-lucide="building-2" class="w-4 h-4"></i>
                        <span class="hidden md:inline">19 Instansi</span>
                    </a>
                    <a href="<?= e(url('modules/upload_data/index.php')) ?>" class="dock-item" title="Upload Data DDA 2026">
                        <i data-lucide="cloud-upload" class="w-4 h-4"></i>
                        <span class="hidden md:inline">Upload Data</span>
                    </a>
                    <a href="<?= e(url('modules/surat_pengantar/index.php')) ?>" class="dock-item" title="Surat Pengantar Data Siap Rilis">
                        <i data-lucide="file-check-2" class="w-4 h-4"></i>
                        <span class="hidden md:inline">Surat Pengantar</span>
                    </a>
                    <a href="<?= e(url('modules/monitoring/index.php')) ?>" class="dock-item" title="Monitoring Kelengkapan Data">
                        <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                        <span class="hidden md:inline">Monitoring</span>
                    </a>
                    <a href="<?= e(url('modules/panduan/index.php')) ?>" class="dock-item" title="Panduan Pengisian">
                        <i data-lucide="book-open-check" class="w-4 h-4"></i>
                        <span class="hidden md:inline">Panduan</span>
                    </a>
                </div>

                <div class="flex items-center gap-3 ml-auto">
                    <span class="hidden sm:inline text-xs font-medium text-slate-500 italic">
                        "<?= e($settings['tagline']) ?>"
                    </span>
                    <a href="<?= e(url(is_admin_logged_in() ? 'modules/admin/index.php' : 'modules/admin/login.php')) ?>"
                       title="Administrator Portal"
                       class="w-11 h-11 rounded-full bg-white hover:bg-navy-900 text-navy-900 hover:text-white border border-slate-200 shadow-lg flex items-center justify-center transition-all">
                        <i data-lucide="<?= is_admin_logged_in() ? 'shield-check' : 'lock' ?>" class="w-4 h-4"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Ringkasan Statistik Aktual & Informasi Periode (Di Bawah Fold) -->
<section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-10 py-10">
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="glass-card p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-700 flex items-center justify-center shrink-0">
                <i data-lucide="building-2" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">Total Instansi Sumber</div>
                <div class="font-display font-extrabold text-2xl text-navy-900"><?= (int) $summary['total_instansi'] ?></div>
            </div>
        </div>

        <div class="glass-card p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0">
                <i data-lucide="check-circle-2" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">Sudah Mengirim Data</div>
                <div class="font-display font-extrabold text-2xl text-navy-900"><?= (int) $summary['sudah_mengirim'] ?></div>
            </div>
        </div>

        <div class="glass-card p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-sky-50 text-sky-700 flex items-center justify-center shrink-0">
                <i data-lucide="files" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">Dokumen Diterima</div>
                <div class="font-display font-extrabold text-2xl text-navy-900"><?= (int) $summary['total_dokumen'] ?></div>
            </div>
        </div>

        <div class="glass-card p-5 flex items-center gap-4">
            <div class="w-12 h-12 rounded-2xl bg-amber-50 text-amber-700 flex items-center justify-center shrink-0">
                <i data-lucide="file-signature" class="w-6 h-6"></i>
            </div>
            <div>
                <div class="text-xs font-medium text-slate-500">Surat Pengantar Masuk</div>
                <div class="font-display font-extrabold text-2xl text-navy-900"><?= (int) $summary['sudah_surat'] ?></div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
