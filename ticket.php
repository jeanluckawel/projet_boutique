<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login();

$id = (int)($_GET['id'] ?? 0);
if ($id < 1) {
    set_flash('err', 'Facture introuvable.');
    redirect('index.php');
}

$pdo = db();
$bid = auth_boutique_id();
if ($bid === null || $bid < 1) {
    set_flash('err', 'Session invalide.');
    redirect('login.php');
}
$st = $pdo->prepare(
    'SELECT v.*, pv.nom AS point_nom, pv.code AS point_code
     FROM ventes v
     LEFT JOIN points_vente pv ON pv.id = v.point_vente_id AND pv.boutique_id = v.boutique_id
     WHERE v.id = ? AND v.boutique_id = ?'
);
$st->execute([$id, $bid]);
$v = $st->fetch();
if (!$v) {
    set_flash('err', 'Facture introuvable.');
    redirect('index.php');
}

$showTicket = isset($_GET['ticket']) && (string)$_GET['ticket'] === '1';

$from = isset($_GET['from']) ? (string)$_GET['from'] : '';

if (auth_is_vendeur() && !auth_is_admin()) {
    $uidPv = (int)(auth_user()['point_vente_id'] ?? 0);
    $ventePv = (int)($v['point_vente_id'] ?? 0);
    if ($uidPv > 0 && $ventePv !== $uidPv) {
        set_flash('err', 'Vous n’avez pas accès à cette facture.');
        redirect(auth_app_index_url());
    }
}

$cidParam = (int)($_GET['cid'] ?? 0);
if ($from === 'client' && $cidParam > 0) {
    $vClientId = (int)($v['client_id'] ?? 0);
    if ($vClientId !== $cidParam) {
        set_flash('err', 'Cette vente ne correspond pas à ce client.');
        redirect('historique_client.php?id=' . $cidParam);
    }
}

$st = $pdo->prepare(
    'SELECT id, vente_id, produit_id, designation, quantite, prix_unitaire, sous_total, COALESCE(devise,\'CDF\') AS devise
     FROM vente_lignes WHERE vente_id = ? ORDER BY id'
);
$st->execute([$id]);
$lignes = $st->fetchAll();

$devise = (string)($v['devise'] ?? 'CDF');
$clientNom = $v['client_nom'] !== '' && $v['client_nom'] !== null ? (string)$v['client_nom'] : '—';
$backHref = 'vente.php';
$backLabel = '← Nouvelle vente';
if ($from === 'admin') {
    $pvBack = (int)($_GET['pv_id'] ?? 0);
    $dd = trim((string)($_GET['date_debut'] ?? ''));
    $df = trim((string)($_GET['date_fin'] ?? ''));
    $viewBack = trim((string)($_GET['view'] ?? ''));
    $allowedHistView = ['cash', 'credit', 'regs', 'depenses'];
    if (!in_array($viewBack, $allowedHistView, true)) {
        $viewBack = '';
    }
    if ($viewBack === '' && isset($v['mode_paiement'])) {
        $mp = (string)$v['mode_paiement'];
        if ($mp === 'Cash') {
            $viewBack = 'cash';
        } elseif ($mp === 'Crédit') {
            $viewBack = 'credit';
        }
    }
    if ($pvBack > 0 && $dd !== '' && $df !== '') {
        $q = ['pv_id' => $pvBack, 'date_debut' => $dd, 'date_fin' => $df];
        if ($viewBack !== '') {
            $q['view'] = $viewBack;
        }
        $backHref = 'admin/historique_point.php?' . http_build_query($q);
    } else {
        $backHref = 'admin/historique_point.php';
    }
    $backLabel = '← Historique point';
} elseif ($from === 'client') {
    $cidBack = (int)($_GET['cid'] ?? 0);
    if ($cidBack > 0) {
        $backHref = 'historique_client.php?id=' . $cidBack;
        $backLabel = '← Historique client';
    }
}

$pageTitle = $showTicket ? ('Ticket — ' . APP_NAME) : ('Détail vente — ' . APP_NAME);
$wantThermal = isset($_GET['thermal']) && (string)$_GET['thermal'] === '1';

