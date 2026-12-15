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
$today = date('Y-m-d');

$pointsListe = [];
try {
    $stPl = $pdo->prepare('SELECT id, nom, code FROM points_vente WHERE actif = 1 AND boutique_id = ? ORDER BY nom');
    $stPl->execute([$bid]);
    $pointsListe = $stPl->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $pointsListe = [];
}

$nbPoints = count($pointsListe);
$caVentesJourCdf = 0.0;
$caVentesJourUsd = 0.0;
$nbVentesJour = 0;
$nbClients = 0;
$nbProduits = 0;
$nbVendeursActifs = 0;
$caissesOuvertes = 0;
$caissesFermees = 0;

try {
    $st = $pdo->prepare(
        "SELECT COALESCE(SUM(CASE WHEN devise = 'USD' THEN montant_total ELSE 0 END), 0) AS ca_usd,
                COALESCE(SUM(CASE WHEN devise IS NULL OR devise = '' OR devise = 'CDF' THEN montant_total ELSE 0 END), 0) AS ca_cdf,
                COUNT(*) AS nb
         FROM ventes
         WHERE boutique_id = ? AND DATE(date_vente) = ? AND mode_paiement = 'Cash'"
    );
    $st->execute([$bid, $today]);
    $rowCa = $st->fetch(PDO::FETCH_ASSOC);
    if ($rowCa) {
        $caVentesJourUsd = (float)$rowCa['ca_usd'];
        $caVentesJourCdf = (float)$rowCa['ca_cdf'];
        $nbVentesJour = (int)$rowCa['nb'];
    }
    $stNc = $pdo->prepare('SELECT COUNT(*) FROM clients WHERE boutique_id = ?');
    $stNc->execute([$bid]);
    $nbClients = (int)$stNc->fetchColumn();
    $stNp = $pdo->prepare('SELECT COUNT(*) FROM produits WHERE boutique_id = ?');
    $stNp->execute([$bid]);
    $nbProduits = (int)$stNp->fetchColumn();
    $stNv = $pdo->prepare(
        "SELECT COUNT(*) FROM utilisateurs WHERE boutique_id = ? AND role IN ('vendeur','caisse') AND actif = 1"
    );
    $stNv->execute([$bid]);
    $nbVendeursActifs = (int)$stNv->fetchColumn();
    $stCo = $pdo->prepare(
        "SELECT COUNT(*) FROM points_vente p
         WHERE p.actif = 1 AND p.boutique_id = ?
           AND NOT EXISTS (
             SELECT 1 FROM clotures_journalieres c
             WHERE c.boutique_id = p.boutique_id AND c.point_vente_id = p.id AND c.date_jour = CURDATE()
           )"
    );
    $stCo->execute([$bid]);
    $caissesOuvertes = (int)$stCo->fetchColumn();
    $caissesFermees = max(0, $nbPoints - $caissesOuvertes);
} catch (Throwable $e) {
}

$pvStats = [];
foreach ($pointsListe as $pv) {
    $pid = (int)$pv['id'];
    $stat = [
        'id' => $pid,
        'nom' => (string)$pv['nom'],
        'code' => (string)$pv['code'],
        'ouvert' => true,
        'nb_ventes' => 0,
        'ca_cdf' => 0.0,
        'ca_usd' => 0.0,
    ];
    try {
        $stCl = $pdo->prepare(
            'SELECT 1 FROM clotures_journalieres WHERE boutique_id = ? AND point_vente_id = ? AND date_jour = ? LIMIT 1'
        );
        $stCl->execute([$bid, $pid, $today]);
        $stat['ouvert'] = !$stCl->fetchColumn();

        $stV = $pdo->prepare(
            "SELECT COUNT(*) AS nb,
                    COALESCE(SUM(CASE WHEN devise = 'USD' THEN montant_total ELSE 0 END), 0) AS ca_usd,
                    COALESCE(SUM(CASE WHEN devise IS NULL OR devise = '' OR devise = 'CDF' THEN montant_total ELSE 0 END), 0) AS ca_cdf
             FROM ventes
             WHERE boutique_id = ? AND point_vente_id = ? AND DATE(date_vente) = ? AND mode_paiement = 'Cash'"
        );
        $stV->execute([$bid, $pid, $today]);
        $rv = $stV->fetch(PDO::FETCH_ASSOC);
        if ($rv) {
            $stat['nb_ventes'] = (int)$rv['nb'];
            $stat['ca_cdf'] = (float)$rv['ca_cdf'];
            $stat['ca_usd'] = (float)$rv['ca_usd'];
        }
    } catch (Throwable $e) {
    }
    $pvStats[] = $stat;
}

$joursFr = [
    'Monday' => 'lundi', 'Tuesday' => 'mardi', 'Wednesday' => 'mercredi',
    'Thursday' => 'jeudi', 'Friday' => 'vendredi', 'Saturday' => 'samedi', 'Sunday' => 'dimanche',
];
$monthsFr = [
    1 => 'janvier', 2 => 'février', 3 => 'mars', 4 => 'avril', 5 => 'mai', 6 => 'juin',
    7 => 'juillet', 8 => 'août', 9 => 'septembre', 10 => 'octobre', 11 => 'novembre', 12 => 'décembre',
];
$dateLabel = ($joursFr[date('l')] ?? '') . ' ' . (int)date('j') . ' ' . ($monthsFr[(int)date('n')] ?? '') . ' ' . date('Y');

