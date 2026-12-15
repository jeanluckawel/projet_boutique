<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login();

if (auth_is_superadmin()) {
    redirect('admin/boutiques.php');
}

if (auth_is_admin()) {
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    redirect('admin/vente.php' . ($qs !== '' ? '?' . $qs : ''));
}

$u = auth_user();

pv_require();

$pdo = db();
$bid = auth_boutique_id();
if ($bid === null || $bid < 1) {
    set_flash('err', 'Session invalide. Reconnectez-vous.');
    redirect('login.php');
}
$pvId = (int)pv_current_id();
$closedTodayPoint = function_exists('day_is_closed_for_point') ? day_is_closed_for_point($pdo, $pvId) : false;
$stockPointTotal = 0;
try {
    $stStockTot = $pdo->prepare(
        'SELECT COALESCE(SUM(s.quantite), 0)
         FROM points_vente_stock s
         INNER JOIN produits p ON p.id = s.produit_id AND p.boutique_id = ?
         WHERE s.point_vente_id = ?'
    );
    $stStockTot->execute([$bid, $pvId]);
    $stockPointTotal = (int)$stStockTot->fetchColumn();
} catch (Throwable $e) {
    $stockPointTotal = 0;
}
$noStockOnPoint = !$closedTodayPoint && $stockPointTotal < 1;

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'close_day') {
        if (function_exists('day_close_for_point')) {
            $libs = $_POST['dep_libelle'] ?? [];
            $montants = $_POST['dep_montant'] ?? [];
            $devises = $_POST['dep_devise'] ?? [];
            if (!is_array($libs)) {
                $libs = [];
            }
            if (!is_array($montants)) {
                $montants = [];
            }
            if (!is_array($devises)) {
                $devises = [];
            }
            $items = [];
            $n = max(count($libs), count($montants), count($devises));
            for ($i = 0; $i < $n; $i++) {
                $lib = trim((string)($libs[$i] ?? ''));
                $mnt = (float)str_replace(',', '.', (string)($montants[$i] ?? '0'));
                if ($lib === '' && $mnt <= 0) {
                    continue;
                }
                if ($lib === '' || $mnt <= 0) {
                    set_flash('err', 'Avant clôture, renseignez chaque dépense avec libellé et montant valide.');
                    redirect('vente.php');
                }
                $dev = money_normalize_devise((string)($devises[$i] ?? MONEY_DEVISE_CDF));
                $items[] = [$lib, $mnt, $dev];
            }
            if ($items === []) {
                set_flash('err', 'Ajoutez au moins une dépense avant de clôturer la journée.');
                redirect('vente.php');
            }
            $uidClose = (int)(auth_user()['id'] ?? 0);
            $stDep = $pdo->prepare(
                'INSERT INTO depenses_jour (boutique_id, date_jour, point_vente_id, libelle, montant, devise, utilisateur_id) VALUES (?, CURDATE(), ?, ?, ?, ?, ?)'
            );
            foreach ($items as $it) {
                $stDep->execute([$bid, $pvId, $it[0], $it[1], $it[2], $uidClose > 0 ? $uidClose : null]);
            }
            day_close_for_point($pdo, $pvId, $uidClose);
            $_SESSION['cart'] = [];
            set_flash('ok', 'Journée clôturée pour ce point de vente. Les opérations passent maintenant en suivi admin.');
        }
        redirect('vente.php');
    }

    if ($closedTodayPoint && in_array($action, ['add', 'remove', 'finalize', 'update_price', 'update_line', 'bump_qty'], true)) {
        set_flash('err', 'Journée clôturée pour ce point de vente. Opération bloquée.');
        redirect('vente.php');
    }

    if ($action === 'add') {
        $pid = (int)($_POST['produit_id'] ?? 0);
        $qte = (int)($_POST['qte'] ?? 1);
        if ($qte < 1) {
            $qte = 1;
        }
        if ($pid > 0) {
            $st = $pdo->prepare(
                'SELECT p.*, COALESCE(s.quantite,0) AS stock_actuel FROM produits p
                 LEFT JOIN points_vente_stock s ON s.produit_id = p.id AND s.point_vente_id = ?
                 WHERE p.id = ? AND p.boutique_id = ? AND p.point_vente_id = ?'
            );
            $st->execute([$pvId, $pid, $bid, $pvId]);
            $p = $st->fetch();
            if ($p) {
                $stock = (int)$p['stock_actuel'];
                $existingIdx = null;
                foreach ($_SESSION['cart'] as $i => $line) {
                    if ((int)($line['produit_id'] ?? 0) === $pid) {
                        $existingIdx = $i;
                        break;
                    }
                }

                if ($existingIdx !== null) {
                    $newQte = (int)$_SESSION['cart'][$existingIdx]['qte'] + $qte;
                    if ($newQte > $stock) {
                        set_flash('err', 'Stock insuffisant sur ce point (max. ' . $stock . ').');
                        $retainQ = trim((string)($_POST['retain_q'] ?? ''));
                        $qs = 'sel=' . $pid;
                        if ($retainQ !== '') {
                            $qs .= '&q=' . rawurlencode($retainQ);
                        }
                        redirect('vente.php?' . $qs);
                    }
                    $pu = (float)$_SESSION['cart'][$existingIdx]['pu'];
                    $_SESSION['cart'][$existingIdx]['qte'] = $newQte;
                    $_SESSION['cart'][$existingIdx]['pt'] = round($pu * $newQte, 2);
                } else {
                    if ($qte > $stock) {
                    set_flash('err', 'Quantité supérieure au stock disponible sur ce point.');
                    redirect('vente.php');
                }
                $prixRef = (float)$p['prix_unitaire'];
                    $prixRaw = trim((string)($_POST['prix_unitaire'] ?? ''));
                    $prixSaisie = $prixRaw !== ''
                        ? (float)str_replace(',', '.', preg_replace('/\s+/', '', $prixRaw))
                        : $prixRef;
                if ($prixSaisie <= 0) {
                        $prixSaisie = $prixRef;
                }
                if ($prixSaisie > $prixRef + 0.0001) {
                    set_flash(
                        'err',
                            'Le prix ne peut pas dépasser le prix catalogue (' . number_format($prixRef, 2, ',', ' ') . ').'
                    );
                    redirect('vente.php');
                }
                $pu = round($prixSaisie, 2);
                $taille = (string)$p['taille'];
                $couleur = (string)$p['couleur'];
                $tc = $taille !== '' || $couleur !== '' ? $taille . ', ' . $couleur : '';
                $designation = (string)$p['nom'] . ($tc !== '' ? ' (' . $tc . ')' : '');
                $pt = round($pu * $qte, 2);
                    $prixDev = money_normalize_devise(isset($p['prix_devise']) ? (string)$p['prix_devise'] : MONEY_DEVISE_CDF);
                $_SESSION['cart'][] = [
                    'produit_id' => $pid,
                    'designation' => $designation,
                    'qte' => $qte,
                    'pu' => $pu,
                    'pt' => $pt,
                    'devise' => $prixDev,
                ];
                }
                $retainQ = trim((string)($_POST['retain_q'] ?? ''));
                $qs = 'sel=' . $pid;
                if ($retainQ !== '') {
                    $qs .= '&q=' . rawurlencode($retainQ);
                }
                redirect('vente.php?' . $qs);
            }
        }
        redirect('vente.php');
    }

    if ($action === 'update_price') {
        $pid = (int)($_POST['produit_id'] ?? 0);
        $prixSaisie = (float)str_replace(',', '.', preg_replace('/\s+/', '', (string)($_POST['prix_unitaire'] ?? '')));
        if ($pid > 0 && $prixSaisie > 0) {
            $st = $pdo->prepare(
                'SELECT p.prix_unitaire, COALESCE(p.prix_devise, \'CDF\') AS prix_devise FROM produits p
                 WHERE p.id = ? AND p.boutique_id = ? AND p.point_vente_id = ?'
            );
            $st->execute([$pid, $bid, $pvId]);
            $p = $st->fetch();
            if ($p) {
                $prixRef = (float)$p['prix_unitaire'];
                if ($prixSaisie > $prixRef + 0.0001) {
                    set_flash(
                        'err',
                        'Le prix ne peut pas dépasser le prix catalogue (' . number_format($prixRef, 2, ',', ' ') . ').'
                    );
                } else {
                    foreach ($_SESSION['cart'] as $i => $line) {
                        if ((int)($line['produit_id'] ?? 0) === $pid) {
                            $pu = round($prixSaisie, 2);
                            $_SESSION['cart'][$i]['pu'] = $pu;
                            $_SESSION['cart'][$i]['pt'] = round($pu * (int)$line['qte'], 2);
                            break;
                        }
                    }
                }
            }
        }
        $retainQ = trim((string)($_POST['retain_q'] ?? ''));
        $qs = $pid > 0 ? 'sel=' . $pid : '';
        if ($retainQ !== '') {
            $qs .= ($qs !== '' ? '&' : '') . 'q=' . rawurlencode($retainQ);
        }
        redirect('vente.php' . ($qs !== '' ? '?' . $qs : ''));
    }

    if ($action === 'update_line') {
        $idx = (int)($_POST['index'] ?? -1);
        $retainQ = trim((string)($_POST['retain_q'] ?? ''));
        $qs = $retainQ !== '' ? 'q=' . rawurlencode($retainQ) : '';
        if ($idx >= 0 && isset($_SESSION['cart'][$idx])) {
            $line = $_SESSION['cart'][$idx];
            $pid = (int)($line['produit_id'] ?? 0);
            $st = $pdo->prepare(
                'SELECT p.prix_unitaire, COALESCE(s.quantite,0) AS stock_actuel
                 FROM produits p
                 LEFT JOIN points_vente_stock s ON s.produit_id = p.id AND s.point_vente_id = ?
                 WHERE p.id = ? AND p.boutique_id = ? AND p.point_vente_id = ?'
            );
            $st->execute([$pvId, $pid, $bid, $pvId]);
            $p = $st->fetch();
            if ($p) {
                $prixRef = (float)$p['prix_unitaire'];
                $stock = (int)$p['stock_actuel'];
                $qte = array_key_exists('qte', $_POST) ? (int)$_POST['qte'] : (int)$line['qte'];
                if ($qte < 1) {
                    array_splice($_SESSION['cart'], $idx, 1);
                    redirect('vente.php' . ($qs !== '' ? '?' . $qs : ''));
                }
                if ($qte > $stock) {
                    set_flash('err', 'Stock insuffisant sur ce point (max. ' . $stock . ').');
                    redirect('vente.php' . ($qs !== '' ? '?' . $qs : ''));
                }
                $prixRaw = trim((string)($_POST['prix_unitaire'] ?? ''));
                $pu = $prixRaw !== ''
                    ? (float)str_replace(',', '.', preg_replace('/\s+/', '', $prixRaw))
                    : (float)$line['pu'];
                if ($pu <= 0) {
                    set_flash('err', 'Prix invalide.');
                    redirect('vente.php' . ($qs !== '' ? '?' . $qs : ''));
                }
                if ($pu > $prixRef + 0.0001) {
                    set_flash(
                        'err',
                        'Le prix ne peut pas dépasser le prix catalogue (' . number_format($prixRef, 2, ',', ' ') . ').'
                    );
                    redirect('vente.php' . ($qs !== '' ? '?' . $qs : ''));
                }
                $pu = round($pu, 2);
                $_SESSION['cart'][$idx]['qte'] = $qte;
                $_SESSION['cart'][$idx]['pu'] = $pu;
                $_SESSION['cart'][$idx]['pt'] = round($pu * $qte, 2);
                if ($pid > 0) {
                    $qs = ($qs !== '' ? $qs . '&' : '') . 'sel=' . $pid;
                }
            }
        }
        redirect('vente.php' . ($qs !== '' ? '?' . $qs : ''));
    }

    if ($action === 'bump_qty') {
        $delta = (int)($_POST['delta'] ?? 0);
        $idx = (int)($_POST['index'] ?? -1);
        $retainQ = trim((string)($_POST['retain_q'] ?? ''));
        $qs = $retainQ !== '' ? 'q=' . rawurlencode($retainQ) : '';
        if ($delta !== 0 && $_SESSION['cart'] !== []) {
            if ($idx < 0 || !isset($_SESSION['cart'][$idx])) {
                $idx = count($_SESSION['cart']) - 1;
            }
            if ($idx >= 0 && isset($_SESSION['cart'][$idx])) {
                $line = $_SESSION['cart'][$idx];
                $pid = (int)($line['produit_id'] ?? 0);
                $newQte = (int)$line['qte'] + $delta;
                if ($newQte < 1) {
                    array_splice($_SESSION['cart'], $idx, 1);
                } else {
                    $st = $pdo->prepare(
                        'SELECT COALESCE(s.quantite,0) AS stock_actuel
                         FROM produits p
                         LEFT JOIN points_vente_stock s ON s.produit_id = p.id AND s.point_vente_id = ?
                         WHERE p.id = ? AND p.boutique_id = ? AND p.point_vente_id = ?'
                    );
                    $st->execute([$pvId, $pid, $bid, $pvId]);
                    $stock = (int)($st->fetchColumn() ?: 0);
                    if ($newQte > $stock) {
                        set_flash('err', 'Stock insuffisant sur ce point (max. ' . $stock . ').');
                    } else {
                        $pu = (float)$line['pu'];
                        $_SESSION['cart'][$idx]['qte'] = $newQte;
                        $_SESSION['cart'][$idx]['pt'] = round($pu * $newQte, 2);
                    }
                }
                if ($pid > 0) {
                    $qs = ($qs !== '' ? $qs . '&' : '') . 'sel=' . $pid;
                }
            }
        }
        redirect('vente.php' . ($qs !== '' ? '?' . $qs : ''));
    }

    if ($action === 'remove') {
        $idx = (int)($_POST['index'] ?? -1);
        if ($idx >= 0 && isset($_SESSION['cart'][$idx])) {
            array_splice($_SESSION['cart'], $idx, 1);
            set_flash('ok', 'Article retiré du panier.');
        }
        redirect('vente.php');
    }

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
        if (empty($_POST['silent'])) {
            set_flash('ok', 'Panier vidé.');
        }
        redirect('vente.php');
    }

    if ($action === 'finalize') {
        require __DIR__ . '/vente_finalize.php';
        exit;
    }
}

