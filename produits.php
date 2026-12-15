<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login();

pv_require();

$pdo = db();
$bid = auth_boutique_id();
if ($bid === null || $bid < 1) {
    set_flash('err', 'Session invalide.');
    redirect('login.php');
}
$pvId = (int)pv_current_id();
$pvCourant = pv_load($pdo, $pvId);
$pvNom = $pvCourant ? (string)$pvCourant['nom'] : 'Point courant';
$pvCode = $pvCourant ? (string)$pvCourant['code'] : '';
$isAdmin = auth_is_admin();
if ($isAdmin) {
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    redirect('admin/produits.php' . ($qs !== '' ? '?' . $qs : ''));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create_or_stock') {
        $code = trim((string)($_POST['code'] ?? ''));
        $nom = trim((string)($_POST['nom'] ?? ''));
        $taille = trim((string)($_POST['taille'] ?? ''));
        $couleur = trim((string)($_POST['couleur'] ?? ''));
        $prix = (float)str_replace(',', '.', (string)($_POST['prix_unitaire'] ?? '0'));
        $prixDev = money_normalize_devise((string)($_POST['prix_devise'] ?? 'CDF'));
        $qte = (int)($_POST['quantite'] ?? 0);

        if ($code === '' || $nom === '' || $qte <= 0) {
            set_flash('err', 'Code, nom et quantité valides obligatoires.');
            redirect('produits.php?ajouter=1');
        }

        $st = $pdo->prepare('SELECT id FROM produits WHERE code = ? AND boutique_id = ? AND point_vente_id = ?');
        $st->execute([$code, $bid, $pvId]);
        $ex = $st->fetch();

        if ($ex) {
            $pid = (int)$ex['id'];
            stock_entrer($pdo, $pvId, $pid, $qte);
            $pdo->prepare('UPDATE produits SET stock_initial = stock_initial + ? WHERE id = ? AND boutique_id = ?')->execute([$qte, $pid, $bid]);
        } else {
            $pdo->prepare(
                'INSERT INTO produits (boutique_id, point_vente_id, code, nom, taille, couleur, prix_unitaire, prix_devise, stock_initial, stock_actuel)
                 VALUES (?,?,?,?,?,?,?,?,?,0)'
            )->execute([$bid, $pvId, $code, $nom, $taille, $couleur, $prix, $prixDev, $qte]);
            $pid = (int)$pdo->lastInsertId();
            stock_entrer($pdo, $pvId, $pid, $qte);
        }

        $stMc = $pdo->prepare('SELECT COUNT(*) FROM mouvements WHERE boutique_id = ?');
        $stMc->execute([$bid]);
        $ref = 'ENT' . str_pad((string)$stMc->fetchColumn(), 3, '0', STR_PAD_LEFT);
        $uid = (int)(auth_user()['id'] ?? 0);
        $pdo->prepare(
            'INSERT INTO mouvements (boutique_id, produit_id, point_vente_id, quantite, type_mouvement, reference, utilisateur_id)
             VALUES (?,?,?,?,?,?,?)'
        )->execute([$bid, $pid, $pvId, $qte, 'Entrée', $ref, $uid > 0 ? $uid : null]);

        $vendeurNom = trim((string)(auth_user()['nom'] ?? ''));
        $produitLabel = trim($code . ' — ' . $nom);
        if (function_exists('notifications_notify_stock_entree')) {
            notifications_notify_stock_entree(
                $pdo,
                $bid,
                $pid,
                $pvId,
                $qte,
                $produitLabel,
                $pvNom . ($pvCode !== '' ? ' (' . $pvCode . ')' : ''),
                $uid > 0 ? $uid : null,
                $vendeurNom
            );
        }

        set_flash('ok', 'Article enregistré pour ' . $pvNom . '. L’administrateur a été notifié.');
        redirect('produits.php?ajouter=1');
    }

    if ($action === 'update' || $action === 'delete') {
        set_flash('err', 'La modification des articles est réservée à l’administrateur.');
        redirect('produits.php');
    }
}

if (isset($_GET['edit'])) {
    set_flash('err', 'La modification des articles est réservée à l’administrateur.');
    redirect('produits.php');
}

$search = trim((string)($_GET['q'] ?? ''));
$sql = 'SELECT p.*, COALESCE(s.quantite,0) AS stock_point
        FROM produits p
        LEFT JOIN points_vente_stock s ON s.produit_id = p.id AND s.point_vente_id = ?
        WHERE p.boutique_id = ? AND p.point_vente_id = ? ';
$params = [$pvId, $bid, $pvId];
if ($search !== '') {
    $sql .= ' AND (LOWER(p.code) LIKE LOWER(?) OR LOWER(p.nom) LIKE LOWER(?)) ';
    $like = $search . '%';
    $params[] = $like;
    $params[] = $like;
}
$sql .= ' ORDER BY p.code';
$st = $pdo->prepare($sql);
$st->execute($params);
$produits = $st->fetchAll();

$showAddForm = isset($_GET['ajouter']);
$produitsCount = count($produits);

$productInitials = static function (string $nom): string {
    $parts = preg_split('/\s+/u', trim($nom), 3, PREG_SPLIT_NO_EMPTY) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $w) {
        $out .= mb_strtoupper(mb_substr($w, 0, 1, 'UTF-8'), 'UTF-8');
    }
    return $out !== '' ? $out : '?';
};

