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
$stPv = $pdo->prepare('SELECT id, nom, code FROM points_vente WHERE actif = 1 AND boutique_id = ? ORDER BY nom');
$stPv->execute([$bid]);
$points = $stPv->fetchAll(PDO::FETCH_ASSOC);
$pvId = (int)($_GET['pv'] ?? 0);
if ($pvId < 1 && $points !== []) {
    $pvId = (int)$points[0]['id'];
}

$today = date('Y-m-d');
$st = $pdo->prepare(
    'SELECT v.id, v.numero_facture, v.date_vente, v.client_nom, v.mode_paiement, v.montant_total, v.devise
     FROM ventes v
     WHERE v.point_vente_id = ? AND v.boutique_id = ? AND DATE(v.date_vente) = ?
     ORDER BY v.date_vente DESC
     LIMIT 200'
);
$st->execute([$pvId, $bid, $today]);
$ventes = $st->fetchAll(PDO::FETCH_ASSOC);

$adminShellNav = 'vente';
$adminShellHeading = 'Vente';
$pageTitle = 'Vente — Administration — ' . APP_NAME;
$themeAssetsRoot = '../';
require __DIR__ . '/includes/shell_start.php';
?>

<div class="card" style="margin-bottom:1rem">
    <h2>Caisse (accès rapide)</h2>
    <p class="card-lead">La sidebar admin reste fixe. Cette page donne la vue opérationnelle des ventes par point pour la journée.</p>
    <div class="row-actions">
        <a class="btn btn-gold" href="historique_point.php?pv_id=<?= (int)$pvId ?>&amp;date_debut=<?= h($today) ?>&amp;date_fin=<?= h($today) ?>">Historique du point</a>
    </div>
</div>

<div class="card">
    <h2>Ventes du jour</h2>
    <div class="page-toolbar" style="margin:0 0 0.9rem 0;gap:0.45rem;flex-wrap:wrap">
        <?php foreach ($points as $pv): ?>
            <a class="btn btn-sm <?= $pvId === (int)$pv['id'] ? 'btn-primary' : 'btn-gold' ?>" href="vente.php?pv=<?= (int)$pv['id'] ?>">
                <?= h((string)$pv['code']) ?> - <?= h((string)$pv['nom']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($ventes === []): ?>
        <p class="empty-state">Aucune vente aujourd’hui sur ce point.</p>
    <?php else: ?>
        <div class="data-table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>N°</th>
                    <th>Date</th>
                    <th>Client</th>
                    <th>Mode</th>
                    <th>Montant</th>
                    <th>Détail</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($ventes as $v): ?>
                    <tr>
                        <td><?= h((string)$v['numero_facture']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime((string)$v['date_vente'])) ?></td>
                        <td><?= $v['client_nom'] !== '' ? h((string)$v['client_nom']) : '—' ?></td>
                        <td><?= h((string)$v['mode_paiement']) ?></td>
                        <td><?= number_format((float)$v['montant_total'], 2, ',', ' ') ?> <?= h((string)$v['devise']) ?></td>
                        <td><a class="btn btn-primary btn-sm" href="../ticket.php?id=<?= (int)$v['id'] ?>&amp;from=admin&amp;pv_id=<?= (int)$pvId ?>&amp;date_debut=<?= h($today) ?>&amp;date_fin=<?= h($today) ?>">Détail</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/shell_end.php'; ?>
