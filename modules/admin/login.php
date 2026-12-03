<?php
/**
 * Halaman Login Administrator
 * PORTAL DDA 2027 - KOTA DEPOK
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/helpers.php';

init_secure_session();
send_security_headers();

if (is_admin_logged_in()) {
    header('Location: ' . url('modules/admin/index.php'));
    exit;
}

$error = '';
$usernameVal = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_csrf(false);

    // Rate limiting sederhana berbasis session
    $attempts = (int) ($_SESSION['login_attempts'] ?? 0);
    $lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);
    if ($lockedUntil > time()) {
        $wait = $lockedUntil - time();
        $error = 'Terlalu banyak percobaan login gagal. Coba lagi dalam ' . $wait . ' detik.';
    } else {
        $usernameVal = trim((string) ($_POST['username'] ?? ''));
        $password    = (string) ($_POST['password'] ?? '');

        if ($usernameVal === '' || $password === '') {
            $error = 'Username dan password wajib diisi.';
        } else {
            $stmt = db()->prepare('SELECT * FROM users WHERE username = :u AND is_active = 1 LIMIT 1');
            $stmt->execute([':u' => $usernameVal]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);

                $_SESSION['admin_user_id']   = (int) $user['id'];
                $_SESSION['admin_username']  = $user['username'];
                $_SESSION['admin_full_name'] = $user['full_name'];
                $_SESSION['admin_role']      = $user['role'];
                $_SESSION['csrf_token']      = bin2hex(random_bytes(32));

                db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id')->execute([':id' => $user['id']]);
                log_activity('admin_login_success', 'users', (int) $user['id'], 'Login berhasil sebagai ' . $user['username']);

                set_flash('success', 'Selamat datang, ' . $user['full_name'] . '.');
                header('Location: ' . url('modules/admin/index.php'));
                exit;
            }

            $attempts++;
            $_SESSION['login_attempts'] = $attempts;
            if ($attempts >= 5) {
                $_SESSION['login_locked_until'] = time() + 60;
                $_SESSION['login_attempts'] = 0;
            }

            log_activity('admin_login_failed', 'users', null, 'Gagal login username: ' . $usernameVal);
            $error = 'Username atau password tidak sesuai.';
        }
    }
}

$pageTitle = 'Login Administrator';
$activeNav = 'admin';
$settings  = get_settings();

require_once dirname(__DIR__, 2) . '/includes/header.php';
?>

<section class="max-w-md mx-auto px-4 py-12 sm:py-16 fade-in-up">
    <div class="glass-card p-7 sm:p-9">
        <div class="text-center mb-6">
            <div class="w-16 h-16 rounded-2xl bg-white border border-slate-200 shadow-sm p-2.5 mx-auto mb-3 flex items-center justify-center">
                <img src="<?= e(url($settings['logo_path'])) ?>" alt="Logo BPS" class="w-full h-full object-contain">
            </div>
            <span class="text-[11px] font-bold tracking-[0.18em] uppercase text-blue-700">BPS Kota Depok</span>
            <h1 class="font-display font-extrabold text-2xl text-navy-900 mt-1">Login Administrator</h1>
            <p class="text-xs text-slate-500 mt-1">Masuk untuk mengelola instansi, link data, dokumen, monitoring, dan pengaturan portal.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs sm:text-sm font-medium text-rose-700 flex items-center gap-2">
                <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i>
                <span><?= e($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-4">
            <?= csrf_field() ?>

            <div>
                <label for="username" class="block text-xs font-bold text-slate-700 mb-1.5">Username</label>
                <div class="relative">
                    <i data-lucide="user" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="text" id="username" name="username" value="<?= e($usernameVal) ?>" required autofocus
                           placeholder="Masukkan username admin"
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <div>
                <label for="password" class="block text-xs font-bold text-slate-700 mb-1.5">Password</label>
                <div class="relative">
                    <i data-lucide="lock" class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2"></i>
                    <input type="password" id="password" name="password" required
                           placeholder="Masukkan password"
                           class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 bg-white text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
                </div>
            </div>

            <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 py-3 rounded-xl bg-navy-900 hover:bg-blue-700 text-white text-sm font-semibold shadow-md transition-colors">
                <i data-lucide="log-in" class="w-4 h-4"></i>
                <span>Masuk ke Panel Administrator</span>
            </button>
        </form>

        <div class="mt-6 pt-4 border-t border-slate-100 text-center">
            <a href="<?= e(url('index.php')) ?>" class="text-xs font-semibold text-slate-500 hover:text-blue-700 inline-flex items-center gap-1">
                <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Kembali ke Beranda
            </a>
        </div>
    </div>
</section>

<?php require_once dirname(__DIR__, 2) . '/includes/footer.php'; ?>
