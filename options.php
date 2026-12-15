<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/nav_icons.php';
require_once __DIR__ . '/includes/brand.php';

require_login();

if (auth_is_superadmin()) {
    redirect('admin/boutiques.php');
}

$u = auth_user();
$pdo = db();
$pvCourant = null;
try {
    if (function_exists('pv_load') && function_exists('pv_current_id') && pv_current_id()) {
        $pvCourant = pv_load($pdo);
    }
} catch (Throwable $e) {
    $pvCourant = null;
}

$roleLabel = ($u && ($u['role'] ?? '') === 'admin') ? 'Administrateur' : 'Vendeur';
$pvLabel = '';
if ($pvCourant) {
    $pvLabel = (string)$pvCourant['nom'];
    if (!empty($pvCourant['code'])) {
        $pvLabel .= ' (' . (string)$pvCourant['code'] . ')';
    }
}

$pageTitle = 'Options — ' . APP_NAME;
$bodyClass = 'page-options';
$appSidebarNav = false;
$layoutHideSiteHeader = true;
require __DIR__ . '/includes/layout_header.php';
?>

<div class="options-page">
    <div class="options-frame">
        <header class="options-head">
            <div class="options-head-brand">
                <?= brand_logo_img('', 'app-logo app-logo--options') ?>
                <p class="options-head-tag">Facturez simplement</p>
            </div>
            <div class="options-head-tools">
                <?php require __DIR__ . '/includes/theme_toggle.php'; ?>
            </div>
        </header>

        <div class="options-intro">
            <h1>Options</h1>
            <p>
                <?= $u ? h((string)$u['nom']) : '—' ?>
                · <?= h($roleLabel) ?>
                <?php if ($pvLabel !== ''): ?>
                    · <?= h($pvLabel) ?>
                <?php endif; ?>
            </p>
        </div>

        <div class="options-section">
            <h2 class="options-section-title">Modules</h2>
            <div class="grid-menu options-grid">
                <a class="menu-tile menu-tile--clients" href="clients.php">
                    <?= menu_tile_icon_wrap('clients') ?>
                    <span class="menu-tile-body">
                        <strong>Clients</strong>
                        <span class="menu-tile-desc">Annuaire, fiches et historique</span>
                    </span>
                </a>
                <a class="menu-tile menu-tile--produits" href="produits.php">
                    <?= menu_tile_icon_wrap('produits') ?>
                    <span class="menu-tile-body">
                        <strong>Articles</strong>
                        <span class="menu-tile-desc">Stock, tailles et prix</span>
                    </span>
                </a>
                <a class="menu-tile menu-tile--creances" href="creances.php">
                    <?= menu_tile_icon_wrap('creances') ?>
                    <span class="menu-tile-body">
                        <strong>Créances</strong>
                        <span class="menu-tile-desc">Suivi des montants dus</span>
                    </span>
                </a>
                <a class="menu-tile menu-tile--depenses" href="depenses.php">
                    <?= menu_tile_icon_wrap('depenses') ?>
                    <span class="menu-tile-body">
                        <strong>Dépenses</strong>
                        <span class="menu-tile-desc">Dépenses de la journée</span>
                    </span>
                </a>
                <?php if (auth_is_admin()): ?>
                    <a class="menu-tile menu-tile--admin" href="index.php">
                        <?= menu_tile_icon_wrap('menu') ?>
                        <span class="menu-tile-body">
                            <strong>Menu principal</strong>
                            <span class="menu-tile-desc">Vue d’ensemble boutique</span>
                        </span>
                    </a>
                    <a class="menu-tile menu-tile--admin" href="admin/index.php">
                        <?= menu_tile_icon_wrap('admin') ?>
                        <span class="menu-tile-body">
                            <strong>Administration</strong>
                            <span class="menu-tile-desc">Utilisateurs, points, stats</span>
                        </span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <footer class="options-foot">
            <a class="options-btn-caisse" href="vente.php">Retour à la caisse</a>
            <a class="options-btn-logout" href="logout.php">Déconnexion</a>
        </footer>
    </div>
</div>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>
