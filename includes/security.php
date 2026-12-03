<?php
/**
 * Modul Keamanan Aplikasi: Security Headers, XSS Escaping, & Validasi Tautan Eksternal
 * PORTAL DDA 2027 - KOTA DEPOK (Tanpa Database & Tanpa Autentikasi Pengguna)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

/**
 * Mengirim header keamanan HTTP dasar.
 */
function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-XSS-Protection: 1; mode=block');
}

/**
 * Escape output HTML untuk mencegah XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Validasi URL eksternal (hanya mengizinkan http:// atau https://).
 * Mengembalikan URL valid atau string kosong bila tidak valid / kosong.
 */
function validate_external_url(?string $url): string
{
    $url = trim((string) $url);
    if ($url === '') {
        return '';
    }
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return '';
    }
    $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
    if (!in_array($scheme, ['http', 'https'], true)) {
        return '';
    }
    return $url;
}
