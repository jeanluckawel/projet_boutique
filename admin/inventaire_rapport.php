<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/admin_auth.php';

require_admin();

$ref = trim((string)($_GET['ref'] ?? ''));
if ($ref === '' || !preg_match('/^INV-\d{8}-\d{6}$/', $ref)) {
    set_flash('err', 'Référence d’inventaire invalide.');
    redirect('inventaire_historique.php');
}

$pdo = db();
$bid = auth_boutique_id();
if ($bid === null || $bid < 1) {
    set_flash('err', 'Session invalide.');
    redirect('../login.php');
}
$st = $pdo->prepare(
    'SELECT m.id, m.produit_id, m.point_vente_id, m.quantite, m.type_mouvement, m.created_at, m.utilisateur_id,
            p.code, p.nom, p.taille, p.couleur,
            pv.nom AS point_nom, pv.code AS point_code,
            u.nom AS utilisateur_nom
     FROM mouvements m
     INNER JOIN produits p ON p.id = m.produit_id AND p.boutique_id = m.boutique_id
     INNER JOIN points_vente pv ON pv.id = m.point_vente_id AND pv.boutique_id = m.boutique_id
     LEFT JOIN utilisateurs u ON u.id = m.utilisateur_id AND u.boutique_id = m.boutique_id
     WHERE m.reference = ? AND m.boutique_id = ?
     ORDER BY p.code'
);
$st->execute([$ref, $bid]);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

if ($rows === []) {
    set_flash('err', 'Aucune donnée pour cette référence.');
    redirect('inventaire_historique.php');
}

$head = $rows[0];
$head['boutique_id'] = $bid;
$minTs = null;
foreach ($rows as $r) {
    $t = strtotime((string)$r['created_at']);
    if ($t !== false && ($minTs === null || $t < $minTs)) {
        $minTs = $t;
    }
}
$dateRapport = $minTs !== null ? date('d/m/Y à H:i', $minTs) : '—';
$pageTitle = 'Rapport inventaire ' . $ref . ' — ' . APP_NAME;
$themeAssetsRoot = '../';

if (isset($_GET['thermal']) && (string)$_GET['thermal'] === '1') {
    require_once dirname(__DIR__) . '/includes/thermal_print.php';
    $ok = false;
    try {
        $ok = thermal_print_inventaire($ref, $head, $rows, $dateRapport);
    } catch (Throwable $e) {
        $ok = false;
    }
    if ($ok) {
        set_flash('ok', 'Rapport inventaire imprimé.');
    } else {
        set_flash('err', 'Impression thermique impossible. Vérifiez l’imprimante POS.');
    }
    redirect('inventaire_rapport.php?ref=' . rawurlencode($ref));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?></title>
    <?php require dirname(__DIR__) . '/includes/theme_head.php'; ?>
    <?php require_once dirname(__DIR__) . '/includes/css_version.php'; ?>
    <link rel="stylesheet" href="<?= h($themeAssetsRoot) ?>assets/css/theme.css?v=<?= h($appCssV) ?>">
    <link rel="stylesheet" href="<?= h($themeAssetsRoot) ?>assets/css/app.css?v=<?= h($appCssV) ?>">
    <link rel="stylesheet" href="<?= h($themeAssetsRoot) ?>assets/css/pos-model.css?v=<?= h($appCssV) ?>">
    <style>
        .inv-print-wrap { max-width: 900px; margin: 0 auto; padding: 1.25rem 1.35rem 2rem; }
        .inv-print-actions { display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 1.25rem; }
        .inv-print-head { border-bottom: 2px solid var(--primary, #2563eb); padding-bottom: 0.75rem; margin-bottom: 1rem; }
        .inv-print-head h1 { margin: 0 0 0.35rem; font-family: var(--font); font-size: 1.35rem; font-weight: 700; letter-spacing: -0.02em; color: var(--text); }
        .inv-print-meta { font-size: 0.875rem; color: var(--muted); line-height: 1.55; }
        .inv-print-meta strong { color: var(--text); }
        .inv-print-note { font-size: 0.8125rem; color: var(--muted); margin-top: 1rem; }
        @media print {
            .inv-print-actions, .no-print { display: none !important; }
            .inv-print-wrap { padding: 0; max-width: none; }
            body { background: #fff !important; }
        }
    </style>
</head>
<body class="app-shell">
<?php
foreach (['ok' => 'msg-ok', 'err' => 'msg-err'] as $k => $cls) {
    $m = flash($k === 'ok' ? 'ok' : 'err');
    if ($m) {
        echo '<p class="' . $cls . ' no-print" style="max-width:900px;margin:1rem auto">' . h($m) . '</p>';
    }
}
?>
<div class="inv-print-wrap">
    <div class="inv-print-actions no-print">
        <a href="inventaire_historique.php" class="btn btn-primary btn-sm">← Historique</a>
        <a class="btn btn-success btn-sm" href="inventaire_rapport.php?ref=<?= h(rawurlencode($ref)) ?>&amp;thermal=1">Imprimer ticket</a>
        <button type="button" class="btn btn-secondary btn-sm" onclick="window.print()">PDF / A4</button>
    </div>

    <header class="inv-print-head">
        <h1>Rapport d’inventaire</h1>
        <div class="inv-print-meta">
            <div><strong>Référence :</strong> <?= h($ref) ?></div>
            <div><strong>Point de vente :</strong> <?= h((string)$head['point_nom']) ?> (<?= h((string)$head['point_code']) ?>)</div>
            <div><strong>Date (premier mouvement) :</strong> <?= h($dateRapport) ?></div>
            <div><strong>Enregistré par :</strong> <?= $head['utilisateur_nom'] !== null && $head['utilisateur_nom'] !== '' ? h((string)$head['utilisateur_nom']) : '—' ?></div>
            <div><strong>Nombre de lignes ajustées :</strong> <?= count($rows) ?></div>
        </div>
    </header>

    <div class="data-table-wrap">
        <table class="data">
            <thead>
            <tr>
                <th>Code</th>
                <th>Article</th>
                <th>Taille</th>
                <th>Couleur</th>
                <th>Type</th>
                <th class="num">Quantité</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?= h((string)$r['code']) ?></td>
                    <td><?= h((string)$r['nom']) ?></td>
                    <td><?= h((string)$r['taille']) ?></td>
                    <td><?= h((string)$r['couleur']) ?></td>
                    <td><?= h((string)$r['type_mouvement']) ?></td>
                    <td class="num"><?= (int)$r['quantite'] ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <p class="inv-print-note no-print">
        Pour le ticket thermique POS : <strong>Imprimer ticket</strong>. Pour un PDF A4 : <strong>PDF / A4</strong> puis « Enregistrer au format PDF ».
    </p>
    <p class="inv-print-note" style="margin-top:0.5rem;font-size:0.75rem">
        <?= h(APP_NAME) ?> — document généré automatiquement.
    </p>
</div>
<script src="<?= h($themeAssetsRoot) ?>assets/js/theme.js" defer></script>
</body>
</html>
