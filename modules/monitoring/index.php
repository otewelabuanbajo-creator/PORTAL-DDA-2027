<?php
/**
 * Menu Monitoring Pengumpulan Data DDA 2027
 * Seluruh metrik dan grafik bersumber langsung dari database portal_dda_2027.
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/helpers.php';

$pageTitle = 'Monitoring Pengumpulan Data';
$activeNav = 'monitoring';

$summary = get_monitoring_summary();

// Data tabel monitoring per instansi (real counts dari data_uploads & surat_pengantar)
$rows = db()->query(
    "SELECT i.*,
            (SELECT COUNT(*) FROM data_uploads d WHERE d.instansi_id = i.id) AS jumlah_data,
            (SELECT COUNT(*) FROM surat_pengantar s WHERE s.instansi_id = i.id) AS jumlah_surat,
            (SELECT s.status_dokumen FROM surat_pengantar s WHERE s.instansi_id = i.id ORDER BY s.created_at DESC LIMIT 1) AS status_surat_terakhir
     FROM instansi i
     ORDER BY i.nomor_urut ASC, i.id ASC"
)->fetchAll();

// Data grafik perkembangan pengumpulan data berdasarkan waktu (harian dari data_uploads + surat_pengantar)
$timelineRows = db()->query(
    "SELECT tgl, SUM(jml_data) AS total_data, SUM(jml_surat) AS total_surat
     FROM (
         SELECT CAST(created_at AS DATE) AS tgl, COUNT(*) AS jml_data, 0 AS jml_surat FROM data_uploads GROUP BY CAST(created_at AS DATE)
         UNION ALL
         SELECT CAST(created_at AS DATE) AS tgl, 0 AS jml_data, COUNT(*) AS jml_surat FROM surat_pengantar GROUP BY CAST(created_at AS DATE)
     ) AS combined
     GROUP BY tgl
     ORDER BY tgl ASC
     LIMIT 30"
)->fetchAll();

$timelineLabels = [];
$timelineDataSeries = [];
$timelineSuratSeries = [];
foreach ($timelineRows as $tr) {
    $timelineLabels[] = format_date_id($tr['tgl']);
    $timelineDataSeries[] = (int) $tr['total_data'];
    $timelineSuratSeries[] = (int) $tr['total_surat'];
}

$doughnutLabels = array_keys($summary['status_counts']);
$doughnutValues = array_values($summary['status_counts']);
$doughnutColors = array_map('status_chart_color', $doughnutLabels);

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-8 fade-in-up">
    <!-- Header -->
    <div class="glass-card p-6 sm:p-8 mb-6">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-[11px] font-bold uppercase tracking-wider mb-2.5">
                    <i data-lucide="bar-chart-3" class="w-3.5 h-3.5"></i>
                    <span>Dashboard Real-Time BPS Kota Depok</span>
                </div>
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-navy-900 tracking-tight">
                    MONITORING PENGUMPULAN DATA DDA 2027
                </h1>
                <p class="mt-2 text-sm text-slate-600">
                    Pemantauan kelengkapan data sektoral dan surat pengantar dari <?= (int) $summary['total_instansi'] ?> instansi sumber data secara langsung dari database.
                </p>
            </div>
            <?php if (is_admin_logged_in()): ?>
                <a href="<?= e(url('modules/admin/export_excel.php')) ?>"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-sm transition-colors shrink-0">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i> Ekspor Rekap Excel
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- 6 Kartu Statistik Utama -->
    <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4 mb-6">
        <div class="glass-card p-4 sm:p-5">
            <div class="text-xs font-semibold text-slate-500">Total Instansi</div>
            <div class="font-display font-black text-3xl text-navy-900 mt-1"><?= (int) $summary['total_instansi'] ?></div>
            <div class="text-[11px] text-slate-400 mt-1">Sumber Data DDA</div>
        </div>

        <div class="glass-card p-4 sm:p-5">
            <div class="text-xs font-semibold text-slate-500">Sudah Mengirim</div>
            <div class="font-display font-black text-3xl text-blue-700 mt-1"><?= (int) $summary['sudah_mengirim'] ?></div>
            <div class="text-[11px] text-blue-600 font-semibold mt-1"><?= e((string) $summary['persen_terkirim']) ?>% partisipasi</div>
        </div>

        <div class="glass-card p-4 sm:p-5">
            <div class="text-xs font-semibold text-slate-500">Belum Mengirim</div>
            <div class="font-display font-black text-3xl text-slate-600 mt-1"><?= (int) $summary['belum_mengirim'] ?></div>
            <div class="text-[11px] text-slate-400 mt-1">Menunggu kontribusi</div>
        </div>

        <div class="glass-card p-4 sm:p-5">
            <div class="text-xs font-semibold text-slate-500">Unggah Surat Pengantar</div>
            <div class="font-display font-black text-3xl text-emerald-700 mt-1"><?= (int) $summary['sudah_surat'] ?></div>
            <div class="text-[11px] text-slate-400 mt-1">Instansi mengirim surat</div>
        </div>

        <div class="glass-card p-4 sm:p-5">
            <div class="text-xs font-semibold text-slate-500">Dokumen Diterima</div>
            <div class="font-display font-black text-3xl text-sky-700 mt-1"><?= (int) $summary['total_dokumen'] ?></div>
            <div class="text-[11px] text-slate-400 mt-1"><?= (int) $summary['total_data_docs'] ?> data · <?= (int) $summary['total_surat_docs'] ?> surat</div>
        </div>

        <div class="glass-card p-4 sm:p-5">
            <div class="text-xs font-semibold text-slate-500">Perlu Diperbaiki</div>
            <div class="font-display font-black text-3xl text-rose-600 mt-1"><?= (int) $summary['perlu_perbaikan_docs'] ?></div>
            <div class="text-[11px] text-rose-500 mt-1">Dokumen berstatus revisi</div>
        </div>
    </div>

    <!-- Progress Bar Kelengkapan -->
    <div class="glass-card p-6 mb-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <div class="flex items-center justify-between text-xs sm:text-sm font-bold mb-2">
                    <span class="text-navy-900">Progres Pengiriman Data Instansi</span>
                    <span class="text-blue-700"><?= (int) $summary['sudah_mengirim'] ?> / <?= (int) $summary['total_instansi'] ?> Instansi (<?= e((string) $summary['persen_terkirim']) ?>%)</span>
                </div>
                <div class="w-full h-3.5 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-blue-600 to-sky-500 rounded-full transition-all duration-700"
                         style="width: <?= e((string) $summary['persen_terkirim']) ?>%"></div>
                </div>
            </div>

            <div>
                <div class="flex items-center justify-between text-xs sm:text-sm font-bold mb-2">
                    <span class="text-navy-900">Tingkat Kelengkapan Terverifikasi (Status: Lengkap)</span>
                    <span class="text-emerald-700"><?= (int) $summary['status_counts']['Lengkap'] ?> / <?= (int) $summary['total_instansi'] ?> Instansi (<?= e((string) $summary['persen_lengkap']) ?>%)</span>
                </div>
                <div class="w-full h-3.5 bg-slate-100 rounded-full overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-emerald-500 to-teal-500 rounded-full transition-all duration-700"
                         style="width: <?= e((string) $summary['persen_lengkap']) ?>%"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 mb-6">
        <!-- Diagram Donat Status Pengumpulan -->
        <div class="lg:col-span-5 glass-card p-6">
            <h2 class="font-display font-bold text-lg text-navy-900">Distribusi Status Pengumpulan</h2>
            <p class="text-xs text-slate-500 mb-4">Proporsi instansi berdasarkan 5 status pengumpulan data</p>
            <div class="h-64 flex items-center justify-center">
                <canvas id="statusDoughnutChart"></canvas>
            </div>
        </div>

        <!-- Grafik Perkembangan Berdasarkan Waktu -->
        <div class="lg:col-span-7 glass-card p-6">
            <h2 class="font-display font-bold text-lg text-navy-900">Perkembangan Pengumpulan Data Berdasarkan Waktu</h2>
            <p class="text-xs text-slate-500 mb-4">Jumlah dokumen data DDA dan surat pengantar masuk per tanggal upload</p>
            <?php if (empty($timelineLabels)): ?>
                <div class="h-64 rounded-2xl bg-slate-50 border border-dashed border-slate-200 flex flex-col items-center justify-center text-center p-6">
                    <i data-lucide="line-chart" class="w-8 h-8 text-slate-300 mb-2"></i>
                    <p class="text-sm font-semibold text-slate-600">Belum ada aktivitas upload dokumen</p>
                    <p class="text-xs text-slate-400 mt-1">Grafik harian otomatis terisi saat instansi mulai mengunggah data atau surat pengantar.</p>
                </div>
            <?php else: ?>
                <div class="h-64">
                    <canvas id="timelineChart"></canvas>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tabel Monitoring Per Instansi -->
    <div class="glass-card overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="font-display font-bold text-lg text-navy-900">Tabel Monitoring Per Instansi</h2>
                <p class="text-xs text-slate-500">Rekapitulasi status pengumpulan, dokumen data, dan surat pengantar seluruh instansi</p>
            </div>
            <input type="text" id="monitoringSearch" placeholder="Cari instansi di tabel..."
                   class="sm:w-64 px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse" id="monitoringTable">
                <thead>
                    <tr class="bg-slate-50/90 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                        <th class="py-3.5 px-4">No</th>
                        <th class="py-3.5 px-4">Kode</th>
                        <th class="py-3.5 px-4">Nama Instansi</th>
                        <th class="py-3.5 px-4 text-center">File Data</th>
                        <th class="py-3.5 px-4">Surat Pengantar</th>
                        <th class="py-3.5 px-4">Status Pengumpulan</th>
                        <th class="py-3.5 px-4">Pembaruan Terakhir</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs sm:text-sm">
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $suratStatus = $row['status_surat_terakhir'] ?: 'Belum Diupload';
                        $lastUpd = $row['last_submission_at'] ?: $row['updated_at'];
                        ?>
                        <tr class="hover:bg-blue-50/30 transition-colors monitoring-row">
                            <td class="py-3.5 px-4 font-bold text-slate-400"><?= (int) $row['nomor_urut'] ?></td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-lg bg-navy-900 text-white text-[11px] font-bold">
                                    <?= e($row['kode_instansi']) ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-navy-900">
                                <?= e($row['nama_instansi']) ?>
                            </td>
                            <td class="py-3.5 px-4 text-center font-bold text-slate-700">
                                <?= (int) $row['jumlah_data'] ?>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="status-badge <?= status_badge_class($suratStatus) ?>">
                                    <?= e($suratStatus) ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="status-badge <?= status_badge_class($row['status_pengumpulan']) ?>">
                                    <?= e($row['status_pengumpulan']) ?>
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-xs text-slate-500">
                                <?= e(format_date_id($lastUpd, true)) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const doughnutCtx = document.getElementById('statusDoughnutChart');
    if (doughnutCtx && window.Chart) {
        new Chart(doughnutCtx, {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($doughnutLabels, JSON_UNESCAPED_UNICODE) ?>,
                datasets: [{
                    data: <?= json_encode($doughnutValues) ?>,
                    backgroundColor: <?= json_encode($doughnutColors) ?>,
                    borderWidth: 2,
                    borderColor: '#ffffff',
                    hoverOffset: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '64%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, padding: 14, font: { family: 'Plus Jakarta Sans', size: 11 } }
                    }
                }
            }
        });
    }

    const timelineCtx = document.getElementById('timelineChart');
    if (timelineCtx && window.Chart) {
        new Chart(timelineCtx, {
            type: 'bar',
            data: {
                labels: <?= json_encode($timelineLabels, JSON_UNESCAPED_UNICODE) ?>,
                datasets: [
                    {
                        label: 'Data DDA 2026',
                        data: <?= json_encode($timelineDataSeries) ?>,
                        backgroundColor: '#1D4ED8',
                        borderRadius: 6
                    },
                    {
                        label: 'Surat Pengantar',
                        data: <?= json_encode($timelineSuratSeries) ?>,
                        backgroundColor: '#059669',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1, precision: 0 } },
                    x: { grid: { display: false } }
                },
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: { usePointStyle: true, padding: 14, font: { family: 'Plus Jakarta Sans', size: 11 } }
                    }
                }
            }
        });
    }

    const searchInput = document.getElementById('monitoringSearch');
    if (searchInput) {
        searchInput.addEventListener('input', () => {
            const q = searchInput.value.toLowerCase().trim();
            document.querySelectorAll('.monitoring-row').forEach((tr) => {
                tr.style.display = tr.textContent.toLowerCase().includes(q) ? '' : 'none';
            });
        });
    }
});
</script>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
