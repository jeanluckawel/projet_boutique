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
    $pointsListe = $stPl->fetchAll();
} catch (Throwable $e) {
    $pointsListe = [];
}

$pvId = (int)($_GET['pv_id'] ?? 0);
$dateDebut = trim((string)($_GET['date_debut'] ?? ''));
$dateFin = trim((string)($_GET['date_fin'] ?? ''));

if ($dateDebut === '') {
    $dateDebut = date('Y-m-d');
}
if ($dateFin === '') {
    $dateFin = date('Y-m-d');
}

$d1 = DateTimeImmutable::createFromFormat('Y-m-d', $dateDebut);
$d2 = DateTimeImmutable::createFromFormat('Y-m-d', $dateFin);
if (!$d1 || $d1->format('Y-m-d') !== $dateDebut) {
    $dateDebut = date('Y-m-d');
    $d1 = DateTimeImmutable::createFromFormat('Y-m-d', $dateDebut);
}
if (!$d2 || $d2->format('Y-m-d') !== $dateFin) {
    $dateFin = date('Y-m-d');
    $d2 = DateTimeImmutable::createFromFormat('Y-m-d', $dateFin);
}
if ($d1 > $d2) {
    $t = $dateDebut;
    $dateDebut = $dateFin;
    $dateFin = $t;
}

if ($pvId < 1 && $pointsListe !== []) {
    $pvId = (int)$pointsListe[0]['id'];
}

$allowedViews = ['cash', 'credit', 'regs', 'depenses'];
$view = trim((string)($_GET['view'] ?? ''));
if (!in_array($view, $allowedViews, true)) {
    $view = '';
}
if ($view === '' && isset($_GET['detail']) && (string)$_GET['detail'] === '1') {
    $view = 'cash';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && (string)($_POST['action'] ?? '') === 'save_taux_cdf_usd') {
    $raw = trim((string)($_POST['taux_cdf_par_usd'] ?? ''));
    $taux = (float)str_replace(',', '.', preg_replace('/\s+/', '', $raw));
    if ($taux <= 0) {
        set_flash('err', 'Taux invalide (nombre strictement positif).');
    } else {
        try {
            $pdo->prepare(
                'INSERT INTO app_settings (boutique_id, setting_key, setting_value) VALUES (?, ?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = CURRENT_TIMESTAMP'
            )->execute([$bid, 'taux_cdf_par_usd', (string)$taux]);
            set_flash('ok', 'Taux CDF pour 1 USD enregistré.');
        } catch (Throwable $e) {
            set_flash('err', 'Impossible d\'enregistrer le taux.');
        }
    }
    $rPv = (int)($_POST['pv_id'] ?? 0);
    $rView = trim((string)($_POST['view'] ?? ''));
    if (!in_array($rView, $allowedViews, true)) {
        $rView = '';
    }
    $rDd = trim((string)($_POST['date_debut'] ?? $dateDebut));
    $rDf = trim((string)($_POST['date_fin'] ?? $dateFin));
    $q = ['pv_id' => $rPv > 0 ? $rPv : $pvId, 'date_debut' => $rDd !== '' ? $rDd : $dateDebut, 'date_fin' => $rDf !== '' ? $rDf : $dateFin];
    if ($rView !== '') {
        $q['view'] = $rView;
    }
    redirect('historique_point.php?' . http_build_query($q));
}

$pvNom = '';
$pvCode = '';
foreach ($pointsListe as $p) {
    if ((int)$p['id'] === $pvId) {
        $pvNom = (string)$p['nom'];
        $pvCode = (string)$p['code'];
        break;
    }
}
if ($pvId > 0 && $pvNom === '') {
    try {
        $st = $pdo->prepare('SELECT nom, code FROM points_vente WHERE id = ? AND boutique_id = ? LIMIT 1');
        $st->execute([$pvId, $bid]);
        $pr = $st->fetch(PDO::FETCH_ASSOC);
        if ($pr) {
            $pvNom = (string)$pr['nom'];
            $pvCode = (string)$pr['code'];
        }
    } catch (Throwable $e) {
    }
}

