<?php
if (function_exists('auth_is_superadmin') && auth_is_superadmin() && function_exists('auth_is_admin_area') && !auth_is_admin_area()) {
    redirect('admin/boutiques.php');
}

if (!isset($themeAssetsRoot)) {
    $themeAssetsRoot = '';
}
if (!isset($pageTitle)) {
    $pageTitle = APP_NAME;
}
require_once __DIR__ . '/css_version.php';
require_once __DIR__ . '/brand.php';
$pvCourant = null;
$u = function_exists('auth_user') ? auth_user() : null;
try {
    if (function_exists('pv_load') && function_exists('pv_current_id') && pv_current_id()) {
        $pvCourant = pv_load(db());
    }
} catch (Throwable $e) {
    $pvCourant = null;
}
if (!isset($appSidebarNav)) {

    $appSidebarNav = isset($appSidebarActive) && (string)$appSidebarActive !== '';
}
$appSidebarNav = !empty($appSidebarNav);
$wrapClassMerged = trim('wrap ' . (isset($wrapClass) ? (string)$wrapClass : ''));

$sidebarInitials = '';
if ($u && isset($u['nom']) && (string)$u['nom'] !== '') {
    $parts = preg_split('/\s+/u', trim((string)$u['nom']), 4, PREG_SPLIT_NO_EMPTY);
    foreach (array_slice($parts, 0, 2) as $w) {
        $sidebarInitials .= mb_strtoupper(mb_substr($w, 0, 1, 'UTF-8'), 'UTF-8');
    }
}
if ($sidebarInitials === '') {
    $sidebarInitials = '?';
}
?>
<!DOCTYPE html>
<html lang="fr" class="<?= $appSidebarNav ? 'app-has-sidebar' : '' ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?></title>
    <?php require __DIR__ . '/theme_head.php'; ?>
    <link rel="stylesheet" href="<?= h($themeAssetsRoot) ?>assets/css/theme.css?v=<?= h($appCssV) ?>">
    <link rel="stylesheet" href="<?= h($themeAssetsRoot) ?>assets/css/app.css?v=<?= h($appCssV) ?>">
    <link rel="stylesheet" href="<?= h($themeAssetsRoot) ?>assets/css/pos-model.css?v=<?= h($appCssV) ?>">
    <?php if ($appSidebarNav): ?>
    <script>
    (function () {
        try {
            var mobile = window.matchMedia('(max-width: 900px)').matches;
            if (mobile || localStorage.getItem('nexshop_sidebar_hidden') === '1') {
                document.documentElement.classList.add('app-sidebar-hidden');
            }
        } catch (e) {
            if (window.matchMedia('(max-width: 900px)').matches) {
                document.documentElement.classList.add('app-sidebar-hidden');
            }
        }
    })();
    </script>
    <?php endif; ?>
