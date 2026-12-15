<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/admin_auth.php';

require_admin();
pv_require();

$pdo = db();
$bid = auth_boutique_id();
if ($bid === null || $bid < 1) {
    set_flash('err', 'Session invalide.');
    redirect('../login.php');
}
$pvId = (int)pv_current_id();
$stPts = $pdo->prepare('SELECT id, nom, code FROM points_vente WHERE actif = 1 AND boutique_id = ? ORDER BY nom');
$stPts->execute([$bid]);
$points = $stPts->fetchAll(PDO::FETCH_ASSOC);
$pvView = (int)($_GET['pv'] ?? $pvId);
if ($pvView < 1) {
    $pvView = $pvId;
}
$chkPvView = $pdo->prepare('SELECT id, nom, code FROM points_vente WHERE id = ? AND boutique_id = ? AND actif = 1');
$chkPvView->execute([$pvView, $bid]);
$pvViewRow = $chkPvView->fetch(PDO::FETCH_ASSOC);
if (!$pvViewRow) {
    $pvView = $pvId;
    $pvViewRow = pv_load($pdo, $pvView);
}
$pvViewNom = $pvViewRow ? (string)$pvViewRow['nom'] : 'Point courant';
$pvViewCode = $pvViewRow ? (string)$pvViewRow['code'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $pvTarget = (int)($_POST['pv'] ?? $pvView);
    if ($pvTarget < 1) {
        $pvTarget = $pvView;
    }
    $stPvOkPost = $pdo->prepare('SELECT id FROM points_vente WHERE id = ? AND boutique_id = ? AND actif = 1');
    $stPvOkPost->execute([$pvTarget, $bid]);
    if (!$stPvOkPost->fetch()) {
        set_flash('err', 'Point de vente invalide.');
        redirect('produits.php');
    }

    if ($action === 'create_or_stock') {
        $code = trim((string)($_POST['code'] ?? ''));
        $nom = trim((string)($_POST['nom'] ?? ''));
        $taille = trim((string)($_POST['taille'] ?? ''));
        $couleur = trim((string)($_POST['couleur'] ?? ''));
        $prix = (float)str_replace(',', '.', (string)($_POST['prix_unitaire'] ?? '0'));
        $prixDev = money_normalize_devise((string)($_POST['prix_devise'] ?? 'CDF'));
        $qte = (int)($_POST['quantite'] ?? 0);

        $createPv = (int)($_POST['point_vente_id'] ?? $pvTarget);
        if ($createPv < 1) {
            $createPv = $pvTarget;
        }
        $stPvCreate = $pdo->prepare('SELECT id FROM points_vente WHERE id = ? AND boutique_id = ? AND actif = 1');
        $stPvCreate->execute([$createPv, $bid]);
        if (!$stPvCreate->fetch()) {
            set_flash('err', 'Choisissez un point de vente valide.');
            redirect('produits.php?ajouter=1&pv=' . $pvTarget);
        }

        if ($code === '' || $nom === '' || $qte <= 0) {
            set_flash('err', 'Code, nom et quantité valides obligatoires.');
            redirect('produits.php?ajouter=1&pv=' . $createPv);
        }

        $st = $pdo->prepare('SELECT id FROM produits WHERE code = ? AND boutique_id = ? AND point_vente_id = ?');
        $st->execute([$code, $bid, $createPv]);
        $ex = $st->fetch();

        if ($ex) {
            $pid = (int)$ex['id'];
            stock_entrer($pdo, $createPv, $pid, $qte);
            $pdo->prepare('UPDATE produits SET stock_initial = stock_initial + ? WHERE id = ? AND boutique_id = ?')->execute([$qte, $pid, $bid]);
        } else {
            $pdo->prepare(
                'INSERT INTO produits (boutique_id, point_vente_id, code, nom, taille, couleur, prix_unitaire, prix_devise, stock_initial, stock_actuel)
                 VALUES (?,?,?,?,?,?,?,?,?,0)'
            )->execute([$bid, $createPv, $code, $nom, $taille, $couleur, $prix, $prixDev, $qte]);
            $pid = (int)$pdo->lastInsertId();
            stock_entrer($pdo, $createPv, $pid, $qte);
        }

        $stMc = $pdo->prepare('SELECT COUNT(*) FROM mouvements WHERE boutique_id = ?');
        $stMc->execute([$bid]);
        $ref = 'ENT' . str_pad((string)$stMc->fetchColumn(), 3, '0', STR_PAD_LEFT);
        $pdo->prepare(
            'INSERT INTO mouvements (boutique_id, produit_id, point_vente_id, quantite, type_mouvement, reference) VALUES (?,?,?,?,?,?)'
        )->execute([$bid, $pid, $createPv, $qte, 'Entrée', $ref]);

        set_flash('ok', 'Article enregistré pour le point choisi.');
        redirect('produits.php?pv=' . $createPv . '&ajouter=1');
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $code = trim((string)($_POST['code'] ?? ''));
        $nom = trim((string)($_POST['nom'] ?? ''));
        $taille = trim((string)($_POST['taille'] ?? ''));
        $couleur = trim((string)($_POST['couleur'] ?? ''));
        $prix = (float)str_replace(',', '.', (string)($_POST['prix_unitaire'] ?? '0'));
        $prixDev = money_normalize_devise((string)($_POST['prix_devise'] ?? 'CDF'));
        $stockCePoint = (int)($_POST['stock_ce_point'] ?? 0);
        $editPv = (int)($_POST['point_vente_id'] ?? $pvTarget);
        if ($editPv < 1) {
            $editPv = $pvTarget;
        }
        $stPvEdit = $pdo->prepare('SELECT id FROM points_vente WHERE id = ? AND boutique_id = ? AND actif = 1');
        $stPvEdit->execute([$editPv, $bid]);
        if (!$stPvEdit->fetch()) {
            set_flash('err', 'Point de vente invalide.');
            redirect('produits.php?pv=' . $pvTarget);
        }

        if ($id < 1 || $code === '' || $nom === '') {
            set_flash('err', 'Données invalides.');
        } else {
            $st = $pdo->prepare('SELECT id FROM produits WHERE id = ? AND boutique_id = ?');
            $st->execute([$id, $bid]);
            if (!$st->fetch()) {
                set_flash('err', 'Article introuvable.');
            } else {
                $pdo->prepare(
                    'UPDATE produits SET point_vente_id=?, code=?, nom=?, taille=?, couleur=?, prix_unitaire=?, prix_devise=? WHERE id=? AND boutique_id=?'
                )->execute([$editPv, $code, $nom, $taille, $couleur, $prix, $prixDev, $id, $bid]);
                stock_definir_point($pdo, $editPv, $id, $stockCePoint);
                set_flash('ok', 'Article modifié.');
            }
        }
        redirect('produits.php?pv=' . $editPv);
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('DELETE FROM produits WHERE id = ? AND boutique_id = ? AND point_vente_id = ?')->execute([$id, $bid, $pvTarget]);
            set_flash('ok', 'Article supprimé.');
        }
        redirect('produits.php?pv=' . $pvTarget);
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$sql = 'SELECT p.*, COALESCE(s.quantite,0) AS stock_point
        FROM produits p
        LEFT JOIN points_vente_stock s ON s.produit_id = p.id AND s.point_vente_id = ?
        WHERE p.boutique_id = ? AND p.point_vente_id = ? ';
$params = [$pvView, $bid, $pvView];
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

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$editRow = null;
$editStockPoint = 0;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM produits WHERE id = ? AND boutique_id = ? AND point_vente_id = ?');
    $st->execute([$editId, $bid, $pvView]);
    $editRow = $st->fetch();
    if ($editRow) {
        $editStockPoint = stock_quantite($pdo, $pvView, $editId);
    }
}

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