$ventesCashUsd = [];
$ventesCashCdf = [];
$ventesCreditUsd = [];
$ventesCreditCdf = [];
$reglements = [];
$sommes = [
    'nb_ventes' => 0,
    'nb_factures_cash' => 0,
    'nb_factures_credit' => 0,
    'ca_cash' => 0.0,
    'ca_credit' => 0.0,
    'ca_cash_cdf' => 0.0,
    'ca_cash_usd' => 0.0,
    'ca_credit_cdf' => 0.0,
    'ca_credit_usd' => 0.0,
    'nb_reglements' => 0,
    'total_reglements' => 0.0,
    'total_reglements_cdf' => 0.0,
    'total_reglements_usd' => 0.0,
    'total_depenses' => 0.0,
    'total_depenses_cdf' => 0.0,
    'total_depenses_usd' => 0.0,
    'net_tresorerie_cdf' => 0.0,
    'net_tresorerie_usd' => 0.0,
];
$depensesLignes = [];
$lignesParVenteCashUsd = [];
$lignesParVenteCashCdf = [];
$lignesParVenteCreditUsd = [];
$lignesParVenteCreditCdf = [];

$loadLignesParVente = static function (PDO $pdo, array $ventesRows): array {
    if ($ventesRows === []) {
        return [];
    }
    $ids = array_map(static fn(array $r): int => (int)$r['id'], $ventesRows);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $st = $pdo->prepare(
        "SELECT vente_id, designation, quantite, prix_unitaire, sous_total, COALESCE(devise,'CDF') AS devise
         FROM vente_lignes
         WHERE vente_id IN ($placeholders)
         ORDER BY vente_id, id"
    );
    $st->execute($ids);
    $map = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $vid = (int)$row['vente_id'];
        if (!isset($map[$vid])) {
            $map[$vid] = [];
        }
        $map[$vid][] = $row;
    }

    return $map;
};