function fr_date_long(): string
{
    $months = [
        1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril', 5 => 'mai', 6 => 'juin',
        7 => 'juillet', 8 => 'août', 9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre',
    ];
    $j = (int)date('j');
    $m = $months[(int)date('n')] ?? '';
    $y = date('Y');

    return $j . ' ' . $m . ' ' . $y;
}

$forceFreshUi = !empty($_SESSION['vente_reset_ui']) || (isset($_GET['fresh']) && (string)$_GET['fresh'] === '1');
if ($forceFreshUi) {
    unset($_SESSION['vente_reset_ui']);
    $prefix = '';
    $selId = 0;
} else {
    $prefix = trim((string)($_GET['q'] ?? ''));
    $selId = (int)($_GET['sel'] ?? 0);
}

$matches = [];
if (strlen($prefix) >= 2) {
    $like = '%' . $prefix . '%';
    $st = $pdo->prepare(
        'SELECT p.id, p.code, p.nom, p.taille, p.couleur, p.prix_unitaire, COALESCE(p.prix_devise, \'CDF\') AS prix_devise, COALESCE(s.quantite,0) AS stock_actuel
         FROM produits p
         LEFT JOIN points_vente_stock s ON s.produit_id = p.id AND s.point_vente_id = ?
         WHERE p.boutique_id = ? AND p.point_vente_id = ? AND (LOWER(p.nom) LIKE LOWER(?) OR LOWER(p.code) LIKE LOWER(?)
            OR LOWER(p.taille) LIKE LOWER(?) OR LOWER(p.couleur) LIKE LOWER(?))
         ORDER BY p.nom LIMIT 50'
    );
    $st->execute([$pvId, $bid, $pvId, $like, $like, $like, $like]);
    $matches = $st->fetchAll();
}

