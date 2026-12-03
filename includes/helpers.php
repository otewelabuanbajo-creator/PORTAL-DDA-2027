<?php
/**
 * Fungsi Helper Umum, Pengaturan Website, dan Utilitas Tampilan
 */

declare(strict_types=1);

require_once __DIR__ . '/security.php';

/**
 * Mengambil seluruh pengaturan website dari database dalam bentuk associative array.
 */
function get_settings(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }

    $defaults = [
        'app_name'               => 'PORTAL DDA 2027 – KOTA DEPOK',
        'tagline'                => 'Kolaborasi Data, Mewujudkan Statistik Kota Depok yang Berkualitas',
        'logo_path'              => 'assets/img/logo-bps.png',
        'hero_image_path'        => 'assets/img/depok-hero.jpg',
        'hero_label'             => 'BADAN PUSAT STATISTIK KOTA DEPOK',
        'hero_title'             => 'KOTA DEPOK DALAM ANGKA 2027',
        'hero_subtitle'          => 'Portal Pengumpulan Data dan Koordinasi Perangkat Daerah',
        'hero_description'       => 'Wadah resmi integrasi, pengumpulan, dan validasi data statistik sektoral dari Perangkat Daerah dan Instansi Vertikal di Kota Depok untuk penyusunan publikasi Kota Depok Dalam Angka 2027.',
        'tahun_publikasi'        => '2027',
        'tahun_data'             => '2026',
        'instansi_penyelenggara' => 'BPS Kota Depok',
        'jenis_kegiatan'         => 'Pengumpulan dan Validasi Data Statistik Sektoral',
        'status_kegiatan'        => 'Sedang Berlangsung',
        'periode_kegiatan'       => 'Desember 2026 – Februari 2027',
        'show_carousel'          => '1',
        'show_info_panel'        => '1',
        'contact_address'        => 'Jl. Boulevard Grand Depok City, Kota Depok, Jawa Barat 16413',
        'contact_phone'          => '(021) 7710370',
        'contact_email'          => 'bps3276@bps.go.id',
        'contact_website'        => 'https://depokkota.bps.go.id',
    ];

    try {
        $rows = db()->query('SELECT setting_key, setting_value FROM website_settings')->fetchAll();
        foreach ($rows as $row) {
            $defaults[$row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
    } catch (Throwable $e) {
        error_log('Settings load failed: ' . $e->getMessage());
    }

    $cache = $defaults;
    return $cache;
}

/**
 * Mengambil satu nilai setting.
 */
function setting(string $key, string $default = ''): string
{
    $all = get_settings();
    return $all[$key] ?? $default;
}

/**
 * Format ukuran file menjadi KB / MB.
 */
function format_bytes(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1048576) {
        return number_format($bytes / 1024, 1, ',', '.') . ' KB';
    }
    return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
}

/**
 * Format tanggal/waktu dalam format Indonesia yang rapi.
 */
function format_date_id(?string $datetime, bool $withTime = false): string
{
    if (!$datetime) {
        return '—';
    }
    try {
        $dt = new DateTimeImmutable($datetime);
    } catch (Throwable $e) {
        return $datetime;
    }

    $months = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $m = $months[(int) $dt->format('n')] ?? $dt->format('M');
    $base = $dt->format('d') . ' ' . $m . ' ' . $dt->format('Y');
    return $withTime ? ($base . ' · ' . $dt->format('H:i') . ' WIB') : $base;
}

/**
 * Kelas CSS badge untuk berbagai status pengumpulan & dokumen.
 */
function status_badge_class(string $status): string
{
    return match ($status) {
        'Lengkap'           => 'badge-emerald',
        'Sudah Mengirim',
        'Sudah Diupload'    => 'badge-blue',
        'Dalam Pemeriksaan' => 'badge-amber',
        'Perlu Perbaikan'   => 'badge-rose',
        default             => 'badge-slate',
    };
}

/**
 * Warna hex untuk Chart.js berdasarkan status.
 */
