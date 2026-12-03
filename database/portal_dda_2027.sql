-- =============================================================================
-- PORTAL DDA 2027 - KOTA DEPOK
-- Database Schema & Initial Seed Script
-- Engine: PostgreSQL
-- Catatan: Buat database "portal_dda_2027" terlebih dahulu (atau jalankan
--          aplikasi agar database dibuat otomatis bila user memiliki izin),
--          lalu jalankan skrip ini di dalam database portal_dda_2027.
-- =============================================================================

-- Fungsi trigger untuk memperbarui kolom updated_at otomatis saat UPDATE
CREATE OR REPLACE FUNCTION set_updated_at()
RETURNS TRIGGER AS $$
BEGIN
    NEW.updated_at = CURRENT_TIMESTAMP;
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- -----------------------------------------------------------------------------
-- 1. Tabel Users (Administrator)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'admin' CHECK (role IN ('admin', 'operator')),
    is_active SMALLINT NOT NULL DEFAULT 1,
    last_login_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

DROP TRIGGER IF EXISTS trg_users_updated_at ON users;
CREATE TRIGGER trg_users_updated_at
    BEFORE UPDATE ON users
    FOR EACH ROW
    EXECUTE FUNCTION set_updated_at();

-- Default Admin Account:
-- Username : admin
-- Password : Admin@Depok2027
INSERT INTO users (username, password_hash, full_name, role, is_active)
VALUES (
    'admin',
    '$2y$10$Kvi1Ld6wj3fBBej31EhB.uNkJES7JcpcI3t6IO6Twouo6kLXUhGC.',
    'Administrator BPS Kota Depok',
    'admin',
    1
)
ON CONFLICT (username) DO UPDATE SET
    full_name = EXCLUDED.full_name;