$selectedProduct = null;
if ($selId > 0) {
    $st = $pdo->prepare(
        'SELECT p.id, p.code, p.nom, p.taille, p.couleur, p.prix_unitaire, COALESCE(p.prix_devise, \'CDF\') AS prix_devise, COALESCE(s.quantite,0) AS stock_actuel
         FROM produits p
         LEFT JOIN points_vente_stock s ON s.produit_id = p.id AND s.point_vente_id = ?
         WHERE p.id = ? AND p.boutique_id = ? AND p.point_vente_id = ?'
    );
    $st->execute([$pvId, $selId, $bid, $pvId]);
    $selectedProduct = $st->fetch() ?: null;
}

$cdfPerUsd = money_cdf_per_usd($pdo, $bid);
$totauxParDevise = money_cart_totaux_par_devise($_SESSION['cart']);
$totalPayCdf = money_cart_total_en_devise($_SESSION['cart'], MONEY_DEVISE_CDF, $cdfPerUsd);
$totalPayUsd = money_cart_total_en_devise($_SESSION['cart'], MONEY_DEVISE_USD, $cdfPerUsd);
$payDeviseDefault = MONEY_DEVISE_CDF;
if ($totauxParDevise[MONEY_DEVISE_USD] > 0.0001 && $totauxParDevise[MONEY_DEVISE_CDF] <= 0.0001) {
    $payDeviseDefault = MONEY_DEVISE_USD;
}
$payBlocked = $_SESSION['cart'] === [] || $closedTodayPoint;
$cartHasItems = $_SESSION['cart'] !== [];
$cartLineMeta = [];
if ($cartHasItems) {
    $pids = [];
    foreach ($_SESSION['cart'] as $line) {
        $pid = (int)($line['produit_id'] ?? 0);
        if ($pid > 0) {
            $pids[$pid] = true;
        }
    }
    if ($pids !== []) {
        $idList = implode(',', array_map('intval', array_keys($pids)));
        $stMeta = $pdo->query(
            'SELECT p.id, p.prix_unitaire, COALESCE(s.quantite,0) AS stock_actuel
             FROM produits p
             LEFT JOIN points_vente_stock s ON s.produit_id = p.id AND s.point_vente_id = ' . (int)$pvId . '
             WHERE p.boutique_id = ' . (int)$bid . ' AND p.point_vente_id = ' . (int)$pvId . ' AND p.id IN (' . $idList . ')'
        );
        if ($stMeta) {
            foreach ($stMeta->fetchAll() as $row) {
                $cartLineMeta[(int)$row['id']] = [
                    'prix_max' => (float)$row['prix_unitaire'],
                    'stock' => (int)$row['stock_actuel'],
                ];
            }
        }
    }
}
$posTotalNum = '0,00';
if ($cartHasItems) {
    $posAmt = $payDeviseDefault === MONEY_DEVISE_USD ? $totalPayUsd : $totalPayCdf;
    $posTotalNum = number_format($posAmt, 2, ',', ' ');
}

$pageTitle = 'Gestion de vente — ' . APP_NAME;
$bodyClass = 'page-vente';
$appSidebarActive = 'vente';
$appSidebarNav = false;
$layoutHideSiteHeader = true;
require __DIR__ . '/includes/layout_header.php';

$qParam = $prefix !== '' ? '&q=' . rawurlencode($prefix) : '';
$maxQte = $selectedProduct ? max(1, (int)$selectedProduct['stock_actuel']) : 1;
$pvCatalogDev = $selectedProduct ? money_devise_label((string)($selectedProduct['prix_devise'] ?? MONEY_DEVISE_CDF)) : 'CDF';
$cartQtySelected = 0;
$cartPuSelected = null;
if ($selectedProduct) {
    $sid = (int)$selectedProduct['id'];
    foreach ($_SESSION['cart'] as $line) {
        if ((int)($line['produit_id'] ?? 0) === $sid) {
            $cartQtySelected = (int)$line['qte'];
            $cartPuSelected = (float)$line['pu'];
            break;
        }
    }
}
$displayPu = $cartPuSelected !== null
    ? $cartPuSelected
    : ($selectedProduct ? (float)$selectedProduct['prix_unitaire'] : 0);

foreach (['ok', 'err'] as $flashKey) {
    flash($flashKey);
}
?>