$adminShellNav = 'produits';
$adminShellHeading = 'Articles';
$pageTitle = 'Articles — Administration — ' . APP_NAME;
$themeAssetsRoot = '../';
require __DIR__ . '/includes/shell_start.php';
?>

<?php
$m = flash('ok');
if ($m) {
    echo '<p class="msg-ok">' . h($m) . '</p>';
}
$e = flash('err');
if ($e) {
    echo '<p class="msg-err">' . h($e) . '</p>';
}
?>

<div class="card products-catalog">
    <div class="products-catalog-top">
        <h2 class="products-catalog-title">Stock · <?= h($pvViewNom) ?><?= $pvViewCode !== '' ? ' (' . h($pvViewCode) . ')' : '' ?> <span>(<?= (int)$produitsCount ?>)</span></h2>
        <button type="button" class="products-catalog-gear" data-dialog-open="dialog-produit-add" title="Nouvel article" aria-label="Ajouter un article" aria-haspopup="dialog" aria-controls="dialog-produit-add">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
        </button>
    </div>

    <div class="products-catalog-toolbar">
        <div class="products-catalog-filters" role="group" aria-label="Points de vente">
            <?php foreach ($points as $pv): ?>
                <a class="products-filter-btn<?= $pvView === (int)$pv['id'] ? ' is-active' : '' ?>"
                   href="produits.php?pv=<?= (int)$pv['id'] ?>&amp;q=<?= urlencode($search) ?>">
                    <?= h((string)$pv['code']) ?>
                </a>
            <?php endforeach; ?>
            <?php if ($search !== ''): ?>
                <a class="products-filter-btn" href="produits.php?pv=<?= (int)$pvView ?>">Tout afficher</a>
            <?php endif; ?>
        </div>
        <form method="get" class="products-search-form" role="search">
            <input type="hidden" name="pv" value="<?= (int)$pvView ?>">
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
                    <th class="no-print">Actions</th>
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
                        <td class="no-print">
                            <div class="products-actions">
                                <a class="products-action" href="produits.php?edit=<?= (int)$p['id'] ?>&amp;pv=<?= (int)$pvView ?>">Modifier</a>
                                <form method="post" class="products-inline-form" onsubmit="return confirm('Supprimer cet article ?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                    <input type="hidden" name="pv" value="<?= (int)$pvView ?>">
                                    <button type="submit" class="products-action products-action--danger">Supprimer</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($editRow): ?>