function status_chart_color(string $status): string
{
    return match ($status) {
        'Belum Mengirim'    => '#94A3B8',
        'Sudah Mengirim'    => '#2563EB',
        'Dalam Pemeriksaan' => '#D97706',
        'Perlu Perbaikan'   => '#E11D48',
        'Lengkap'           => '#059669',
        default             => '#64748B',
    };
}

/**
 * Mengambil seluruh instansi berurutan.
 */
function fetch_all_instansi(): array
{
    return db()->query('SELECT * FROM instansi ORDER BY nomor_urut ASC, id ASC')->fetchAll();
}

/**
 * Mengambil ringkasan statistik monitoring langsung dari database.
 */
function get_monitoring_summary(): array
{
    $pdo = db();

    $totalInstansi = (int) $pdo->query('SELECT COUNT(*) FROM instansi')->fetchColumn();

    $statusRows = $pdo->query(
        'SELECT status_pengumpulan, COUNT(*) AS cnt FROM instansi GROUP BY status_pengumpulan'
    )->fetchAll();

    $statusCounts = array_fill_keys(STATUS_PENGUMPULAN_LIST, 0);
    foreach ($statusRows as $row) {
        $statusCounts[$row['status_pengumpulan']] = (int) $row['cnt'];
    }

    $belumMengirim = $statusCounts['Belum Mengirim'];
    $sudahMengirim = max(0, $totalInstansi - $belumMengirim);

    // Instansi yang sudah mengunggah surat pengantar (status != Belum Diupload)
    $sudahSurat = (int) $pdo->query(
        "SELECT COUNT(DISTINCT instansi_id) FROM surat_pengantar WHERE status_dokumen <> 'Belum Diupload'"
    )->fetchColumn();

    $totalDataDocs = (int) $pdo->query('SELECT COUNT(*) FROM data_uploads')->fetchColumn();
    $totalSuratDocs = (int) $pdo->query('SELECT COUNT(*) FROM surat_pengantar')->fetchColumn();
    $totalDokumen = $totalDataDocs + $totalSuratDocs;

    $perluPerbaikanData = (int) $pdo->query(
        "SELECT COUNT(*) FROM data_uploads WHERE status_verifikasi = 'Perlu Perbaikan'"
    )->fetchColumn();
    $perluPerbaikanSurat = (int) $pdo->query(
        "SELECT COUNT(*) FROM surat_pengantar WHERE status_dokumen = 'Perlu Perbaikan'"
    )->fetchColumn();
    $perluPerbaikanDocs = $perluPerbaikanData + $perluPerbaikanSurat;

    $persenTerkirim = $totalInstansi > 0 ? round(($sudahMengirim / $totalInstansi) * 100, 1) : 0.0;
    $persenLengkap = $totalInstansi > 0 ? round(($statusCounts['Lengkap'] / $totalInstansi) * 100, 1) : 0.0;

    return [
        'total_instansi'       => $totalInstansi,
        'sudah_mengirim'       => $sudahMengirim,
        'belum_mengirim'       => $belumMengirim,
        'sudah_surat'          => $sudahSurat,
        'total_dokumen'        => $totalDokumen,
        'total_data_docs'      => $totalDataDocs,
        'total_surat_docs'     => $totalSuratDocs,
        'perlu_perbaikan_docs' => $perluPerbaikanDocs,
        'status_counts'        => $statusCounts,
        'persen_terkirim'      => $persenTerkirim,
        'persen_lengkap'       => $persenLengkap,
    ];
}

/**
 * Flash message helper di session.
 */
function set_flash(string $type, string $message): void
{
    init_secure_session();
    $_SESSION['flash_messages'][] = ['type' => $type, 'message' => $message];
}

function pull_flashes(): array
{
    init_secure_session();
    $flashes = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    return $flashes;
}

/**
 * Helper URL relatif terhadap BASE_URL.
 */
function url(string $path = ''): string
{
    $clean = ltrim($path, '/');
    return BASE_URL . ($clean !== '' ? '/' . $clean : '/');
}
