<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login();
if (auth_is_admin()) {
    redirect('admin/index.php');
}

pv_require();

$pdo = db();
$bid = auth_boutique_id();
if ($bid === null || $bid < 1) {
    set_flash('err', 'Session invalide.');
    redirect('login.php');
}
$pvId = (int)pv_current_id();
$closed = function_exists('day_is_closed_for_point') ? day_is_closed_for_point($pdo, $pvId) : false;
$today = date('Y-m-d');
$uid = (int)(auth_user()['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        if ($closed) {
            set_flash('err', 'Journée clôturée : impossible d’ajouter des dépenses.');
            redirect('depenses.php');
        }
        $lib = trim((string)($_POST['libelle'] ?? ''));
        $montant = (float)str_replace(',', '.', (string)($_POST['montant'] ?? '0'));
        $devise = money_normalize_devise((string)($_POST['devise'] ?? MONEY_DEVISE_CDF));
        if ($lib === '' || $montant <= 0) {
            set_flash('err', 'Libellé et montant valides obligatoires.');
        } else {
            $pdo->prepare(
                'INSERT INTO depenses_jour (boutique_id, date_jour, point_vente_id, libelle, montant, devise, utilisateur_id) VALUES (?,?,?,?,?,?,?)'
            )->execute([$bid, $today, $pvId, $lib, $montant, $devise, $uid > 0 ? $uid : null]);
            set_flash('ok', 'Dépense enregistrée.');
        }
        redirect('depenses.php');
    }

    if ($action === 'delete') {
        if ($closed) {
            set_flash('err', 'Journée clôturée : suppression impossible.');
            redirect('depenses.php');
        }
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $st = $pdo->prepare(
                'DELETE FROM depenses_jour WHERE id = ? AND boutique_id = ? AND point_vente_id = ? AND date_jour = ?'
            );
            $st->execute([$id, $bid, $pvId, $today]);
            if ($st->rowCount() > 0) {
                set_flash('ok', 'Dépense supprimée.');
            }
        }
        redirect('depenses.php');
    }
}

$st = $pdo->prepare(
    'SELECT * FROM depenses_jour WHERE boutique_id = ? AND date_jour = ? AND point_vente_id = ? ORDER BY id DESC'
);
$st->execute([$bid, $today, $pvId]);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);
$totalDepCdf = 0.0;
$totalDepUsd = 0.0;
foreach ($rows as $r) {
    $amt = (float)$r['montant'];
    $d = money_normalize_devise((string)($r['devise'] ?? MONEY_DEVISE_CDF));
    if ($d === MONEY_DEVISE_USD) {
        $totalDepUsd += $amt;
    } else {
        $totalDepCdf += $amt;
    }
}

$pageTitle = 'Dépenses du jour — ' . APP_NAME;
$appSidebarActive = 'depenses';
require __DIR__ . '/includes/layout_header.php';

foreach (['ok' => 'msg-ok', 'err' => 'msg-err'] as $k => $cls) {
    $m = flash($k === 'ok' ? 'ok' : 'err');
    if ($m) {
        echo '<p class="' . $cls . '">' . h($m) . '</p>';
    }
}
?>

<div class="card">
    <h2>Dépenses du jour (<?= h(date('d/m/Y')) ?>)</h2>
    <p class="card-lead">
        Enregistrez les sorties d’argent du point (ration, transport, etc.). Elles sont déduites du <strong>net trésorerie</strong> visible par l’administrateur.
        <?php if ($closed): ?>
            <br><strong style="color:#c44">Journée clôturée — lecture seule.</strong>
        <?php endif; ?>
    </p>

    <?php if (!$closed): ?>
    <form method="post" class="form-stack page-toolbar" style="flex-wrap:wrap;align-items:flex-end;gap:0.75rem">
        <input type="hidden" name="action" value="add">
        <div>
            <label for="libelle">Libellé</label>
            <input type="text" id="libelle" name="libelle" placeholder="Ex. Transport, ration…" required style="min-width:200px">
        </div>
        <div>
            <label for="montant">Montant</label>
            <input type="text" name="montant" id="montant" inputmode="decimal" placeholder="0" required style="width:120px">
        </div>
        <div>
            <label for="devise_dep">Devise</label>
            <select name="devise" id="devise_dep" style="min-width:5.5rem">
                <option value="CDF">CDF</option>
                <option value="USD">USD</option>
            </select>
        </div>
        <button type="submit" class="btn btn-success">Ajouter</button>
    </form>
    <?php endif; ?>

    <p style="margin-top:1rem"><strong>Total dépenses aujourd’hui :</strong> <?= number_format($totalDepCdf, 2, ',', ' ') ?> CDF<?= $totalDepUsd > 0.009 ? ' · ' . number_format($totalDepUsd, 2, ',', ' ') . ' USD' : '' ?></p>

    <?php if ($rows === []): ?>
        <p class="empty-state">Aucune dépense saisie pour aujourd’hui.</p>
    <?php else: ?>
        <div class="data-table-wrap" style="margin-top:0.75rem">
            <table class="data">
                <thead>
                <tr>
                    <th>Libellé</th>
                    <th class="num">Montant</th>
                    <th>Devise</th>
                    <?php if (!$closed): ?>
                        <th class="no-print"></th>
                    <?php endif; ?>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <?php $drow = money_normalize_devise((string)($r['devise'] ?? MONEY_DEVISE_CDF)); ?>
                    <tr>
                        <td><?= h((string)$r['libelle']) ?></td>
                        <td class="num"><?= number_format((float)$r['montant'], 2, ',', ' ') ?></td>
                        <td><?= h(money_devise_label($drow)) ?></td>
                        <?php if (!$closed): ?>
                            <td class="no-print">
                                <form method="post" style="display:inline" onsubmit="return confirm('Supprimer cette dépense ?');">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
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
