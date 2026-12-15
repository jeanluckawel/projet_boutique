<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/admin_auth.php';

require_admin();

$pdo = db();
$bid = auth_boutique_id();
if ($bid === null || $bid < 1) {
    set_flash('err', 'Session invalide.');
    redirect('../login.php');
}

$pointsListe = [];
try {
    $stPl = $pdo->prepare('SELECT id, nom, code FROM points_vente WHERE actif = 1 AND boutique_id = ? ORDER BY nom');
    $stPl->execute([$bid]);
    $pointsListe = $stPl->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $pointsListe = [];
}

$pvId = (int)($_GET['pv_id'] ?? $_POST['pv_id'] ?? 0);
if ($pvId < 1 && $pointsListe !== []) {
    $pvId = (int)$pointsListe[0]['id'];
}

$pvCourant = null;
foreach ($pointsListe as $pvRow) {
    if ((int)$pvRow['id'] === $pvId) {
        $pvCourant = $pvRow;
        break;
    }
}

$search = trim((string)($_GET['q'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'inventaire') {
    $pvPost = (int)($_POST['pv_id'] ?? 0);
    $qtyPost = $_POST['qty'] ?? [];
    if (!is_array($qtyPost)) {
        $qtyPost = [];
    }

    $pvPostOk = false;
    foreach ($pointsListe as $pvRow) {
        if ((int)$pvRow['id'] === $pvPost) {
            $pvPostOk = true;
            break;
        }
    }
    if ($pvPost < 1 || !$pvPostOk) {
        set_flash('err', 'Point de vente invalide.');
        redirect('inventaire.php' . ($pvPost > 0 ? '?pv_id=' . $pvPost : ''));
    }

    $ref = 'INV-' . date('Ymd-His');
    $nbAjust = 0;

    try {
        $pdo->beginTransaction();

        $stProd = $pdo->prepare('SELECT id FROM produits WHERE boutique_id = ? AND point_vente_id = ?');
        $stProd->execute([$bid, $pvPost]);
        $allIds = $stProd->fetchAll(PDO::FETCH_COLUMN);
        $allIds = array_map('intval', $allIds);

        $uidInv = auth_user()['id'] ?? null;
        $stMouv = $pdo->prepare(
            'INSERT INTO mouvements (boutique_id, produit_id, point_vente_id, quantite, type_mouvement, reference, utilisateur_id) VALUES (?,?,?,?,?,?,?)'
        );

        foreach ($allIds as $pid) {
            if ($pid < 1) {
                continue;
            }
            $old = stock_quantite($pdo, $pvPost, $pid);
            $raw = $qtyPost[(string)$pid] ?? $qtyPost[$pid] ?? null;
            if ($raw === null || $raw === '') {
                continue;
            }
            $new = max(0, (int)$raw);
            $delta = $new - $old;
            if ($delta === 0) {
                continue;
            }

            if ($delta > 0) {
                stock_entrer($pdo, $pvPost, $pid, $delta);
                $stMouv->execute([$bid, $pid, $pvPost, $delta, 'Entrée', $ref, $uidInv]);
            } else {
                $out = -$delta;
                if (!stock_sortir($pdo, $pvPost, $pid, $out)) {
                    throw new RuntimeException('Écart impossible pour le produit #' . $pid . ' (stock système incohérent).');
                }
                $stMouv->execute([$bid, $pid, $pvPost, $out, 'Sortie', $ref, $uidInv]);
            }
            $nbAjust++;
        }

        $pdo->commit();
        if ($nbAjust === 0) {
            set_flash('ok', 'Aucun écart par rapport au stock système : rien n’a été modifié.');
        } else {
            set_flash('ok', 'Inventaire enregistré : ' . $nbAjust . ' article(s) ajusté(s). Réf. mouvements : ' . $ref . '.');
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('err', $e->getMessage() !== '' ? $e->getMessage() : 'Erreur lors de l’enregistrement de l’inventaire.');
    }

    $qAfter = trim((string)($_POST['q'] ?? ''));
    $redir = 'inventaire.php?pv_id=' . $pvPost;
    if ($qAfter !== '') {
        $redir .= '&q=' . rawurlencode($qAfter);
    }
    redirect($redir);
}

$produits = [];
if ($pvCourant !== null) {
    $sql = 'SELECT p.id, p.code, p.nom, p.taille, p.couleur, COALESCE(s.quantite, 0) AS stock_point
            FROM produits p
            LEFT JOIN points_vente_stock s ON s.produit_id = p.id AND s.point_vente_id = ?
            WHERE p.boutique_id = ? AND p.point_vente_id = ? ';
    $params = [$pvId, $bid, $pvId];
    if ($search !== '') {
        $sql .= ' AND (LOWER(p.code) LIKE LOWER(?) OR LOWER(p.nom) LIKE LOWER(?)) ';
        $like = '%' . $search . '%';
        $params[] = $like;
        $params[] = $like;
    }
    $sql .= ' ORDER BY p.code';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $produits = $st->fetchAll(PDO::FETCH_ASSOC);
}

$pageTitle = 'Inventaire — ' . APP_NAME;
$adminShellNav = 'inventaire';
$adminShellHeading = 'Inventaire par point de vente';
$themeAssetsRoot = '../';
require __DIR__ . '/includes/shell_start.php';
?>

<?php
foreach (['ok' => 'msg-ok', 'err' => 'msg-err'] as $k => $cls) {
    $m = flash($k === 'ok' ? 'ok' : 'err');
    if ($m) {
        echo '<p class="' . h($cls) . '">' . h($m) . '</p>';
    }
}
?>

<div class="card" style="margin-bottom:1.25rem">
    <h2>Point de vente</h2>
    <p class="card-lead">Saisissez les quantités <strong>réellement comptées</strong> en magasin. Seules les lignes modifiées génèrent des mouvements de stock (référence <code>INV-…</code>).</p>
    <p class="card-lead" style="margin-top:0.35rem">
        <a href="inventaire_historique.php">Historique des inventaires</a> — consulter les sessions passées, détail et export PDF.
    </p>
    <?php if ($pointsListe === []): ?>
        <p class="empty-state">Aucun point actif. <a href="points_vente.php">Créer un point</a>.</p>
    <?php else: ?>
        <form method="get" class="page-toolbar" style="flex-wrap:wrap;align-items:flex-end;gap:0.65rem">
            <div>
                <label for="pv_id_sel" style="display:block;margin-bottom:0.25rem">Point</label>
                <select name="pv_id" id="pv_id_sel" onchange="this.form.submit()">
                    <?php foreach ($pointsListe as $pv): ?>
                        <option value="<?= (int)$pv['id'] ?>" <?= (int)$pv['id'] === $pvId ? 'selected' : '' ?>>
                            <?= h((string)$pv['nom']) ?> (<?= h((string)$pv['code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="q_inv" style="display:block;margin-bottom:0.25rem">Filtrer</label>
                <input type="search" name="q" id="q_inv" value="<?= h($search) ?>" placeholder="Code ou nom…" style="min-width:200px">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Afficher</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($pvCourant !== null && $pointsListe !== []): ?>
    <?php if ($produits === []): ?>
        <div class="card">
            <p class="empty-state"><?= $search !== '' ? 'Aucun article ne correspond au filtre.' : 'Aucun article en base.' ?></p>
        </div>
    <?php else: ?>
        <form method="post">
            <input type="hidden" name="action" value="inventaire">
            <input type="hidden" name="pv_id" value="<?= (int)$pvId ?>">
            <?php if ($search !== ''): ?>
                <input type="hidden" name="q" value="<?= h($search) ?>">
            <?php endif; ?>

            <div class="card" style="margin-bottom:1rem">
                <div class="card-heading-row">
                    <h2>Comptage — <?= h((string)$pvCourant['nom']) ?></h2>
                    <button type="submit" class="btn btn-success btn-sm">Enregistrer l’inventaire</button>
                </div>
                <p class="card-lead" style="margin-top:-0.25rem">
                    Stock actuel du point = colonne « Système ». Remplacez par la quantité physique dans « Compté ».
                </p>
            </div>

            <div class="data-table-wrap">
                <table class="data">
                    <thead>
                    <tr>
                        <th>Code</th>
                        <th>Article</th>
                        <th>Taille</th>
                        <th>Couleur</th>
                        <th class="num">Système</th>
                        <th class="num">Compté</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($produits as $p): ?>
                        <?php
                        $sp = (int)$p['stock_point'];
                        $pid = (int)$p['id'];
                        ?>
                        <tr>
                            <td><?= h((string)$p['code']) ?></td>
                            <td><?= h((string)$p['nom']) ?></td>
                            <td><?= h((string)$p['taille']) ?></td>
                            <td><?= h((string)$p['couleur']) ?></td>
                            <td class="num"><?= $sp ?></td>
                            <td class="num" style="min-width:5rem">
                                <input
                                    type="number"
                                    name="qty[<?= $pid ?>]"
                                    value="<?= $sp ?>"
                                    min="0"
                                    step="1"
                                    style="max-width:5.5rem;text-align:right;padding:0.35rem 0.45rem"
                                    aria-label="Quantité comptée pour <?= h((string)$p['code']) ?>"
                                >
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <p class="no-print" style="margin-top:1rem">
                <button type="submit" class="btn btn-success">Enregistrer l’inventaire</button>
            </p>
        </form>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/includes/shell_end.php'; ?>
