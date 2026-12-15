<?php
declare(strict_types=1);

if (!isset($adminShellNav)) {
    $adminShellNav = 'dashboard';
}
if (!isset($adminShellHeading)) {
    $adminShellHeading = 'Tableau de bord';
}
if (!isset($pageTitle)) {
    $pageTitle = 'Administration — ' . APP_NAME;
}
if (!isset($themeAssetsRoot)) {
    $themeAssetsRoot = '../';
}

require_once dirname(__DIR__, 2) . '/includes/css_version.php';
require_once dirname(__DIR__, 2) . '/includes/brand.php';
$adminCssPath = dirname(__DIR__, 2) . '/assets/css/admin_dashboard.css';
$adminCssV = is_file($adminCssPath) ? (string)filemtime($adminCssPath) : '1';

$u = function_exists('auth_user') ? auth_user() : null;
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

$isSuperShell = $u !== null && (($u['role'] ?? '') === 'superadmin');
$adminRoleLabel = $isSuperShell ? 'Super administrateur' : 'Administrateur';
$boutiqueTitreShell = function_exists('auth_boutique_titre') ? auth_boutique_titre() : '';
$notifUnreadShell = 0;
$notifRecentShell = [];
$bidShell = function_exists('auth_boutique_id') ? auth_boutique_id() : null;
if (!$isSuperShell && $bidShell !== null && $bidShell > 0 && function_exists('notifications_unread_count')) {
    try {
        $pdoShell = db();
        $notifUnreadShell = notifications_unread_count($pdoShell, $bidShell);
        $notifRecentShell = notifications_list_recent($pdoShell, $bidShell, 8);
    } catch (Throwable $e) {
        $notifUnreadShell = 0;
        $notifRecentShell = [];
    }
}

$nav = static function (string $id, string $href, string $label, string $svgInner) use ($adminShellNav): void {
    $active = $adminShellNav === $id ? 'is-active' : '';
    echo '<a class="' . h($active) . '" href="' . h($href) . '">';
    echo '<span class="admin-sidebar-nav-icon" aria-hidden="true"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">' . $svgInner . '</svg></span>';
    echo '<span>' . h($label) . '</span></a>';
};

?><!DOCTYPE html>
<html lang="fr" class="admin-has-sidebar">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?></title>
    <?php require dirname(__DIR__, 2) . '/includes/theme_head.php'; ?>
    <link rel="stylesheet" href="<?= h($themeAssetsRoot) ?>assets/css/theme.css?v=<?= h($appCssV) ?>">
    <link rel="stylesheet" href="<?= h($themeAssetsRoot) ?>assets/css/app.css?v=<?= h($appCssV) ?>">
    <link rel="stylesheet" href="<?= h($themeAssetsRoot) ?>assets/css/admin_dashboard.css?v=<?= h($adminCssV) ?>">
    <link rel="stylesheet" href="<?= h($themeAssetsRoot) ?>assets/css/pos-model.css?v=<?= h($appCssV) ?>">
