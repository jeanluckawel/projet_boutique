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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'payer') {
    $cid = (int)($_POST['creance_id'] ?? 0);
    $montant = (float)str_replace(',', '.', (string)($_POST['montant'] ?? '0'));
    $pvBack = trim((string)($_POST['pv'] ?? 'all'));
    if ($cid < 1 || $montant <= 0) {
        set_flash('err', 'Montant invalide.');
        redirect('creances.php' . ($pvBack !== '' ? '?pv=' . rawurlencode($pvBack) : ''));
    }
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare(
            'SELECT c.* FROM creances c
             INNER JOIN ventes v ON v.id = c.vente_id AND v.boutique_id = c.boutique_id
             WHERE c.id = ? AND c.boutique_id = ? FOR UPDATE'
        );
        $st->execute([$cid, $bid]);
        $c = $st->fetch();
        if (!$c) {
            $pdo->rollBack();
            set_flash('err', 'Créance introuvable.');
        }

        if ($pdo->inTransaction() && $c) {
            $solde = (float)$c['solde_restant'];
            if ($solde <= 0.009) {
                $pdo->rollBack();
                set_flash('err', 'Cette créance est déjà soldée.');
            } else {
                $paye = min($montant, $solde);
                $newPaye = (float)$c['montant_paye'] + $paye;
                $newSolde = $solde - $paye;
                $pdo->prepare('UPDATE creances SET montant_paye = ?, solde_restant = ? WHERE id = ?')
                    ->execute([$newPaye, $newSolde, $cid]);
                $uid = auth_user()['id'] ?? null;
                $pdo->prepare('INSERT INTO creance_reglements (creance_id, montant, utilisateur_id) VALUES (?,?,?)')
                    ->execute([$cid, $paye, $uid]);
                $regId = (int)$pdo->lastInsertId();
                $pdo->commit();
                redirect('../recu_reglement.php?id=' . $regId . '&autoprint=1');
            }
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('err', $e->getMessage());
    }
    redirect('creances.php' . ($pvBack !== '' ? '?pv=' . rawurlencode($pvBack) : ''));
}

$qSearch = trim((string)($_GET['q'] ?? ''));
$pvRaw = trim((string)($_GET['pv'] ?? 'all'));
$pvFilter = 'all';
if ($pvRaw !== 'all' && ctype_digit($pvRaw) && (int)$pvRaw > 0) {
    $pvFilter = (string)((int)$pvRaw);
}
$stPv = $pdo->prepare('SELECT id, nom, code FROM points_vente WHERE actif = 1 AND boutique_id = ? ORDER BY nom');
$stPv->execute([$bid]);
$points = $stPv->fetchAll(PDO::FETCH_ASSOC);

$sql = 'SELECT c.*, cl.nom AS client_nom, cl.telephone AS client_tel, cl.code AS client_code,
        pv.nom AS point_nom, pv.code AS point_code
        FROM creances c
        JOIN clients cl ON cl.id = c.client_id AND cl.boutique_id = c.boutique_id
        JOIN ventes v ON v.id = c.vente_id AND v.boutique_id = c.boutique_id
        LEFT JOIN points_vente pv ON pv.id = v.point_vente_id AND pv.boutique_id = v.boutique_id
        WHERE c.boutique_id = ? AND c.solde_restant > 0.009';
$params = [$bid];
if ($pvFilter !== 'all') {
    $sql .= ' AND v.point_vente_id = ?';
    $params[] = (int)$pvFilter;
}
if ($qSearch !== '') {
    $like = '%' . $qSearch . '%';
    $sql .= ' AND (cl.nom LIKE ? OR cl.telephone LIKE ? OR cl.code LIKE ? OR c.num_facture LIKE ? OR pv.nom LIKE ? OR pv.code LIKE ?)';
    array_push($params, $like, $like, $like, $like, $like, $like);
}
$sql .= ' ORDER BY c.updated_at DESC';
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$adminShellNav = 'creances';
$adminShellHeading = 'Créances';
$pageTitle = 'Créances — Administration — ' . APP_NAME;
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

<div class="card">
    <h2>Créances ouvertes</h2>

    <div class="page-toolbar" style="margin:0 0 0.9rem 0;gap:0.45rem;flex-wrap:wrap">
        <a class="btn btn-sm <?= $pvFilter === 'all' ? 'btn-primary' : 'btn-gold' ?>" href="creances.php?q=<?= urlencode($qSearch) ?>">Tous les points</a>
        <?php foreach ($points as $pv): ?>
            <?php $pvBtnId = (string)((int)$pv['id']); ?>
            <a class="btn btn-sm <?= $pvFilter === $pvBtnId ? 'btn-primary' : 'btn-gold' ?>" href="creances.php?pv=<?= (int)$pv['id'] ?>&amp;q=<?= urlencode($qSearch) ?>">
                <?= h((string)$pv['code']) ?> - <?= h((string)$pv['nom']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <form method="get" class="page-toolbar">
        <?php if ($pvFilter !== 'all'): ?>
            <input type="hidden" name="pv" value="<?= h($pvFilter) ?>">
        <?php endif; ?>
        <input type="search" name="q" value="<?= h($qSearch) ?>" placeholder="Client, téléphone, code, n° facture, point…" aria-label="Recherche créances">
        <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
        <?php if ($qSearch !== ''): ?>
            <a href="creances.php<?= $pvFilter !== 'all' ? '?pv=' . urlencode($pvFilter) : '' ?>" class="btn btn-gold btn-sm">Effacer</a>
        <?php endif; ?>
    </form>

    <?php if ($rows === []): ?>
        <p class="empty-state"><?= $qSearch !== '' ? 'Aucune créance ne correspond à votre recherche.' : 'Aucune créance en cours.' ?></p>
    <?php else: ?>
        <div class="data-table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Client</th>
                    <th>Point</th>
                    <th>Facture</th>
                    <th>Dû</th>
                    <th>Payé</th>
                    <th>Solde</th>
                    <th>Règlement</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= h((string)$r['client_code']) ?> — <?= h((string)$r['client_nom']) ?><br><small><?= h((string)$r['client_tel']) ?></small></td>
                        <td><?= !empty($r['point_nom']) ? h((string)$r['point_nom']) . ' (' . h((string)$r['point_code']) . ')' : '—' ?></td>
                        <td><?= h((string)$r['num_facture']) ?></td>
                        <td class="num"><?= number_format((float)$r['montant_du'], 2, ',', ' ') ?></td>
                        <td class="num"><?= number_format((float)$r['montant_paye'], 2, ',', ' ') ?></td>
                        <td class="num"><strong><?= number_format((float)$r['solde_restant'], 2, ',', ' ') ?></strong></td>
                        <td>
                            <form method="post" class="row-actions">
                                <input type="hidden" name="action" value="payer">
                                <input type="hidden" name="creance_id" value="<?= (int)$r['id'] ?>">
                                <input type="hidden" name="pv" value="<?= h($pvFilter) ?>">
                                <input type="text" name="montant" placeholder="Montant" class="input-montant-reglement" required inputmode="decimal" autocomplete="off">
                                <button type="submit" class="btn btn-success btn-sm">OK</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/shell_end.php'; ?>
