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

$pvFilter = (int)($_GET['pv_id'] ?? 0);

$sql = 'SELECT s.reference, s.point_vente_id, s.date_inv, s.nb_lignes, s.utilisateur_id,
               u.nom AS utilisateur_nom, pv.nom AS point_nom, pv.code AS point_code
        FROM (
            SELECT reference, point_vente_id,
                   MIN(created_at) AS date_inv,
                   COUNT(*) AS nb_lignes,
                   MAX(utilisateur_id) AS utilisateur_id,
                   boutique_id AS btq_id
            FROM mouvements
            WHERE reference LIKE ? AND boutique_id = ?
            GROUP BY reference, point_vente_id, boutique_id
        ) s
        LEFT JOIN utilisateurs u ON u.id = s.utilisateur_id AND u.boutique_id = s.btq_id
        LEFT JOIN points_vente pv ON pv.id = s.point_vente_id AND pv.boutique_id = s.btq_id
        WHERE 1=1 ';
$params = ['INV-%', $bid];
if ($pvFilter > 0) {
    $sql .= ' AND s.point_vente_id = ? ';
    $params[] = $pvFilter;
}
$sql .= ' ORDER BY s.date_inv DESC LIMIT 300';

$st = $pdo->prepare($sql);
$st->execute($params);
$lignes = $st->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Historique inventaires — ' . APP_NAME;
$adminShellNav = 'inventaire_hist';
$adminShellHeading = 'Historique des inventaires';
$themeAssetsRoot = '../';
require __DIR__ . '/includes/shell_start.php';
?>

<div class="card" style="margin-bottom:1.25rem">
    <h2>Filtre</h2>
    <form method="get" class="page-toolbar" style="flex-wrap:wrap;align-items:flex-end;gap:0.65rem">
        <div>
            <label for="pv_f" style="display:block;margin-bottom:0.25rem">Point de vente</label>
            <select name="pv_id" id="pv_f" onchange="this.form.submit()">
                <option value="0">Tous les points</option>
                <?php foreach ($pointsListe as $pv): ?>
                    <option value="<?= (int)$pv['id'] ?>" <?= (int)$pv['id'] === $pvFilter ? 'selected' : '' ?>>
                        <?= h((string)$pv['nom']) ?> (<?= h((string)$pv['code']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Afficher</button>
        <a href="inventaire.php" class="btn btn-gold btn-sm">Nouvel inventaire</a>
    </form>
    <p class="card-lead" style="margin-bottom:0;margin-top:0.75rem">
        Chaque ligne regroupe les ajustements d’une session (référence <code>INV-…</code>). Ouvrez le détail pour imprimer ou enregistrer en PDF (Imprimer → « Enregistrer au format PDF »).
    </p>
</div>

<div class="card">
    <h2>Sessions d’inventaire</h2>
    <?php if ($lignes === []): ?>
        <p class="empty-state">Aucun inventaire enregistré pour l’instant.</p>
    <?php else: ?>
        <div class="data-table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Date / heure</th>
                    <th>Point</th>
                    <th>Référence</th>
                    <th class="num">Articles ajustés</th>
                    <th>Enregistré par</th>
                    <th class="no-print">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($lignes as $row): ?>
                    <tr>
                        <td><?= h(date('d/m/Y à H:i', strtotime((string)$row['date_inv']))) ?></td>
                        <td><?= h((string)($row['point_nom'] ?? '—')) ?> (<?= h((string)($row['point_code'] ?? '—')) ?>)</td>
                        <td><code><?= h((string)$row['reference']) ?></code></td>
                        <td class="num"><?= (int)$row['nb_lignes'] ?></td>
                        <td><?= $row['utilisateur_nom'] !== null && $row['utilisateur_nom'] !== '' ? h((string)$row['utilisateur_nom']) : '—' ?></td>
                        <td class="no-print">
                            <a class="btn btn-primary btn-sm" href="inventaire_rapport.php?ref=<?= urlencode((string)$row['reference']) ?>">Détail / PDF</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/shell_end.php'; ?>