<div class="vente-page">
<div class="vente-layout vente-layout--softui">
<?php
require_once __DIR__ . '/includes/nav_icons.php';
?>
<div class="vente-shell">
    <div class="vente-workspace vente-workspace--posref vente-workspace--v2 vente-workspace--softui">
        <header class="vente-pos-strip vente-pos-strip--softui no-print" role="region" aria-label="Caisse">
            <div class="vente-pos-strip-left">
                <h2 class="vente-pos-heading">Nouvelle vente</h2>
                <button type="button" class="vente-pos-strip-btn vente-pos-strip-btn--client" id="btn_vente_client_dialog" aria-haspopup="dialog" aria-controls="vente_client_dialog">
                    Client
                </button>
                <p class="vente-pos-client-sum vente-pos-client-sum--strip" id="vente_client_launch_summary" aria-live="polite"></p>
            </div>
            <div class="vente-pos-strip-right">
                <?php if (!$closedTodayPoint): ?>
                <button type="button" id="btn_open_close_dialog" class="vente-pos-close-day-btn">Clôturer</button>
                <?php endif; ?>
                <form method="post" class="vente-pos-clear-form" id="form_clear_cart" onsubmit="return confirm('Vider le panier et recommencer ?');">
                    <input type="hidden" name="action" value="clear">
                    <input type="hidden" name="silent" value="1">
                    <button type="submit" class="vente-pos-clear-btn" id="btn_clear_cart">Vider</button>
                </form>
                <a class="vente-pos-menu-btn vente-pos-options-btn" href="options.php" title="Options" aria-label="Ouvrir les options">
                    <span class="vente-pos-options-label">Options</span>
                </a>
            </div>
        </header>

        <div class="vente-pos-body">
            <div class="vente-pos-main">
                <section class="vente-pos-search-panel" aria-label="Recherche articles">
                    <label class="vente-pos-lbl" for="vente_search_q">Rechercher un article</label>
                    <div class="vente-pos-search-row">
                        <input type="text" id="vente_search_q" value="<?= h($prefix) ?>" placeholder="Code ou nom (ex. ENS, robe…)" class="vente-pos-input vente-pos-search-main" autocomplete="off" spellcheck="false" aria-label="Recherche article" autofocus>
                </div>
                    <div class="vente-results-body vente-results-body--grid vente-pos-tiles" id="vente_results_body" role="listbox" aria-label="Résultats" data-sel-id="<?= (int)$selId ?>" data-closed="<?= $closedTodayPoint ? '1' : '0' ?>">
                        <?php if (strlen($prefix) < 2): ?>
                            <p class="vente-results-empty vente-results-empty--grid">Tapez au moins 2 lettres pour afficher les articles.</p>
                        <?php elseif ($matches === []): ?>
                            <p class="vente-results-empty vente-results-empty--grid">Aucun article trouvé.</p>
                        <?php else: ?>
                            <?php foreach ($matches as $p): ?>
                                <?php
                                $isSel = $selectedProduct && (int)$selectedProduct['id'] === (int)$p['id'];
                                $cardClass = 'vente-tile vente-tile--c' . ((int)$p['id'] % 8) . ($isSel ? ' is-selected' : '');
                                $pd = money_devise_label((string)($p['prix_devise'] ?? MONEY_DEVISE_CDF));
                                $priceStr = number_format((float)$p['prix_unitaire'], 2, ',', ' ') . ' ' . $pd;
                                $t = (string)$p['taille'];
                                $c = (string)$p['couleur'];
                                $meta = $t !== '' || $c !== '' ? h($t . ($t !== '' && $c !== '' ? ' · ' : '') . $c) : '';
                                $canAdd = !$closedTodayPoint && (int)$p['stock_actuel'] > 0;
                                ?>
                                <?php if ($canAdd): ?>
                                <form method="post" class="vente-tile-form">
                        <input type="hidden" name="action" value="add">
                                    <input type="hidden" name="produit_id" value="<?= (int)$p['id'] ?>">
                                    <input type="hidden" name="qte" value="1">
                                    <input type="hidden" name="prix_unitaire" value="<?= h((string)(float)$p['prix_unitaire']) ?>">
                                    <input type="hidden" name="retain_q" value="<?= h($prefix) ?>">
                                    <button type="submit" class="<?= h($cardClass) ?>">
                                        <span class="vente-tile-name"><?= h((string)$p['nom']) ?></span>
                                        <?php if ($meta !== ''): ?><span class="vente-tile-meta"><?= $meta ?></span><?php endif; ?>
                                        <span class="vente-tile-code"><?= h((string)$p['code']) ?></span>
                                        <span class="vente-tile-foot">
                                            <span><?= (int)$p['stock_actuel'] ?> stk</span>
                                            <span><?= h($priceStr) ?></span>
                                        </span>
                                    </button>
                                </form>
                                <?php else: ?>
                                <div class="<?= h($cardClass) ?> is-disabled" aria-disabled="true" title="<?= $closedTodayPoint ? 'Journée clôturée' : 'Stock épuisé' ?>">
                                    <span class="vente-tile-name"><?= h((string)$p['nom']) ?></span>
                                    <?php if ($meta !== ''): ?><span class="vente-tile-meta"><?= $meta ?></span><?php endif; ?>
                                    <span class="vente-tile-code"><?= h((string)$p['code']) ?></span>
                                    <span class="vente-tile-foot">
                                        <span><?= (int)$p['stock_actuel'] ?> stk</span>
                                        <span><?= h($priceStr) ?></span>
                                    </span>
                                </div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>

                <section class="vente-pos-line" aria-label="Prix article">
                    <h3 class="vente-pos-line-h">Prix article</h3>
                    <?php if ($selectedProduct && $cartQtySelected > 0): ?>
                    <form method="post" class="vente-detail-form" id="form-update-price">
                        <input type="hidden" name="action" value="update_price">
                        <input type="hidden" name="produit_id" value="<?= (int)$selectedProduct['id'] ?>">
                        <input type="hidden" name="retain_q" id="vente_retain_q" value="<?= h($prefix) ?>">
                        <div class="vente-pos-line-name vente-pos-line-name--selected">
                            <label class="vente-pos-lbl" for="vente_line_name">Article</label>
                            <input type="text" id="vente_line_name" readonly tabindex="-1" class="vente-pos-input vente-pos-input--readonly" value="<?= h((string)$selectedProduct['nom']) ?>">
                        </div>
                        <div class="vente-pos-line-grid vente-pos-line-grid--price">
                            <div>
                                <label class="vente-pos-lbl" for="vente_pu">Prix <?= h($pvCatalogDev) ?></label>
                                <input type="number" name="prix_unitaire" id="vente_pu" class="vente-pos-input" inputmode="decimal" step="0.01" min="0.01" max="<?= h((string)(float)$selectedProduct['prix_unitaire']) ?>" value="<?= h((string)$displayPu) ?>" required>
                            </div>
                            <div>
                                <label class="vente-pos-lbl" for="vente_qte_disp">Qté panier</label>
                                <input type="text" id="vente_qte_disp" readonly class="vente-pos-input vente-pos-input--readonly" value="<?= (int)$cartQtySelected ?>">
                            </div>
                            <div>
                                <label class="vente-pos-lbl" for="vente_var">Taille / couleur</label>
                                <input type="text" id="vente_var" readonly class="vente-pos-input vente-pos-input--readonly" value="<?php
                                    $t = (string)$selectedProduct['taille'];
                                    $c = (string)$selectedProduct['couleur'];
                                    echo h($t !== '' || $c !== '' ? $t . ($t !== '' && $c !== '' ? ' · ' : '') . $c : '—');
                                ?>">
                            </div>
                            <div>
                                <label class="vente-pos-lbl" for="vente_stock">Stock</label>
                                <input type="text" id="vente_stock" readonly class="vente-pos-input vente-pos-input--readonly" value="<?= (string)(int)$selectedProduct['stock_actuel'] ?>">
                            </div>
                        </div>
                        <p class="vente-pos-line-hint">Cliquez à nouveau sur l’article pour +1. Modifiez le prix puis validez (Entrée).</p>
                    </form>
                    <?php else: ?>
                        <input type="hidden" id="vente_retain_q" value="<?= h($prefix) ?>">
                        <p class="vente-pos-line-hint">Cliquez un article dans les résultats pour l’ajouter au ticket. Un second clic augmente la quantité.</p>
                    <?php endif; ?>
                </section>
            </div>

            <aside class="vente-pos-side" aria-label="Ticket et paiement">
                <div class="vente-pos-ticket" aria-labelledby="vente-h-cart">
                    <div class="vente-pos-ticket-top">
                        <h3 id="vente-h-cart" class="vente-pos-ticket-h">Panier de vente</h3>
                    </div>
                    <div class="vente-pos-ticket-head">
                        <span>Article</span>
                        <span>Qté</span>
                        <span>Prix</span>
                        <span>Total</span>
                        <span class="no-print"></span>
                    </div>
                    <div class="vente-pos-ticket-body" id="vente_ticket_body" data-has-items="<?= $cartHasItems ? '1' : '0' ?>">
                        <?php if ($_SESSION['cart'] === []): ?>
                            <p class="vente-pos-ticket-empty">Ticket vide — cliquez un article pour l’ajouter.</p>
                        <?php else: ?>
                            <?php foreach ($_SESSION['cart'] as $i => $line): ?>
                                <?php
                                $ld = money_devise_label((string)($line['devise'] ?? MONEY_DEVISE_CDF));
                                $pid = (int)($line['produit_id'] ?? 0);
                                $meta = $cartLineMeta[$pid] ?? ['prix_max' => (float)$line['pu'], 'stock' => max(1, (int)$line['qte'])];
                                $prixMax = (float)$meta['prix_max'];
                                $stockMax = max(1, (int)$meta['stock']);
                                ?>
                                <div class="vente-pos-ticket-row">
                                <form method="post" class="vente-pos-ticket-line vente-pos-ticket-line--edit no-print" data-line-index="<?= (int)$i ?>">
                                    <input type="hidden" name="action" value="update_line">
                                    <input type="hidden" name="index" value="<?= (int)$i ?>">
                                    <input type="hidden" name="retain_q" value="<?= h($prefix) ?>">
                                    <span class="vente-pos-ticket-cell vente-pos-ticket-cell--name" title="<?= h($line['designation']) ?>"><?= h($line['designation']) ?></span>
                                    <span class="vente-pos-ticket-cell">
                                        <input type="number" class="vente-pos-ticket-inp vente-pos-ticket-inp--qte" name="qte" min="1" max="<?= (int)$stockMax ?>" value="<?= (int)$line['qte'] ?>" aria-label="Quantité"<?= $closedTodayPoint ? ' disabled' : '' ?>>
                                    </span>
                                    <span class="vente-pos-ticket-cell">
                                        <input type="number" class="vente-pos-ticket-inp vente-pos-ticket-inp--pu" name="prix_unitaire" step="0.01" min="0.01" max="<?= h((string)$prixMax) ?>" value="<?= h((string)(float)$line['pu']) ?>" aria-label="Prix unitaire"<?= $closedTodayPoint ? ' disabled' : '' ?>>
                                    </span>
                                    <span class="vente-pos-ticket-cell vente-pos-ticket-cell--sum"><?= h(number_format((float)$line['pt'], 2, ',', ' ')) ?></span>
                                </form>
                                <form method="post" class="vente-pos-ticket-rm no-print">
                                    <input type="hidden" name="action" value="remove">
                                    <input type="hidden" name="index" value="<?= (int)$i ?>">
                                    <button type="submit" class="vente-pos-ticket-rm-btn" title="Retirer" aria-label="Retirer la ligne"<?= $closedTodayPoint ? ' disabled' : '' ?>>×</button>
                                </form>
                                </div>
                            <?php endforeach; ?>
                            <form method="post" id="form_bump_qty" class="sr-only" aria-hidden="true">
                                <input type="hidden" name="action" value="bump_qty">
                                <input type="hidden" name="delta" id="bump_delta" value="1">
                                <input type="hidden" name="index" id="bump_index" value="-1">
                                <input type="hidden" name="retain_q" value="<?= h($prefix) ?>">
                            </form>
                        <?php endif; ?>
                    </div>
                    <div class="vente-pos-ticket-foot vente-pos-ticket-foot--soft">
                        <span>Total à payer</span>
                        <span class="vente-pos-ticket-foot-amt" aria-live="polite">
                            <span id="vente_total_amount"><?= $cartHasItems ? '' : '—' ?></span>
                            <span id="vente_pos_total_num" class="sr-only"><?= h($posTotalNum) ?></span>
                            <span id="vente_pos_total_cur" class="sr-only"><?= h($payDeviseDefault) ?></span>
                        </span>
                    </div>
                </div>

                <div class="vente-pos-pay no-print">
                    <form method="post" id="form-pay-vente" class="vente-pay-form">
                        <input type="hidden" name="action" value="finalize">
                        <input type="hidden" name="client_id" id="client_id_hidden" value="">
                    </form>
                    <div class="vente-pos-pay-row">
                        <label class="vente-pos-lbl" for="devise">Devise</label>
                        <select name="devise" id="devise" form="form-pay-vente" class="vente-pos-select" required>
                            <option value="CDF"<?= $payDeviseDefault === MONEY_DEVISE_CDF ? ' selected' : '' ?>>CDF</option>
                            <option value="USD"<?= $payDeviseDefault === MONEY_DEVISE_USD ? ' selected' : '' ?>>USD</option>
                        </select>
                    </div>
                    <div class="vente-pos-pay-row">
                        <label class="vente-pos-lbl" for="mode_paiement">Mode</label>
                        <select name="mode_paiement" id="mode_paiement" form="form-pay-vente" class="vente-pos-select" required>
                            <option value="Cash">Cash</option>
                            <option value="Crédit">Crédit</option>
                        </select>
                    </div>
                    <button type="submit" form="form-pay-vente" class="vente-pos-pay-btn" id="btn_validate_vente"<?= $payBlocked ? ' disabled' : '' ?>>
                        Payer
                    </button>
                </div>
            </aside>
            </div>
    </div>
