<?php
/**
 * Panel Administrator Terpadu
 * A. Manajemen Instansi
 * B. Manajemen Dokumen (Data DDA 2026 & Surat Pengantar)
 * C. Manajemen Monitoring & Ekspor Excel
 * D. Pengaturan Website (Logo, Hero, Periode, Status Kegiatan, Kontak)
 * E. Keamanan, Ubah Password, Log Aktivitas & Backup Database
 *
 * PORTAL DDA 2027 - KOTA DEPOK
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/helpers.php';

init_secure_session();
require_admin(false);

$tab = (string) ($_GET['tab'] ?? 'instansi');
$validTabs = ['instansi', 'dokumen', 'monitoring', 'pengaturan', 'keamanan'];
if (!in_array($tab, $validTabs, true)) {
    $tab = 'instansi';
}

// =============================================================================
// PROSES POST ACTIONS
// =============================================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf(false);
    $action = (string) ($_POST['admin_action'] ?? '');

    // A1. Tambah Instansi Baru
    if ($action === 'add_instansi') {
        $nomorUrut = max(1, (int) ($_POST['nomor_urut'] ?? 20));
        $kode      = strtoupper(trim((string) ($_POST['kode_instansi'] ?? '')));
        $nama      = trim((string) ($_POST['nama_instansi'] ?? ''));
        $ikon      = trim((string) ($_POST['ikon'] ?? 'building-2')) ?: 'building-2';
        $rawUrl    = trim((string) ($_POST['collection_url'] ?? ''));
        $status    = (string) ($_POST['status_pengumpulan'] ?? 'Belum Mengirim');
        $ket       = trim((string) ($_POST['keterangan'] ?? ''));

        if ($kode === '' || $nama === '') {
            set_flash('error', 'Kode dan nama instansi wajib diisi.');
        } elseif (!in_array($status, STATUS_PENGUMPULAN_LIST, true)) {
            set_flash('error', 'Status pengumpulan tidak valid.');
        } else {
            $validUrl = null;
            if ($rawUrl !== '') {
                $scheme = strtolower((string) parse_url($rawUrl, PHP_URL_SCHEME));
                if (!filter_var($rawUrl, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
                    set_flash('error', 'Format URL tidak valid. Gunakan awalan http:// atau https://.');
                    header('Location: ' . url('modules/admin/index.php?tab=instansi'));
                    exit;
                }
                $validUrl = $rawUrl;
            }

            try {
                $stmt = db()->prepare(
                    'INSERT INTO instansi (nomor_urut, kode_instansi, nama_instansi, ikon, collection_url, status_pengumpulan, keterangan)
                     VALUES (:urut, :kode, :nama, :ikon, :url, :status, :ket)
                     RETURNING id'
                );
                $stmt->execute([
                    ':urut'   => $nomorUrut,
                    ':kode'   => mb_substr($kode, 0, 30),
                    ':nama'   => mb_substr($nama, 0, 255),
                    ':ikon'   => mb_substr($ikon, 0, 60),
                    ':url'    => $validUrl,
                    ':status' => $status,
                    ':ket'    => $ket !== '' ? $ket : null,
                ]);
                $newId = (int) $stmt->fetchColumn();
                log_activity('add_instansi', 'instansi', $newId, "Menambah instansi {$kode} - {$nama}");
                set_flash('success', "Instansi {$kode} berhasil ditambahkan.");
            } catch (PDOException $e) {
                set_flash('error', 'Gagal menambah instansi (pastikan kode instansi belum terdaftar).');
            }
        }
        header('Location: ' . url('modules/admin/index.php?tab=instansi'));
        exit;
    }

    // A2. Update Instansi (Nama, Kode, URL, Status, Keterangan)
    if ($action === 'update_instansi') {
        $id        = (int) ($_POST['instansi_id'] ?? 0);
        $nomorUrut = max(1, (int) ($_POST['nomor_urut'] ?? 1));
        $kode      = strtoupper(trim((string) ($_POST['kode_instansi'] ?? '')));
        $nama      = trim((string) ($_POST['nama_instansi'] ?? ''));
        $ikon      = trim((string) ($_POST['ikon'] ?? 'building-2')) ?: 'building-2';
        $rawUrl    = trim((string) ($_POST['collection_url'] ?? ''));
        $status    = (string) ($_POST['status_pengumpulan'] ?? 'Belum Mengirim');
        $ket       = trim((string) ($_POST['keterangan'] ?? ''));

        if ($id <= 0 || $kode === '' || $nama === '') {
            set_flash('error', 'Data instansi tidak lengkap.');
        } elseif (!in_array($status, STATUS_PENGUMPULAN_LIST, true)) {
            set_flash('error', 'Status pengumpulan tidak valid.');
        } else {
            $validUrl = null;
            if ($rawUrl !== '') {
                $scheme = strtolower((string) parse_url($rawUrl, PHP_URL_SCHEME));
                if (!filter_var($rawUrl, FILTER_VALIDATE_URL) || !in_array($scheme, ['http', 'https'], true)) {
                    set_flash('error', 'URL pengumpulan data tidak valid. Pastikan diawali http:// atau https://.');
                    header('Location: ' . url('modules/admin/index.php?tab=instansi&edit_id=' . $id));
                    exit;
                }
                $validUrl = $rawUrl;
            }

            try {
                $stmt = db()->prepare(
                    'UPDATE instansi
                     SET nomor_urut = :urut, kode_instansi = :kode, nama_instansi = :nama, ikon = :ikon,
                         collection_url = :url, status_pengumpulan = :status, keterangan = :ket
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':urut'   => $nomorUrut,
                    ':kode'   => mb_substr($kode, 0, 30),
                    ':nama'   => mb_substr($nama, 0, 255),
                    ':ikon'   => mb_substr($ikon, 0, 60),
                    ':url'    => $validUrl,
                    ':status' => $status,
                    ':ket'    => $ket !== '' ? $ket : null,
                    ':id'     => $id,
                ]);
                log_activity('update_instansi', 'instansi', $id, "Memperbarui instansi {$kode} (URL/Status)");
                set_flash('success', "Data instansi {$kode} berhasil diperbarui.");
            } catch (PDOException $e) {
                set_flash('error', 'Gagal memperbarui instansi. Pastikan kode instansi unik.');
            }
        }
        header('Location: ' . url('modules/admin/index.php?tab=instansi'));
        exit;
    }

    // A3. Hapus Instansi
    if ($action === 'delete_instansi') {
        $id = (int) ($_POST['instansi_id'] ?? 0);
        if ($id > 0) {
            $row = db()->prepare('SELECT kode_instansi FROM instansi WHERE id = :id');
            $row->execute([':id' => $id]);
            $kode = $row->fetchColumn() ?: (string) $id;

            db()->prepare('DELETE FROM instansi WHERE id = :id')->execute([':id' => $id]);
            log_activity('delete_instansi', 'instansi', $id, "Menghapus instansi {$kode}");
            set_flash('success', "Instansi {$kode} berhasil dihapus.");
        }
        header('Location: ' . url('modules/admin/index.php?tab=instansi'));
        exit;
    }

    // B1. Update Verifikasi Dokumen Data DDA 2026
    if ($action === 'verify_data_doc') {
        $docId   = (int) ($_POST['doc_id'] ?? 0);
        $status  = (string) ($_POST['status_verifikasi'] ?? 'Sudah Diupload');
        $catatan = trim((string) ($_POST['catatan_perbaikan'] ?? ''));

        if ($docId > 0 && in_array($status, STATUS_VERIFIKASI_LIST, true)) {
            db()->prepare(
                'UPDATE data_uploads SET status_verifikasi = :st, catatan_perbaikan = :cat WHERE id = :id'
            )->execute([
                ':st'  => $status,
                ':cat' => $catatan !== '' ? $catatan : null,
                ':id'  => $docId,
            ]);
            log_activity('verify_data_doc', 'data_uploads', $docId, "Status dokumen data -> {$status}");
            set_flash('success', 'Status pemeriksaan dokumen data berhasil diperbarui.');
        }
        header('Location: ' . url('modules/admin/index.php?tab=dokumen'));
        exit;
    }

    // B2. Hapus Dokumen Data DDA 2026
    if ($action === 'delete_data_doc') {
        $docId = (int) ($_POST['doc_id'] ?? 0);
        if ($docId > 0) {
            $stmt = db()->prepare('SELECT * FROM data_uploads WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $docId]);
            $doc = $stmt->fetch();
            if ($doc) {
                $path = UPLOAD_DATA_DIR . DIRECTORY_SEPARATOR . basename($doc['stored_filename']);
                if (is_file($path)) {
                    @unlink($path);
                }
                db()->prepare('DELETE FROM data_uploads WHERE id = :id')->execute([':id' => $docId]);
                log_activity('admin_delete_data_doc', 'data_uploads', $docId, 'Hapus file ' . $doc['original_filename']);
                set_flash('success', 'Dokumen data berhasil dihapus.');
            }
        }
        header('Location: ' . url('modules/admin/index.php?tab=dokumen'));
        exit;
    }

    // B3. Update Status Surat Pengantar
    if ($action === 'verify_surat_doc') {
        $suratId = (int) ($_POST['surat_id'] ?? 0);
        $status  = (string) ($_POST['status_dokumen'] ?? 'Sudah Diupload');
        $catatan = trim((string) ($_POST['catatan_perbaikan'] ?? ''));

        if ($suratId > 0 && in_array($status, STATUS_DOKUMEN_LIST, true)) {
            db()->prepare(
                'UPDATE surat_pengantar SET status_dokumen = :st, catatan_perbaikan = :cat WHERE id = :id'
            )->execute([
                ':st'  => $status,
                ':cat' => $catatan !== '' ? $catatan : null,
                ':id'  => $suratId,
            ]);
            log_activity('verify_surat_doc', 'surat_pengantar', $suratId, "Status surat -> {$status}");
            set_flash('success', 'Status surat pengantar berhasil diperbarui.');
        }
        header('Location: ' . url('modules/admin/index.php?tab=dokumen#surat-section'));
        exit;
    }

    // B4. Hapus Surat Pengantar
    if ($action === 'delete_surat_doc') {
        $suratId = (int) ($_POST['surat_id'] ?? 0);
        if ($suratId > 0) {
            $stmt = db()->prepare('SELECT * FROM surat_pengantar WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $suratId]);
            $doc = $stmt->fetch();
            if ($doc) {
                $path = UPLOAD_SURAT_DIR . DIRECTORY_SEPARATOR . basename($doc['stored_filename']);
                if (is_file($path)) {
                    @unlink($path);
                }
                db()->prepare('DELETE FROM surat_pengantar WHERE id = :id')->execute([':id' => $suratId]);
                log_activity('admin_delete_surat', 'surat_pengantar', $suratId, 'Hapus surat No. ' . $doc['nomor_surat']);
                set_flash('success', 'Dokumen surat pengantar berhasil dihapus.');
            }
        }
        header('Location: ' . url('modules/admin/index.php?tab=dokumen#surat-section'));
        exit;
    }

    // C. Update Quick Status Monitoring Per Instansi
    if ($action === 'update_monitoring_status') {
        $id     = (int) ($_POST['instansi_id'] ?? 0);
        $status = (string) ($_POST['status_pengumpulan'] ?? 'Belum Mengirim');
        $ket    = trim((string) ($_POST['keterangan'] ?? ''));

        if ($id > 0 && in_array($status, STATUS_PENGUMPULAN_LIST, true)) {
            db()->prepare(
                'UPDATE instansi SET status_pengumpulan = :st, keterangan = :ket, last_submission_at = COALESCE(last_submission_at, NOW()) WHERE id = :id'
            )->execute([
                ':st'  => $status,
                ':ket' => $ket !== '' ? $ket : null,
                ':id'  => $id,
            ]);
            log_activity('update_monitoring_status', 'instansi', $id, "Update status monitoring -> {$status}");
            set_flash('success', 'Status monitoring instansi berhasil diperbarui.');
        }
        header('Location: ' . url('modules/admin/index.php?tab=monitoring'));
        exit;
    }

    // D. Update Pengaturan Website (Logo, Hero, Periode, Status Kegiatan, Kontak)
    if ($action === 'save_settings') {
        $keysToSave = [
            'app_name', 'tagline', 'hero_label', 'hero_title', 'hero_subtitle',
            'hero_description', 'tahun_publikasi', 'tahun_data', 'instansi_penyelenggara',
            'jenis_kegiatan', 'status_kegiatan', 'periode_kegiatan',
            'contact_address', 'contact_phone', 'contact_email', 'contact_website',
        ];

        $upsert = db()->prepare(
            'INSERT INTO website_settings (setting_key, setting_value)
             VALUES (:k, :v)
             ON CONFLICT (setting_key) DO UPDATE SET setting_value = EXCLUDED.setting_value'
        );

        foreach ($keysToSave as $key) {
            if (isset($_POST[$key])) {
                $upsert->execute([
                    ':k' => $key,
                    ':v' => trim((string) $_POST[$key]),
                ]);
            }
        }

        // Toggle tampilan landing page
        $upsert->execute([':k' => 'show_carousel', ':v' => isset($_POST['show_carousel']) ? '1' : '0']);
        $upsert->execute([':k' => 'show_info_panel', ':v' => isset($_POST['show_info_panel']) ? '1' : '0']);

        // Upload logo baru bila ada
        if (!empty($_FILES['logo_file']['name'])) {
            $check = validate_uploaded_file($_FILES['logo_file'], ALLOWED_IMAGE_EXTENSIONS, 5 * 1024 * 1024);
            if ($check['ok']) {
                $fname = 'logo_custom_' . time() . '.' . $check['ext'];
                if (move_uploaded_file($_FILES['logo_file']['tmp_name'], ASSET_IMG_DIR . DIRECTORY_SEPARATOR . $fname)) {
                    $upsert->execute([':k' => 'logo_path', ':v' => 'assets/img/' . $fname]);
                }
            } else {
                set_flash('warning', 'Pengaturan teks tersimpan, namun logo gagal diunggah: ' . $check['error']);
                header('Location: ' . url('modules/admin/index.php?tab=pengaturan'));
                exit;
            }
        } elseif (!empty($_POST['reset_logo'])) {
            $upsert->execute([':k' => 'logo_path', ':v' => 'assets/img/logo-bps.png']);
        }

        // Upload gambar hero baru bila ada
        if (!empty($_FILES['hero_file']['name'])) {
            $check = validate_uploaded_file($_FILES['hero_file'], ALLOWED_IMAGE_EXTENSIONS, 10 * 1024 * 1024);
            if ($check['ok']) {
                $fname = 'hero_custom_' . time() . '.' . $check['ext'];
                if (move_uploaded_file($_FILES['hero_file']['tmp_name'], ASSET_IMG_DIR . DIRECTORY_SEPARATOR . $fname)) {
                    $upsert->execute([':k' => 'hero_image_path', ':v' => 'assets/img/' . $fname]);
                }
            } else {
                set_flash('warning', 'Pengaturan tersimpan, namun visual hero gagal diunggah: ' . $check['error']);
                header('Location: ' . url('modules/admin/index.php?tab=pengaturan'));
                exit;
            }
        } elseif (!empty($_POST['reset_hero'])) {
            $upsert->execute([':k' => 'hero_image_path', ':v' => 'assets/img/depok-hero.jpg']);
        }

        log_activity('update_website_settings', 'website_settings', null, 'Memperbarui pengaturan website & status kegiatan');
        set_flash('success', 'Pengaturan website berhasil disimpan.');
        header('Location: ' . url('modules/admin/index.php?tab=pengaturan'));
        exit;
    }

    // E. Ubah Password Administrator
    if ($action === 'change_password') {
        $oldPass = (string) ($_POST['old_password'] ?? '');
        $newPass = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $admin   = current_admin();

        if ($oldPass === '' || $newPass === '') {
            set_flash('error', 'Password lama dan password baru wajib diisi.');
        } elseif (strlen($newPass) < 8) {
            set_flash('error', 'Password baru minimal 8 karakter.');
        } elseif ($newPass !== $confirm) {
            set_flash('error', 'Konfirmasi password baru tidak cocok.');
        } else {
            $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => $admin['id']]);
            $hash = (string) $stmt->fetchColumn();

            if (!password_verify($oldPass, $hash)) {
                set_flash('error', 'Password lama tidak sesuai.');
            } else {
                $newHash = password_hash($newPass, PASSWORD_BCRYPT);
                db()->prepare('UPDATE users SET password_hash = :h WHERE id = :id')->execute([
                    ':h'  => $newHash,
                    ':id' => $admin['id'],
                ]);
                log_activity('change_admin_password', 'users', $admin['id'], 'Password administrator diubah');
                set_flash('success', 'Password administrator berhasil diperbarui.');
            }
        }
        header('Location: ' . url('modules/admin/index.php?tab=keamanan'));
        exit;
    }
}

// =============================================================================
// LOAD DATA UNTUK RENDER
// =============================================================================
$settings     = get_settings(true);
$summary      = get_monitoring_summary();
$instansiList = fetch_all_instansi();
$adminUser    = current_admin();

$editId = (int) ($_GET['edit_id'] ?? 0);
$editingInstansi = null;
if ($editId > 0) {
    foreach ($instansiList as $inst) {
        if ((int) $inst['id'] === $editId) {
            $editingInstansi = $inst;
            break;
        }
    }
}

$dataDocs = db()->query(
    'SELECT d.*, i.kode_instansi, i.nama_instansi
     FROM data_uploads d
     JOIN instansi i ON i.id = d.instansi_id
     ORDER BY d.created_at DESC LIMIT 100'
)->fetchAll();

$suratDocs = db()->query(
    'SELECT s.*, i.kode_instansi, i.nama_instansi
     FROM surat_pengantar s
     JOIN instansi i ON i.id = s.instansi_id
     ORDER BY s.created_at DESC LIMIT 100'
)->fetchAll();

$logs = db()->query('SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 50')->fetchAll();

$pageTitle = 'Panel Administrator';
$activeNav = 'admin';

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<section class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-8 py-8 fade-in-up">
    <!-- Admin Header -->
    <div class="glass-card p-6 sm:p-7 mb-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-navy-900 text-white text-[11px] font-bold uppercase tracking-wider mb-2">
                    <i data-lucide="shield-check" class="w-3.5 h-3.5 text-sky-400"></i>
                    <span>Panel Administrator BPS Kota Depok</span>
                </div>
                <h1 class="font-display font-extrabold text-2xl sm:text-3xl text-navy-900">
                    Manajemen Portal DDA 2027
                </h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">
                    Masuk sebagai <strong class="text-navy-900"><?= e($adminUser['full_name']) ?></strong> (<?= e($adminUser['username']) ?>)
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="<?= e(url('modules/admin/export_excel.php')) ?>"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm transition-colors">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i> Ekspor Excel
                </a>
                <a href="<?= e(url('modules/admin/backup_db.php')) ?>"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-800 text-xs font-semibold transition-colors">
                    <i data-lucide="database-backup" class="w-4 h-4"></i> Backup DB (.sql)
                </a>
                <a href="<?= e(url('modules/admin/logout.php')) ?>"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition-colors">
                    <i data-lucide="log-out" class="w-4 h-4"></i> Keluar
                </a>
            </div>
        </div>

        <!-- Tabs Navigation -->
        <div class="mt-6 pt-4 border-t border-slate-100 flex flex-wrap gap-2">
            <?php
            $tabs = [
                'instansi'   => ['label' => 'A. Manajemen Instansi', 'icon' => 'building-2'],
                'dokumen'    => ['label' => 'B. Manajemen Dokumen', 'icon' => 'files'],
                'monitoring' => ['label' => 'C. Manajemen Monitoring', 'icon' => 'bar-chart-3'],
                'pengaturan' => ['label' => 'D. Pengaturan Website', 'icon' => 'sliders-horizontal'],
                'keamanan'   => ['label' => 'E. Keamanan & Log', 'icon' => 'shield-alert'],
            ];
            foreach ($tabs as $key => $info):
                $active = $tab === $key;
            ?>
                <a href="<?= e(url('modules/admin/index.php?tab=' . $key)) ?>"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition-all <?= $active ? 'bg-navy-900 text-white shadow-sm' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' ?>">
                    <i data-lucide="<?= e($info['icon']) ?>" class="w-4 h-4"></i>
                    <span><?= e($info['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- ===================================================================== -->
    <!-- TAB A: MANAJEMEN INSTANSI                                             -->
    <!-- ===================================================================== -->
    <?php if ($tab === 'instansi'): ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Form Tambah / Edit Instansi -->
            <div class="lg:col-span-4">
                <form method="POST" action="" class="glass-card p-6 space-y-4">
                    <?= csrf_field() ?>
                    <?php if ($editingInstansi): ?>
                        <input type="hidden" name="admin_action" value="update_instansi">
                        <input type="hidden" name="instansi_id" value="<?= (int) $editingInstansi['id'] ?>">
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h2 class="font-display font-bold text-lg text-navy-900">Edit Instansi #<?= (int) $editingInstansi['nomor_urut'] ?></h2>
                            <a href="<?= e(url('modules/admin/index.php?tab=instansi')) ?>" class="text-xs font-semibold text-slate-500 hover:text-navy-900">Batal</a>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="admin_action" value="add_instansi">
                        <div class="border-b border-slate-100 pb-3">
                            <h2 class="font-display font-bold text-lg text-navy-900">Tambah Instansi Baru</h2>
                            <p class="text-xs text-slate-500">Klik tombol Edit pada daftar untuk mengisi URL instansi yang sudah ada.</p>
                        </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-3 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. Urut</label>
                            <input type="number" name="nomor_urut" min="1" required
                                   value="<?= (int) ($editingInstansi['nomor_urut'] ?? (count($instansiList) + 1)) ?>"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                        </div>
                        <div class="col-span-2">
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kode Instansi</label>
                            <input type="text" name="kode_instansi" required placeholder="Contoh: DISKOMINFO"
                                   value="<?= e($editingInstansi['kode_instansi'] ?? '') ?>"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm uppercase">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap Instansi</label>
                        <input type="text" name="nama_instansi" required placeholder="Nama lengkap perangkat daerah"
                               value="<?= e($editingInstansi['nama_instansi'] ?? '') ?>"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">URL Pengumpulan Data (Google Sheets / Form / Drive)</label>
                        <input type="url" name="collection_url" placeholder="https://docs.google.com/spreadsheets/..."
                               value="<?= e($editingInstansi['collection_url'] ?? '') ?>"
                               class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                        <p class="text-[11px] text-slate-400 mt-1">Kosongkan bila link belum tersedia. Harus diawali https:// atau http://.</p>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Status Pengumpulan</label>
                            <select name="status_pengumpulan" class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm bg-white">
                                <?php foreach (STATUS_PENGUMPULAN_LIST as $st): ?>
                                    <option value="<?= e($st) ?>" <?= (($editingInstansi['status_pengumpulan'] ?? 'Belum Mengirim') === $st) ? 'selected' : '' ?>>
                                        <?= e($st) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Ikon (Lucide)</label>
                            <input type="text" name="ikon" value="<?= e($editingInstansi['ikon'] ?? 'building-2') ?>"
                                   class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan Instansi</label>
                        <textarea name="keterangan" rows="2" placeholder="Catatan koordinasi atau PIC instansi..."
                                  class="w-full px-3 py-2 rounded-xl border border-slate-200 text-sm"><?= e($editingInstansi['keterangan'] ?? '') ?></textarea>
                    </div>

                    <button type="submit"
                            class="w-full py-2.5 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-sm font-semibold transition-colors">
                        <?= $editingInstansi ? 'Simpan Perubahan Instansi' : 'Tambah Instansi' ?>
                    </button>
                </form>
            </div>

            <!-- Daftar 19 Instansi + Pengaturan URL -->
            <div class="lg:col-span-8 glass-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-display font-bold text-lg text-navy-900">Daftar Instansi & Tautan Pengumpulan Data (<?= count($instansiList) ?>)</h2>
                        <p class="text-xs text-slate-500">Klik tombol Edit untuk mengisi/mengubah URL Google Sheets, Form, Drive, atau status instansi.</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs sm:text-sm">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="py-3 px-4">No</th>
                                <th class="py-3 px-4">Instansi</th>
                                <th class="py-3 px-4">Link Pengumpulan Data</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($instansiList as $inst): ?>
                                <?php $hasUrl = !empty(trim((string) $inst['collection_url'])); ?>
                                <tr class="hover:bg-slate-50/80">
                                    <td class="py-3 px-4 font-bold text-slate-400"><?= (int) $inst['nomor_urut'] ?></td>
                                    <td class="py-3 px-4">
                                        <span class="inline-block px-2 py-0.5 rounded bg-navy-900 text-white text-[10px] font-bold mb-1">
                                            <?= e($inst['kode_instansi']) ?>
                                        </span>
                                        <div class="font-semibold text-navy-900 leading-snug"><?= e($inst['nama_instansi']) ?></div>
                                    </td>
                                    <td class="py-3 px-4 max-w-[220px]">
                                        <?php if ($hasUrl): ?>
                                            <a href="<?= e($inst['collection_url']) ?>" target="_blank" rel="noopener noreferrer"
                                               class="text-blue-700 hover:underline truncate block text-xs font-medium" title="<?= e($inst['collection_url']) ?>">
                                                <?= e($inst['collection_url']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-amber-700 text-xs font-semibold">Link belum tersedia</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="py-3 px-4">
                                        <span class="status-badge <?= status_badge_class($inst['status_pengumpulan']) ?>">
                                            <?= e($inst['status_pengumpulan']) ?>
                                        </span>
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <a href="<?= e(url('modules/admin/index.php?tab=instansi&edit_id=' . (int) $inst['id'])) ?>"
                                           class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-xs font-semibold">
                                            <i data-lucide="pencil" class="w-3.5 h-3.5"></i> Edit
                                        </a>
                                        <form method="POST" action="" class="inline" onsubmit="return confirm('Hapus instansi <?= e(addslashes($inst['kode_instansi'])) ?>? Semua dokumen terkait akan ikut terhapus.')">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="admin_action" value="delete_instansi">
                                            <input type="hidden" name="instansi_id" value="<?= (int) $inst['id'] ?>">
                                            <button type="submit" class="inline-flex items-center p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700" title="Hapus">
                                                <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <!-- ===================================================================== -->
    <!-- TAB B: MANAJEMEN DOKUMEN                                              -->
    <!-- ===================================================================== -->
    <?php elseif ($tab === 'dokumen'): ?>
        <div class="space-y-6">
            <!-- B1. Dokumen Data DDA 2026 -->
            <div class="glass-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                    <div>
                        <h2 class="font-display font-bold text-lg text-navy-900">Dokumen Data DDA 2026 (<?= count($dataDocs) ?>)</h2>
                        <p class="text-xs text-slate-500">Periksa, unduh, ubah status verifikasi, atau berikan catatan perbaikan.</p>
                    </div>
                </div>
                <?php if (empty($dataDocs)): ?>
                    <div class="p-8 text-center text-sm text-slate-500">Belum ada dokumen data DDA 2026 yang diunggah.</div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($dataDocs as $doc): ?>
                            <div class="p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <span class="px-2 py-0.5 rounded bg-navy-900 text-white text-[10px] font-bold"><?= e($doc['kode_instansi']) ?></span>
                                        <span class="px-2 py-0.5 rounded bg-blue-50 text-blue-700 text-[10px] font-bold uppercase">.<?= e($doc['file_ext']) ?></span>
                                        <span class="status-badge <?= status_badge_class($doc['status_verifikasi']) ?>"><?= e($doc['status_verifikasi']) ?></span>
                                    </div>
                                    <div class="font-bold text-sm text-navy-900"><?= e($doc['nama_dokumen']) ?></div>
                                    <div class="text-xs text-slate-500">
                                        <?= e($doc['original_filename']) ?> (<?= e(format_bytes((int) $doc['file_size'])) ?>) · <?= e(format_date_id($doc['created_at'], true)) ?>
                                    </div>
                                </div>

                                <form method="POST" action="" class="flex flex-wrap items-center gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="admin_action" value="verify_data_doc">
                                    <input type="hidden" name="doc_id" value="<?= (int) $doc['id'] ?>">
                                    <select name="status_verifikasi" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-white">
                                        <?php foreach (STATUS_VERIFIKASI_LIST as $st): ?>
                                            <option value="<?= e($st) ?>" <?= $doc['status_verifikasi'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="catatan_perbaikan" value="<?= e($doc['catatan_perbaikan'] ?? '') ?>"
                                           placeholder="Catatan perbaikan..." class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs w-44">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-navy-900 hover:bg-blue-700 text-white text-xs font-semibold">Simpan</button>
                                    <a href="<?= e(url('modules/upload_data/handler.php?action=download&id=' . (int) $doc['id'])) ?>"
                                       class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold">Unduh</a>
                                </form>

                                <form method="POST" action="" onsubmit="return confirm('Hapus dokumen data ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="admin_action" value="delete_data_doc">
                                    <input type="hidden" name="doc_id" value="<?= (int) $doc['id'] ?>">
                                    <button type="submit" class="p-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700" title="Hapus">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- B2. Dokumen Surat Pengantar -->
            <div id="surat-section" class="glass-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 class="font-display font-bold text-lg text-navy-900">Dokumen Surat Pengantar Data Siap Rilis (<?= count($suratDocs) ?>)</h2>
                    <p class="text-xs text-slate-500">Verifikasi surat pengantar resmi yang masuk dari perangkat daerah.</p>
                </div>
                <?php if (empty($suratDocs)): ?>
                    <div class="p-8 text-center text-sm text-slate-500">Belum ada surat pengantar yang diunggah.</div>
                <?php else: ?>
                    <div class="divide-y divide-slate-100">
                        <?php foreach ($suratDocs as $doc): ?>
                            <div class="p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <span class="px-2 py-0.5 rounded bg-navy-900 text-white text-[10px] font-bold"><?= e($doc['kode_instansi']) ?></span>
                                        <span class="status-badge <?= status_badge_class($doc['status_dokumen']) ?>"><?= e($doc['status_dokumen']) ?></span>
                                    </div>
                                    <div class="font-bold text-sm text-navy-900">No. Surat: <?= e($doc['nomor_surat']) ?> (<?= e(format_date_id($doc['tanggal_surat'])) ?>)</div>
                                    <div class="text-xs text-slate-500">
                                        <?= e($doc['original_filename']) ?> · <?= e($doc['nama_instansi']) ?>
                                    </div>
                                </div>

                                <form method="POST" action="" class="flex flex-wrap items-center gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="admin_action" value="verify_surat_doc">
                                    <input type="hidden" name="surat_id" value="<?= (int) $doc['id'] ?>">
                                    <select name="status_dokumen" class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs bg-white">
                                        <?php foreach (STATUS_DOKUMEN_LIST as $st): ?>
                                            <option value="<?= e($st) ?>" <?= $doc['status_dokumen'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="text" name="catatan_perbaikan" value="<?= e($doc['catatan_perbaikan'] ?? '') ?>"
                                           placeholder="Catatan perbaikan..." class="px-2.5 py-1.5 rounded-lg border border-slate-200 text-xs w-44">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-navy-900 hover:bg-blue-700 text-white text-xs font-semibold">Simpan</button>
                                    <a href="<?= e(url('modules/surat_pengantar/handler.php?action=download&id=' . (int) $doc['id'])) ?>"
                                       class="px-3 py-1.5 rounded-lg bg-blue-50 text-blue-700 text-xs font-semibold">Unduh</a>
                                </form>

                                <form method="POST" action="" onsubmit="return confirm('Hapus surat pengantar ini?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="admin_action" value="delete_surat_doc">
                                    <input type="hidden" name="surat_id" value="<?= (int) $doc['id'] ?>">
                                    <button type="submit" class="p-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700" title="Hapus">
                                        <i data-lucide="trash-2" class="w-4 h-4"></i>
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <!-- ===================================================================== -->
    <!-- TAB C: MANAJEMEN MONITORING                                           -->
    <!-- ===================================================================== -->
    <?php elseif ($tab === 'monitoring'): ?>
        <div class="glass-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="font-display font-bold text-lg text-navy-900">Pembaruan Status Monitoring Per Instansi</h2>
                    <p class="text-xs text-slate-500">
                        Kelengkapan: <strong><?= (int) $summary['sudah_mengirim'] ?>/<?= (int) $summary['total_instansi'] ?></strong> mengirim data ·
                        <strong><?= (int) $summary['status_counts']['Lengkap'] ?></strong> berstatus Lengkap.
                    </p>
                </div>
                <a href="<?= e(url('modules/admin/export_excel.php')) ?>"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                    <i data-lucide="file-spreadsheet" class="w-4 h-4"></i> Ekspor Rekap Excel (.xls)
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs sm:text-sm">
                    <thead>
                        <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                            <th class="py-3 px-4">No</th>
                            <th class="py-3 px-4">Instansi</th>
                            <th class="py-3 px-4">Status Pengumpulan & Keterangan</th>
                            <th class="py-3 px-4 text-right">Simpan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($instansiList as $inst): ?>
                            <tr>
                                <td class="py-3 px-4 font-bold text-slate-400"><?= (int) $inst['nomor_urut'] ?></td>
                                <td class="py-3 px-4">
                                    <span class="px-2 py-0.5 rounded bg-navy-900 text-white text-[10px] font-bold"><?= e($inst['kode_instansi']) ?></span>
                                    <div class="font-semibold text-navy-900 mt-1"><?= e($inst['nama_instansi']) ?></div>
                                </td>
                                <form method="POST" action="">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="admin_action" value="update_monitoring_status">
                                    <input type="hidden" name="instansi_id" value="<?= (int) $inst['id'] ?>">
                                    <td class="py-3 px-4">
                                        <div class="flex flex-col sm:flex-row gap-2">
                                            <select name="status_pengumpulan" class="px-3 py-1.5 rounded-lg border border-slate-200 text-xs bg-white">
                                                <?php foreach (STATUS_PENGUMPULAN_LIST as $st): ?>
                                                    <option value="<?= e($st) ?>" <?= $inst['status_pengumpulan'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <input type="text" name="keterangan" value="<?= e($inst['keterangan'] ?? '') ?>"
                                                   placeholder="Keterangan / catatan monitoring..." class="flex-1 px-3 py-1.5 rounded-lg border border-slate-200 text-xs">
                                        </div>
                                    </td>
                                    <td class="py-3 px-4 text-right">
                                        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-navy-900 hover:bg-blue-700 text-white text-xs font-semibold">
                                            Perbarui
                                        </button>
                                    </td>
                                </form>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

    <!-- ===================================================================== -->
    <!-- TAB D: PENGATURAN WEBSITE                                             -->
    <!-- ===================================================================== -->
    <?php elseif ($tab === 'pengaturan'): ?>
        <form method="POST" action="" enctype="multipart/form-data" class="glass-card p-6 sm:p-8 space-y-6">
            <?= csrf_field() ?>
            <input type="hidden" name="admin_action" value="save_settings">

            <div class="border-b border-slate-100 pb-4">
                <h2 class="font-display font-bold text-xl text-navy-900">Pengaturan Identitas, Hero, Kegiatan & Kontak Website</h2>
                <p class="text-xs text-slate-500 mt-1">Perubahan di sini langsung tampil di halaman Beranda (Landing Page) dan Footer portal.</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nama Aplikasi</label>
                    <input type="text" name="app_name" value="<?= e($settings['app_name']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tagline</label>
                    <input type="text" name="tagline" value="<?= e($settings['tagline']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Label Kecil Hero</label>
                    <input type="text" name="hero_label" value="<?= e($settings['hero_label']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Judul Besar Hero</label>
                    <input type="text" name="hero_title" value="<?= e($settings['hero_title']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Subjudul Hero</label>
                    <input type="text" name="hero_subtitle" value="<?= e($settings['hero_subtitle']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Singkat Kegiatan (Hero)</label>
                    <textarea name="hero_description" rows="2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm"><?= e($settings['hero_description']) ?></textarea>
                </div>
            </div>

            <hr class="border-slate-100">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tahun Publikasi</label>
                    <input type="text" name="tahun_publikasi" value="<?= e($settings['tahun_publikasi']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tahun Data</label>
                    <input type="text" name="tahun_data" value="<?= e($settings['tahun_data']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Status Kegiatan (Tampil di Panel Kanan)</label>
                    <input type="text" name="status_kegiatan" list="statusKegiatanPresets" value="<?= e($settings['status_kegiatan']) ?>"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-blue-300 bg-blue-50/40 text-sm font-semibold text-navy-900">
                    <datalist id="statusKegiatanPresets">
                        <option value="Sedang Berlangsung">
                        <option value="Tahap Validasi Data">
                        <option value="Finalisasi Publikasi">
                        <option value="Selesai">
                    </datalist>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Instansi Penyelenggara</label>
                    <input type="text" name="instansi_penyelenggara" value="<?= e($settings['instansi_penyelenggara']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Kegiatan</label>
                    <input type="text" name="jenis_kegiatan" value="<?= e($settings['jenis_kegiatan']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Periode Kegiatan</label>
                    <input type="text" name="periode_kegiatan" value="<?= e($settings['periode_kegiatan']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
            </div>

            <hr class="border-slate-100">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Kontak</label>
                    <input type="text" name="contact_address" value="<?= e($settings['contact_address']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Telepon</label>
                    <input type="text" name="contact_phone" value="<?= e($settings['contact_phone']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Email Resmi</label>
                    <input type="email" name="contact_email" value="<?= e($settings['contact_email']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Website Resmi</label>
                    <input type="url" name="contact_website" value="<?= e($settings['contact_website']) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                </div>
            </div>

            <hr class="border-slate-100">

            <!-- Logo & Visual Hero + Toggles -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                    <div class="flex items-center gap-3">
                        <img src="<?= e(url($settings['logo_path'])) ?>" alt="Logo Saat Ini" class="w-12 h-12 object-contain bg-white rounded-xl p-1 border border-slate-200">
                        <div>
                            <div class="text-xs font-bold text-navy-900">Ubah Logo Portal</div>
                            <div class="text-[11px] text-slate-500">Format: PNG, JPG, WEBP (Maks 5 MB)</div>
                        </div>
                    </div>
                    <input type="file" name="logo_file" accept=".png,.jpg,.jpeg,.webp" class="text-xs w-full">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" name="reset_logo" value="1" class="rounded"> Kembalikan ke Logo BPS Bawaan
                    </label>
                </div>

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-3">
                    <div class="flex items-center gap-3">
                        <img src="<?= e(url($settings['hero_image_path'])) ?>" alt="Visual Hero" class="w-16 h-12 object-cover rounded-xl border border-slate-200">
                        <div>
                            <div class="text-xs font-bold text-navy-900">Ubah Visual Hero Kota Depok</div>
                            <div class="text-[11px] text-slate-500">Format: PNG, JPG, WEBP (Maks 10 MB)</div>
                        </div>
                    </div>
                    <input type="file" name="hero_file" accept=".png,.jpg,.jpeg,.webp" class="text-xs w-full">
                    <label class="inline-flex items-center gap-2 text-xs text-slate-600">
                        <input type="checkbox" name="reset_hero" value="1" class="rounded"> Kembalikan ke Visual Kota Depok Bawaan
                    </label>
                </div>
            </div>

            <div class="flex flex-wrap gap-6 pt-2">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 cursor-pointer">
                    <input type="checkbox" name="show_info_panel" value="1" <?= $settings['show_info_panel'] === '1' ? 'checked' : '' ?> class="w-4 h-4 rounded text-blue-600">
                    Tampilkan Panel Informasi Sisi Kanan di Beranda
                </label>
                <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 cursor-pointer">
                    <input type="checkbox" name="show_carousel" value="1" <?= $settings['show_carousel'] === '1' ? 'checked' : '' ?> class="w-4 h-4 rounded text-blue-600">
                    Tampilkan Carousel Menu Informasi di Beranda
                </label>
            </div>

            <div class="pt-2">
                <button type="submit"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-sm font-semibold shadow-md transition-colors">
                    <i data-lucide="save" class="w-4 h-4"></i> Simpan Pengaturan Website
                </button>
            </div>
        </form>

    <!-- ===================================================================== -->
    <!-- TAB E: KEAMANAN, LOG AKTIVITAS & BACKUP                               -->
    <!-- ===================================================================== -->
    <?php elseif ($tab === 'keamanan'): ?>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-5 space-y-6">
                <form method="POST" action="" class="glass-card p-6 space-y-4">
                    <?= csrf_field() ?>
                    <input type="hidden" name="admin_action" value="change_password">
                    <h2 class="font-display font-bold text-lg text-navy-900">Ubah Password Administrator</h2>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Password Saat Ini</label>
                        <input type="password" name="old_password" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Password Baru (min. 8 karakter)</label>
                        <input type="password" name="new_password" minlength="8" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Konfirmasi Password Baru</label>
                        <input type="password" name="confirm_password" minlength="8" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm">
                    </div>
                    <button type="submit" class="w-full py-2.5 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-sm font-semibold">
                        Perbarui Password
                    </button>
                </form>

                <div class="glass-card p-6 space-y-3">
                    <h2 class="font-display font-bold text-lg text-navy-900">Backup Database Berkala</h2>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        Unduh salinan lengkap basis data <code>portal_dda_2027</code> dalam format file SQL untuk arsip dan pemulihan sistem.
                    </p>
                    <a href="<?= e(url('modules/admin/backup_db.php')) ?>"
                       class="w-full inline-flex items-center justify-center gap-2 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-semibold">
                        <i data-lucide="download" class="w-4 h-4"></i> Unduh Backup Database (.sql)
                    </a>
                </div>
            </div>

            <div class="lg:col-span-7 glass-card overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-100">
                    <h2 class="font-display font-bold text-lg text-navy-900">Catatan Aktivitas Sistem & Administrator (50 Terakhir)</h2>
                </div>
                <div class="divide-y divide-slate-100 max-h-[540px] overflow-y-auto">
                    <?php foreach ($logs as $lg): ?>
                        <div class="px-5 py-3 text-xs flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="px-2 py-0.5 rounded bg-slate-100 text-navy-900 font-bold"><?= e($lg['action']) ?></span>
                                    <span class="font-semibold text-blue-700"><?= e($lg['username'] ?? 'publik') ?></span>
                                </div>
                                <?php if (!empty($lg['details'])): ?>
                                    <p class="text-slate-600 mt-1"><?= e($lg['details']) ?></p>
                                <?php endif; ?>
                            </div>
                            <div class="text-right text-[11px] text-slate-400 shrink-0">
                                <div><?= e(format_date_id($lg['created_at'], true)) ?></div>
                                <div>IP: <?= e($lg['ip_address']) ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
