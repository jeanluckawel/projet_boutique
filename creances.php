<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login();

$pdo = db();
$bid = auth_boutique_id();
if ($bid === null || $bid < 1) {
    set_flash('err', 'Session invalide.');
    redirect('login.php');
}
$isAdmin = auth_is_admin();
$canRegler = $isAdmin || auth_is_vendeur();
if ($isAdmin) {
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    redirect('admin/creances.php' . ($qs !== '' ? '?' . $qs : ''));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'payer') {
    if (!$canRegler) {
        set_flash('err', 'Vous n’avez pas l’autorisation d’enregistrer un règlement.');
        redirect('creances.php');
    }
    $cid = (int)($_POST['creance_id'] ?? 0);
    $montant = (float)str_replace(',', '.', (string)($_POST['montant'] ?? '0'));
    if (auth_is_vendeur()) {
        $pvUserCheck = (int)(auth_user()['point_vente_id'] ?? 0);
        if ($pvUserCheck > 0 && function_exists('day_is_closed_for_point') && day_is_closed_for_point($pdo, $pvUserCheck)) {
            set_flash('err', 'Journée clôturée pour votre point. Règlements bloqués.');
            redirect('creances.php');
        }
    }
    if ($cid < 1 || $montant <= 0) {
        set_flash('err', 'Montant invalide.');
        redirect('creances.php');
    }
    $pdo->beginTransaction();
    try {
        $st = $pdo->prepare(
            'SELECT c.*, v.point_vente_id FROM creances c
             INNER JOIN ventes v ON v.id = c.vente_id AND v.boutique_id = c.boutique_id
             WHERE c.id = ? AND c.boutique_id = ? FOR UPDATE'
        );
        $st->execute([$cid, $bid]);
        $c = $st->fetch();
        if (!$c) {
            $pdo->rollBack();
            set_flash('err', 'Créance introuvable.');
        } elseif (auth_is_vendeur()) {
            $pvUser = (int)(auth_user()['point_vente_id'] ?? 0);
            if ($pvUser < 1 || (int)$c['point_vente_id'] !== $pvUser) {
                $pdo->rollBack();
                set_flash('err', 'Cette créance n’appartient pas à votre point de vente.');
            }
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
                $pdo->prepare(
                    'UPDATE creances SET montant_paye = ?, solde_restant = ? WHERE id = ? AND boutique_id = ?'
                )->execute([$newPaye, $newSolde, $cid, $bid]);
                $uid = auth_user()['id'] ?? null;
                $pdo->prepare(
                    'INSERT INTO creance_reglements (creance_id, montant, utilisateur_id) VALUES (?,?,?)'
                )->execute([$cid, $paye, $uid]);
                $regId = (int)$pdo->lastInsertId();
                $pdo->commit();
                redirect('recu_reglement.php?id=' . $regId . '&autoprint=1');
            }
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('err', $e->getMessage());
    }
    redirect('creances.php');
}

$qSearch = trim((string)($_GET['q'] ?? ''));

$sql = 'SELECT c.*, cl.nom AS client_nom, cl.telephone AS client_tel, cl.code AS client_code,
        pv.nom AS point_nom, pv.code AS point_code
        FROM creances c
        JOIN clients cl ON cl.id = c.client_id AND cl.boutique_id = c.boutique_id
        JOIN ventes v ON v.id = c.vente_id AND v.boutique_id = c.boutique_id
        LEFT JOIN points_vente pv ON pv.id = v.point_vente_id AND pv.boutique_id = v.boutique_id
        WHERE c.boutique_id = ? AND c.solde_restant > 0.009';
$params = [$bid];
if (auth_is_vendeur()) {
    $pv = auth_user()['point_vente_id'] ?? null;
    if ($pv) {
        $sql .= ' AND v.point_vente_id = ?';
        $params[] = (int)$pv;
    }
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

$pageTitle = 'Créances — ' . APP_NAME;
$appSidebarActive = 'creances';
require __DIR__ . '/includes/layout_header.php';

foreach (['ok' => 'msg-ok', 'err' => 'msg-err'] as $k => $cls) {
    $m = flash($k === 'ok' ? 'ok' : 'err');
    if ($m) {
        echo '<p class="' . $cls . '">' . h($m) . '</p>';
    }
}
?>

<div class="card">
    <h2>Créances ouvertes</h2>

    <form method="get" class="page-toolbar">
        <input type="search" name="q" value="<?= h($qSearch) ?>" placeholder="Client, téléphone, code, n° facture, point…" aria-label="Recherche créances">
        <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
        <?php if ($qSearch !== ''): ?>
            <a href="creances.php" class="btn btn-gold btn-sm">Effacer</a>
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
                    <?php if ($canRegler): ?>
                        <th>Règlement</th>
                    <?php endif; ?>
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
                        <?php if ($canRegler): ?>
                            <td>
                                <form method="post" class="row-actions">
                                    <input type="hidden" name="action" value="payer">
                                    <input type="hidden" name="creance_id" value="<?= (int)$r['id'] ?>">
                                    <input type="text" name="montant" placeholder="Montant" class="input-montant-reglement" required inputmode="decimal" autocomplete="off">
                                    <button type="submit" class="btn btn-success btn-sm">OK</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>
