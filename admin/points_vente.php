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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $nom = trim((string)($_POST['nom'] ?? ''));
        $code = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($_POST['code'] ?? '')));
        if ($nom === '' || strlen($code) < 2) {
            set_flash('err', 'Nom et code (2 caractères minimum, lettres/chiffres) obligatoires.');
        } else {
            try {
                $pdo->prepare('INSERT INTO points_vente (boutique_id, nom, code, actif) VALUES (?,?,?,1)')->execute([$bid, $nom, $code]);
                set_flash('ok', 'Point de vente créé.');
            } catch (Throwable $e) {
                set_flash('err', 'Impossible de créer (code déjà utilisé ?) : ' . $e->getMessage());
            }
        }
        redirect('points_vente.php');
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $nom = trim((string)($_POST['nom'] ?? ''));
        $code = strtoupper(preg_replace('/[^A-Z0-9]/', '', (string)($_POST['code'] ?? '')));
        $actif = isset($_POST['actif']) ? 1 : 0;
        if ($id < 1 || $nom === '' || strlen($code) < 2) {
            set_flash('err', 'Données invalides.');
        } else {
            try {
                $pdo->prepare('UPDATE points_vente SET nom = ?, code = ?, actif = ? WHERE id = ? AND boutique_id = ?')
                    ->execute([$nom, $code, $actif, $id, $bid]);
                set_flash('ok', 'Point de vente mis à jour.');
            } catch (Throwable $e) {
                set_flash('err', $e->getMessage());
            }
        }
        redirect('points_vente.php');
    }
}

$points = [];
$erreurListe = '';
try {
    $stPts = $pdo->prepare('SELECT * FROM points_vente WHERE boutique_id = ? ORDER BY nom');
    $stPts->execute([$bid]);
    $points = $stPts->fetchAll();
} catch (Throwable $e) {
    $erreurListe = $e->getMessage();
}

$adminShellNav = 'points';
$adminShellHeading = 'Points de vente';
$pageTitle = 'Points de vente — Administration — ' . APP_NAME;
$themeAssetsRoot = '../';

require __DIR__ . '/includes/shell_start.php';
?>

    <?php
    $m = flash('ok');
    if ($m) {
        echo '<p class="msg-ok">' . h($m) . '</p>';
    }
    $e = flash('err');
    if ($e) {
        echo '<p class="msg-err">' . h($e) . '</p>';
    }
    if ($erreurListe !== '') {
        echo '<p class="msg-err">Impossible de lire les points de vente. Rechargez la page après mise à jour du code, ou ouvrez <a href="../migrate_points_vente.php"><code>migrate_points_vente.php</code></a> une fois.<br><small>' . h($erreurListe) . '</small></p>';
    }
    ?>

    <div class="card">
        <h2>Nouveau point de vente</h2>
        <form method="post" style="max-width:420px">
            <input type="hidden" name="action" value="create">
            <div style="margin-bottom:0.6rem">
                <label for="nom">Nom</label>
                <input type="text" id="nom" name="nom" required>
            </div>
            <div style="margin-bottom:0.6rem">
                <label for="code">Code</label>
                <input type="text" id="code" name="code" maxlength="12" required placeholder="KOL">
            </div>
            <button type="submit" class="btn btn-success">Créer</button>
        </form>
    </div>

    <div class="card">
        <h2>Liste</h2>
        <?php if ($erreurListe !== ''): ?>
            <p style="color:var(--muted)">—</p>
        <?php elseif ($points === []): ?>
            <p style="color:var(--muted)">Aucun point.</p>
        <?php else: ?>
            <div class="data-table-wrap">
                <table class="data">
                    <thead>
                    <tr>
                        <th>Point de vente</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($points as $pv): ?>
                        <tr>
                            <td colspan="4">
                                <form method="post" class="row-actions" style="flex-wrap:wrap;align-items:center;gap:0.75rem">
                                    <input type="hidden" name="action" value="update">
                                    <input type="hidden" name="id" value="<?= (int)$pv['id'] ?>">
                                    <strong><?= (int)$pv['id'] ?>.</strong>
                                    <label style="margin:0">Nom <input type="text" name="nom" value="<?= h((string)$pv['nom']) ?>" style="max-width:200px" required></label>
                                    <label style="margin:0">Code <input type="text" name="code" value="<?= h((string)$pv['code']) ?>" maxlength="12" style="max-width:90px" required></label>
                                    <label style="margin:0"><input type="checkbox" name="actif" value="1" <?= (int)$pv['actif'] === 1 ? 'checked' : '' ?>> Actif</label>
                                    <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php
require __DIR__ . '/includes/shell_end.php';