$adminShellNav = 'dashboard';
$adminShellHeading = 'Tableau de bord';
$pageTitle = 'Tableau de bord — Administration — ' . APP_NAME;
$themeAssetsRoot = '../';

require __DIR__ . '/includes/shell_start.php';

$ico = static function (string $paths): string {
    return '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6" aria-hidden="true">' . $paths . '</svg>';
};
?>

    <?php
    $m = flash('ok');
    if ($m) {
        echo '<p class="msg-ok">' . h($m) . '</p>';
    }
    ?>

    <section class="dash-hero dash-hero--compact">
        <p class="dash-hero-compact-line">
            <span class="dash-hero-date"><?= h($dateLabel) ?></span>
        </p>
        <div class="dash-hero-actions">
            <a class="dash-btn dash-btn--primary" href="historique_point.php">Historique</a>
            <a class="dash-btn dash-btn--ghost" href="vente.php">Caisse</a>
        </div>
    </section>

    <section class="dash-kpi dash-kpi--slim" aria-label="Indicateurs du jour">
        <article class="dash-kpi-card">
            <div class="dash-kpi-ico dash-kpi-ico--slate"><?= $ico('<path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 01.75-.75h3a.75.75 0 01.75.75V21m-5.25 0h9m-9-3h9m.75-18v18M6 10.5v10.5m0-10.5h6m-6 0V3.75A.75.75 0 016.75 3h4.5a.75.75 0 01.75.75V10.5"/>') ?></div>
            <div class="dash-kpi-body">
                <span class="dash-kpi-label">Points de vente</span>
                <strong class="dash-kpi-value"><?= (int)$nbPoints ?></strong>
                <span class="dash-kpi-meta"><?= (int)$caissesOuvertes ?> ouvertes · <?= (int)$caissesFermees ?> fermées</span>
            </div>
        </article>
        <article class="dash-kpi-card">
            <div class="dash-kpi-ico dash-kpi-ico--green"><?= $ico('<path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.073c1.227.328 2.345-.656 2.345-1.53V6.75a2.25 2.25 0 00-2.25-2.25H4.5a2.25 2.25 0 00-2.25 2.25v12c0 .875 1.118 1.858 2.345 1.53z"/>') ?></div>
            <div class="dash-kpi-body">
                <span class="dash-kpi-label">Cash du jour</span>
                <strong class="dash-kpi-value"><?= number_format($caVentesJourCdf, 0, ',', ' ') ?> <small>CDF</small></strong>
                <span class="dash-kpi-meta"><?= number_format($caVentesJourUsd, 2, ',', ' ') ?> USD · <?= (int)$nbVentesJour ?> vente<?= $nbVentesJour > 1 ? 's' : '' ?></span>
            </div>
        </article>
        <article class="dash-kpi-card">
            <div class="dash-kpi-ico dash-kpi-ico--amber"><?= $ico('<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/>') ?></div>
            <div class="dash-kpi-body">
                <span class="dash-kpi-label">Équipe &amp; stock</span>
                <strong class="dash-kpi-value"><?= (int)$nbVendeursActifs ?> <small>vendeurs</small></strong>
                <span class="dash-kpi-meta"><?= (int)$nbClients ?> clients · <?= (int)$nbProduits ?> articles</span>
            </div>
        </article>
    </section>

    <section class="dash-panel">
        <header class="dash-panel-head">
            <div>
                <h3 class="dash-panel-title">Points de vente</h3>
                <p class="dash-panel-sub">Activité du <?= h(date('d/m/Y')) ?></p>
            </div>
            <a class="dash-link" href="points_vente.php">Gérer</a>
        </header>

        <?php if ($pvStats === []): ?>
            <p class="empty-state">Aucun point de vente actif.</p>
        <?php else: ?>
            <div class="dash-pv-grid dash-pv-grid--slim">
                <?php foreach ($pvStats as $s):
                    $histPv = 'historique_point.php?' . http_build_query([
                        'pv_id' => (int)$s['id'],
                        'date_debut' => $today,
                        'date_fin' => $today,
                    ]);
                    ?>
                    <a class="dash-pv-card" href="<?= h($histPv) ?>">
                        <div class="dash-pv-top">
                            <div>
                                <span class="dash-pv-code"><?= h((string)$s['code']) ?></span>
                                <h4 class="dash-pv-name"><?= h((string)$s['nom']) ?></h4>
                            </div>
                            <span class="dash-pv-badge <?= !empty($s['ouvert']) ? 'is-open' : 'is-closed' ?>">
                                <?= !empty($s['ouvert']) ? 'Ouverte' : 'Fermée' ?>
                            </span>
                        </div>
                        <div class="dash-pv-metrics dash-pv-metrics--2">
                            <div>
                                <span class="dash-pv-m-label">Cash</span>
                                <span class="dash-pv-m-value"><?= number_format((float)$s['ca_cdf'], 0, ',', ' ') ?> CDF</span>
                                <?php if ((float)$s['ca_usd'] > 0): ?>
                                    <span class="dash-pv-m-sub"><?= number_format((float)$s['ca_usd'], 2, ',', ' ') ?> USD</span>
                                <?php endif; ?>
                            </div>
                            <div>
                                <span class="dash-pv-m-label">Ventes</span>
                                <span class="dash-pv-m-value"><?= (int)$s['nb_ventes'] ?></span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

<?php
require __DIR__ . '/includes/shell_end.php';