</div>
</div>

<dialog id="vente_client_dialog" class="vente-client-dialog no-print" aria-labelledby="vente-h-client-dialog">
    <div class="vente-client-dialog-head">
        <h2 id="vente-h-client-dialog" class="vente-client-dialog-title">Espace client</h2>
        <button type="button" class="btn btn-vente-grey btn-sm" id="btn_close_client_dialog">Fermer</button>
    </div>
    <section class="vente-panel vente-panel--client vente-panel--client-dialog" aria-label="Saisie client">
        <div class="vente-field-row">
            <span class="vente-field-label">Téléphone</span>
            <input type="tel" id="client_phone" class="vente-field-input" form="form-pay-vente" name="client_telephone" placeholder="Ex. 099…" autocomplete="tel">
        </div>
        <div class="vente-field-row">
            <span class="vente-field-label">Nom</span>
            <input type="text" id="client_nom" class="vente-field-input" form="form-pay-vente" name="client_nom" placeholder="Nom sur le ticket" autocomplete="name">
        </div>
        <div class="vente-field-row">
            <span class="vente-field-label">Point de fidélité</span>
            <input type="text" id="client_points_display" class="vente-field-input" readonly placeholder="—" tabindex="-1" aria-live="polite">
        </div>
        <p class="vente-client-actions no-print">
            <button type="button" class="btn btn-vente-grey btn-sm" id="client_reset_btn">Effacer le client</button>
        </p>
    </section>