if ($showTicket || $wantThermal) {
    require_once __DIR__ . '/includes/thermal_print.php';
    $printed = false;
    try {
        $printed = thermal_print_vente($v, $lignes);
    } catch (Throwable $e) {
        $printed = false;
    }
    if ($printed || $wantThermal) {
        if ($from === 'admin' || $from === 'client') {
            redirect($backHref);
        }
        redirect('vente.php?fresh=1');
    }
}

if ($showTicket) {

    $sep = str_repeat('-', 24);
    ?><!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?></title>
    <style>
        @page {
            size: 48mm auto;
            margin: 2mm;
        }
        * { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #ffffff;
            color: #000000;
            font-family: "Courier New", Courier, monospace;
            font-size: 11px;
            line-height: 1.4;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .screen-msg {
            font-family: system-ui, sans-serif;
            font-size: 0.95rem;
            font-weight: 600;
            color: #334155;
            background: #f3f5f9;
            text-align: center;
            padding: 1rem;
        }
        .ticket-print {
            width: 44mm;
            max-width: 44mm;
            margin: 0 auto;
            padding: 2mm 0 4mm;
            text-align: left;
            color: #000000;
            background: #ffffff;
        }
        .ticket-print div {
            display: block;
            width: 100%;
            color: #000000 !important;
            word-wrap: break-word;
            overflow-wrap: anywhere;
            white-space: normal;
        }
        .ticket-print .ticket-head {
            text-align: center;
            margin-bottom: 2px;
        }
        .ticket-print .ticket-head div {
            text-align: center;
        }
        .ticket-print .ticket-body {
            text-align: left;
        }
        .ticket-print .ticket-body div {
            text-align: left;
        }
        .ticket-print .brand { font-weight: 700; font-size: 12px; }
        .ticket-print .title { font-weight: 700; font-size: 11px; margin: 2px 0; }
        .ticket-print .sep { margin: 4px 0; text-align: center !important; }
        .ticket-print .meta { margin-top: 1px; }
        .ticket-print .cols-line,
        .ticket-print .total-row {
            display: flex !important;
            align-items: baseline;
            width: 100%;
            margin-top: 2px;
            font-size: 10px;
            gap: 2px;
        }
        .ticket-print .cols-line.is-head { font-weight: 700; margin-top: 3px; }
        .ticket-print .c-desig {
            flex: 1 1 auto;
            min-width: 0;
            text-align: left !important;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .ticket-print .c-qte { flex: 0 0 1.4rem; text-align: right !important; white-space: nowrap; }
        .ticket-print .c-pu { flex: 0 0 3.4rem; text-align: right !important; white-space: nowrap; }
        .ticket-print .c-pt { flex: 0 0 3.6rem; text-align: right !important; white-space: nowrap; }
        .ticket-print .total-row {
            justify-content: space-between;
            font-weight: 700;
            font-size: 12px;
            margin-top: 4px;
        }
        .ticket-print .cols-left { text-align: left !important; }
        .ticket-print .cols-right { text-align: right !important; white-space: nowrap; }
        .ticket-print .foot { margin-top: 5px; font-size: 10px; }
        .ticket-print .qr-wrap {
            text-align: center !important;
            margin-top: 6px;
        }
        .ticket-print .qr-wrap img {
            width: 22mm;
            height: 22mm;
            display: inline-block;
        }
        @media print {
            .screen-msg { display: none !important; }
            html, body {
                width: 48mm;
                background: #ffffff !important;
                color: #000000 !important;
            }
            .ticket-print {
                width: 44mm !important;
                max-width: 44mm !important;
                margin: 0 auto !important;
                padding: 0 0 3mm !important;
                display: block !important;
                visibility: visible !important;
            }
            .ticket-print div {
                visibility: visible !important;
                color: #000000 !important;
            }
        }
    </style>
</head>
<body>
<div class="screen-msg" aria-live="polite">Impression du ticket…</div>
<div class="ticket-print">
    <div class="ticket-head">
        <?php
        $factureHead = boutiques_facture_header_lines($pdo, $bid);
        foreach ($factureHead as $i => $hl):
            ?>
            <div<?= $i === 1 ? ' class="brand"' : '' ?>><?= h($hl) ?></div>
        <?php endforeach; ?>
        <div class="sep"><?= h($sep) ?></div>
        <div class="title">TICKET DE CAISSE</div>
        <div class="sep"><?= h($sep) ?></div>
    </div>

    <div class="ticket-body">
        <div class="meta">Facture N° : <?= h((string)$v['numero_facture']) ?></div>
        <div class="meta"><?= h(date('d/m/Y à H:i', strtotime((string)$v['date_vente']))) ?></div>
        <?php if (!empty($v['point_nom'])): ?>
            <div class="meta"><?= h((string)$v['point_nom']) ?> (<?= h((string)$v['point_code']) ?>)</div>
        <?php endif; ?>
        <div class="meta">Client : <?= h($clientNom) ?></div>
        <div class="meta">Mode : <?= h((string)$v['mode_paiement']) ?></div>
        <div class="meta">Devise : <?= h($devise) ?></div>
        <div class="sep"><?= h($sep) ?></div>

        <div class="cols-line is-head">
            <span class="c-desig">DESIG</span>
            <span class="c-qte">QT</span>
            <span class="c-pu">PU</span>
            <span class="c-pt">PT</span>
        </div>
        <div class="sep"><?= h($sep) ?></div>

        <?php if ($lignes === []): ?>
            <div>Aucune ligne</div>
        <?php else: ?>
            <?php foreach ($lignes as $L): ?>
                <div class="cols-line">
                    <span class="c-desig"><?= h((string)($L['designation'] ?? '')) ?></span>
                    <span class="c-qte"><?= (int)($L['quantite'] ?? 0) ?></span>
                    <span class="c-pu"><?= number_format((float)($L['prix_unitaire'] ?? 0), 2, ',', '') ?></span>
                    <span class="c-pt"><?= number_format((float)($L['sous_total'] ?? 0), 2, ',', '') ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="sep"><?= h($sep) ?></div>
        <div class="total-row">
            <span class="cols-left">TOTAL</span>
            <span class="cols-right"><?= number_format((float)$v['montant_total'], 2, ',', ' ') ?> <?= h($devise) ?></span>
        </div>
        <div class="sep"><?= h($sep) ?></div>
        <div class="foot">
            <?php if ((string)$v['mode_paiement'] === 'Crédit'): ?>
                À CRÉDIT — montant dû
            <?php else: ?>
                Vente au comptant — payé
            <?php endif; ?>
        </div>
        <div class="foot">Merci de votre visite !!!</div>
        <?php
        require_once __DIR__ . '/includes/facture_qr.php';
        $qrPayload = facture_qr_payload($v);
        $qrUrl = facture_qr_img_url($qrPayload, 120);
        ?>
        <div class="qr-wrap">
            <img src="<?= h($qrUrl) ?>" alt="QR facture" width="120" height="120">
        </div>
    </div>
</div>
<script>
(function () {
    var done = false;
    function goBack() {
        if (done) return;
        done = true;
        window.location.replace('vente.php?fresh=1');
    }
    window.addEventListener('afterprint', goBack);
    window.addEventListener('load', function () {
        setTimeout(function () {
            try {
                window.print();
            } catch (e) {
                goBack();
            }
        }, 300);
        setTimeout(goBack, 60000);
    });
})();
</script>
</body>
</html>
<?php
    exit;
}

if ($from === 'admin') {
    $appSidebarActive = 'admin';
} elseif ($from === 'client') {
    $appSidebarActive = 'clients';
} else {
    $appSidebarActive = 'vente';
}
require __DIR__ . '/includes/layout_header.php';

foreach (['ok' => 'msg-ok', 'err' => 'msg-err'] as $k => $cls) {
    $m = flash($k === 'ok' ? 'ok' : 'err');
    if ($m) {
        echo '<p class="' . $cls . ' no-print">' . h($m) . '</p>';
    }
}
?>

<div class="card ticket-detail-page">
    <div class="no-print page-toolbar" style="margin-bottom:1rem">
<?php
$thermalQs = [
    'id' => (int)$id,
    'ticket' => 1,
    'thermal' => 1,
];
if ($from !== '') {
    $thermalQs['from'] = $from;
}
if ($from === 'client' && $cidParam > 0) {
    $thermalQs['cid'] = $cidParam;
}
if ($from === 'admin') {
    foreach (['pv_id', 'date_debut', 'date_fin', 'view'] as $gk) {
        if (isset($_GET[$gk]) && (string)$_GET[$gk] !== '') {
            $thermalQs[$gk] = (string)$_GET[$gk];
        }
    }
}
?>
        <a href="<?= h($backHref) ?>" class="btn btn-primary btn-sm"><?= h($backLabel) ?></a>
        <a href="index.php" class="btn btn-gold btn-sm">Menu</a>
        <a class="btn btn-primary btn-sm" href="ticket.php?<?= h(http_build_query($thermalQs)) ?>">Imprimer ticket</a>
    </div>

    <h2>Détail des articles</h2>
    <p class="card-lead">
        <strong>Facture N° :</strong> <?= h((string)$v['numero_facture']) ?><br>
        <strong>Client :</strong> <?= h($clientNom) ?><br>
        <strong>Date :</strong> <?= h(date('d/m/Y à H:i', strtotime((string)$v['date_vente']))) ?> ·
        <strong>Mode :</strong> <?= h((string)$v['mode_paiement']) ?> ·
        <strong>Devise :</strong> <?= h($devise) ?>
        <?php if (!empty($v['point_nom'])): ?>
            <br><strong>Point de vente :</strong> <?= h((string)$v['point_nom']) ?> (<?= h((string)$v['point_code']) ?>)
        <?php endif; ?>
    </p>

    <?php if ($lignes === []): ?>
        <p class="empty-state">Aucune ligne pour cette vente.</p>
    <?php else: ?>
        <div class="data-table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Article</th>
                    <th class="num">Qté</th>
                    <th class="num">Prix unit.</th>
                    <th class="num">Dev.</th>
                    <th class="num">Sous-total</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($lignes as $L): ?>
                    <?php $ld = money_devise_label((string)($L['devise'] ?? MONEY_DEVISE_CDF)); ?>
                    <tr>
                        <td><?= h((string)($L['designation'] ?? '')) ?></td>
                        <td class="num"><?= (int)($L['quantite'] ?? 0) ?></td>
                        <td class="num"><?= number_format((float)($L['prix_unitaire'] ?? 0), 2, ',', ' ') ?></td>
                        <td class="num"><?= h($ld) ?></td>
                        <td class="num"><?= number_format((float)($L['sous_total'] ?? 0), 2, ',', ' ') ?></td>
                    </tr>
                <?php endforeach; ?>
                <tr class="data-table-total">
                    <td class="data-table-total-label" colspan="4">Total</td>
                    <td class="num"><strong><?= number_format((float)($v['montant_total'] ?? 0), 2, ',', ' ') ?> <?= h($devise) ?></strong></td>
                </tr>
                </tbody>
            </table>
        </div>
        <p class="card-lead" style="margin-top:1rem;margin-bottom:0">
            <?php if ((string)$v['mode_paiement'] === 'Crédit'): ?>
                <strong style="color:#c44">À crédit — montant dû par le client.</strong>
            <?php else: ?>
                <span>Vente au comptant.</span>
            <?php endif; ?>
        </p>
        <?php
        require_once __DIR__ . '/includes/facture_qr.php';
        $qrPayload = facture_qr_payload($v);
        $qrUrl = facture_qr_img_url($qrPayload, 140);
        ?>
        <div style="margin-top:1.25rem;text-align:center">
            <img src="<?= h($qrUrl) ?>" alt="QR facture" width="140" height="140" style="image-rendering:pixelated">
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>
