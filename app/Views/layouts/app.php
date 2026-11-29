<?php
/**
 * Main application layout — Mantine AppShell & Enterprise SaaS Architecture.
 * Topbar spans 100% full-width at the top, sidebar sits below header.
 *
 * @var string $content
 * @var string $title
 */

use App\Core\View;

$user = auth();

// Sidebar counters. Guarded so a navigation query never breaks the page.
session_start();
$unread = $_SESSION['sidebar_unread'] ?? null;
$openDiscrepancies = $_SESSION['sidebar_open_discrepancies'] ?? null;
$activeBookPeriod = $_SESSION['sidebar_active_book_period'] ?? null;

if ($unread === null) {
    $unread = (new \App\Models\Notification())->unreadCount();
    $_SESSION['sidebar_unread'] = $unread;
}
if ($openDiscrepancies === null) {
    $openDiscrepancies = (new \App\Models\Discrepancy())->openCount();
    $_SESSION['sidebar_open_discrepancies'] = $openDiscrepancies;
}
if ($activeBookPeriod === null) {
    $activeBookPeriod = (new \App\Models\AuditPeriod())->active();
    $_SESSION['sidebar_active_book_period'] = $activeBookPeriod;
}
?>
<!DOCTYPE html>
<html lang="<?= e(current_locale()) ?>" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="color-scheme" content="light dark">
    <meta name="theme-color" content="#228be6">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
    <meta name="sf-base" content="<?= e(rtrim(App\Core\Request::basePath(), '/')) ?>">
    <title><?= e($pageTitle) ?> &middot; <?= e(config('app.name')) ?></title>

    <link rel="icon" type="image/svg+xml" href="<?= asset_v('img/logo.svg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Google+Sans+Flex:wght@400..800&display=swap">
    <!-- Semua CSS digabung & minify untuk performa (1 request) -->
    <link rel="stylesheet" href="<?= asset_v('css/combined.min.css') ?>">
    <style id="progress-controls-layer-fix">
        #main-content .prg-toolbar { position:relative; z-index:20; isolation:isolate; overflow:visible; }
        #main-content .prg-sort,
        #main-content .prg-sort .sf-select { position:relative; z-index:30; }
        #main-content .prg-sort .sf-select-panel { z-index:1000 !important; }
        #main-content .prg-grid { position:relative; z-index:1; }
        #main-content .pg-bar { position:relative; z-index:10; overflow:visible; }
        #main-content .pg-switch { position:relative; z-index:11; }
        @media (max-width:640px) {
            #main-content .prg-toolbar,
            #main-content .prg-sort { z-index:20; }
        }
    </style>
    <style id="progress-pager-fallback">
        .prg-pager { display:flex; align-items:center; justify-content:space-between; gap:1rem; margin-top:1rem; padding:1rem 0; border-top:1px solid var(--border); }
        .prg-pager-summary { color:var(--text-faint); font-size:.82rem; }
        .prg-pager-actions { display:flex; align-items:center; gap:.5rem; }
        .prg-pager-page { color:var(--text-2); font-size:.82rem; font-variant-numeric:tabular-nums; }
        @media (max-width:640px) { .prg-pager { align-items:flex-start; flex-direction:column; } .prg-pager-actions { width:100%; } }
    </style>
    <style id="palette-scan-suggestions">
        .pscan-code-field { position: relative; z-index: 25; flex: 1 1 auto; min-width: 0; display: flex; }
        .pscan-code-field .pscan-code { width: 100%; }
        .pscan-suggestions {
            position: fixed;
            z-index: 1395;
            top: 112px;
            left: calc(var(--sidebar-w, 260px) + 24px);
            right: 24px;
            max-width: 860px;
            max-height: min(62dvh, 520px);
            overflow-y: auto;
            padding: 4px;
            border: 1px solid var(--border);
            border-radius: var(--radius-md);
            background: var(--surface);
            box-shadow: var(--shadow-lg);
        }
        .pscan-suggestions[hidden] { display: none; }
        .pscan-suggestions-list { display: grid; gap: 2px; margin: 0; padding: 0; list-style: none; }
        .pscan-suggestion {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 1px;
            width: 100%;
            min-height: 44px;
            padding: 8px 10px;
            border: 0;
            border-radius: var(--radius-sm);
            background: transparent;
            color: var(--text);
            font: inherit;
            text-align: left;
            cursor: pointer;
        }
        .pscan-suggestion:hover, .pscan-suggestion.is-active,
        .pscan-suggestion:focus-visible { background: var(--surface-2); }
        .pscan-suggestion-code { font-family: var(--font-mono); font-size: .82rem; font-weight: 750; color: var(--brand-ink); }
        .pscan-suggestion-meta { min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .72rem; color: var(--text-faint); }
        .pscan-suggestions-empty { padding: 9px 10px; color: var(--text-faint); font-size: .76rem; }
        @media (max-width: 1023px) { .pscan-suggestions { left: 16px; right: 16px; max-width: none; } }
        @media (max-width: 640px) { .pscan-suggestions { top: max(64px, env(safe-area-inset-top)); left: max(8px, env(safe-area-inset-left)); right: max(8px, env(safe-area-inset-right)); max-height: calc(100dvh - 88px); border-radius: var(--radius-md); } }
        /* Suggestion dropdown must not be clipped by the scrollable modal card. */
        .pscan { padding: max(.5rem, env(safe-area-inset-top)) max(.5rem, env(safe-area-inset-right)) max(.5rem, env(safe-area-inset-bottom)) max(.5rem, env(safe-area-inset-left)); }
        .pscan-card { width: min(720px, calc(100vw - 1rem)); max-width: none; max-height: calc(100dvh - 1rem); overflow: visible; }
        .pscan-body { max-height: calc(100dvh - 7rem); overflow-y: auto; overflow-x: visible; }
        .pscan-scanrow { position: relative; align-items: flex-start; flex-wrap: wrap; }
        .pscan-code-field { min-width: min(260px, 100%); }
        /* Fullscreen result sheet: never clip long suggestions inside the scan card. */
        .pscan-suggestions {
            position: fixed;
            z-index: 500;
            top: 6.5rem;
            right: 1.5rem;
            bottom: 1rem;
            left: calc(var(--sidebar-w) + 1.5rem);
            max-height: none;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: .5rem;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg), 0 16px 40px rgb(15 23 42 / 18%);
        }
        .pscan-suggestions-list { width: min(760px, 100%); margin: 0; text-align: left; }
        html.sidebar-collapsed .pscan-suggestions,
        html.is-sidebar-collapsed .pscan-suggestions { left: calc(var(--sidebar-collapsed-w) + 1.5rem); }
        .pscan-suggestion { min-height: 52px; padding: 10px 12px; text-align: left; justify-items: start; align-content: center; }
        .pscan-suggestion-code, .pscan-suggestion-meta { display: block; width: 100%; text-align: left; }
        .pscan-suggestion-code { font-size: .9rem; letter-spacing: .01em; }
        .pscan-suggestion-meta { font-size: .78rem; }
        .pscan-suggestion-meta { white-space: normal; overflow: visible; text-overflow: clip; line-height: 1.35; }
        @media (max-width: 520px) {
            .pscan { align-items: start; }
            .pscan-suggestions { left: .5rem; right: .5rem; top: 5.5rem; bottom: .5rem; }
            .pscan-card { width: calc(100vw - 1rem); border-radius: var(--radius-md); }
            .pscan-body { max-height: calc(100dvh - 5rem); padding: .75rem; }
            .pscan-scanrow { gap: .4rem; }
            .pscan-code-field { flex: 1 1 100%; min-width: 100%; }
            .pscan-suggestions { max-height: min(34dvh, 240px); }
            .pscan-suggestion { padding-inline: 9px; }
        }
    </style>
    <script>try{var __v=localStorage.getItem('sf:viewmode'),__q=new URLSearchParams(location.search).get('view');if(__q==='cards'||__q==='table'||__q==='auto')__v=__q;if(__v==='cards'||__v==='table')document.documentElement.setAttribute('data-view',__v);}catch(e){}</script>
    <?= $headExtra ?? '' ?>

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('sf-theme');
                // Default theme = LIGHT. Dark hanya bila user memilihnya sendiri.
                if (saved === 'dark') {
                    document.documentElement.setAttribute('data-theme', 'dark');
                } else {
                    document.documentElement.setAttribute('data-theme', 'light');
                }
                // Persistent collapsed desktop rail
                if (window.innerWidth >= 1024 && localStorage.getItem('stockforge-sidebar') === 'collapsed') {
                    document.documentElement.classList.add('sidebar-collapsed');
                }
            } catch (e) {}
        })();
    </script>