-- -----------------------------------------------------------------------------
-- 2. Tabel Instansi / Perangkat Daerah (19 Instansi Sumber Data DDA 2027)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS instansi (
    id SERIAL PRIMARY KEY,
    nomor_urut INTEGER NOT NULL,
    kode_instansi VARCHAR(30) NOT NULL UNIQUE,
    nama_instansi VARCHAR(255) NOT NULL,
    ikon VARCHAR(60) NOT NULL DEFAULT 'building-2',
    collection_url VARCHAR(1000) NULL DEFAULT NULL,
    status_pengumpulan VARCHAR(30) NOT NULL DEFAULT 'Belum Mengirim'
        CHECK (status_pengumpulan IN (
            'Belum Mengirim',
            'Sudah Mengirim',
            'Dalam Pemeriksaan',
            'Perlu Perbaikan',
            'Lengkap'
        )),
    keterangan TEXT NULL,
    last_submission_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_instansi_urut ON instansi (nomor_urut);
CREATE INDEX IF NOT EXISTS idx_instansi_status ON instansi (status_pengumpulan);

DROP TRIGGER IF EXISTS trg_instansi_updated_at ON instansi;
CREATE TRIGGER trg_instansi_updated_at
    BEFORE UPDATE ON instansi
    FOR EACH ROW
    EXECUTE FUNCTION set_updated_at();

INSERT INTO instansi (nomor_urut, kode_instansi, nama_instansi, ikon, collection_url, status_pengumpulan, keterangan)
VALUES
    (1,  'DPRD',            'Dewan Perwakilan Rakyat Daerah (DPRD) Kota Depok', 'landmark',       NULL, 'Belum Mengirim', NULL),
    (2,  'BKPSDM',          'Badan Kepegawaian dan Pengembangan Sumber Daya Manusia', 'users',      NULL, 'Belum Mengirim', NULL),
    (3,  'BKD',             'Badan Keuangan Daerah', 'wallet',                                      NULL, 'Belum Mengirim', NULL),
    (4,  'DISDUKCAPIL',     'Dinas Kependudukan dan Pencatatan Sipil', 'id-card',                   NULL, 'Belum Mengirim', NULL),
    (5,  'DISNAKER',        'Dinas Tenaga Kerja', 'briefcase',                                      NULL, 'Belum Mengirim', NULL),
    (6,  'UNIV. JAYABAYA',  'Universitas Jayabaya', 'graduation-cap',                               NULL, 'Belum Mengirim', NULL),
    (7,  'UNIV. INDONESIA', 'Universitas Indonesia', 'graduation-cap',                              NULL, 'Belum Mengirim', NULL),
    (8,  'PNJ',             'Politeknik Negeri Jakarta', 'book-open',                               NULL, 'Belum Mengirim', NULL),
    (9,  'DINKES',          'Dinas Kesehatan', 'heart-pulse',                                       NULL, 'Belum Mengirim', NULL),
    (10, 'DP3AP2KB',        'Dinas Pemberdayaan Perempuan dan Perlindungan Anak, Pengendalian Penduduk dan Keluarga Berencana', 'baby', NULL, 'Belum Mengirim', NULL),
    (11, 'DINSOS',          'Dinas Sosial', 'hand-helping',                                         NULL, 'Belum Mengirim', NULL),
    (12, 'POLRES',          'Kepolisian Resor (Polres) Metro Depok', 'shield-check',                NULL, 'Belum Mengirim', NULL),
    (13, 'DKP3',            'Dinas Ketahanan Pangan, Pertanian dan Perikanan', 'sprout',            NULL, 'Belum Mengirim', NULL),
    (14, 'PLN',             'PT Perusahaan Listrik Negara (Persero)', 'zap',                        NULL, 'Belum Mengirim', NULL),
    (15, 'PDAM',            'Perusahaan Daerah Air Minum (PT Tirta Asasta Depok)', 'droplets',      NULL, 'Belum Mengirim', NULL),
    (16, 'DISDAGIN',        'Dinas Perdagangan dan Perindustrian', 'factory',                       NULL, 'Belum Mengirim', NULL),
    (17, 'PUPR',            'Dinas Pekerjaan Umum dan Penataan Ruang', 'hard-hat',                  NULL, 'Belum Mengirim', NULL),
    (18, 'DISHUB',          'Dinas Perhubungan', 'bus',                                             NULL, 'Belum Mengirim', NULL),
    (19, 'DKUM',            'Dinas Koperasi dan Usaha Mikro', 'store',                              NULL, 'Belum Mengirim', NULL)
ON CONFLICT (kode_instansi) DO UPDATE SET
    nomor_urut = EXCLUDED.nomor_urut,
    nama_instansi = EXCLUDED.nama_instansi,
    ikon = EXCLUDED.ikon;

-- -----------------------------------------------------------------------------
-- 3. Tabel Upload Data DDA 2026
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS data_uploads (
    id SERIAL PRIMARY KEY,
    instansi_id INTEGER NOT NULL,
    tahun_data SMALLINT NOT NULL DEFAULT 2026,
    nama_dokumen VARCHAR(255) NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    stored_filename VARCHAR(255) NOT NULL,
    file_ext VARCHAR(20) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    file_size BIGINT NOT NULL,
    keterangan TEXT NULL,
    tanggal_upload DATE NOT NULL,
    status_verifikasi VARCHAR(30) NOT NULL DEFAULT 'Sudah Diupload'
        CHECK (status_verifikasi IN (
            'Sudah Diupload',
            'Dalam Pemeriksaan',
            'Perlu Perbaikan',
            'Lengkap'
        )),
    catatan_perbaikan TEXT NULL,
    uploaded_by_ip VARCHAR(45) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_data_uploads_instansi
        FOREIGN KEY (instansi_id) REFERENCES instansi (id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_data_uploads_instansi ON data_uploads (instansi_id);
CREATE INDEX IF NOT EXISTS idx_data_uploads_status ON data_uploads (status_verifikasi);
CREATE INDEX IF NOT EXISTS idx_data_uploads_tanggal ON data_uploads (tanggal_upload);

DROP TRIGGER IF EXISTS trg_data_uploads_updated_at ON data_uploads;
CREATE TRIGGER trg_data_uploads_updated_at
    BEFORE UPDATE ON data_uploads
    FOR EACH ROW
    EXECUTE FUNCTION set_updated_at();

-- -----------------------------------------------------------------------------
-- 4. Tabel Surat Pengantar Data Siap Rilis
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS surat_pengantar (
    id SERIAL PRIMARY KEY,
    instansi_id INTEGER NOT NULL,
    tahun_data SMALLINT NOT NULL DEFAULT 2026,
    nomor_surat VARCHAR(120) NOT NULL,
    tanggal_surat DATE NOT NULL,
    original_filename VARCHAR(255) NOT NULL,
    stored_filename VARCHAR(255) NOT NULL,
    file_ext VARCHAR(20) NOT NULL,
    mime_type VARCHAR(120) NOT NULL,
    file_size BIGINT NOT NULL,
    keterangan TEXT NULL,
    status_dokumen VARCHAR(30) NOT NULL DEFAULT 'Sudah Diupload'
        CHECK (status_dokumen IN (
            'Belum Diupload',
            'Sudah Diupload',
            'Dalam Pemeriksaan',
            'Perlu Perbaikan',
            'Lengkap'
        )),
    catatan_perbaikan TEXT NULL,
    uploaded_by_ip VARCHAR(45) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_surat_instansi
        FOREIGN KEY (instansi_id) REFERENCES instansi (id)
        ON DELETE CASCADE ON UPDATE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_surat_instansi ON surat_pengantar (instansi_id);
CREATE INDEX IF NOT EXISTS idx_surat_status ON surat_pengantar (status_dokumen);
CREATE INDEX IF NOT EXISTS idx_surat_tanggal ON surat_pengantar (tanggal_surat);

DROP TRIGGER IF EXISTS trg_surat_pengantar_updated_at ON surat_pengantar;
CREATE TRIGGER trg_surat_pengantar_updated_at
    BEFORE UPDATE ON surat_pengantar
    FOR EACH ROW
    EXECUTE FUNCTION set_updated_at();

-- -----------------------------------------------------------------------------
-- 5. Tabel Pengaturan Website
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS website_settings (
    setting_key VARCHAR(80) PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

DROP TRIGGER IF EXISTS trg_website_settings_updated_at ON website_settings;
CREATE TRIGGER trg_website_settings_updated_at
    BEFORE UPDATE ON website_settings
    FOR EACH ROW
    EXECUTE FUNCTION set_updated_at();

INSERT INTO website_settings (setting_key, setting_value) VALUES
    ('app_name',              'PORTAL DDA 2027 – KOTA DEPOK'),
    ('tagline',               'Kolaborasi Data, Mewujudkan Statistik Kota Depok yang Berkualitas'),
    ('logo_path',             'assets/img/logo-bps.png'),
    ('hero_image_path',       'assets/img/depok-hero.jpg'),
    ('hero_label',            'BADAN PUSAT STATISTIK KOTA DEPOK'),
    ('hero_title',            'KOTA DEPOK DALAM ANGKA 2027'),
    ('hero_subtitle',         'Portal Pengumpulan Data dan Koordinasi Perangkat Daerah'),
    ('hero_description',      'Wadah resmi integrasi, pengumpulan, dan validasi data statistik sektoral dari Perangkat Daerah dan Instansi Vertikal di Kota Depok untuk penyusunan publikasi Kota Depok Dalam Angka 2027.'),
    ('tahun_publikasi',       '2027'),
    ('tahun_data',            '2026'),
    ('instansi_penyelenggara','BPS Kota Depok'),
    ('jenis_kegiatan',        'Pengumpulan dan Validasi Data Statistik Sektoral'),
    ('status_kegiatan',       'Sedang Berlangsung'),
    ('periode_kegiatan',      'Desember 2026 – Februari 2027'),
    ('show_carousel',         '1'),
    ('show_info_panel',       '1'),
    ('contact_address',       'Jl. Boulevard Grand Depok City, Kota Depok, Jawa Barat 16413'),
    ('contact_phone',         '(021) 7710370'),
    ('contact_email',         'bps3276@bps.go.id'),
    ('contact_website',       'https://depokkota.bps.go.id')
ON CONFLICT (setting_key) DO UPDATE SET
    setting_value = EXCLUDED.setting_value;

-- -----------------------------------------------------------------------------
-- 6. Tabel Log Aktivitas Administrator & Sistem
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS activity_logs (
    id SERIAL PRIMARY KEY,
    user_id INTEGER NULL DEFAULT NULL,
    username VARCHAR(50) NULL DEFAULT NULL,
    action VARCHAR(100) NOT NULL,
    target_type VARCHAR(50) NULL DEFAULT NULL,
    target_id INTEGER NULL DEFAULT NULL,
    details TEXT NULL,
    ip_address VARCHAR(45) NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS idx_logs_created ON activity_logs (created_at);
CREATE INDEX IF NOT EXISTS idx_logs_action ON activity_logs (action);
