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
$adminId = (int)(auth_user()['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['submit_action'] ?? ($_POST['action'] ?? ''));

    if ($action === 'create') {
        $login = trim((string)($_POST['login'] ?? ''));
        $nom = trim((string)($_POST['nom'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'vendeur';
        $pv = (int)($_POST['point_vente_id'] ?? 0);

        if ($login === '' || $nom === '' || strlen($pass) < 4) {
            set_flash('err', 'Identifiant, nom et mot de passe (4 car. min.) obligatoires.');
        } elseif ($role === 'vendeur' && $pv < 1) {
            set_flash('err', 'Un vendeur doit être rattaché à un point de vente.');
        } else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            $pvVal = $role === 'admin' ? null : $pv;
            if ($pvVal !== null) {
                $stOk = $pdo->prepare('SELECT id FROM points_vente WHERE id = ? AND boutique_id = ? AND actif = 1');
                $stOk->execute([$pvVal, $bid]);
                if (!$stOk->fetchColumn()) {
                    set_flash('err', 'Point de vente invalide pour cette boutique.');
                    redirect('utilisateurs.php?ajouter=1');
                }
            }
            try {
                $pdo->prepare(
                    'INSERT INTO utilisateurs (boutique_id, login, mot_de_passe_hash, nom, role, point_vente_id, actif)
                     VALUES (?,?,?,?,?,?,1)'
                )->execute([$bid, $login, $hash, $nom, $role, $pvVal]);
                set_flash('ok', 'Utilisateur créé.');
            } catch (Throwable $e) {
                set_flash('err', 'Erreur (login déjà pris ?) : ' . $e->getMessage());
            }
        }
        redirect('utilisateurs.php?ajouter=1');
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $nom = trim((string)($_POST['nom'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        $role = ($_POST['role'] ?? '') === 'admin' ? 'admin' : 'vendeur';
        $pv = (int)($_POST['point_vente_id'] ?? 0);
        $actif = isset($_POST['actif']) ? 1 : 0;

        if ($id < 1 || $nom === '') {
            set_flash('err', 'Données invalides.');
        } elseif ($role === 'vendeur' && $pv < 1) {
            set_flash('err', 'Un vendeur doit avoir un point de vente.');
        } else {
            $pvVal = $role === 'admin' ? null : $pv;
            if ($pvVal !== null) {
                $stOk = $pdo->prepare('SELECT id FROM points_vente WHERE id = ? AND boutique_id = ? AND actif = 1');
                $stOk->execute([$pvVal, $bid]);
                if (!$stOk->fetchColumn()) {
                    set_flash('err', 'Point de vente invalide pour cette boutique.');
                    redirect('utilisateurs.php');
                }
            }
            if ($pass !== '') {
                $hash = password_hash($pass, PASSWORD_DEFAULT);
                $pdo->prepare(
                    'UPDATE utilisateurs SET nom=?, role=?, point_vente_id=?, actif=?, mot_de_passe_hash=? WHERE id=? AND boutique_id=?'
                )->execute([$nom, $role, $pvVal, $actif, $hash, $id, $bid]);
            } else {
                $pdo->prepare(
                    'UPDATE utilisateurs SET nom=?, role=?, point_vente_id=?, actif=? WHERE id=? AND boutique_id=?'
                )->execute([$nom, $role, $pvVal, $actif, $id, $bid]);
            }
            set_flash('ok', 'Utilisateur mis à jour.');
        }
        redirect('utilisateurs.php');
    }

    if ($action === 'close_day') {
        $pvTarget = (int)($_POST['point_vente_id'] ?? 0);
        if ($pvTarget < 1) {
            set_flash('err', 'Point de vente invalide.');
            redirect('utilisateurs.php');
        }
        try {
            day_close_for_point($pdo, $pvTarget, $adminId);
            set_flash('ok', 'Journée clôturée pour ce point de vente.');
        } catch (Throwable $e) {
            set_flash('err', 'Impossible de clôturer la journée : ' . $e->getMessage());
        }
        redirect('utilisateurs.php');
    }

    if ($action === 'reopen_day') {
        $pvTarget = (int)($_POST['point_vente_id'] ?? 0);
        if ($pvTarget < 1) {
            set_flash('err', 'Point de vente invalide.');
            redirect('utilisateurs.php');
        }
        try {
            day_reopen_for_point($pdo, $pvTarget);
            set_flash('ok', 'Journée rouverte pour ce point de vente.');
        } catch (Throwable $e) {
            set_flash('err', 'Impossible de rouvrir la journée : ' . $e->getMessage());
        }
        redirect('utilisateurs.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id < 1) {
            set_flash('err', 'Utilisateur invalide.');
            redirect('utilisateurs.php');
        }
        if ($id === $adminId) {
            set_flash('err', 'Vous ne pouvez pas supprimer votre propre compte.');
            redirect('utilisateurs.php');
        }
        $st = $pdo->prepare('SELECT role FROM utilisateurs WHERE id = ? AND boutique_id = ?');
        $st->execute([$id, $bid]);
        $row = $st->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            set_flash('err', 'Utilisateur introuvable.');
            redirect('utilisateurs.php');
        }
        if ((string)$row['role'] === 'admin') {
            $stNa = $pdo->prepare("SELECT COUNT(*) FROM utilisateurs WHERE role='admin' AND boutique_id = ?");
            $stNa->execute([$bid]);
            $nbAdmins = (int)$stNa->fetchColumn();
            if ($nbAdmins <= 1) {
                set_flash('err', 'Impossible de supprimer le dernier administrateur.');
                redirect('utilisateurs.php');
            }
        }
        $pdo->prepare('DELETE FROM utilisateurs WHERE id = ? AND boutique_id = ?')->execute([$id, $bid]);
        set_flash('ok', 'Utilisateur supprimé.');
        redirect('utilisateurs.php');
    }

}

$stUsers = $pdo->prepare(
    'SELECT u.*, pv.nom AS point_nom FROM utilisateurs u
     LEFT JOIN points_vente pv ON pv.id = u.point_vente_id AND pv.boutique_id = u.boutique_id
     WHERE u.boutique_id = ? ORDER BY u.role, u.login'
);
$stUsers->execute([$bid]);
$users = $stUsers->fetchAll();

$stPv = $pdo->prepare('SELECT id, nom, code FROM points_vente WHERE actif = 1 AND boutique_id = ? ORDER BY nom');
$stPv->execute([$bid]);
$points = $stPv->fetchAll();
$closedByPoint = [];
try {
    $stClosed = $pdo->prepare(
        'SELECT c.point_vente_id, c.created_at, u.nom AS ferme_par
         FROM clotures_journalieres c
         LEFT JOIN utilisateurs u ON u.id = c.cloture_par_user_id AND u.boutique_id = c.boutique_id
         WHERE c.date_jour = ? AND c.boutique_id = ?'
    );
    $stClosed->execute([date('Y-m-d'), $bid]);
    while ($r = $stClosed->fetch(PDO::FETCH_ASSOC)) {
        $closedByPoint[(int)$r['point_vente_id']] = [
            'created_at' => (string)($r['created_at'] ?? ''),
            'ferme_par' => (string)($r['ferme_par'] ?? ''),
        ];
    }
} catch (Throwable $e) {
    $closedByPoint = [];
}

$adminShellNav = 'utilisateurs';
$adminShellHeading = 'Utilisateurs';
$pageTitle = 'Utilisateurs — Administration — ' . APP_NAME;
$themeAssetsRoot = '../';
$showAddUserDialog = isset($_GET['ajouter']);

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
    ?>

    <div class="users-page">
    <div class="card users-card">
        <h2>Clôture de journée par point</h2>
        <p class="card-lead">Les vendeurs clôturent leur point en fin de journée. L’admin peut aussi clôturer / rouvrir point par point.</p>
        <div class="data-table-wrap">
            <table class="data users-data-table">
                <thead>
                <tr>
                    <th>Point</th>
                    <th>Statut du jour</th>
                    <th>Dernière clôture</th>
                    <th>Action</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($points as $p): ?>
                    <?php $pid = (int)$p['id']; $isClosed = isset($closedByPoint[$pid]); ?>
                    <tr>
                        <td><?= h((string)$p['nom']) ?> (<?= h((string)$p['code']) ?>)</td>
                        <td><?= $isClosed ? '<span class="users-status users-status--closed">Clôturée</span>' : '<span class="users-status users-status--open">Ouverte</span>' ?></td>
                        <td>
                            <?php if ($isClosed): ?>
                                <?= h(date('d/m/Y H:i', strtotime($closedByPoint[$pid]['created_at']))) ?>
                                <?php if ($closedByPoint[$pid]['ferme_par'] !== ''): ?>
                                    · <?= h($closedByPoint[$pid]['ferme_par']) ?>
                                <?php endif; ?>
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$isClosed): ?>
                                <form method="post" onsubmit="return confirm('Clôturer la journée pour ce point ?');" class="users-inline-form">
                                    <input type="hidden" name="action" value="close_day">
                                    <input type="hidden" name="point_vente_id" value="<?= $pid ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">Clôturer</button>
                                </form>
                            <?php else: ?>
                                <form method="post" onsubmit="return confirm('Rouvrir la journée pour ce point ?');" class="users-inline-form">
                                    <input type="hidden" name="action" value="reopen_day">
                                    <input type="hidden" name="point_vente_id" value="<?= $pid ?>">
                                    <button type="submit" class="btn btn-gold btn-sm">Rouvrir</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card users-card">
        <div class="users-card-head">
            <h2>Comptes existants</h2>
            <button type="button" class="btn btn-success btn-sm" data-dialog-open="dialog-user-add" aria-haspopup="dialog" aria-controls="dialog-user-add">Nouvel utilisateur</button>
        </div>
        <div class="data-table-wrap">
            <table class="data users-data-table users-accounts-table">
                <thead>
                <tr>
                    <th>Utilisateur</th>
                    <th>Nom affiché</th>
                    <th>Rôle</th>
                    <th>Point de vente</th>
                    <th>Statut</th>
                    <th>Journal du jour</th>
                    <th>Créé le</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $usr): ?>
                    <?php
                    $roleRaw = (string)$usr['role'];
                    $roleLabel = $roleRaw === 'admin' ? 'Administrateur' : 'Vendeur';
                    $isActif = (int)$usr['actif'] === 1;
                    $pvId = (int)($usr['point_vente_id'] ?? 0);
                    $pointLabel = $roleRaw === 'admin'
                        ? '—'
                        : (trim((string)($usr['point_nom'] ?? '')) !== '' ? (string)$usr['point_nom'] : 'Non rattaché');
                    $isJournalClosed = $pvId > 0 && isset($closedByPoint[$pvId]);
                    $createdAt = (string)($usr['created_at'] ?? '');
                    $uid = (int)$usr['id'];
                    ?>
                    <tr>
                        <td><strong><?= h((string)$usr['login']) ?></strong></td>
                        <td><?= h((string)$usr['nom']) ?></td>
                        <td><?= h($roleLabel) ?></td>
                        <td><?= h($pointLabel) ?></td>
                        <td><?= $isActif ? '<span class="users-status users-status--open">Actif</span>' : '<span class="users-status users-status--closed">Inactif</span>' ?></td>
                        <td><?= $isJournalClosed ? '<span class="users-status users-status--closed">Clôturé</span>' : '<span class="users-status users-status--open">Ouvert</span>' ?></td>
                        <td><?= $createdAt !== '' ? h(date('Y-m-d H:i:s', strtotime($createdAt))) : '—' ?></td>
                        <td>
                            <button type="button" class="btn btn-primary btn-sm" data-dialog-open="dialog-user-edit-<?= $uid ?>" aria-haspopup="dialog" aria-controls="dialog-user-edit-<?= $uid ?>">Modifier</button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    </div>

<dialog id="dialog-user-add" class="app-dialog"<?= $showAddUserDialog ? ' data-dialog-autoopen' : '' ?> aria-labelledby="dialog-user-add-title">
    <div class="app-dialog-body">
        <h2 id="dialog-user-add-title" class="app-dialog-title">Nouvel utilisateur</h2>
        <form method="post" class="users-create-form" id="form-user-add">
            <input type="hidden" name="action" value="create">
            <div class="users-form-field">
                <label for="login">Identifiant de connexion</label>
                <input type="text" id="login" name="login" required autocomplete="off">
            </div>
            <div class="users-form-field">
                <label for="nom">Nom affiché</label>
                <input type="text" id="nom" name="nom" required>
            </div>
            <div class="users-form-field">
                <label for="password">Mot de passe</label>
                <input type="password" id="password" name="password" required minlength="4" autocomplete="new-password">
            </div>
            <div class="users-form-field">
                <label for="role">Rôle</label>
                <select name="role" id="role">
                    <option value="vendeur">Vendeur</option>
                    <option value="admin">Administrateur</option>
                </select>
            </div>
            <div class="users-form-field" id="bloc-pv">
                <label for="point_vente_id">Point de vente (obligatoire pour un vendeur)</label>
                <select name="point_vente_id" id="point_vente_id">
                    <option value="">—</option>
                    <?php foreach ($points as $p): ?>
                        <option value="<?= (int)$p['id'] ?>"><?= h((string)$p['nom']) ?> (<?= h((string)$p['code']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="row-actions">
                <button type="submit" class="btn btn-success">Créer l’utilisateur</button>
                <button type="button" class="btn btn-gold" data-dialog-close data-href="utilisateurs.php">Annuler</button>
            </div>
        </form>
    </div>
</dialog>

<?php foreach ($users as $usr): ?>
    <?php
    $uid = (int)$usr['id'];
    $isActif = (int)$usr['actif'] === 1;
    ?>
<dialog id="dialog-user-edit-<?= $uid ?>" class="app-dialog" aria-labelledby="dialog-user-edit-title-<?= $uid ?>">
    <div class="app-dialog-body">
        <h2 id="dialog-user-edit-title-<?= $uid ?>" class="app-dialog-title">Modifier — <?= h((string)$usr['login']) ?></h2>
        <form method="post" class="users-edit-form">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= $uid ?>">
            <label>Nom
                <input type="text" name="nom" value="<?= h((string)$usr['nom']) ?>" required>
            </label>
            <label>Rôle
                <select name="role" class="users-edit-role">
                    <option value="vendeur" <?= in_array((string)$usr['role'], ['vendeur','caisse'], true) ? 'selected' : '' ?>>Vendeur</option>
                    <option value="admin" <?= $usr['role'] === 'admin' ? 'selected' : '' ?>>Administrateur</option>
                </select>
            </label>
            <label class="users-edit-pv">Point de vente
                <select name="point_vente_id">
                    <option value="">—</option>
                    <?php foreach ($points as $p): ?>
                        <option value="<?= (int)$p['id'] ?>" <?= (int)($usr['point_vente_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>>
                            <?= h((string)$p['nom']) ?> (<?= h((string)$p['code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Nouveau mot de passe
                <input type="password" name="password" placeholder="vide = inchangé" autocomplete="new-password">
            </label>
            <label class="users-toggle"><input type="checkbox" name="actif" value="1" <?= $isActif ? 'checked' : '' ?>> Actif</label>
            <div class="users-edit-actions">
                <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                <button type="submit" name="submit_action" value="delete" class="btn btn-danger btn-sm" onclick="return confirm('Supprimer cet utilisateur ?');">Supprimer</button>
                <button type="button" class="btn btn-gold btn-sm" data-dialog-close>Annuler</button>
            </div>
        </form>
    </div>
</dialog>
<?php endforeach; ?>

<script>
(function () {
    var r = document.getElementById('role');
    var b = document.getElementById('bloc-pv');
    var s = document.getElementById('point_vente_id');
    if (!r || !b || !s) return;
    function sync() {
        if (r.value === 'admin') {
            b.style.opacity = '0.5';
            s.removeAttribute('required');
        } else {
            b.style.opacity = '1';
            s.setAttribute('required', 'required');
        }
    }
    r.addEventListener('change', sync);
    sync();
})();
</script>

<?php
require __DIR__ . '/includes/shell_end.php';