<dialog id="dialog-produit-edit" class="app-dialog" data-dialog-autoopen aria-labelledby="dialog-produit-edit-title">
    <div class="app-dialog-body">
        <h2 id="dialog-produit-edit-title" class="app-dialog-title">Modifier l’article</h2>
        <form method="post" class="form-stack">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
            <input type="hidden" name="pv" value="<?= (int)$pvView ?>">
            <div>
                <label for="point_vente_id_edit">Point de vente</label>
                <select id="point_vente_id_edit" name="point_vente_id" required>
                    <?php foreach ($points as $p): ?>
                        <option value="<?= (int)$p['id'] ?>" <?= (int)($editRow['point_vente_id'] ?? $pvView) === (int)$p['id'] ? 'selected' : '' ?>>
                            <?= h((string)$p['code']) ?> — <?= h((string)$p['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label for="code">Code</label><input type="text" id="code" name="code" value="<?= h((string)$editRow['code']) ?>" required></div>
            <div><label for="nom">Nom</label><input type="text" id="nom" name="nom" value="<?= h((string)$editRow['nom']) ?>" required></div>
            <div><label for="taille">Taille</label><input type="text" id="taille" name="taille" value="<?= h((string)$editRow['taille']) ?>"></div>
            <div><label for="couleur">Couleur</label><input type="text" id="couleur" name="couleur" value="<?= h((string)$editRow['couleur']) ?>"></div>
            <div><label for="prix_unitaire">Prix unitaire</label><input type="text" id="prix_unitaire" name="prix_unitaire" value="<?= h((string)$editRow['prix_unitaire']) ?>"></div>
            <div><label for="prix_devise">Devise du prix</label>
                <select id="prix_devise" name="prix_devise">
                    <option value="CDF"<?= money_normalize_devise((string)($editRow['prix_devise'] ?? '')) === MONEY_DEVISE_CDF ? ' selected' : '' ?>>CDF (franc congolais)</option>
                    <option value="USD"<?= money_normalize_devise((string)($editRow['prix_devise'] ?? '')) === MONEY_DEVISE_USD ? ' selected' : '' ?>>USD</option>
                </select>
            </div>
            <div>
                <label for="stock_ce_point">Stock à <?= h($pvViewNom) ?></label>
                <input type="number" id="stock_ce_point" name="stock_ce_point" min="0" value="<?= (int)$editStockPoint ?>">
                <p style="margin:0.35rem 0 0;color:var(--muted);font-size:0.9rem">Le stock est indépendant à chaque point de vente.</p>
            </div>
            <div class="row-actions">
                <button type="submit" class="btn btn-primary">Enregistrer</button>
                <button type="button" class="btn btn-gold" data-dialog-close data-href="produits.php?pv=<?= (int)$pvView ?>">Annuler</button>
            </div>
        </form>
    </div>
</dialog>
<?php endif; ?>

<dialog id="dialog-produit-add" class="app-dialog"<?= $showAddForm && !$editRow ? ' data-dialog-autoopen' : '' ?> aria-labelledby="dialog-produit-add-title">
    <div class="app-dialog-body">
        <h2 id="dialog-produit-add-title" class="app-dialog-title">Nouvel article · entrée stock</h2>
        <form method="post" class="form-stack">
            <input type="hidden" name="action" value="create_or_stock">
            <input type="hidden" name="pv" value="<?= (int)$pvView ?>">
            <div>
                <label for="point_vente_id_new">Point de vente</label>
                <select id="point_vente_id_new" name="point_vente_id" required>
                    <?php foreach ($points as $p): ?>
                        <option value="<?= (int)$p['id'] ?>" <?= $pvView === (int)$p['id'] ? 'selected' : '' ?>>
                            <?= h((string)$p['code']) ?> — <?= h((string)$p['nom']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label for="code_new">Code article</label><input type="text" id="code_new" name="code" required<?= $showAddForm && !$editRow ? ' autofocus' : '' ?>></div>
            <div><label for="nom_new">Nom</label><input type="text" id="nom_new" name="nom" required></div>
            <div><label for="taille_new">Taille</label><input type="text" id="taille_new" name="taille"></div>
            <div><label for="couleur_new">Couleur</label><input type="text" id="couleur_new" name="couleur"></div>
            <div><label for="prix_unitaire_new">Prix unitaire</label><input type="text" id="prix_unitaire_new" name="prix_unitaire" value="0"></div>
            <div><label for="prix_devise_new">Devise du prix</label>
                <select id="prix_devise_new" name="prix_devise">
                    <option value="CDF" selected>CDF (franc congolais)</option>
                    <option value="USD">USD</option>
                </select>
            </div>
            <div>
                <label for="quantite_new">Quantité entrée (sur le point choisi)</label>
                <input type="number" id="quantite_new" name="quantite" min="1" value="1" required>
            </div>
            <div class="row-actions">
                <button type="submit" class="btn btn-success">Ajouter</button>
                <button type="button" class="btn btn-gold" data-dialog-close data-href="produits.php?pv=<?= (int)$pvView ?>">Annuler</button>
            </div>
        </form>
    </div>
</dialog>

<?php require __DIR__ . '/includes/shell_end.php'; ?>