$stockPillClass = static function (int $qty): string {
    if ($qty <= 5) {
        return 'products-pill--stock-low';
    }
    if ($qty <= 20) {
        return 'products-pill--stock-mid';
    }
    return 'products-pill--stock-ok';
};

$pageTitle = 'Articles — ' . APP_NAME;
$appSidebarActive = 'produits';
require __DIR__ . '/includes/layout_header.php';

foreach (['ok' => 'msg-ok', 'err' => 'msg-err'] as $k => $cls) {
    $m = flash($k === 'ok' ? 'ok' : 'err');
    if ($m) {
        echo '<p class="' . $cls . '">' . h($m) . '</p>';
    }
}
?>

<div class="card products-catalog">
    <div class="products-catalog-top">
        <h2 class="products-catalog-title">Stock · <?= h($pvNom) ?><?= $pvCode !== '' ? ' (' . h($pvCode) . ')' : '' ?> <span>(<?= (int)$produitsCount ?>)</span></h2>
        <button type="button" class="products-catalog-gear" data-dialog-open="dialog-produit-add" title="Nouvel article" aria-label="Ajouter un article" aria-haspopup="dialog" aria-controls="dialog-produit-add">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
        </button>
    </div>

    <div class="products-catalog-toolbar">
        <div class="products-catalog-filters">
            <?php if ($search !== ''): ?>
                <a class="products-filter-btn" href="produits.php">Tout afficher</a>
            <?php else: ?>
                <span class="products-filter-btn is-active" aria-hidden="true">
                    Filtrer
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                    </svg>
                </span>
            <?php endif; ?>
        </div>
        <form method="get" class="products-search-form" role="search">
            <svg class="products-search-icon" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35m1.6-5.4a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
            <input type="search" name="q" value="<?= h($search) ?>" placeholder="Rechercher" aria-label="Rechercher un article">
            <button type="submit">Rechercher</button>
        </form>
    </div>

    <?php if ($produits === []): ?>
        <p class="empty-state">Aucun article.</p>
    <?php else: ?>
        <div class="data-table-wrap">
            <table class="data products-table">
                <thead>
                <tr>
                    <th>Produit</th>
                    <th>Réf.</th>
                    <th>Stock point</th>
                    <th>Prix</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($produits as $p):
                    $stockQty = (int)$p['stock_point'];
                    $taille = trim((string)$p['taille']);
                    $couleur = trim((string)$p['couleur']);
                    $metaParts = array_filter([$taille !== '' ? $taille : null, $couleur !== '' ? $couleur : null]);
                    $meta = $metaParts !== [] ? implode(' · ', $metaParts) : 'Article';
                    $devLabel = money_devise_label((string)($p['prix_devise'] ?? MONEY_DEVISE_CDF));
                    $prixFmt = number_format((float)$p['prix_unitaire'], 2, ',', ' ');
                    $tone = (int)((int)$p['id'] % 6);
                    ?>
                    <tr>
                        <td>
                            <div class="products-cell-product">
                                <span class="products-thumb" data-tone="<?= $tone ?>" aria-hidden="true"><?= h($productInitials((string)$p['nom'])) ?></span>
                                <div class="products-name-wrap">
                                    <span class="products-name"><?= h((string)$p['nom']) ?></span>
                                    <span class="products-meta"><?= h($meta) ?></span>
                                </div>
                            </div>
                        </td>
                        <td><span class="products-id"><?= h((string)$p['code']) ?></span></td>
                        <td>
                            <span class="products-pill <?= h($stockPillClass($stockQty)) ?>"><?= $stockQty ?> pcs</span>
                        </td>
                        <td>
                            <span class="products-pill products-pill--price"><?= h($prixFmt) ?> <?= h($devLabel) ?></span>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<dialog id="dialog-produit-add" class="app-dialog"<?= $showAddForm ? ' data-dialog-autoopen' : '' ?> aria-labelledby="dialog-produit-add-title">
    <div class="app-dialog-body">
        <h2 id="dialog-produit-add-title" class="app-dialog-title">Nouvel article · entrée stock</h2>
        <form method="post" class="form-stack">
            <input type="hidden" name="action" value="create_or_stock">
            <div>
                <label for="code_new">Code article</label>
                <input type="text" id="code_new" name="code" required<?= $showAddForm ? ' autofocus' : '' ?>>
            </div>
            <div>
                <label for="nom_new">Nom</label>
                <input type="text" id="nom_new" name="nom" required>
            </div>
            <div>
                <label for="taille_new">Taille</label>
                <input type="text" id="taille_new" name="taille">
            </div>
            <div>
                <label for="couleur_new">Couleur</label>
                <input type="text" id="couleur_new" name="couleur">
            </div>
            <div>
                <label for="prix_unitaire_new">Prix unitaire</label>
                <input type="text" id="prix_unitaire_new" name="prix_unitaire" value="0">
            </div>
            <div>
                <label for="prix_devise_new">Devise du prix</label>
                <select id="prix_devise_new" name="prix_devise">
                    <option value="CDF" selected>CDF (franc congolais)</option>
                    <option value="USD">USD</option>
                </select>
            </div>
            <div>
                <label for="quantite_new">Quantité entrée · <?= h($pvNom) ?></label>
                <input type="number" id="quantite_new" name="quantite" min="1" value="1" required>
            </div>
            <div class="row-actions">
                <button type="submit" class="btn btn-success">Ajouter</button>
                <button type="button" class="btn btn-gold" data-dialog-close data-href="produits.php">Annuler</button>
            </div>
        </form>
    </div>
</dialog>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>