if ($pvId > 0) {
    try {
        $st = $pdo->prepare(
            'SELECT COALESCE(COUNT(*), 0) AS nb_ventes,
                    COALESCE(SUM(CASE WHEN mode_paiement = \'Cash\' THEN 1 ELSE 0 END), 0) AS nb_factures_cash,
                    COALESCE(SUM(CASE WHEN mode_paiement = \'Crédit\' THEN 1 ELSE 0 END), 0) AS nb_factures_credit,
                    COALESCE(SUM(CASE WHEN mode_paiement = \'Cash\' THEN montant_total ELSE 0 END), 0) AS ca_cash,
                    COALESCE(SUM(CASE WHEN mode_paiement = \'Crédit\' THEN montant_total ELSE 0 END), 0) AS ca_credit,
                    COALESCE(SUM(CASE WHEN mode_paiement = \'Cash\' AND (devise IS NULL OR devise = \'\' OR devise = \'CDF\') THEN montant_total ELSE 0 END), 0) AS ca_cash_cdf,
                    COALESCE(SUM(CASE WHEN mode_paiement = \'Cash\' AND devise = \'USD\' THEN montant_total ELSE 0 END), 0) AS ca_cash_usd,
                    COALESCE(SUM(CASE WHEN mode_paiement = \'Crédit\' AND (devise IS NULL OR devise = \'\' OR devise = \'CDF\') THEN montant_total ELSE 0 END), 0) AS ca_credit_cdf,
                    COALESCE(SUM(CASE WHEN mode_paiement = \'Crédit\' AND devise = \'USD\' THEN montant_total ELSE 0 END), 0) AS ca_credit_usd
             FROM ventes
             WHERE point_vente_id = ? AND boutique_id = ? AND DATE(date_vente) BETWEEN ? AND ?'
        );
        $st->execute([$pvId, $bid, $dateDebut, $dateFin]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $sommes['nb_ventes'] = (int)$row['nb_ventes'];
            $sommes['nb_factures_cash'] = (int)$row['nb_factures_cash'];
            $sommes['nb_factures_credit'] = (int)$row['nb_factures_credit'];
            $sommes['ca_cash'] = (float)$row['ca_cash'];
            $sommes['ca_credit'] = (float)$row['ca_credit'];
            $sommes['ca_cash_cdf'] = (float)$row['ca_cash_cdf'];
            $sommes['ca_cash_usd'] = (float)$row['ca_cash_usd'];
            $sommes['ca_credit_cdf'] = (float)$row['ca_credit_cdf'];
            $sommes['ca_credit_usd'] = (float)$row['ca_credit_usd'];
        }

        $st = $pdo->prepare(
            'SELECT COALESCE(COUNT(*), 0) AS nb_reg,
                    COALESCE(SUM(r.montant), 0) AS total_reg,
                    COALESCE(SUM(CASE WHEN v.devise IS NULL OR v.devise = \'\' OR v.devise = \'CDF\' THEN r.montant ELSE 0 END), 0) AS reg_cdf,
                    COALESCE(SUM(CASE WHEN v.devise = \'USD\' THEN r.montant ELSE 0 END), 0) AS reg_usd
             FROM creance_reglements r
             INNER JOIN creances c ON c.id = r.creance_id
             INNER JOIN ventes v ON v.id = c.vente_id AND v.boutique_id = c.boutique_id
             WHERE v.point_vente_id = ? AND v.boutique_id = ? AND DATE(r.date_heure) BETWEEN ? AND ?'
        );
        $st->execute([$pvId, $bid, $dateDebut, $dateFin]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $sommes['nb_reglements'] = (int)$row['nb_reg'];
            $sommes['total_reglements'] = (float)$row['total_reg'];
            $sommes['total_reglements_cdf'] = (float)$row['reg_cdf'];
            $sommes['total_reglements_usd'] = (float)$row['reg_usd'];
        }

        $st = $pdo->prepare(
            'SELECT COALESCE(SUM(montant), 0) AS total_dep,
                    COALESCE(SUM(CASE WHEN devise IS NULL OR devise = \'\' OR devise = \'CDF\' THEN montant ELSE 0 END), 0) AS dep_cdf,
                    COALESCE(SUM(CASE WHEN devise = \'USD\' THEN montant ELSE 0 END), 0) AS dep_usd
             FROM depenses_jour
             WHERE point_vente_id = ? AND boutique_id = ? AND date_jour BETWEEN ? AND ?'
        );
        $st->execute([$pvId, $bid, $dateDebut, $dateFin]);
        $rowDep = $st->fetch(PDO::FETCH_ASSOC);
        if ($rowDep) {
            $sommes['total_depenses'] = (float)$rowDep['total_dep'];
            $sommes['total_depenses_cdf'] = (float)$rowDep['dep_cdf'];
            $sommes['total_depenses_usd'] = (float)$rowDep['dep_usd'];
        }
        $sommes['net_tresorerie_cdf'] = $sommes['ca_cash_cdf'] + $sommes['total_reglements_cdf'] - $sommes['total_depenses_cdf'];
        $sommes['net_tresorerie_usd'] = $sommes['ca_cash_usd'] + $sommes['total_reglements_usd'] - $sommes['total_depenses_usd'];

        if ($view === 'cash') {
            $stUsd = $pdo->prepare(
                'SELECT id, numero_facture, date_vente, client_nom, montant_total, devise
                 FROM ventes
                 WHERE point_vente_id = ? AND boutique_id = ? AND DATE(date_vente) BETWEEN ? AND ? AND mode_paiement = \'Cash\'
                   AND devise = \'USD\'
                 ORDER BY (DATE(date_vente) = CURDATE()) DESC, date_vente DESC
                 LIMIT 500'
            );
            $stUsd->execute([$pvId, $bid, $dateDebut, $dateFin]);
            $ventesCashUsd = $stUsd->fetchAll(PDO::FETCH_ASSOC);
            $lignesParVenteCashUsd = $loadLignesParVente($pdo, $ventesCashUsd);

            $stCdf = $pdo->prepare(
                'SELECT id, numero_facture, date_vente, client_nom, montant_total, devise
                 FROM ventes
                 WHERE point_vente_id = ? AND boutique_id = ? AND DATE(date_vente) BETWEEN ? AND ? AND mode_paiement = \'Cash\'
                   AND (devise IS NULL OR devise = \'\' OR devise = \'CDF\')
                 ORDER BY (DATE(date_vente) = CURDATE()) DESC, date_vente DESC
                 LIMIT 500'
            );
            $stCdf->execute([$pvId, $bid, $dateDebut, $dateFin]);
            $ventesCashCdf = $stCdf->fetchAll(PDO::FETCH_ASSOC);
            $lignesParVenteCashCdf = $loadLignesParVente($pdo, $ventesCashCdf);
        } elseif ($view === 'credit') {
            $stUsd = $pdo->prepare(
                'SELECT id, numero_facture, date_vente, client_nom, montant_total, devise
                 FROM ventes
                 WHERE point_vente_id = ? AND boutique_id = ? AND DATE(date_vente) BETWEEN ? AND ? AND mode_paiement = \'Crédit\'
                   AND devise = \'USD\'
                 ORDER BY (DATE(date_vente) = CURDATE()) DESC, date_vente DESC
                 LIMIT 500'
            );
            $stUsd->execute([$pvId, $bid, $dateDebut, $dateFin]);
            $ventesCreditUsd = $stUsd->fetchAll(PDO::FETCH_ASSOC);
            $lignesParVenteCreditUsd = $loadLignesParVente($pdo, $ventesCreditUsd);

            $stCdf = $pdo->prepare(
                'SELECT id, numero_facture, date_vente, client_nom, montant_total, devise
                 FROM ventes
                 WHERE point_vente_id = ? AND boutique_id = ? AND DATE(date_vente) BETWEEN ? AND ? AND mode_paiement = \'Crédit\'
                   AND (devise IS NULL OR devise = \'\' OR devise = \'CDF\')
                 ORDER BY (DATE(date_vente) = CURDATE()) DESC, date_vente DESC
                 LIMIT 500'
            );
            $stCdf->execute([$pvId, $bid, $dateDebut, $dateFin]);
            $ventesCreditCdf = $stCdf->fetchAll(PDO::FETCH_ASSOC);
            $lignesParVenteCreditCdf = $loadLignesParVente($pdo, $ventesCreditCdf);
        } elseif ($view === 'regs') {
            $st = $pdo->prepare(
                'SELECT r.id, r.montant, r.date_heure, c.num_facture, v.numero_facture AS facture_vente,
                        COALESCE(v.devise, \'CDF\') AS devise_vente,
                        u.nom AS regle_par_nom
                 FROM creance_reglements r
                 INNER JOIN creances c ON c.id = r.creance_id
                 INNER JOIN ventes v ON v.id = c.vente_id AND v.boutique_id = c.boutique_id
                 LEFT JOIN utilisateurs u ON u.id = r.utilisateur_id AND u.boutique_id = c.boutique_id
                 WHERE v.point_vente_id = ? AND v.boutique_id = ? AND DATE(r.date_heure) BETWEEN ? AND ?
                 ORDER BY (DATE(r.date_heure) = CURDATE()) DESC, r.date_heure DESC
                 LIMIT 500'
            );
            $st->execute([$pvId, $bid, $dateDebut, $dateFin]);
            $reglements = $st->fetchAll(PDO::FETCH_ASSOC);
        } elseif ($view === 'depenses') {
            $st = $pdo->prepare(
                'SELECT id, date_jour, libelle, montant, COALESCE(devise, \'CDF\') AS devise, created_at
                 FROM depenses_jour
                 WHERE point_vente_id = ? AND boutique_id = ? AND date_jour BETWEEN ? AND ?
                 ORDER BY date_jour DESC, id DESC
                 LIMIT 500'
            );
            $st->execute([$pvId, $bid, $dateDebut, $dateFin]);
            $depensesLignes = $st->fetchAll(PDO::FETCH_ASSOC);
        }
    } catch (Throwable $e) {
        $ventesCashUsd = [];
        $ventesCashCdf = [];
        $ventesCreditUsd = [];
        $ventesCreditCdf = [];
        $reglements = [];
        $depensesLignes = [];
        $lignesParVenteCashUsd = [];
        $lignesParVenteCashCdf = [];
        $lignesParVenteCreditUsd = [];
        $lignesParVenteCreditCdf = [];
    }
}

$adminShellNav = 'historique_point';
$adminShellHeading = 'Historique par point de vente';
$pageTitle = 'Historique par point — Administration — ' . APP_NAME;
$themeAssetsRoot = '../';

$histPointUrl = static function (int $pv, string $dd, string $df, string $v) use ($allowedViews): string {
    $q = ['pv_id' => $pv, 'date_debut' => $dd, 'date_fin' => $df];
    if ($v !== '' && in_array($v, $allowedViews, true)) {
        $q['view'] = $v;
    }
    return 'historique_point.php?' . http_build_query($q);
};

$taux_cdf_affiche = money_cdf_per_usd($pdo, $bid);

$cashRapportBlocs = [
    ['titre' => 'Recettes au comptant — USD', 'monnaie' => 'USD', 'ventes' => $ventesCashUsd, 'lignes' => $lignesParVenteCashUsd],
    ['titre' => 'Recettes au comptant — CDF', 'monnaie' => 'CDF', 'ventes' => $ventesCashCdf, 'lignes' => $lignesParVenteCashCdf],
];
$creditRapportBlocs = [
    ['titre' => 'Ventes à crédit — USD', 'monnaie' => 'USD', 'ventes' => $ventesCreditUsd, 'lignes' => $lignesParVenteCreditUsd],
    ['titre' => 'Ventes à crédit — CDF', 'monnaie' => 'CDF', 'ventes' => $ventesCreditCdf, 'lignes' => $lignesParVenteCreditCdf],
];

require __DIR__ . '/includes/shell_start.php';
?>

    <?php
    $m = flash('ok');
    if ($m) {
        echo '<p class="msg-ok">' . h($m) . '</p>';
    }
    $mErr = flash('err');
    if ($mErr) {
        echo '<p class="msg-err">' . h($mErr) . '</p>';
    }
    ?>

    <?php if ($pointsListe === []): ?>
        <p class="msg-err">Aucun point de vente actif.</p>
    <?php elseif ($pvId > 0): ?>
        <div class="card admin-hist-page" style="margin-bottom:1.25rem">
            <header class="admin-hist-page-head">
                <h2>Historique par point de vente</h2>
                <p class="admin-hist-detail-line">
                    <span class="admin-hist-detail-k">Détails</span>
                    <strong><?= h($pvNom !== '' ? $pvNom : '—') ?></strong>
                    <?php if ($pvCode !== ''): ?>
                        <span class="admin-hist-code"><?= h($pvCode) ?></span>
                    <?php endif; ?>
                </p>
                <form method="get" class="admin-hist-form">
                    <input type="hidden" name="pv_id" value="<?= (int)$pvId ?>">
                    <?php if ($view !== ''): ?>
                        <input type="hidden" name="view" value="<?= h($view) ?>">
                    <?php endif; ?>
                    <label>Du <input type="date" name="date_debut" value="<?= h($dateDebut) ?>" required></label>
                    <label>Au <input type="date" name="date_fin" value="<?= h($dateFin) ?>" required></label>
                    <button type="submit" class="btn btn-primary btn-sm">Afficher</button>
                </form>
                <form method="post" class="admin-hist-form" style="margin-top:0.75rem;padding-top:0.75rem;border-top:1px solid var(--border-color, #ddd);gap:0.5rem;flex-wrap:wrap;align-items:center">
                    <input type="hidden" name="action" value="save_taux_cdf_usd">
                    <input type="hidden" name="pv_id" value="<?= (int)$pvId ?>">
                    <input type="hidden" name="date_debut" value="<?= h($dateDebut) ?>">
                    <input type="hidden" name="date_fin" value="<?= h($dateFin) ?>">
                    <?php if ($view !== ''): ?>
                        <input type="hidden" name="view" value="<?= h($view) ?>">
                    <?php endif; ?>
                    <label style="display:inline-flex;align-items:center;gap:0.35rem;flex-wrap:wrap">Taux CDF pour 1 USD
                        <input type="number" name="taux_cdf_par_usd" step="0.01" min="0.01" value="<?= h((string)$taux_cdf_affiche) ?>" required style="width:7rem">
                    </label>
                    <button type="submit" class="btn btn-gold btn-sm">Enregistrer le taux</button>
                </form>
            </header>
            <div class="admin-stats admin-hist-kpi" style="margin-bottom:0">
                <a href="<?= h($histPointUrl($pvId, $dateDebut, $dateFin, 'cash')) ?>" class="admin-stat-card admin-stat-card--hm admin-stat-card--accent-cash admin-stat-card--link<?= $view === 'cash' ? ' is-active' : '' ?>">
                    <div class="admin-stat-card-thumb" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M2.25 18.75a60.07 60.07 0 0115.797 2.073c1.227.328 2.345-.656 2.345-1.53V6.75a2.25 2.25 0 00-2.25-2.25H4.5a2.25 2.25 0 00-2.25 2.25v12c0 .875 1.118 1.858 2.345 1.53z"/><path d="M18 10.5h.008v.008H18V10.5zm-3 0h.008v.008H15V10.5z"/></svg>
                    </div>
                    <div class="admin-stat-card-main">
                        <h3>Comptant (Cash)</h3>
                        <div class="admin-stat-value" style="line-height:1.35"><?= number_format($sommes['ca_cash_cdf'], 2, ',', ' ') ?> CDF</div>
                        <?php if ($sommes['ca_cash_usd'] > 0.009): ?>
                            <div class="admin-stat-value" style="font-size:1.05rem;line-height:1.35;margin-top:0.2rem"><?= number_format($sommes['ca_cash_usd'], 2, ',', ' ') ?> USD</div>
                        <?php endif; ?>
                    </div>
                </a>
                <a href="<?= h($histPointUrl($pvId, $dateDebut, $dateFin, 'credit')) ?>" class="admin-stat-card admin-stat-card--hm admin-stat-card--accent-credit admin-stat-card--link<?= $view === 'credit' ? ' is-active' : '' ?>">
                    <div class="admin-stat-card-thumb" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5z"/></svg>
                    </div>
                    <div class="admin-stat-card-main">
                        <h3>Crédit</h3>
                        <div class="admin-stat-value" style="line-height:1.35"><?= number_format($sommes['ca_credit_cdf'], 2, ',', ' ') ?> CDF</div>
                        <?php if ($sommes['ca_credit_usd'] > 0.009): ?>
                            <div class="admin-stat-value" style="font-size:1.05rem;line-height:1.35;margin-top:0.2rem"><?= number_format($sommes['ca_credit_usd'], 2, ',', ' ') ?> USD</div>
                        <?php endif; ?>
                    </div>
                </a>
                <a href="<?= h($histPointUrl($pvId, $dateDebut, $dateFin, 'regs')) ?>" class="admin-stat-card admin-stat-card--hm admin-stat-card--accent-regs admin-stat-card--link<?= $view === 'regs' ? ' is-active' : '' ?>">
                    <div class="admin-stat-card-thumb" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    </div>
                    <div class="admin-stat-card-main">
                        <h3>Règlements encaissés</h3>
                        <div class="admin-stat-value" style="line-height:1.35"><?= number_format($sommes['total_reglements_cdf'], 2, ',', ' ') ?> CDF</div>
                        <?php if ($sommes['total_reglements_usd'] > 0.009): ?>
                            <div class="admin-stat-value" style="font-size:1.05rem;line-height:1.35;margin-top:0.2rem"><?= number_format($sommes['total_reglements_usd'], 2, ',', ' ') ?> USD</div>
                        <?php endif; ?>
                    </div>
                </a>
                <a href="<?= h($histPointUrl($pvId, $dateDebut, $dateFin, 'depenses')) ?>" class="admin-stat-card admin-stat-card--hm admin-stat-card--accent-depenses admin-stat-card--link<?= $view === 'depenses' ? ' is-active' : '' ?>">
                    <div class="admin-stat-card-thumb" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
                    </div>
                    <div class="admin-stat-card-main">
                        <h3>Dépenses (période)</h3>
                        <div class="admin-stat-value" style="line-height:1.35"><?= number_format($sommes['total_depenses_cdf'], 2, ',', ' ') ?> CDF</div>
                        <?php if ($sommes['total_depenses_usd'] > 0.009): ?>
                            <div class="admin-stat-value" style="font-size:1.05rem;line-height:1.35;margin-top:0.2rem"><?= number_format($sommes['total_depenses_usd'], 2, ',', ' ') ?> USD</div>
                        <?php endif; ?>
                    </div>
                </a>
                <div class="admin-stat-card admin-stat-card--hm admin-stat-card--accent-net">
                    <div class="admin-stat-card-thumb" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24"><path d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v3.75c0 .621-.504 1.125-1.125 1.125H4.125A1.125 1.125 0 013 16.875v-3.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                    </div>
                    <div class="admin-stat-card-main">
                        <h3>Net trésorerie</h3>
                        <div class="admin-stat-value" style="line-height:1.35"><?= number_format($sommes['net_tresorerie_cdf'], 2, ',', ' ') ?> CDF</div>
                        <div class="admin-stat-value" style="font-size:1.05rem;line-height:1.35;margin-top:0.2rem"><?= number_format($sommes['net_tresorerie_usd'], 2, ',', ' ') ?> USD</div>
                    </div>
                </div>
            </div>
        </div>

        <?php if ($view === 'cash'): ?>
        <?php foreach ($cashRapportBlocs as $rb): ?>
        <?php
        $sumBloc = 0.0;
        foreach ($rb['ventes'] as $vv) {
            $sumBloc += (float)($vv['montant_total'] ?? 0);
        }
        ?>
        <div class="card" style="margin-bottom:1.25rem">
            <h2><?= h((string)$rb['titre']) ?></h2>
            <p style="margin:0 0 0.85rem;font-size:0.95rem;color:var(--muted, #666)">
                <strong>Total période :</strong> <?= number_format($sumBloc, 2, ',', ' ') ?> <?= h((string)$rb['monnaie']) ?>
                · <?= count($rb['ventes']) ?> facture(s)
            </p>
            <?php if ($rb['ventes'] === []): ?>
                <p style="color:var(--muted)">Aucune recette en <?= h((string)$rb['monnaie']) ?> sur cette période.</p>
            <?php else: ?>
                <?php if (count($rb['ventes']) >= 500): ?>
                    <p class="msg-err" style="margin-bottom:0.75rem">Affichage limité à 500 lignes pour ce tableau.</p>
                <?php endif; ?>
                <div class="data-table-wrap">
                    <table class="data admin-hist-one-table">
                        <thead>
                        <tr>
                            <th>Date</th>
                            <th>Client</th>
                            <th>Article</th>
                            <th class="num">Qté</th>
                            <th class="num">Prix unit.</th>
                            <th class="num">Sous-total</th>
                            <th class="num">Total facture</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $firstVenteRow = true;
                        foreach ($rb['ventes'] as $v):
                            $vid = (int)$v['id'];
                            $lignesV = $rb['lignes'][$vid] ?? [];
                            $dateStr = date('d/m/Y H:i', strtotime((string)$v['date_vente']));
                            $clientNomV = $v['client_nom'] !== '' && $v['client_nom'] !== null ? h((string)$v['client_nom']) : '—';
                            $totStr = number_format((float)$v['montant_total'], 2, ',', ' ') . ' ' . h((string)$rb['monnaie']);
                            $sepClass = $firstVenteRow ? '' : ' admin-hist-vente-sep';
                            $firstVenteRow = false;
                            if ($lignesV === []): ?>
                        <tr class="<?= trim($sepClass) ?>">
                            <td><?= h($dateStr) ?></td>
                            <td><?= $clientNomV ?></td>
                            <td colspan="4" style="color:var(--muted)">Aucune ligne article</td>
                            <td class="num"><?= $totStr ?></td>
                        </tr>
                            <?php else:
                                foreach ($lignesV as $L): ?>
                        <tr class="<?= trim($sepClass) ?>">
                            <td><?= h($dateStr) ?></td>
                            <td><?= $clientNomV ?></td>
                            <td><?= h((string)$L['designation']) ?></td>
                            <td class="num"><?= (int)$L['quantite'] ?></td>
                            <td class="num"><?= number_format((float)$L['prix_unitaire'], 2, ',', ' ') ?></td>
                            <td class="num"><?= number_format((float)$L['sous_total'], 2, ',', ' ') ?></td>
                            <td class="num"><?= $totStr ?></td>
                        </tr>
                                <?php
                                    $sepClass = '';
                                endforeach;
                            endif;
                        endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php elseif ($view === 'credit'): ?>
        <?php foreach ($creditRapportBlocs as $rb): ?>
        <?php
        $sumBloc = 0.0;
        foreach ($rb['ventes'] as $vv) {
            $sumBloc += (float)($vv['montant_total'] ?? 0);
        }
        ?>
        <div class="card" style="margin-bottom:1.25rem">
            <h2><?= h((string)$rb['titre']) ?></h2>
            <p style="margin:0 0 0.85rem;font-size:0.95rem;color:var(--muted, #666)">
                <strong>Total période :</strong> <?= number_format($sumBloc, 2, ',', ' ') ?> <?= h((string)$rb['monnaie']) ?>
                · <?= count($rb['ventes']) ?> facture(s)
            </p>
            <?php if ($rb['ventes'] === []): ?>
                <p style="color:var(--muted)">Aucune vente à crédit en <?= h((string)$rb['monnaie']) ?> sur cette période.</p>
            <?php else: ?>
                <?php if (count($rb['ventes']) >= 500): ?>
                    <p class="msg-err" style="margin-bottom:0.75rem">Affichage limité à 500 lignes pour ce tableau.</p>
                <?php endif; ?>
                <div class="data-table-wrap">
                    <table class="data admin-hist-one-table">
                        <thead>
                        <tr>
                            <th>Date</th>
                            <th>Client</th>
                            <th>Article</th>
                            <th class="num">Qté</th>
                            <th class="num">Prix unit.</th>
                            <th class="num">Sous-total</th>
                            <th class="num">Total facture</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php
                        $firstVenteRow = true;
                        foreach ($rb['ventes'] as $v):
                            $vid = (int)$v['id'];
                            $lignesV = $rb['lignes'][$vid] ?? [];
                            $dateStr = date('d/m/Y H:i', strtotime((string)$v['date_vente']));
                            $clientNomV = $v['client_nom'] !== '' && $v['client_nom'] !== null ? h((string)$v['client_nom']) : '—';
                            $totStr = number_format((float)$v['montant_total'], 2, ',', ' ') . ' ' . h((string)$rb['monnaie']);
                            $sepClass = $firstVenteRow ? '' : ' admin-hist-vente-sep';
                            $firstVenteRow = false;
                            if ($lignesV === []): ?>
                        <tr class="<?= trim($sepClass) ?>">
                            <td><?= h($dateStr) ?></td>
                            <td><?= $clientNomV ?></td>
                            <td colspan="4" style="color:var(--muted)">Aucune ligne article</td>
                            <td class="num"><?= $totStr ?></td>
                        </tr>
                            <?php else:
                                foreach ($lignesV as $L): ?>
                        <tr class="<?= trim($sepClass) ?>">
                            <td><?= h($dateStr) ?></td>
                            <td><?= $clientNomV ?></td>
                            <td><?= h((string)$L['designation']) ?></td>
                            <td class="num"><?= (int)$L['quantite'] ?></td>
                            <td class="num"><?= number_format((float)$L['prix_unitaire'], 2, ',', ' ') ?></td>
                            <td class="num"><?= number_format((float)$L['sous_total'], 2, ',', ' ') ?></td>
                            <td class="num"><?= $totStr ?></td>
                        </tr>
                                <?php
                                    $sepClass = '';
                                endforeach;
                            endif;
                        endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
        <?php elseif ($view === 'regs'): ?>
        <div class="card">
            <h2>Règlements de compte</h2>
            <?php if ($reglements === []): ?>
                <p style="color:var(--muted)">Aucun règlement sur cette période.</p>
            <?php else: ?>
                <?php if (count($reglements) >= 500): ?>
                    <p class="msg-err" style="margin-bottom:0.75rem">Affichage limité à 500 lignes.</p>
                <?php endif; ?>
                <div class="data-table-wrap">
                    <table class="data">
                        <thead>
                        <tr>
                            <th>Date</th>
                            <th class="num">Montant</th>
                            <th>Devise</th>
                            <th>Réglement par</th>
                            <th>Facture créance</th>
                            <th>Vente</th>
                            <th></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($reglements as $r): ?>
                            <?php $devReg = money_normalize_devise((string)($r['devise_vente'] ?? 'CDF')); ?>
                            <tr>
                                <td><?= date('d/m/Y H:i', strtotime((string)$r['date_heure'])) ?></td>
                                <td class="num"><?= number_format((float)$r['montant'], 2, ',', ' ') ?></td>
                                <td><?= h(money_devise_label($devReg)) ?></td>
                                <td><?= !empty($r['regle_par_nom']) ? h((string)$r['regle_par_nom']) : '—' ?></td>
                                <td><?= h((string)$r['num_facture']) ?></td>
                                <td><?= h((string)$r['facture_vente']) ?></td>
                                <td><a href="../recu_reglement.php?id=<?= (int)$r['id'] ?>">Reçu</a></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php elseif ($view === 'depenses'): ?>
        <div class="card">
            <h2>Dépenses enregistrées</h2>
            <?php if ($depensesLignes === []): ?>
                <p style="color:var(--muted)">Aucune dépense sur cette période.</p>
            <?php else: ?>
                <?php if (count($depensesLignes) >= 500): ?>
                    <p class="msg-err" style="margin-bottom:0.75rem">Affichage limité à 500 lignes.</p>
                <?php endif; ?>
                <div class="data-table-wrap">
                    <table class="data">
                        <thead>
                        <tr>
                            <th>Date</th>
                            <th>Libellé</th>
                            <th class="num">Montant</th>
                            <th>Devise</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($depensesLignes as $d): ?>
                            <?php $devD = money_normalize_devise((string)($d['devise'] ?? 'CDF')); ?>
                            <tr>
                                <td><?= h(date('d/m/Y', strtotime((string)$d['date_jour']))) ?></td>
                                <td><?= h((string)$d['libelle']) ?></td>
                                <td class="num"><?= number_format((float)$d['montant'], 2, ',', ' ') ?></td>
                                <td><?= h(money_devise_label($devD)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    <?php endif; ?>

<?php
require __DIR__ . '/includes/shell_end.php';
