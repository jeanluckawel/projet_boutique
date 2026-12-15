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
$clientId = (int)($_GET['id'] ?? 0);
if ($clientId < 1) {
    set_flash('err', 'Client invalide.');
    redirect('clients.php');
}

$sqlClient = 'SELECT * FROM clients WHERE id = ? AND boutique_id = ?';
$paramsClient = [$clientId, $bid];
if (auth_is_vendeur()) {
    $pvClient = (int)(auth_user()['point_vente_id'] ?? 0);
    if ($pvClient > 0) {
        $sqlClient .= ' AND point_vente_id = ?';
        $paramsClient[] = $pvClient;
    }
}
$st = $pdo->prepare($sqlClient);
$st->execute($paramsClient);
$client = $st->fetch();
if (!$client) {
    set_flash('err', 'Client introuvable.');
    redirect('clients.php');
}

$pvFilter = '';
$paramsV = [$clientId, $bid];
$paramsC = [$clientId, $bid];
$paramsR = [$clientId, $bid];
if (auth_is_vendeur()) {
    $pv = auth_user()['point_vente_id'] ?? null;
    if ($pv) {
        $pvFilter = ' AND v.point_vente_id = ? ';
        $paramsV[] = (int)$pv;
        $paramsC[] = (int)$pv;
        $paramsR[] = (int)$pv;
    }
}

$sqlV = 'SELECT v.*, pv.nom AS point_nom, pv.code AS point_code
         FROM ventes v
         LEFT JOIN points_vente pv ON pv.id = v.point_vente_id AND pv.boutique_id = v.boutique_id
         WHERE v.client_id = ? AND v.boutique_id = ?' . $pvFilter . ' ORDER BY v.date_vente DESC';
$st = $pdo->prepare($sqlV);
$st->execute($paramsV);
$ventes = $st->fetchAll();

$sqlC = 'SELECT c.*, v.point_vente_id, pv.nom AS point_nom, pv.code AS point_code
          FROM creances c
          JOIN ventes v ON v.id = c.vente_id AND v.boutique_id = c.boutique_id
          LEFT JOIN points_vente pv ON pv.id = v.point_vente_id AND pv.boutique_id = v.boutique_id
          WHERE c.client_id = ? AND c.boutique_id = ?' . $pvFilter . ' ORDER BY c.updated_at DESC';
$st = $pdo->prepare($sqlC);
$st->execute($paramsC);
$creances = $st->fetchAll();

$sqlR = 'SELECT r.id AS reglement_id, r.montant, r.date_heure, r.creance_id,
                c.num_facture, c.montant_du, c.montant_paye, c.solde_restant,
                v.point_vente_id, pv.nom AS point_nom, pv.code AS point_code,
                u.nom AS caissier_nom
         FROM creance_reglements r
         INNER JOIN creances c ON c.id = r.creance_id
         INNER JOIN ventes v ON v.id = c.vente_id AND v.boutique_id = c.boutique_id
         LEFT JOIN points_vente pv ON pv.id = v.point_vente_id AND pv.boutique_id = v.boutique_id
         LEFT JOIN utilisateurs u ON u.id = r.utilisateur_id AND u.boutique_id = c.boutique_id
         WHERE c.client_id = ? AND c.boutique_id = ?' . $pvFilter . '
         ORDER BY r.date_heure DESC';
$st = $pdo->prepare($sqlR);
$st->execute($paramsR);
$reglements = $st->fetchAll();

$pageTitle = 'Historique — ' . (string)$client['nom'];
$appSidebarActive = 'clients';
require __DIR__ . '/includes/layout_header.php';
?>

<div class="card">
    <h2>Historique — <?= h((string)$client['nom']) ?></h2>
    <p><?= h((string)$client['code']) ?> · <?= h((string)$client['telephone']) ?></p>
    <p><a href="clients.php">← Retour aux clients</a></p>
</div>

<div class="card">
    <h2>Ventes enregistrées<?= auth_is_vendeur() ? ' (votre point)' : '' ?></h2>
    <?php if ($ventes === []): ?>
        <p class="empty-state">Aucune vente.</p>
    <?php else: ?>
        <div class="data-table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Facture</th>
                    <th>Date et heure</th>
                    <th>Point</th>
                    <th class="num">Montant</th>
                    <th>Mode</th>
                    <th class="no-print">Détail</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($ventes as $v): ?>
                    <tr>
                        <td><?= h((string)$v['numero_facture']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime((string)$v['date_vente'])) ?></td>
                        <td><?= !empty($v['point_nom']) ? h((string)$v['point_nom']) : '—' ?></td>
                        <td class="num"><?= number_format((float)$v['montant_total'], 2, ',', ' ') ?> <?= h((string)$v['devise']) ?></td>
                        <td><?= h((string)$v['mode_paiement']) ?></td>
                        <td class="no-print">
                            <a class="btn btn-primary btn-sm" href="ticket.php?id=<?= (int)$v['id'] ?>&amp;from=client&amp;cid=<?= (int)$clientId ?>">Voir le détail</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Historique des règlements (dettes)</h2>
    <?php if ($reglements === []): ?>
        <p class="empty-state">Aucun règlement enregistré.</p>
    <?php else: ?>
        <div class="data-table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Date et heure</th>
                    <th>Facture dette</th>
                    <th>Point</th>
                    <th class="num">Montant versé</th>
                    <th>Enregistré par</th>
                    <th class="no-print">Reçu</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($reglements as $r): ?>
                    <tr>
                        <td><?= date('d/m/Y H:i', strtotime((string)$r['date_heure'])) ?></td>
                        <td><?= h((string)$r['num_facture']) ?></td>
                        <td><?= !empty($r['point_nom']) ? h((string)$r['point_nom']) . ' (' . h((string)$r['point_code']) . ')' : '—' ?></td>
                        <td class="num"><?= number_format((float)$r['montant'], 2, ',', ' ') ?></td>
                        <td><?= !empty($r['caissier_nom']) ? h((string)$r['caissier_nom']) : '—' ?></td>
                        <td class="no-print">
                            <a class="btn btn-gold btn-sm" href="recu_reglement.php?id=<?= (int)$r['reglement_id'] ?>">Reçu</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>État des créances (par facture)</h2>
    <?php if ($creances === []): ?>
        <p class="empty-state">Aucune ligne de créance.</p>
    <?php else: ?>
        <div class="data-table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Facture</th>
                    <th>Point</th>
                    <th class="num">Dû</th>
                    <th class="num">Payé (cumul)</th>
                    <th class="num">Solde</th>
                    <th>Dernière maj.</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($creances as $c): ?>
                    <tr>
                        <td><?= h((string)$c['num_facture']) ?></td>
                        <td><?= !empty($c['point_nom']) ? h((string)$c['point_nom']) : '—' ?></td>
                        <td class="num"><?= number_format((float)$c['montant_du'], 2, ',', ' ') ?></td>
                        <td class="num"><?= number_format((float)$c['montant_paye'], 2, ',', ' ') ?></td>
                        <td class="num"><strong><?= number_format((float)$c['solde_restant'], 2, ',', ' ') ?></strong></td>
                        <td><?= date('d/m/Y H:i', strtotime((string)$c['updated_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>