</head>
<?php
$bodyClasses = trim((isset($bodyClass) ? (string)$bodyClass : '') . ' app-shell' . ($appSidebarNav ? ' page-layout-sidebar' : ''));
?>
<body class="<?= h($bodyClasses) ?>">
<?php if ($appSidebarNav): ?>
<div class="app-sidebar-page">
    <div class="app-sidebar-backdrop no-print" id="app_sidebar_backdrop" hidden></div>
    <button type="button" class="app-sidebar-reopen no-print" id="app_sidebar_reopen" title="Afficher le menu latéral" aria-label="Afficher le menu latéral">
        <span class="app-sidebar-reopen-icon" aria-hidden="true">›</span>
        <span class="app-sidebar-reopen-text">Menu</span>
    </button>
    <aside class="app-sidebar no-print" id="app_sidebar" aria-label="Navigation">
        <div class="app-sidebar-head no-print">
            <div class="app-sidebar-brand-wrap">
                <a class="app-sidebar-brand-link" href="<?= ($u && auth_is_admin()) ? 'index.php' : 'vente.php' ?>">
                    <?= brand_logo_img($themeAssetsRoot, 'app-logo app-logo--sidebar') ?>
                </a>
                <p class="app-sidebar-tagline">Facturez simplement</p>
            </div>
            <details class="app-sidebar-menu">
                <summary class="app-sidebar-menu-trigger" aria-label="Options du menu latéral">
                    <span class="app-sidebar-menu-dots" aria-hidden="true">⋮</span>
                </summary>
                <div class="app-sidebar-menu-panel">
                    <button type="button" class="app-sidebar-menu-action js-app-sidebar-collapse">Masquer le panneau</button>
                </div>
            </details>
        </div>
        <nav class="app-sidebar-nav">
            <?php
            $appNavSidebar = true;
            require __DIR__ . '/app_nav_links.php';
            ?>
        </nav>
        <div class="app-sidebar-spacer" aria-hidden="true"></div>
        <div class="app-sidebar-foot">
            <div class="app-sidebar-foot-quick">
                <a class="app-sidebar-foot-quick-link" href="vente.php">Caisse</a>
                <?php if ($u && auth_is_admin()): ?>
                    <a class="app-sidebar-foot-quick-link" href="index.php">Menu</a>
                <?php endif; ?>
            </div>
            <?php if ($u): ?>
                <div class="app-sidebar-profile">
                    <div class="app-sidebar-avatar" aria-hidden="true"><?= h($sidebarInitials) ?></div>
                    <div class="app-sidebar-profile-text">
                        <span class="app-sidebar-profile-name"><?= h((string)$u['nom']) ?></span>
                        <?php if ($pvCourant): ?>
                        <span class="app-sidebar-profile-pv" title="Point de vente courant"><?= h((string)$pvCourant['nom']) ?></span>
                        <?php endif; ?>
                        <span class="app-sidebar-profile-row">
                            <span class="app-sidebar-profile-role"><?= $u['role'] === 'admin' ? 'Administrateur' : 'Vendeur' ?></span>
                            <span class="app-sidebar-profile-sep">·</span>
                            <a class="app-sidebar-profile-logout" href="logout.php">Déconnexion</a>
                        </span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </aside>
    <div class="app-sidebar-content">
        <header class="site-header site-header--in-sidebar-layout site-header--app site-header--pos">
            <div class="site-header-inner">
                <button type="button" class="app-header-menu-toggle no-print" id="app_header_menu_toggle" aria-controls="app_sidebar" aria-expanded="false" aria-label="Ouvrir le menu">
                    <span class="app-header-menu-dots" aria-hidden="true">⋮</span>
                </button>
                <form class="site-header-search no-print" method="get" action="<?= (isset($appSidebarActive) && $appSidebarActive === 'vente') ? 'vente.php' : 'produits.php' ?>" role="search" id="site_header_search_form">
                    <input type="search" name="q" id="site_header_search_q" value="<?= isset($prefix) ? h((string)$prefix) : '' ?>" placeholder="Rechercher un produit…" aria-label="Rechercher un produit">
                    <span class="site-header-search-hint" aria-hidden="true">F3</span>
                </form>
                <div class="site-header-datetime no-print" id="site_header_datetime" aria-live="polite">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                    <span class="site-header-datetime-text"></span>
                </div>
                <?php if ($pvCourant): ?>
                <div class="site-header-pv no-print" title="Point de vente">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-4.5 0H21M3.75 21V9.568c0-.535.353-1.004.86-1.16l7.5-2.31a1.125 1.125 0 01.64 0l7.5 2.31a1.2 1.2 0 01.86 1.16V21M3.75 21H9"/>
                    </svg>
                    <span class="site-header-pv-text">
                        <span class="site-header-pv-label">Point de vente</span>
                        <span class="site-header-pv-name"><?= h((string)$pvCourant['nom']) ?></span>
                    </span>
                    <?php if (!empty($pvCourant['code'])): ?>
                    <span class="site-header-pv-code"><?= h((string)$pvCourant['code']) ?></span>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if ($u): ?>
                    <div class="site-header-actions no-print">
                        <?php require __DIR__ . '/theme_toggle.php'; ?>
                        <div class="site-header-user-card">
                            <span class="site-header-avatar" aria-hidden="true"><?= h($sidebarInitials) ?></span>
                            <span class="site-header-user-text">
                                <span class="site-header-user-name"><?= h((string)$u['nom']) ?></span>
                                <span class="site-header-user-role"><?= $u['role'] === 'admin' ? 'Administrateur' : 'Vendeur' ?><?php if ($pvCourant): ?> · <?= h((string)$pvCourant['nom']) ?><?php endif; ?></span>
                            </span>
                        </div>
                        <?php if (!(isset($appSidebarActive) && $appSidebarActive === 'vente')): ?>
                        <a href="vente.php" class="site-header-cta">Caisse <span aria-hidden="true">→</span></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </header>
        <script>
        (function () {
            var el = document.querySelector('#site_header_datetime .site-header-datetime-text');
            if (!el) return;
            var days = ['Dimanche','Lundi','Mardi','Mercredi','Jeudi','Vendredi','Samedi'];
            var months = ['janvier','février','mars','avril','mai','juin','juillet','août','septembre','octobre','novembre','décembre'];
            function pad(n){ return n < 10 ? '0' + n : '' + n; }
            function tick(){
                var d = new Date();
                el.textContent = days[d.getDay()] + ' ' + d.getDate() + ' ' + months[d.getMonth()] + ' ' + d.getFullYear() + ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes());
            }
            tick();
            setInterval(tick, 30000);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'F3') {
                    e.preventDefault();
                    var venteQ = document.getElementById('vente_search_q');
                    var input = venteQ || document.getElementById('site_header_search_q');
                    if (input) input.focus();
                }
            });
            document.addEventListener('DOMContentLoaded', function () {
                var headerQ = document.getElementById('site_header_search_q');
                var venteQ = document.getElementById('vente_search_q');
                if (headerQ && venteQ) {
                    headerQ.addEventListener('input', function () {
                        venteQ.value = headerQ.value;
                        venteQ.dispatchEvent(new Event('input', { bubbles: true }));
                    });
                }
            });
        })();
        </script>
        <main class="app-main">