</head>
<body
    data-user-role="<?= e((string) \App\Core\Auth::role()) ?>"
    data-user-id="<?= (int) \App\Core\Auth::id() ?>"
    data-can-see-qty="<?= can_see_stock_qty() ? '1' : '0' ?>"
    data-pic-groups="<?= e(implode(',', array_map('intval', $picGroups ?? []))) ?>"
    data-active-group="<?= isset($activeGroup) && $activeGroup !== null ? (int) $activeGroup : '' ?>"
    data-group-pending="<?= (int) ($groupPending ?? 0) ?>"
    data-base-url="<?= e(\App\Core\Request::basePath()) ?>">

    <a class="sf-skip-link" href="#main-content">Lewati ke konten utama</a>

    <!-- Layer 0: ambient Aurora Glass + wave (dekoratif, tidak diakses AT) -->
    <div class="sf-aurora" aria-hidden="true">
        <span class="sf-aurora-blob b1"></span><span class="sf-aurora-blob b2"></span>
        <span class="sf-aurora-blob b3"></span><span class="sf-aurora-blob b4"></span>
        <svg class="sf-aurora-waves" viewBox="0 0 1440 320" preserveAspectRatio="none" aria-hidden="true" focusable="false">
            <path class="sf-w3" d="M0,250 C240,206 480,290 720,254 C960,218 1200,268 1440,232 L1440,320 L0,320 Z"/>
            <path class="sf-w2" d="M0,272 C260,236 520,300 780,266 C1040,232 1220,286 1440,252 L1440,320 L0,320 Z"/>
            <path class="sf-w1" d="M0,292 C240,268 500,314 760,290 C1020,266 1220,306 1440,282 L1440,320 L0,320 Z"/>
        </svg>
    </div>
    <div class="app-shell">
        <?= View::partial('partials/topbar', [
            'user'              => $user,
            'title'             => $pageTitle,
            'subtitle'          => $subtitle ?? (string) config('app.tagline'),
            'unread'            => $unread,
            'activeBookPeriod'  => $activeBookPeriod,
        ]) ?>

        <div class="app-body">
            <?= View::partial('partials/sidebar', [
                'user'              => $user,
                'unread'            => $unread,
                'openDiscrepancies' => $openDiscrepancies,
                'activeBookPeriod'  => $activeBookPeriod,
            ]) ?>

            <div class="sidebar-backdrop" data-sidebar-backdrop></div>

            <div class="main">
                <main class="content" id="main-content" tabindex="-1">
                    <?= View::partial('partials/flash') ?>
                    <?php
                    $__bp = $activeBookPeriod ?? null;
                    $__isReadOnly = $__bp !== null && (($__bp['status'] ?? 'open') === 'closed' || ! empty($__bp['is_archive_view']));
                    if ($__isReadOnly):
                        $__bpMonths = ['01'=>'Januari','02'=>'Februari','03'=>'Maret','04'=>'April','05'=>'Mei','06'=>'Juni',
                                       '07'=>'Juli','08'=>'Agustus','09'=>'September','10'=>'Oktober','11'=>'November','12'=>'Desember'];
                        $__bpParts = explode('-', (string) ($__bp['audit_month'] ?? ''));
                        $__bpLabel = trim(($__bpMonths[$__bpParts[1] ?? ''] ?? ($__bp['audit_month'] ?? '')) . ' ' . ($__bpParts[0] ?? ''));
                    ?>
                    <div class="sf-archive-banner">
                        <div>
                            <span class="sf-archive-icon" aria-hidden="true"><?= icon('lock') ?></span>
                            <div>
                                <strong><?= __('Mode Read-Only') ?>:</strong> <?= __('Anda sedang membuka') ?> <strong>Tahun Buku <?= e($__bpLabel) ?></strong> (<?= __('Periode Ditutup') ?>). <?= __('Seluruh data terkunci dan hanya untuk ditinjau.') ?>
                            </div>
                        </div>
                        <a href="<?= url('tahun-buku/kembali') ?>" class="btn btn-outline btn-xs">
                            <?= icon('corner-up-left') ?> <?= __('Kembali ke Periode Berjalan') ?>
                        </a>
                    </div>
                    <?php endif; ?>

                    <?php
                    $currentPath = trim(App\Core\Request::path(), '/');
                    $pathTitles = [
                        'dashboard'            => __('Dashboard'),
                        'items'                => __('Observer'),
                        'items/create'         => __('Tambah Data STO'),
                        'items/memo'           => __('Marking Memo'),
                        'items/memo_index'     => __('Marking Memo'),
                        'audit'                => __('Audit'),
                        'discrepancies'        => __('Selisih'),
                        'reconciliation'       => __('Rekonsiliasi'),
                        'reconciliation/audit' => __('Audit Rekonsiliasi'),
                        'tahun-buku'           => __('Tahun Buku'),
                        'reports'              => __('Report'),
                        'groups'               => __('Group & Tim'),
                        'master-data'          => __('Data Master'),
                        'warehouses'           => __('Gudang'),
                        'locations'            => __('Lokasi'),
                        'devices'              => __('Device'),
                        'users'                => __('Pengguna'),
                        'employee-ids'         => __('ID Karyawan'),
                        'user-rules'           => __('Aturan Menu'),
                        'activity'             => __('Aktivitas'),
                        'import'               => __('Impor Data'),
                        'exports'              => __('Ekspor Data'),
                        'notifications'        => __('Notifikasi'),
                        'profile'              => __('Profil & Akses'),
                    ];
                    $pageLabel = $pathTitles[$currentPath] ?? ($pageTitle ?? '');
                    if ($currentPath !== '' && $currentPath !== 'dashboard'):
                    ?>
                    <nav class="sf-breadcrumb" aria-label="Breadcrumb">
                        <a href="<?= url('dashboard') ?>" class="sf-bc-link"><?= __('Beranda') ?></a>
                        <span class="sf-bc-sep">/</span>
                        <span class="sf-bc-current"><?= e($pageLabel) ?></span>
                    </nav>
                    <?php endif; ?>

                    <?= $content ?>
                </main>
            </div>
        </div>
    </div>

    <?= View::partial('partials/palette') ?>
    <?= View::partial('partials/menu-rule-modal') ?>

    <script src="<?= asset_v('js/app.js') ?>"></script>
    <script src="<?= asset_v('js/sf-fast-nav.js') ?>" defer></script>
    <script src="<?= asset_v('js/spotlight.js') ?>"></script>
    <script src="<?= asset_v('js/palette-scan.js') ?>"></script>
    <script src="<?= asset_v('js/sf-ui.js') ?>"></script>
    <script src="<?= asset_v('js/notif-popup.js') ?>"></script>
    <script src="<?= asset_v('js/wh-modal.js') ?>"></script>
    <script src="<?= asset_v('js/sf-mat.js') ?>"></script>
    <script src="<?= asset_v('js/sf-motion.js') ?>" defer></script>
    <script src="<?= asset_v('js/sf-motion-x.js') ?>" defer></script>
    <script src="<?= asset_v('js/money-fit.js') ?>" defer></script>
    <script src="<?= asset_v('js/table-colmgr.js') ?>"></script>
    <script src="<?= asset_v('js/sf-viewmode.js') ?>" defer></script>
    <script src="<?= asset_v('js/sf-scrollkeep.js') ?>" defer></script>
    <!-- Expand/collapse + detail baris untuk semua tabel data -->
    <script src="<?= asset_v('js/sf-tables-expand.js') ?>" defer></script>
    <!-- Muat ulang Informasi/notifikasi di tempat (tanpa logout) -->
    <script src="<?= asset_v('js/info-refresh.js') ?>" defer></script>
    <?= $bodyExtra ?? '' ?>
</body>
</html>
