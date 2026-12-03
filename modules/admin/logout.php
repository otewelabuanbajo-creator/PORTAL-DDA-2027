<?php
/**
 * Logout Administrator
 * PORTAL DDA 2027 - KOTA DEPOK
 */

declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/helpers.php';

init_secure_session();
if (is_admin_logged_in()) {
    log_activity('admin_logout', 'users', (int) $_SESSION['admin_user_id'], 'Logout administrator');
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

header('Location: ' . url('modules/admin/login.php'));
exit;