</head>
<body class="admin-app-body app-shell">
<div class="admin-app">
    <div class="admin-sidebar-backdrop no-print" id="admin_sidebar_backdrop" hidden></div>
    <aside class="admin-sidebar no-print" id="admin_sidebar" aria-label="Navigation administration">
        <div class="admin-sidebar-brand">
            <a class="admin-sidebar-brand-link" href="index.php">
                <?= brand_logo_img($themeAssetsRoot, 'app-logo app-logo--admin') ?>
            </a>
        </div>
        <div class="admin-sidebar-user">
            <div class="admin-sidebar-avatar" aria-hidden="true"><?= h($sidebarInitials) ?></div>
            <div class="admin-sidebar-user-text">
                <span class="admin-sidebar-name"><?= $u ? h((string)$u['nom']) : '—' ?></span>
                <span class="admin-sidebar-role"><?= h($adminRoleLabel) ?></span>
            </div>
        </div>
        <nav class="admin-sidebar-nav">
            <?php
            if ($isSuperShell) {
                $nav('boutiques', 'boutiques.php', 'Boutiques', '<path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-5.25 0h9m-9-3h9m.75-18v18M6 10.5v10.5m0-10.5h6m-6 0V3.75A.75.75 0 016.75 3h4.5a.75.75 0 01.75.75V10.5"/>');
            } else {
                $nav('dashboard', 'index.php', 'Tableau de bord', '<path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 6a2.25 2.25 0 012.25-2.25H18A2.25 2.25 0 0120.25 6v2.25a2.25 2.25 0 01-2.25 2.25H15.75a2.25 2.25 0 01-2.25-2.25V6zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25a2.25 2.25 0 01-2.25-2.25v-2.25z"/>');
                $nav('historique_point', 'historique_point.php', 'Historique', '<path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v11.25M17.25 3v11.25M3 18.75h18M4.5 21h15M4.5 18.75V6a1.5 1.5 0 011.5-1.5h12A1.5 1.5 0 0119.5 6v12.75"/>');
                $nav('clients', 'clients.php', 'Clients', '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z"/>');
                $nav('produits', 'produits.php', 'Articles', '<path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>');
                $nav('vente', 'vente.php', 'Vente', '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.118 1.243H4.25a1.125 1.125 0 01-1.12-1.263l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>');
                $nav('creances', 'creances.php', 'Créances', '<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.073c1.227.328 2.345-.656 2.345-1.53V6.75a2.25 2.25 0 00-2.25-2.25H4.5a2.25 2.25 0 00-2.25 2.25v12c0 .875 1.118 1.858 2.345 1.53zM18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z"/>');
                $nav('utilisateurs', 'utilisateurs.php', 'Utilisateurs', '<path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>');
                $nav('notifications', 'notifications.php', 'Notifications', '<path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>');
                $nav('parametres', 'parametres.php', 'Paramètres', '<path stroke-linecap="round" stroke-linejoin="round" d="M10.5 6h3m-8.25 0h1.5m6.75 6h4.5m-13.5 0h6m-3.75 6h10.5m-15 0h1.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 6a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm7.5 6a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zm-7.5 6a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/>');
            }
            ?>
        </nav>
        <div class="admin-sidebar-foot">
            <p class="admin-sidebar-version">v<?= h(defined('APP_VERSION') ? (string)APP_VERSION : '1.0') ?></p>
            <a href="../logout.php">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M18 9l3 3m0 0l-3 3m3-3H9"/></svg>
                Déconnexion
            </a>
        </div>
    </aside>
    <div class="admin-main">
        <header class="admin-topbar<?= ($adminShellNav === 'dashboard' && $boutiqueTitreShell !== '') ? ' admin-topbar--with-shop' : '' ?>">
            <div class="admin-topbar-left">
                <button type="button" class="admin-nav-toggle no-print" id="admin_nav_toggle" aria-controls="admin_sidebar" aria-expanded="false" aria-label="Ouvrir le menu">
                    <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/>
                    </svg>
                </button>
                <h1 class="admin-topbar-title"><?= h($adminShellHeading) ?></h1>
                <?php if (!($adminShellNav === 'dashboard' && $boutiqueTitreShell !== '')): ?>
                    <span class="admin-topbar-kicker">
                        <?= $boutiqueTitreShell !== '' ? h($boutiqueTitreShell) : h(APP_NAME) . ' · Admin' ?>
                    </span>
                <?php endif; ?>
            </div>
            <?php if ($adminShellNav === 'dashboard' && $boutiqueTitreShell !== ''): ?>
                <div class="admin-topbar-center">
                    <p class="admin-topbar-shop"><?= h($boutiqueTitreShell) ?></p>
                </div>
            <?php endif; ?>
            <div class="admin-topbar-right">
                <?php if (!$isSuperShell): ?>
                <details class="admin-notif-menu">
                    <summary class="admin-notif-btn" title="Notifications" aria-label="Notifications<?= $notifUnreadShell > 0 ? ' (' . (int)$notifUnreadShell . ' non lues)' : '' ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/>
                        </svg>
                        <?php if ($notifUnreadShell > 0): ?>
                            <span class="admin-notif-badge"><?= $notifUnreadShell > 99 ? '99+' : (int)$notifUnreadShell ?></span>
                        <?php endif; ?>
                    </summary>
                    <div class="admin-notif-panel">
                        <div class="admin-notif-panel-head">
                            <strong>Notifications</strong>
                            <div class="admin-notif-panel-actions">
                                <?php if ($notifUnreadShell > 0): ?>
                                    <form method="post" action="notifications.php">
                                        <input type="hidden" name="action" value="mark_all">
                                        <input type="hidden" name="back" value="<?= h(basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'))) ?>">
                                        <button type="submit" class="admin-notif-linkbtn">Tout lire</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($notifRecentShell !== []): ?>
                                    <form method="post" action="notifications.php" onsubmit="return confirm('Effacer toutes les notifications ?');">
                                        <input type="hidden" name="action" value="clear_all">
                                        <input type="hidden" name="back" value="<?= h(basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'))) ?>">
                                        <button type="submit" class="admin-notif-linkbtn admin-notif-linkbtn--muted">Tout effacer</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if ($notifRecentShell === []): ?>
                            <p class="admin-notif-empty">Aucune notification</p>
                        <?php else: ?>
                            <ul class="admin-notif-list">
                                <?php foreach ($notifRecentShell as $n):
                                    $ts = strtotime((string)$n['created_at']);
                                    $diff = $ts ? max(0, time() - $ts) : 0;
                                    if ($diff < 60) {
                                        $rel = 'À l’instant';
                                    } elseif ($diff < 3600) {
                                        $rel = 'Il y a ' . (int)floor($diff / 60) . ' min';
                                    } elseif ($diff < 86400) {
                                        $rel = 'Il y a ' . (int)floor($diff / 3600) . ' h';
                                    } else {
                                        $rel = $ts ? date('d/m H:i', $ts) : '';
                                    }
                                    $backPage = basename((string)($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
                                    ?>
                                    <li class="admin-notif-item<?= (int)$n['lu'] === 0 ? ' is-unread' : '' ?>">
                                        <div class="admin-notif-item-main">
                                            <div class="admin-notif-item-row">
                                                <strong><?= h((string)$n['titre']) ?></strong>
                                                <small><?= h($rel) ?></small>
                                            </div>
                                            <span><?= h((string)$n['message']) ?></span>
                                        </div>
                                        <div class="admin-notif-actions">
                                            <?php if ((int)$n['lu'] === 0): ?>
                                                <form method="post" action="notifications.php">
                                                    <input type="hidden" name="action" value="mark_read">
                                                    <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                                    <input type="hidden" name="back" value="<?= h($backPage) ?>">
                                                    <button type="submit" class="admin-notif-linkbtn">Lu</button>
                                                </form>
                                            <?php endif; ?>
                                            <form method="post" action="notifications.php">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                                <input type="hidden" name="back" value="<?= h($backPage) ?>">
                                                <button type="submit" class="admin-notif-linkbtn admin-notif-linkbtn--muted">Effacer</button>
                                            </form>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <a class="admin-notif-footer" href="notifications.php">Voir toutes les notifications</a>
                    </div>
                </details>
                <?php endif; ?>
                <?php require dirname(__DIR__, 2) . '/includes/theme_toggle.php'; ?>
                <div class="admin-topbar-user">
                    <div class="admin-topbar-avatar" aria-hidden="true"><?= h($sidebarInitials) ?></div>
                    <div class="admin-topbar-meta">
                        <strong><?= $u ? h((string)$u['nom']) : '—' ?></strong>
                        <span><?= h($adminRoleLabel) ?></span>
                    </div>
                </div>
            </div>
        </header>
        <main class="admin-content">