</dialog>

<?php if (!$closedTodayPoint): ?>
<dialog id="close_day_dialog" class="vente-dialog vente-dialog--close no-print">
    <form method="post" id="form_close_day_dialog" class="vente-dialog-form">
        <input type="hidden" name="action" value="close_day">
        <h3 class="vente-dialog-title">Clôture de journée</h3>
        <p class="vente-dialog-lead">Saisissez les dépenses du jour avant la clôture.</p>

        <div id="depenses_rows">
            <div class="depense-row vente-depense-row">
                <input type="text" name="dep_libelle[]" placeholder="Libellé dépense" required>
                <input type="number" step="0.01" min="0.01" name="dep_montant[]" placeholder="Montant" required>
                <select name="dep_devise[]" aria-label="Devise dépense">
                    <option value="CDF">CDF</option>
                    <option value="USD">USD</option>
                </select>
            </div>
        </div>

        <div class="row-actions vente-dialog-actions">
            <button type="button" class="btn btn-vente-grey btn-sm" id="btn_add_depense">+ Ajouter une dépense</button>
            <button type="button" class="btn btn-gold btn-sm" id="btn_cancel_close_day">Annuler</button>
            <button type="submit" class="btn btn-vente-red btn-sm">Valider et clôturer</button>
        </div>
    </form>
</dialog>
<?php endif; ?>

<script>
(function () {
    var sel = document.getElementById('devise');
    var el = document.getElementById('vente_total_amount');
    var posNum = document.getElementById('vente_pos_total_num');
    var posCur = document.getElementById('vente_pos_total_cur');
    var cdf = <?= json_encode($totalPayCdf) ?>;
    var usd = <?= json_encode($totalPayUsd) ?>;
    function fmt(n) {
        return String(Number(n).toFixed(2)).replace('.', ',');
    }
    function sync() {
        var d = sel && sel.value === 'USD' ? 'USD' : 'CDF';
        var num = d === 'USD' ? fmt(usd) : fmt(cdf);
        if (el) {
            el.textContent = num + ' ' + d;
        }
        if (posNum) {
            posNum.textContent = num;
        }
        if (posCur) {
            posCur.textContent = d;
        }
    }
    if (sel) {
        sel.addEventListener('change', sync);
    }
    sync();
})();
</script>

