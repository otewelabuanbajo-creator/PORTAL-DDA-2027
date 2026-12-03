<?php
/**
 * Header & Navigasi Utama PORTAL DDA 2027 - KOTA DEPOK
 * Variabel opsional sebelum include:
 *   $pageTitle (string)
 *   $activeNav (string): beranda | instansi | monitoring | panduan
 *   $isLanding (bool)
 */

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

send_security_headers();

$settings     = $settings ?? get_settings();
$pageTitle    = $pageTitle ?? $settings['app_name'];
$activeNav    = $activeNav ?? 'beranda';
$isLanding    = $isLanding ?? false;
$rootDriveUrl = get_root_drive_url();
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e($settings['app_name']) ?></title>
    <meta name="description" content="<?= e($settings['tagline']) ?>">
    <link rel="icon" type="image/png" href="<?= e(url($settings['logo_path'])) ?>">

    <!-- Fonts: Outfit (Editorial Display) + Plus Jakarta Sans (Clean UI) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        display: ['Outfit', 'sans-serif'],
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                    },
                    colors: {
                        navy: {
                            950: '#071327',
                            900: '#0B1F3A',
                            800: '#132D52',
                        },
                        bps: {
                            blue: '#1D4ED8',
                            sky: '#0284C7',
                            emerald: '#059669',
                            amber: '#D97706',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Lucide Icons & Chart.js -->
    <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

    <!-- Custom Editorial Styles -->
    <link rel="stylesheet" href="<?= e(url('assets/css/app.css')) ?>?v=202707">
</head>
<body class="bg-[#EDF0F5] text-slate-800 font-sans antialiased selection:bg-blue-600 selection:text-white min-h-screen flex flex-col">

<!-- Top Editorial Glass Navbar -->
<header class="<?= $isLanding ? 'sticky top-0 z-40 w-full bg-[#F2F4F8]/80 backdrop-blur-md border-b border-white/60' : 'sticky top-0 z-40 w-full' ?> transition-all duration-300" id="mainHeader">
    <div class="max-w-[1400px] mx-auto px-4 sm:px-6 lg:px-10 <?= $isLanding ? 'py-2.5' : 'pt-3' ?>">
        <nav class="<?= $isLanding ? 'px-1 py-1.5 flex items-center justify-between gap-4' : 'glass-nav rounded-2xl px-4 sm:px-6 py-3 flex items-center justify-between gap-4' ?>">
            <!-- Brand -->
            <a href="<?= e(url('index.php')) ?>" class="flex items-center gap-3 shrink-0 group">
                <div class="w-10 h-10 rounded-xl bg-white shadow-sm border border-slate-200/80 flex items-center justify-center p-1.5 group-hover:scale-105 transition-transform">
                    <img src="<?= e(url($settings['logo_path'])) ?>" alt="Logo BPS Kota Depok" class="w-full h-full object-contain">
                </div>
                <div class="leading-tight">
                    <span class="block text-[10px] font-bold tracking-[0.18em] uppercase text-blue-700">BPS Kota Depok</span>
                    <span class="block font-display font-bold text-sm sm:text-base tracking-tight text-navy-900">PORTAL DDA 2027</span>
                </div>
            </a>

            <!-- Desktop Navigation -->
            <div class="hidden lg:flex items-center gap-1.5">
                <a href="<?= e(url('index.php')) ?>" class="nav-pill <?= $activeNav === 'beranda' ? 'active' : '' ?>">
                    Beranda
                </a>
                <a href="<?= e(url('modules/instansi/index.php')) ?>" class="nav-pill <?= $activeNav === 'instansi' ? 'active' : '' ?>">
                    Daftar Instansi
                </a>
                <a href="<?= e(url('modules/monitoring/index.php')) ?>" class="nav-pill <?= $activeNav === 'monitoring' ? 'active' : '' ?>">
                    Monitoring Upload
                </a>
                <a href="<?= e(url('modules/panduan/index.php')) ?>" class="nav-pill <?= $activeNav === 'panduan' ? 'active' : '' ?>">
                    Panduan
                </a>
            </div>

            <!-- Right Actions -->
            <div class="flex items-center gap-2.5">
                <?php if ($rootDriveUrl !== ''): ?>
                    <a href="<?= e($rootDriveUrl) ?>" target="_blank" rel="noopener noreferrer"
                       class="hidden sm:inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold bg-navy-900 text-white hover:bg-blue-700 transition-colors shadow-sm">
                        <i data-lucide="hard-drive" class="w-4 h-4"></i>
                        <span>Buka Google Drive</span>
                        <i data-lucide="external-link" class="w-3.5 h-3.5 opacity-80"></i>
                    </a>
                <?php else: ?>
                    <a href="<?= e(url('modules/monitoring/index.php')) ?>"
                       class="hidden sm:inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-semibold bg-navy-900 text-white hover:bg-blue-700 transition-colors shadow-sm">
                        <i data-lucide="bar-chart-3" class="w-4 h-4"></i>
                        <span>Monitoring Upload</span>
                    </a>
                <?php endif; ?>

                <!-- Mobile/Tablet Drawer Toggle -->
                <button type="button" id="mobileMenuBtn" aria-label="Buka Menu Navigasi"
                        class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white border border-slate-200 text-slate-700 hover:bg-slate-50 transition-colors">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
            </div>
        </nav>
    </div>

    <!-- Mobile / Tablet Navigation Drawer -->
    <div id="mobileDrawer" class="lg:hidden hidden fixed inset-0 z-50">
        <div class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm" id="mobileDrawerBackdrop"></div>
        <div class="fixed right-0 top-0 bottom-0 w-80 max-w-[85vw] bg-white shadow-2xl p-6 flex flex-col justify-between overflow-y-auto">
            <div>
                <div class="flex items-center justify-between pb-5 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <img src="<?= e(url($settings['logo_path'])) ?>" alt="Logo BPS" class="w-8 h-8 object-contain">
                        <div>
                            <div class="text-[10px] font-bold uppercase tracking-widest text-blue-700">BPS Kota Depok</div>
                            <div class="font-display font-bold text-sm text-navy-900">PORTAL DDA 2027</div>
                        </div>
                    </div>
                    <button type="button" id="mobileDrawerClose" class="p-2 rounded-lg text-slate-500 hover:bg-slate-100">
                        <i data-lucide="x" class="w-5 h-5"></i>
                    </button>
                </div>

                <div class="mt-5 space-y-1.5">
                    <a href="<?= e(url('index.php')) ?>" class="mobile-nav-link <?= $activeNav === 'beranda' ? 'active' : '' ?>">
                        <i data-lucide="home" class="w-4 h-4"></i> Beranda
                    </a>
                    <a href="<?= e(url('modules/instansi/index.php')) ?>" class="mobile-nav-link <?= $activeNav === 'instansi' ? 'active' : '' ?>">
                        <i data-lucide="building-2" class="w-4 h-4"></i> Daftar Instansi
                    </a>
                    <a href="<?= e(url('modules/monitoring/index.php')) ?>" class="mobile-nav-link <?= $activeNav === 'monitoring' ? 'active' : '' ?>">
                        <i data-lucide="bar-chart-3" class="w-4 h-4"></i> Monitoring Upload
                    </a>
                    <a href="<?= e(url('modules/panduan/index.php')) ?>" class="mobile-nav-link <?= $activeNav === 'panduan' ? 'active' : '' ?>">
                        <i data-lucide="book-open-check" class="w-4 h-4"></i> Panduan
                    </a>

                    <?php if ($rootDriveUrl !== ''): ?>
                        <div class="pt-3 mt-3 border-t border-slate-100">
                            <a href="<?= e($rootDriveUrl) ?>" target="_blank" rel="noopener noreferrer" class="mobile-nav-link active justify-between">
                                <span class="inline-flex items-center gap-3">
                                    <i data-lucide="hard-drive" class="w-4 h-4"></i> Google Drive Utama
                                </span>
                                <i data-lucide="external-link" class="w-3.5 h-3.5"></i>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-100 text-xs text-slate-500">
                <p class="font-semibold text-slate-700"><?= e($settings['instansi_penyelenggara']) ?></p>
                <p class="mt-1"><?= e($settings['tagline']) ?></p>
            </div>
        </div>
    </div>
</header>

<main class="flex-1">
