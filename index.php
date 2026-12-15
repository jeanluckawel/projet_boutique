<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/nav_icons.php';

require_login();

if (auth_is_superadmin()) {
    redirect('admin/boutiques.php');
}

if (auth_is_vendeur()) {
    redirect('vente.php');
}

$pageTitle = 'Menu — ' . APP_NAME;
$appSidebarActive = 'menu';
require __DIR__ . '/includes/layout_header.php';

$m = flash('ok');
if ($m) {
    echo '<p class="msg-ok">' . h($m) . '</p>';
}
$e = flash('err');
if ($e) {
    echo '<p class="msg-err">' . h($e) . '</p>';
}
?>

<div class="page-intro">
    <h2>Menu principal</h2>
    <p>Choisissez un module — chaque tuile ouvre directement la section correspondante.</p>
</div>

<div class="grid-menu">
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
    <a class="menu-tile menu-tile--vente" href="vente.php">
        <?= menu_tile_icon_wrap('vente') ?>
        <span class="menu-tile-body">
            <strong>Vente</strong>
            <span class="menu-tile-desc">Caisse et panier</span>
        </span>
    </a>
    <a class="menu-tile menu-tile--creances" href="creances.php">
        <?= menu_tile_icon_wrap('creances') ?>
        <span class="menu-tile-body">
            <strong>Créances</strong>
            <span class="menu-tile-desc">Suivi des montants dus</span>
        </span>
    </a>
    <?php if (auth_is_admin()): ?>
        <a class="menu-tile menu-tile--admin" href="admin/index.php">
            <?= menu_tile_icon_wrap('admin') ?>
            <span class="menu-tile-body">
                <strong>Administration</strong>
                <span class="menu-tile-desc">Utilisateurs, points de vente, stats</span>
            </span>
        </a>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>