<script>
(function () {
    var venteFresh = <?= !empty($forceFreshUi) ? 'true' : 'false' ?>;
    var searchIn = document.getElementById('vente_search_q');
    var resultsBody = document.getElementById('vente_results_body');
    var retainQ = document.getElementById('vente_retain_q');
    var selId = resultsBody ? parseInt(resultsBody.getAttribute('data-sel-id') || '0', 10) : 0;
    var searchTimer = null;

    if (venteFresh) {
        if (searchIn) searchIn.value = '';
        if (retainQ) retainQ.value = '';
        selId = 0;
        if (resultsBody) {
            resultsBody.setAttribute('data-sel-id', '0');
            resultsBody.innerHTML = '<p class="vente-results-empty vente-results-empty--grid">Tapez au moins 2 lettres pour afficher les articles.</p>';
        }
        var headerQ = document.getElementById('site_header_search_q');
        if (headerQ) headerQ.value = '';
        var phone = document.getElementById('client_phone');
        var nom = document.getElementById('client_nom');
        var pts = document.getElementById('client_points_display');
        var hid = document.getElementById('client_id_hidden');
        var launchSum = document.getElementById('vente_client_launch_summary');
        if (phone) phone.value = '';
        if (nom) {
            nom.value = '';
            nom.readOnly = false;
        }
        if (pts) pts.value = '';
        if (hid) hid.value = '';
        if (launchSum) launchSum.textContent = '';
        try {
            if (window.history && window.history.replaceState) {
                window.history.replaceState({}, '', 'vente.php');
            }
        } catch (e) {}
    }

    function escapeHtml(t) {
        var d = document.createElement('div');
        d.textContent = t;
        return d.innerHTML;
    }

    function devLabel(d) {
        var u = String(d || 'CDF').toUpperCase();
        return u === 'USD' ? 'USD' : 'CDF';
    }

    function renderResults(items) {
        if (!resultsBody) return;
        if (!items || items.length === 0) {
            resultsBody.innerHTML = '<p class="vente-results-empty vente-results-empty--grid">Aucun article trouvé.</p>';
            return;
        }
        var closed = resultsBody.getAttribute('data-closed') === '1';
        var q = searchIn ? searchIn.value.trim() : '';
        var html = '';
        for (var i = 0; i < items.length; i++) {
            var p = items[i];
            var id = parseInt(p.id, 10);
            var rowClass = 'vente-tile vente-tile--c' + (id % 8) + (selId > 0 && id === selId ? ' is-selected' : '');
            var pd = devLabel(p.prix_devise);
            var pu = parseFloat(p.prix_unitaire);
            if (!Number.isFinite(pu)) pu = 0;
            var priceStr = pu.toFixed(2).replace('.', ',') + ' ' + pd;
            var t = String(p.taille || '');
            var c = String(p.couleur || '');
            var hasMeta = t || c;
            var meta = hasMeta ? (escapeHtml(t) + (t && c ? ' · ' : '') + escapeHtml(c)) : '';
            var st = parseInt(p.stock_actuel, 10) || 0;
            var canAdd = !closed && st > 0;
            var inner = '';
            inner += '<span class="vente-tile-name">' + escapeHtml(String(p.nom || '')) + '</span>';
            if (meta) {
                inner += '<span class="vente-tile-meta">' + meta + '</span>';
            }
            inner += '<span class="vente-tile-code">' + escapeHtml(String(p.code || '')) + '</span>';
            inner += '<span class="vente-tile-foot"><span>' + st + ' stk</span><span>' + escapeHtml(priceStr) + '</span></span>';
            if (canAdd) {
                html += '<form method="post" class="vente-tile-form">';
                html += '<input type="hidden" name="action" value="add">';
                html += '<input type="hidden" name="produit_id" value="' + id + '">';
                html += '<input type="hidden" name="qte" value="1">';
                html += '<input type="hidden" name="prix_unitaire" value="' + pu + '">';
                html += '<input type="hidden" name="retain_q" value="' + escapeHtml(q) + '">';
                html += '<button type="submit" class="' + rowClass + '">' + inner + '</button>';
                html += '</form>';
            } else {
                html += '<div class="' + rowClass + ' is-disabled" aria-disabled="true">' + inner + '</div>';
            }
        }
        resultsBody.innerHTML = html;
    }

    function runSearch() {
        if (!searchIn || !resultsBody) return;
        var v = searchIn.value.trim();
        if (retainQ) retainQ.value = v;
        if (v.length < 2) {
            resultsBody.innerHTML = '<p class="vente-results-empty vente-results-empty--grid">Tapez au moins 2 lettres pour afficher les articles.</p>';
            return;
        }
        fetch('api_produits_search.php?q=' + encodeURIComponent(v), { credentials: 'same-origin' })
            .then(function (r) {
                if (r.status === 401) {
                    resultsBody.innerHTML = '<p class="vente-results-empty vente-results-empty--grid">Session expirée — <a href="login.php">reconnectez-vous</a>.</p>';
                    return null;
                }
                return r.json();
            })
            .then(function (data) {
                if (!data) return;
                if (data && data.ok && data.items) {
                    renderResults(data.items);
                } else {
                    renderResults([]);
                }
            })
            .catch(function () {
                resultsBody.innerHTML = '<p class="vente-results-empty vente-results-empty--grid">Erreur de recherche.</p>';
            });
    }

    if (searchIn) {
        searchIn.addEventListener('input', function () {
            if (searchTimer) clearTimeout(searchTimer);
            searchTimer = setTimeout(function () {
                searchTimer = null;
                runSearch();
            }, 280);
        });
        searchIn.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (searchTimer) clearTimeout(searchTimer);
                var q = searchIn.value.trim();
                if (q === '') {
                    var payBtn = document.getElementById('btn_validate_vente');
                    if (payBtn && !payBtn.disabled) {
                        payBtn.click();
                        return;
                    }
                }
                runSearch();
            }
        });
        if (!venteFresh && searchIn.value.trim().length >= 2) {
            runSearch();
        }
        try {
            searchIn.focus();
            var len = searchIn.value.length;
            searchIn.setSelectionRange(len, len);
        } catch (err) {}
    }
    var searchBtn = document.getElementById('vente_search_btn');
    if (searchBtn) {
        searchBtn.addEventListener('click', function () {
            if (searchTimer) clearTimeout(searchTimer);
            runSearch();
        });
    }
})();

(function () {
    var phone = document.getElementById('client_phone');
    var nom = document.getElementById('client_nom');
    var pts = document.getElementById('client_points_display');
    var hid = document.getElementById('client_id_hidden');
    var resetBtn = document.getElementById('client_reset_btn');
    var clientDlg = document.getElementById('vente_client_dialog');
    var btnOpenClient = document.getElementById('btn_vente_client_dialog');
    var btnCloseClient = document.getElementById('btn_close_client_dialog');
    var launchSum = document.getElementById('vente_client_launch_summary');
    if (!phone || !nom || !pts || !hid) return;

    var debounceTimer = null;

    function syncLaunchSummary() {
        if (!launchSum) return;
        var p = phone.value.trim();
        var n = nom.value.trim();
        if (!p && !n) {
            launchSum.textContent = '';
            return;
        }
        var parts = [];
        if (n) {
            parts.push(n.length > 28 ? n.slice(0, 26) + '…' : n);
        }
        if (p) {
            parts.push(p.length > 18 ? p.slice(0, 16) + '…' : p);
        }
        launchSum.textContent = parts.join(' · ');
    }

    function setLinkedReadonly(linked) {
        nom.readOnly = linked;
        nom.classList.toggle('vente-input-linked', linked);
    }

    function clearLinkedOnly() {
        if (hid.value) {
            nom.value = '';
        }
        hid.value = '';
        pts.value = '';
        setLinkedReadonly(false);
        syncLaunchSummary();
    }

    function clearAll() {
        phone.value = '';
        nom.value = '';
        pts.value = '';
        hid.value = '';
        setLinkedReadonly(false);
        syncLaunchSummary();
    }

    function lookupPhone() {
        var v = phone.value.trim();
        if (v === '') {
            clearLinkedOnly();
            return;
        }
        fetch('api_client_lookup.php?phone=' + encodeURIComponent(v), { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data && data.ok && data.client) {
                    nom.value = data.client.nom;
                    pts.value = String(data.client.points_fidelite);
                    hid.value = String(data.client.id);
                    setLinkedReadonly(true);
                } else {
                    hid.value = '';
                    pts.value = '';
                    setLinkedReadonly(false);
                }
            })
            .catch(function () {
                hid.value = '';
                pts.value = '';
                setLinkedReadonly(false);
            })
            .finally(function () {
                syncLaunchSummary();
            });
    }

    if (btnOpenClient && clientDlg && typeof clientDlg.showModal === 'function') {
        btnOpenClient.addEventListener('click', function () {
            clientDlg.showModal();
            setTimeout(function () {
                phone.focus();
            }, 40);
        });
    }
    if (btnCloseClient && clientDlg) {
        btnCloseClient.addEventListener('click', function () {
            clientDlg.close();
            syncLaunchSummary();
        });
    }
    if (clientDlg) {
        clientDlg.addEventListener('close', syncLaunchSummary);
    }

    phone.addEventListener('input', function () {
        syncLaunchSummary();
        if (hid.value) {
            clearLinkedOnly();
        }
        if (debounceTimer) {
            clearTimeout(debounceTimer);
        }
        debounceTimer = setTimeout(function () {
            debounceTimer = null;
            var v = phone.value.trim();
            if (v.length >= 3) {
                lookupPhone();
            } else if (v === '') {
                clearLinkedOnly();
            }
        }, 350);
    });

    phone.addEventListener('blur', function () {
        var v = phone.value.trim();
        if (v === '') {
            clearLinkedOnly();
            return;
        }
        lookupPhone();
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', clearAll);
    }

    nom.addEventListener('input', function () {
        if (hid.value !== '') {
            hid.value = '';
            pts.value = '';
            setLinkedReadonly(false);
        }
        syncLaunchSummary();
    });

    syncLaunchSummary();
})();

