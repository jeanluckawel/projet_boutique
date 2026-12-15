<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/thermal_print.php';

require_login();

$id = (int)($_GET['id'] ?? 0);
if ($id < 1) {
    set_flash('err', 'Reçu introuvable.');
    redirect('creances.php');
}

$pdo = db();
$bid = auth_boutique_id();
if ($bid === null || $bid < 1) {
    set_flash('err', 'Session invalide.');
    redirect('login.php');
}
$st = $pdo->prepare(
    'SELECT r.id AS reglement_id, r.montant AS reg_montant, r.date_heure,
            c.id AS creance_id, c.client_id, c.num_facture, c.montant_du, c.montant_paye, c.solde_restant,
            cl.nom AS client_nom, cl.telephone AS client_tel, cl.code AS client_code,
            v.point_vente_id, v.devise, v.numero_facture AS vente_numero,
            pv.nom AS point_nom, pv.code AS point_code,
            u.nom AS caissier_nom
     FROM creance_reglements r
     INNER JOIN creances c ON c.id = r.creance_id
     INNER JOIN clients cl ON cl.id = c.client_id AND cl.boutique_id = c.boutique_id
     INNER JOIN ventes v ON v.id = c.vente_id AND v.boutique_id = c.boutique_id
     LEFT JOIN points_vente pv ON pv.id = v.point_vente_id AND pv.boutique_id = v.boutique_id
     LEFT JOIN utilisateurs u ON u.id = r.utilisateur_id AND u.boutique_id = c.boutique_id
     WHERE r.id = ? AND c.boutique_id = ?'
);
$st->execute([$id, $bid]);
$row = $st->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    set_flash('err', 'Reçu introuvable.');
    redirect('creances.php');
}

if (auth_is_vendeur()) {
    $pvUser = (int)(auth_user()['point_vente_id'] ?? 0);
    if ($pvUser < 1 || (int)$row['point_vente_id'] !== $pvUser) {
        set_flash('err', 'Accès refusé à ce reçu.');
        redirect('creances.php');
    }
}

$backHref = auth_is_admin() ? 'admin/creances.php' : 'creances.php';
$row['boutique_id'] = $bid;
$wantThermal = isset($_GET['thermal']) && (string)$_GET['thermal'] === '1';
$autoThermal = isset($_GET['autoprint']) && (string)$_GET['autoprint'] === '1';

if ($wantThermal || $autoThermal) {
    $ok = false;
    try {
        $ok = thermal_print_reglement($row);
    } catch (Throwable $e) {
        $ok = false;
    }
    if ($ok || $wantThermal) {
        if ($ok) {
            set_flash('ok', 'Reçu imprimé.');
        } else {
            set_flash('err', 'Impression thermique impossible. Vérifiez l’imprimante POS.');
        }
        redirect($backHref);
    }
}

$pageTitle = 'Reçu de règlement — ' . APP_NAME;
$appSidebarActive = 'creances';
require __DIR__ . '/includes/layout_header.php';

foreach (['ok' => 'msg-ok', 'err' => 'msg-err'] as $k => $cls) {
    $m = flash($k === 'ok' ? 'ok' : 'err');
    if ($m) {
        echo '<p class="' . $cls . ' no-print">' . h($m) . '</p>';
    }
}

$sep = str_repeat('-', 24);
$devise = (string)$row['devise'];
?>

<div class="card recu-reglement-page">
    <div class="no-print page-toolbar" style="margin-bottom:1rem">
        <a href="<?= h($backHref) ?>" class="btn btn-primary btn-sm">← Créances</a>
        <a href="historique_client.php?id=<?= (int)$row['client_id'] ?>" class="btn btn-gold btn-sm">Historique client</a>
        <a class="btn btn-primary btn-sm" href="recu_reglement.php?id=<?= (int)$id ?>&amp;thermal=1">Imprimer ticket</a>
    </div>

    <div class="ticket-print">
        <div class="ticket-head" style="text-align:center">
            <?php
            $factureHead = boutiques_facture_header_lines($pdo, $bid);
            foreach ($factureHead as $i => $hl):
                ?>
                <div<?= $i === 1 ? ' style="font-weight:bold"' : '' ?>><?= h($hl) ?></div>
            <?php endforeach; ?>
            <div><?= h($sep) ?></div>
            <div style="font-weight:bold">REÇU DE RÈGLEMENT</div>
            <div><?= h($sep) ?></div>
        </div>
        <div class="ticket-body" style="text-align:left">
            <div>Reçu N° : REG-<?= str_pad((string)$row['reglement_id'], 6, '0', STR_PAD_LEFT) ?></div>
            <div>Date : <?= date('d/m/Y à H:i', strtotime((string)$row['date_heure'])) ?></div>
            <?php if (!empty($row['point_nom'])): ?>
                <div><?= h((string)$row['point_nom']) ?> (<?= h((string)$row['point_code']) ?>)</div>
            <?php endif; ?>
            <?php if (!empty($row['caissier_nom'])): ?>
                <div>Par : <?= h((string)$row['caissier_nom']) ?></div>
            <?php endif; ?>
            <div><?= h($sep) ?></div>
            <div>Facture dette : <?= h((string)$row['num_facture']) ?></div>
            <div>Client : <?= h((string)$row['client_code']) ?> — <?= h((string)$row['client_nom']) ?></div>
            <div>Tél. : <?= h((string)$row['client_tel']) ?></div>
            <div><?= h($sep) ?></div>
            <div style="font-weight:bold">Montant versé : <?= number_format((float)$row['reg_montant'], 2, ',', ' ') ?> <?= h($devise) ?></div>
            <div>Réf. vente : <?= h((string)($row['vente_numero'] ?? '')) ?></div>
            <div><?= h($sep) ?></div>
            <div>Dette initiale : <?= number_format((float)$row['montant_du'], 2, ',', ' ') ?> <?= h($devise) ?></div>
            <div>Total payé : <?= number_format((float)$row['montant_paye'], 2, ',', ' ') ?> <?= h($devise) ?></div>
            <div style="font-weight:bold">
                <?php if ((float)$row['solde_restant'] <= 0.009): ?>
                    SOLDE : DETTE SOLDÉE
                <?php else: ?>
                    RESTE À PAYER : <?= number_format((float)$row['solde_restant'], 2, ',', ' ') ?> <?= h($devise) ?>
                <?php endif; ?>
            </div>
            <div><?= h($sep) ?></div>
            <div>Conservez ce reçu.</div>
            <div>Merci de votre fidélité !</div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>