<?php else: ?>
    <?php if (empty($layoutHideSiteHeader ?? false)): ?>
    <header class="site-header site-header--fullbleed site-header--app">
        <div class="site-header-inner">
            <a class="site-header-logo" href="<?= ($u && auth_is_admin()) ? 'index.php' : 'vente.php' ?>">
                <?= brand_logo_img($themeAssetsRoot, 'app-logo app-logo--header') ?>
            </a>
            <nav class="nav-links app-nav site-header-nav no-print" aria-label="Navigation principale">
                <?php
                $appNavSidebar = false;
                require __DIR__ . '/app_nav_links.php';
                ?>
            </nav>
            <?php if ($u): ?>
                <div class="site-header-actions no-print">
                    <?php if ($pvCourant): ?>
                        <span class="site-header-text-link site-header-pv-inline" title="Point de vente"><?= h((string)$pvCourant['nom']) ?> (<?= h((string)$pvCourant['code']) ?>)</span>
                    <?php endif; ?>
                    <?php require __DIR__ . '/theme_toggle.php'; ?>
                    <span class="site-header-text-link site-header-user-inline"><?= h($u['nom']) ?></span>
                    <a href="logout.php" class="site-header-text-link">Déconnexion</a>
                    <a href="vente.php" class="site-header-cta">Caisse <span aria-hidden="true">→</span></a>
                </div>
            <?php endif; ?>
        </div>
    </header>
    <?php endif; ?>
<div class="<?= h($wrapClassMerged !== '' ? $wrapClassMerged : 'wrap') ?>">
    <main>
<?php endif; ?>
