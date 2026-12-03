<?php
/**
 * Menu Panduan Pengisian Data DDA 2027
 * PORTAL DDA 2027 - KOTA DEPOK
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/helpers.php';

$pageTitle = 'Panduan Pengisian Data';
$activeNav = 'panduan';
$settings  = get_settings();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-8 fade-in-up">
    <div class="glass-card p-6 sm:p-8 mb-6">
        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-[11px] font-bold uppercase tracking-wider mb-2.5">
            <i data-lucide="book-open-check" class="w-3.5 h-3.5"></i>
            <span>Petunjuk Teknis Perangkat Daerah</span>
        </div>
        <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-navy-900 tracking-tight">
            PANDUAN PENGISIAN DATA KOTA DEPOK DALAM ANGKA <?= e($settings['tahun_publikasi']) ?>
        </h1>
        <p class="mt-2 text-sm text-slate-600 max-w-3xl">
            Ikuti alur koordinasi pengumpulan data berikut agar proses verifikasi dan penyusunan publikasi statistik berjalan cepat, akurat, dan seragam.
        </p>
    </div>

    <!-- 4 Langkah Alur Pengumpulan -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-5 mb-6">
        <div class="glass-card p-6">
            <div class="w-10 h-10 rounded-xl bg-navy-900 text-white font-display font-bold flex items-center justify-center mb-4">01</div>
            <h2 class="font-display font-bold text-base text-navy-900">Akses Link Instansi</h2>
            <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">
                Buka menu <strong>Daftar Perangkat Daerah</strong>, cari instansi Anda, lalu klik tombol <em>Buka Link Pengumpulan Data</em> untuk mengisi tabel online (Google Sheets/Form/Drive) bila tersedia.
            </p>
        </div>

        <div class="glass-card p-6">
            <div class="w-10 h-10 rounded-xl bg-blue-700 text-white font-display font-bold flex items-center justify-center mb-4">02</div>
            <h2 class="font-display font-bold text-base text-navy-900">Unggah Data Dukung 2026</h2>
            <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">
                Masuk ke menu <strong>Upload Data DDA 2026</strong>. Pilih nama instansi, isi judul dokumen dan tahun data (<?= e($settings['tahun_data']) ?>), lalu unggah file Excel, CSV, PDF, Word, atau ZIP.
            </p>
        </div>

        <div class="glass-card p-6">
            <div class="w-10 h-10 rounded-xl bg-sky-600 text-white font-display font-bold flex items-center justify-center mb-4">03</div>
            <h2 class="font-display font-bold text-base text-navy-900">Upload Surat Pengantar</h2>
            <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">
                Setelah data final, unggah scan/dokumen <strong>Surat Pengantar Data Siap Rilis</strong> (PDF atau Word) beserta nomor dan tanggal surat resmi instansi.
            </p>
        </div>

        <div class="glass-card p-6">
            <div class="w-10 h-10 rounded-xl bg-emerald-600 text-white font-display font-bold flex items-center justify-center mb-4">04</div>
            <h2 class="font-display font-bold text-base text-navy-900">Pantau Status Verifikasi</h2>
            <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed">
                Cek menu <strong>Monitoring</strong> untuk melihat status pemeriksaan tim BPS Kota Depok. Apabila berstatus <em>Perlu Perbaikan</em>, lihat catatan pemeriksa lalu unggah revisi.
            </p>
        </div>
    </div>

    <!-- Ketentuan Format & Kontak -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-7 glass-card p-6 space-y-4">
            <h2 class="font-display font-bold text-lg text-navy-900">Ketentuan Teknis Pengisian & Berkas</h2>
            <ul class="space-y-3 text-sm text-slate-600">
                <li class="flex items-start gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                    <span>Pastikan angka data tahun <strong><?= e($settings['tahun_data']) ?></strong> telah diperiksa konsistensinya terhadap seri tahun sebelumnya.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                    <span>Format tabel data yang disarankan adalah <strong>.xlsx / .xls / .csv</strong> tanpa sel yang di-merge secara berlebihan agar mudah diolah.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                    <span>Sertakan satuan pengukuran dan sumber data resmi pada setiap tabel atau kolom keterangan.</span>
                </li>
                <li class="flex items-start gap-2.5">
                    <i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5"></i>
                    <span>Ukuran maksimal per file unggahan adalah <strong>25 MB</strong>. Untuk banyak berkas sekaligus, Anda dapat mengunggah multi-file atau mengarsipkannya dalam format <strong>.zip</strong>.</span>
                </li>
            </ul>
        </div>

        <div class="lg:col-span-5 glass-card p-6 bg-gradient-to-br from-white to-blue-50/60">
            <h2 class="font-display font-bold text-lg text-navy-900">Layanan Koordinasi & Bantuan</h2>
            <p class="text-xs sm:text-sm text-slate-600 mt-1">
                Apabila instansi mengalami kendala pengisian atau membutuhkan tautan baru, silakan hubungi tim penyusun BPS Kota Depok:
            </p>
            <div class="mt-4 space-y-2.5 text-sm">
                <div class="flex items-start gap-2.5">
                    <i data-lucide="building" class="w-4 h-4 text-blue-700 shrink-0 mt-0.5"></i>
                    <span class="font-semibold text-navy-900"><?= e($settings['instansi_penyelenggara']) ?></span>
                </div>
                <div class="flex items-start gap-2.5">
                    <i data-lucide="map-pin" class="w-4 h-4 text-blue-700 shrink-0 mt-0.5"></i>
                    <span class="text-slate-600"><?= e($settings['contact_address']) ?></span>
                </div>
                <div class="flex items-center gap-2.5">
                    <i data-lucide="phone" class="w-4 h-4 text-blue-700 shrink-0"></i>
                    <span class="text-slate-700 font-medium"><?= e($settings['contact_phone']) ?></span>
                </div>
                <div class="flex items-center gap-2.5">
                    <i data-lucide="mail" class="w-4 h-4 text-blue-700 shrink-0"></i>
                    <span class="text-slate-700 font-medium"><?= e($settings['contact_email']) ?></span>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
