<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login();

if (auth_is_vendeur()) {

    auth_sync_point_for_vendeur();
    if (pv_load(db())) {
        redirect('vente.php');
    }
    set_flash('err', 'Votre point de vente est introuvable ou inactif. Contactez l’administrateur.');
    auth_logout();
    pv_clear();
    redirect('login.php');
}

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['point_vente_id'] ?? 0);
    if ($id > 0) {
        $bid = auth_boutique_id();
        if ($bid === null || $bid < 1) {
            set_flash('err', 'Session invalide. Reconnectez-vous.');
            redirect('login.php');
        }
        $st = $pdo->prepare('SELECT id FROM points_vente WHERE id = ? AND actif = 1 AND boutique_id = ?');
        $st->execute([$id, $bid]);
        if ($st->fetch()) {
            pv_set($id);
            if (function_exists('machine_bind_point_vente')) {
                try {
                    machine_bind_point_vente($pdo, $id, php_uname('n'));
                } catch (Throwable $e) {

                }
            }
            set_flash('ok', 'Point de vente sélectionné.');
            $back = trim((string)($_POST['redirect'] ?? ''));
            if ($back !== '' && str_starts_with($back, '/') === false && !str_contains($back, '..')) {
                redirect($back);
            }
            redirect('index.php');
        }
    }
    set_flash('err', 'Point de vente invalide.');
    redirect('choix_point.php');
}

$points = [];
try {
    $points = pv_list_actifs($pdo);
} catch (Throwable $e) {
    set_flash('err', 'Base non à jour : exécutez migrate_points_vente.php ou réinstallez.');
}

$pageTitle = 'Point de vente — ' . APP_NAME;
$appSidebarActive = 'menu';
require __DIR__ . '/includes/layout_header.php';

$e = flash('err');
if ($e) {
    echo '<p class="msg-err">' . h($e) . '</p>';
}

if ($points === []): ?>
    <div class="card">
        <p>Aucun point actif. <a href="admin/points_vente.php">Créer un point</a></p>
    </div>
<?php else: ?>
    <div class="card">
        <h2>Choisir le point de vente</h2>
        <form method="post" style="max-width:420px;margin-top:1rem">
            <input type="hidden" name="redirect" value="<?= h((string)($_GET['redirect'] ?? '')) ?>">
            <div style="margin-bottom:1rem">
                <label for="point_vente_id">Point de vente</label>
                <select name="point_vente_id" id="point_vente_id" required>
                    <option value="">— Sélectionner —</option>
                    <?php foreach ($points as $pv): ?>
                        <option value="<?= (int)$pv['id'] ?>" <?= pv_current_id() === (int)$pv['id'] ? 'selected' : '' ?>>
                            <?= h((string)$pv['nom']) ?> (<?= h((string)$pv['code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Valider</button>
        </form>
    </div>
<?php endif;

require __DIR__ . '/includes/layout_footer.php';