(function () {
    var btnOpen = document.getElementById('btn_open_close_dialog');
    var dialog = document.getElementById('close_day_dialog');
    var btnCancel = document.getElementById('btn_cancel_close_day');
    var btnAdd = document.getElementById('btn_add_depense');
    var rows = document.getElementById('depenses_rows');
    if (!btnOpen || !dialog || !rows) return;

    btnOpen.addEventListener('click', function () {
        if (typeof dialog.showModal === 'function') {
            dialog.showModal();
        }
    });

    if (btnCancel) {
        btnCancel.addEventListener('click', function () {
            dialog.close();
        });
    }

    if (btnAdd) {
        btnAdd.addEventListener('click', function () {
            var row = document.createElement('div');
            row.className = 'depense-row vente-depense-row vente-depense-row--with-remove';
            row.innerHTML = '<input type="text" name="dep_libelle[]" placeholder="Libellé dépense" required><input type="number" step="0.01" min="0.01" name="dep_montant[]" placeholder="Montant" required><select name="dep_devise[]" aria-label="Devise dépense"><option value="CDF">CDF</option><option value="USD">USD</option></select><button type="button" class="btn btn-danger btn-sm">X</button>';
            var rm = row.querySelector('button');
            if (rm) {
                rm.addEventListener('click', function () {
                    row.remove();
                });
            }
            rows.appendChild(row);
        });
    }
})();

(function () {
    window.addEventListener('load', function () {
        try {
            var nav = performance.getEntriesByType('navigation')[0];
            if (!nav || nav.type !== 'reload') {
                return;
            }
            var f = document.createElement('form');
            f.method = 'POST';
            f.action = 'vente.php';
            f.innerHTML = '<input type="hidden" name="action" value="clear"><input type="hidden" name="silent" value="1">';
            document.body.appendChild(f);
            f.submit();
        } catch (e) {}
    });
})();

(function () {
    var numberInputs = document.querySelectorAll('input[type="number"]');
    if (!numberInputs || numberInputs.length === 0) return;

    numberInputs.forEach(function (inp) {
        inp.addEventListener('wheel', function (e) {
            e.preventDefault();
        }, { passive: false });

        inp.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowUp' || e.key === 'ArrowDown') {
                e.preventDefault();
            }
        });
    });

    var priceForm = document.getElementById('form-update-price');
    var pu = document.getElementById('vente_pu');
    if (pu) {
        function commitPrice() {
            var v = parseFloat((pu.value || '0').replace(',', '.'));
            if (!Number.isFinite(v) || v < 0.01) {
                pu.value = '0.01';
                return false;
            }
            var max = parseFloat((pu.getAttribute('max') || '').replace(',', '.'));
            if (Number.isFinite(max) && max > 0 && v > max) {
                pu.value = String(max);
            } else {
                pu.value = String(v.toFixed(2));
            }
            return true;
        }
        pu.addEventListener('change', function () {
            if (commitPrice() && priceForm) {
                priceForm.submit();
            }
        });
        pu.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                if (commitPrice() && priceForm) {
                    priceForm.submit();
                }
            }
        });
    }
})();

(function () {
    var lineForms = document.querySelectorAll('.vente-pos-ticket-line--edit');
    lineForms.forEach(function (form) {
        var qte = form.querySelector('.vente-pos-ticket-inp--qte');
        var pu = form.querySelector('.vente-pos-ticket-inp--pu');
        function submitLine() {
            if (form.requestSubmit) {
                form.requestSubmit();
            } else {
                form.submit();
            }
        }
        if (qte) {
            qte.addEventListener('change', submitLine);
            qte.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    submitLine();
                }
            });
        }
        if (pu) {
            pu.addEventListener('change', submitLine);
            pu.addEventListener('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    submitLine();
                }
            });
        }
    });
})();

(function () {
    var closed = <?= $closedTodayPoint ? 'true' : 'false' ?>;
    var payBlocked = <?= $payBlocked ? 'true' : 'false' ?>;
    var bumpForm = document.getElementById('form_bump_qty');
    var bumpDelta = document.getElementById('bump_delta');
    var bumpIndex = document.getElementById('bump_index');
    var clearForm = document.getElementById('form_clear_cart');
    var validateBtn = document.getElementById('btn_validate_vente');
    var clientBtn = document.getElementById('btn_vente_client_dialog');
    var searchIn = document.getElementById('vente_search_q');
    var ticketBody = document.getElementById('vente_ticket_body');

    function isTypingTarget(el) {
        if (!el || !el.tagName) return false;
        var t = el.tagName.toLowerCase();
        if (t === 'input' || t === 'textarea' || t === 'select') return true;
        if (el.isContentEditable) return true;
        return false;
    }

    function bump(delta) {
        if (closed || !bumpForm || !bumpDelta) return;
        if (!ticketBody || ticketBody.getAttribute('data-has-items') !== '1') return;
        bumpDelta.value = String(delta);
        if (bumpIndex) bumpIndex.value = '-1';
        bumpForm.submit();
    }

    document.addEventListener('keydown', function (e) {
        if (e.defaultPrevented) return;
        if (e.ctrlKey || e.metaKey || e.altKey) return;

        if (e.key === 'F2') {
            e.preventDefault();
            if (clientBtn) clientBtn.click();
            return;
        }

        if (e.key === 'Escape') {
            var dlg = document.getElementById('vente_client_dialog');
            if (dlg && typeof dlg.open === 'boolean' && dlg.open) {
                return;
            }
            e.preventDefault();
            if (clearForm) clearForm.requestSubmit ? clearForm.requestSubmit() : clearForm.submit();
            return;
        }

        var typing = isTypingTarget(e.target);

        if (!typing && (e.key === '+' || e.key === '=')) {
            e.preventDefault();
            bump(1);
            return;
        }
        if (!typing && (e.key === '-' || e.key === '_')) {
            e.preventDefault();
            bump(-1);
            return;
        }

        if (e.key === 'Enter' && !typing) {
            if (payBlocked || !validateBtn || validateBtn.disabled) return;
            e.preventDefault();
            validateBtn.click();
            return;
        }

        if (e.key === 'Enter' && typing) {
            var t = e.target;
            if (t && (t.id === 'devise' || t.id === 'mode_paiement')) {
                if (payBlocked || !validateBtn || validateBtn.disabled) return;
                e.preventDefault();
                validateBtn.click();
            }
        }
    });

    if (searchIn) {
        searchIn.setAttribute('title', 'Recherche — Entrée : payer (si vide) ou chercher · F2 : client · +/− : qté · Esc : vider');
    }
})();
</script>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>
