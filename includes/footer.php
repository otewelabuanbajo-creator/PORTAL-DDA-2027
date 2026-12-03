<?php
/**
 * Footer & Script Global PORTAL DDA 2027 - KOTA DEPOK
 */

declare(strict_types=1);
$settings     = $settings ?? get_settings();
$rootDriveUrl = $rootDriveUrl ?? get_root_drive_url();
?>
</main>

<!-- Footer Resmi -->
<footer class="mt-16 border-t border-slate-200/80 bg-white/80 backdrop-blur-md">
    <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-10">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
            <div class="md:col-span-5">
                <div class="flex items-center gap-3">
                    <img src="<?= e(url($settings['logo_path'])) ?>" alt="Logo BPS Kota Depok" class="w-10 h-10 object-contain">
                    <div>
                        <div class="text-[11px] font-bold tracking-widest uppercase text-blue-700"><?= e($settings['instansi_penyelenggara']) ?></div>
                        <div class="font-display font-bold text-lg text-navy-900"><?= e($settings['app_name']) ?></div>
                    </div>
                </div>
                <p class="mt-3 text-sm text-slate-600 leading-relaxed max-w-md">
                    "<?= e($settings['tagline']) ?>"
                </p>
                <div class="mt-4 inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-100 text-xs font-medium text-slate-700">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    Penyimpanan Dokumen: <strong class="text-navy-900">Google Drive Terintegrasi</strong>
                </div>
            </div>

            <div class="md:col-span-4">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Navigasi Portal</h4>
                <ul class="grid grid-cols-2 gap-y-2 gap-x-4 text-sm text-slate-600">
                    <li><a href="<?= e(url('index.php')) ?>" class="hover:text-blue-700 transition-colors">Beranda</a></li>
                    <li><a href="<?= e(url('modules/instansi/index.php')) ?>" class="hover:text-blue-700 transition-colors">Daftar Instansi</a></li>
                    <li><a href="<?= e(url('modules/monitoring/index.php')) ?>" class="hover:text-blue-700 transition-colors">Monitoring Upload</a></li>
                    <li><a href="<?= e(url('modules/panduan/index.php')) ?>" class="hover:text-blue-700 transition-colors">Panduan Akses</a></li>
                </ul>
                <?php if ($rootDriveUrl !== ''): ?>
                    <div class="mt-4">
                        <a href="<?= e($rootDriveUrl) ?>" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-1.5 text-xs font-bold text-blue-700 hover:text-navy-900 transition-colors">
                            <i data-lucide="hard-drive" class="w-3.5 h-3.5"></i>
                            <span>Buka Folder Utama Google Drive</span>
                            <i data-lucide="external-link" class="w-3 h-3"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="md:col-span-3">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-3">Kontak BPS Kota Depok</h4>
                <ul class="space-y-2 text-xs sm:text-sm text-slate-600">
                    <li class="flex items-start gap-2">
                        <i data-lucide="map-pin" class="w-4 h-4 text-blue-600 shrink-0 mt-0.5"></i>
                        <span><?= e($settings['contact_address']) ?></span>
                    </li>
                    <li class="flex items-center gap-2">
                        <i data-lucide="phone" class="w-4 h-4 text-blue-600 shrink-0"></i>
                        <span><?= e($settings['contact_phone']) ?></span>
                    </li>
                    <li class="flex items-center gap-2">
                        <i data-lucide="mail" class="w-4 h-4 text-blue-600 shrink-0"></i>
                        <span><?= e($settings['contact_email']) ?></span>
                    </li>
                    <li class="flex items-center gap-2">
                        <i data-lucide="globe" class="w-4 h-4 text-blue-600 shrink-0"></i>
                        <a href="<?= e($settings['contact_website']) ?>" target="_blank" rel="noopener noreferrer" class="hover:text-blue-700 underline underline-offset-2">
                            <?= e($settings['contact_website']) ?>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="mt-8 pt-6 border-t border-slate-200/70 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
            <span>&copy; <?= date('Y') ?> <?= e($settings['instansi_penyelenggara']) ?>. Direktori Dokumen Kota Depok Dalam Angka <?= e($settings['tahun_publikasi']) ?>.</span>
            <span>Periode Kegiatan: <?= e($settings['periode_kegiatan']) ?></span>
        </div>
    </div>
</footer>

<!-- Global Toast Container -->
<div id="toastContainer" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2.5 max-w-sm w-full pointer-events-none px-4 sm:px-0"></div>

<script src="<?= e(url('assets/js/app.js')) ?>?v=202707"></script>
</body>
</html>
