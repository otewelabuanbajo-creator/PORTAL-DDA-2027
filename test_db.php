<?php
/**
 * Halaman Pengujian Koneksi Database PostgreSQL (PDO)
 * PORTAL DDA 2027 - KOTA DEPOK
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/helpers.php';

$pageTitle = 'Pengujian Koneksi Database';
$activeNav = '';

$pdoPgsqlLoaded = extension_loaded('pdo_pgsql');
$connected = false;
$errorMsg = '';
$dbInfo = [
    'driver'    => 'pdo_pgsql',
    'host'      => DB_HOST,
    'port'      => DB_PORT,
    'database'  => DB_NAME,
    'user'      => DB_USER,
    'charset'   => DB_CHARSET,
    'version'   => '-',
    'active_db' => '-',
];

$requiredTables = [
    'users'            => 'Akun Administrator',
    'instansi'         => 'Daftar 19 Perangkat Daerah',
    'data_uploads'     => 'Dokumen Data DDA 2026',
    'surat_pengantar'  => 'Surat Pengantar Data Siap Rilis',
    'website_settings' => 'Pengaturan Portal',
    'activity_logs'    => 'Log Aktivitas Sistem',
];
$tableStatus = [];
$fkChecks = [];

try {
    $pdo = db(true);
    $connected = true;
    $dbInfo['version'] = (string) $pdo->query('SELECT version()')->fetchColumn();
    $dbInfo['active_db'] = (string) $pdo->query('SELECT current_database()')->fetchColumn();

    $tblStmt = $pdo->prepare(
        "SELECT EXISTS (
            SELECT 1 FROM pg_tables WHERE schemaname = 'public' AND tablename = :tbl
        )"
    );

    foreach ($requiredTables as $tbl => $label) {
        $tblStmt->execute([':tbl' => $tbl]);
        $exists = (bool) $tblStmt->fetchColumn();
        $quotedTbl = '"' . str_replace('"', '""', $tbl) . '"';
        $count = $exists ? (int) $pdo->query("SELECT COUNT(*) FROM {$quotedTbl}")->fetchColumn() : 0;
        $tableStatus[] = [
            'table'  => $tbl,
            'label'  => $label,
            'exists' => $exists,
            'rows'   => $count,
        ];
    }

    $fkChecks = $pdo->query(
        "SELECT con.conname AS constraint_name,
                src.relname AS table_name,
                dst.relname AS referenced_table_name
         FROM pg_constraint con
         JOIN pg_class src ON src.oid = con.conrelid
         JOIN pg_namespace n ON n.oid = src.relnamespace
         JOIN pg_class dst ON dst.oid = con.confrelid
         WHERE n.nspname = 'public'
           AND con.contype = 'f'
         ORDER BY src.relname ASC"
    )->fetchAll();
} catch (Throwable $e) {
    $errorMsg = $e->getMessage();
}

$settings = $connected ? get_settings() : [
    'app_name'               => 'PORTAL DDA 2027 – KOTA DEPOK',
    'tagline'                => 'Kolaborasi Data, Mewujudkan Statistik Kota Depok yang Berkualitas',
    'logo_path'              => 'assets/img/logo-bps.png',
    'instansi_penyelenggara' => 'BPS Kota Depok',
    'status_kegiatan'        => 'Sedang Berlangsung',
    'tahun_publikasi'        => '2027',
    'periode_kegiatan'       => 'Desember 2026 – Februari 2027',
    'contact_address'        => 'Jl. Boulevard Grand Depok City, Kota Depok, Jawa Barat 16413',
    'contact_phone'          => '(021) 7710370',
    'contact_email'          => 'bps3276@bps.go.id',
    'contact_website'        => 'https://depokkota.bps.go.id',
];

require_once __DIR__ . '/includes/header.php';
?>

<section class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8 fade-in-up">
    <div class="glass-card p-6 sm:p-8 mb-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 text-blue-700 text-[11px] font-bold uppercase tracking-wider mb-2">
                    <i data-lucide="database" class="w-3.5 h-3.5"></i>
                    <span>Diagnostik Database PostgreSQL</span>
                </div>
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-navy-900">
                    Pengujian Koneksi Database
                </h1>
                <p class="text-xs sm:text-sm text-slate-600 mt-1">
                    Memverifikasi driver PDO PostgreSQL (<code>pdo_pgsql</code>), ketersediaan database, tabel, dan relasi foreign key.
                </p>
            </div>
            <a href="<?= e(url('index.php')) ?>"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold transition-colors shrink-0">
                <i data-lucide="arrow-left" class="w-4 h-4"></i> Kembali ke Beranda
            </a>
        </div>
    </div>

    <!-- Status Koneksi Utama -->
    <div class="glass-card p-6 mb-6 border-l-4 <?= $connected ? 'border-l-emerald-500' : 'border-l-rose-500' ?>">
        <div class="flex items-start gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 <?= $connected ? 'bg-emerald-50 text-emerald-600' : 'bg-rose-50 text-rose-600' ?>">
                <i data-lucide="<?= $connected ? 'check-circle-2' : 'alert-triangle' ?>" class="w-5 h-5"></i>
            </div>
            <div>
                <h2 class="font-display font-bold text-lg text-navy-900">
                    <?= $connected ? 'Koneksi PostgreSQL Berhasil Terhubung' : 'Koneksi PostgreSQL Gagal' ?>
                </h2>
                <p class="text-sm text-slate-600 mt-0.5">
                    <?php if ($connected): ?>
                        Aplikasi terhubung ke database <strong><?= e($dbInfo['active_db']) ?></strong> menggunakan driver <code>pdo_pgsql</code> (server: <strong><?= e($dbInfo['version']) ?></strong>).
                    <?php else: ?>
                        <?= e($errorMsg ?: 'Pastikan layanan PostgreSQL aktif dan password pada config/database.php sudah diisi dengan benar.') ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mt-5 pt-4 border-t border-slate-100 text-xs">
            <div class="p-3 rounded-xl bg-slate-50">
                <div class="text-slate-400 font-semibold">Driver PDO</div>
                <div class="font-bold text-navy-900 mt-0.5"><?= $pdoPgsqlLoaded ? 'pdo_pgsql (Aktif)' : 'Tidak Aktif' ?></div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50">
                <div class="text-slate-400 font-semibold">Host</div>
                <div class="font-bold text-navy-900 mt-0.5"><?= e($dbInfo['host']) ?></div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50">
                <div class="text-slate-400 font-semibold">Port</div>
                <div class="font-bold text-navy-900 mt-0.5"><?= e($dbInfo['port']) ?></div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50">
                <div class="text-slate-400 font-semibold">Database</div>
                <div class="font-bold text-navy-900 mt-0.5"><?= e($dbInfo['database']) ?></div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50">
                <div class="text-slate-400 font-semibold">User</div>
                <div class="font-bold text-navy-900 mt-0.5"><?= e($dbInfo['user']) ?></div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50">
                <div class="text-slate-400 font-semibold">Charset</div>
                <div class="font-bold text-navy-900 mt-0.5"><?= e($dbInfo['charset']) ?></div>
            </div>
        </div>
    </div>

    <?php if ($connected): ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Status Tabel -->
            <div class="lg:col-span-7 glass-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h3 class="font-display font-bold text-base text-navy-900">Verifikasi Tabel & Jumlah Data</h3>
                </div>
                <div class="divide-y divide-slate-100 text-xs sm:text-sm">
                    <?php foreach ($tableStatus as $item): ?>
                        <div class="px-6 py-3 flex items-center justify-between gap-3">
                            <div>
                                <div class="font-bold text-navy-900"><code><?= e($item['table']) ?></code></div>
                                <div class="text-xs text-slate-500"><?= e($item['label']) ?></div>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="text-xs font-semibold text-slate-600"><?= (int) $item['rows'] ?> baris</span>
                                <span class="status-badge <?= $item['exists'] ? 'badge-emerald' : 'badge-rose' ?>">
                                    <?= $item['exists'] ? 'Tersedia' : 'Tidak Ada' ?>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Relasi Foreign Key -->
            <div class="lg:col-span-5 glass-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h3 class="font-display font-bold text-base text-navy-900">Relasi Foreign Key</h3>
                </div>
                <div class="divide-y divide-slate-100 text-xs">
                    <?php if (empty($fkChecks)): ?>
                        <div class="p-6 text-slate-500">Belum ada relasi foreign key yang terdeteksi.</div>
                    <?php else: ?>
                        <?php foreach ($fkChecks as $fk): ?>
                            <div class="px-6 py-3">
                                <div class="font-bold text-navy-900"><?= e($fk['constraint_name']) ?></div>
                                <div class="text-slate-600 mt-0.5">
                                    <code><?= e($fk['table_name']) ?></code> → <code><?= e($fk['referenced_table_name']) ?></code>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
