<?php
declare(strict_types=1);

require_once __DIR__ . '/nav_icons.php';

$appNavSidebar = !empty($appNavSidebar);
$na = isset($appSidebarActive) ? (string)$appSidebarActive : '';
$u = function_exists('auth_user') ? auth_user() : null;

if ($appNavSidebar) {
    if ($u && auth_is_admin()) {
        $c = $na === 'menu' ? 'is-active' : '';
        echo nav_link_html('index.php', $c, 'menu', 'Menu');
    } else {
        $c = $na === 'accueil_vente' ? 'is-active' : '';
        echo nav_link_html('vente.php', $c, 'home', 'Accueil vente');
    }
    $c = $na === 'clients' ? 'is-active' : '';
    echo nav_link_html('clients.php', $c, 'clients', 'Clients');
    $c = $na === 'produits' ? 'is-active' : '';
    echo nav_link_html('produits.php', $c, 'produits', 'Articles');
    $c = $na === 'vente' ? 'is-active' : '';
    echo nav_link_html('vente.php', $c, 'vente', 'Vente');
    $c = $na === 'creances' ? 'is-active' : '';
    echo nav_link_html('creances.php', $c, 'creances', 'Créances');
    if ($u && auth_is_vendeur()) {
        $c = $na === 'depenses' ? 'is-active' : '';
        echo nav_link_html('depenses.php', $c, 'depenses', 'Dépenses jour');
    }
    if ($u && auth_is_admin()) {
        $c = $na === 'admin' ? 'is-active app-sidebar-nav-admin' : 'app-sidebar-nav-admin';
        echo nav_link_html('admin/index.php', $c, 'admin', 'Admin');
    }
    return;
}

if ($u && auth_is_admin()) {
    echo nav_link_html('index.php', '', 'menu', 'Menu');
} else {
    echo nav_link_html('vente.php', '', 'home', 'Accueil vente');
}
echo nav_link_html('clients.php', '', 'clients', 'Clients');
echo nav_link_html('produits.php', '', 'produits', 'Articles');
echo nav_link_html('vente.php', '', 'vente', 'Vente');
echo nav_link_html('creances.php', '', 'creances', 'Créances');
if ($u && auth_is_vendeur()) {
    echo nav_link_html('depenses.php', '', 'depenses', 'Dépenses jour');
}
if ($u && auth_is_admin()) {
    echo nav_link_html('admin/index.php', 'app-nav-highlight', 'admin', 'Admin');
}
