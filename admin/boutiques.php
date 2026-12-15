<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/admin_auth.php';

require_superadmin();

$pdo = db();
$bidSession = auth_boutique_id();

$factureFromPost = static function (): array {
    return [
        'secteur' => (string)($_POST['secteur'] ?? 'habillement'),
        'secteur_autre' => trim((string)($_POST['secteur_autre'] ?? '')),
        'adresse_ligne1' => trim((string)($_POST['adresse_ligne1'] ?? '')),
        'adresse_ligne2' => trim((string)($_POST['adresse_ligne2'] ?? '')),
    ];
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'create') {
        $nom = trim((string)($_POST['nom'] ?? ''));
        $code = strtolower(preg_replace('/[^a-z0-9_-]/', '', (string)($_POST['code'] ?? '')));
        $facture = $factureFromPost();
        $secteur = boutiques_normalize_secteur($facture['secteur']);
        if ($nom === '' || strlen($code) < 2) {
            set_flash('err', 'Nom et code technique (2 caractères min., lettres minuscules, chiffres, tirets) obligatoires.');
        } elseif ($secteur === 'autre' && $facture['secteur_autre'] === '') {
            set_flash('err', 'Précisez le secteur (champ « Autre »).');
        } elseif (!boutiques_create($pdo, $nom, $code, $facture)) {
            set_flash('err', 'Impossible de créer la boutique (code déjà utilisé ?).');
        } else {
            $loginDef = boutiques_admin_login_from_nom($nom);
            set_flash(
                'ok',
                'Boutique créée. Compte administrateur par défaut : identifiant « ' . $loginDef . ' », mot de passe '
                . (defined('BOUTIQUE_NEW_ADMIN_PASSWORD') ? (string)BOUTIQUE_NEW_ADMIN_PASSWORD : '123456789')
                . ' (modifiable dans Administration → Utilisateurs après connexion). L’en-tête des factures reprend le nom, le secteur et l’adresse saisis.'
            );
        }
        redirect('boutiques.php');
    }

    if ($action === 'update') {
        $id = (int)($_POST['boutique_id'] ?? 0);
        $nom = trim((string)($_POST['nom'] ?? ''));
        $code = strtolower(preg_replace('/[^a-z0-9_-]/', '', (string)($_POST['code'] ?? '')));
        $facture = $factureFromPost();
        $secteur = boutiques_normalize_secteur($facture['secteur']);
        if ($nom === '' || strlen($code) < 2) {
            set_flash('err', 'Nom et code valides requis.');
        } elseif ($secteur === 'autre' && $facture['secteur_autre'] === '') {
            set_flash('err', 'Précisez le secteur (champ « Autre »).');
        } elseif (!boutiques_update($pdo, $id, $nom, $code, $facture)) {
            set_flash('err', 'Mise à jour impossible (code déjà utilisé ou boutique introuvable).');
        } else {
            set_flash('ok', 'Informations du magasin et en-tête de facture mis à jour.');
        }
        redirect('boutiques.php' . ($id > 0 ? '?edit=' . $id : ''));
    }

    if ($action === 'toggle_actif') {
        $id = (int)($_POST['boutique_id'] ?? 0);
        $nextActif = (int)($_POST['next_actif'] ?? 0) === 1;
        if ($id < 1 || !boutiques_set_actif($pdo, $id, $nextActif)) {
            set_flash('err', 'Impossible de modifier le statut du magasin.');
        } else {
            set_flash(
                'ok',
                $nextActif
                    ? 'Magasin réactivé : il réapparaît à la connexion.'
                    : 'Magasin désactivé : plus d’accès pour cette boutique (sanction, impayé, etc.). Les sessions actives sont invalidées à la prochaine action.'
            );
        }
        redirect('boutiques.php');
    }

    if ($action === 'delete') {
        $id = (int)($_POST['boutique_id'] ?? 0);
        $confirm = trim((string)($_POST['delete_confirm'] ?? ''));
        $row = boutiques_fetch($pdo, $id);
        if (!$row) {
            set_flash('err', 'Boutique introuvable.');
        } elseif (strcasecmp($confirm, (string)$row['code']) !== 0) {
            set_flash('err', 'Pour supprimer, saisissez exactement le code technique du magasin dans le champ de confirmation.');
        } elseif (!boutiques_delete_cascade($pdo, $id)) {
            set_flash('err', 'Suppression impossible : il doit rester au moins un magasin, ou une erreur base de données s’est produite.');
        } else {
            set_flash('ok', 'Magasin et toutes ses données ont été supprimés définitivement.');
        }
        redirect('boutiques.php');
    }
}

$editRow = null;
$editId = (int)($_GET['edit'] ?? 0);
if ($editId > 0) {
    $editRow = boutiques_fetch($pdo, $editId);
}

$liste = [];
try {
    $liste = $pdo->query(
        'SELECT id, nom, code, secteur, secteur_autre, adresse_ligne1, adresse_ligne2, actif, created_at
         FROM boutiques ORDER BY nom'
    )->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    $liste = [];
}

$secteurLabelCourt = static function (array $b): string {
    $s = boutiques_normalize_secteur((string)($b['secteur'] ?? 'habillement'));
    if ($s === 'quincaillerie') {
        return 'Quincaillerie';
    }
    if ($s === 'autre') {
        $a = trim((string)($b['secteur_autre'] ?? ''));

        return $a !== '' ? $a : 'Autre';
    }

    return 'Habillement';
};

$adminShellNav = 'boutiques';
$adminShellHeading = 'Boutiques';
$pageTitle = 'Boutiques — Administration — ' . APP_NAME;
$themeAssetsRoot = '../';

require __DIR__ . '/includes/shell_start.php';

$renderFactureFields = static function (?array $row = null): void {
    $secteur = boutiques_normalize_secteur((string)($row['secteur'] ?? 'habillement'));
    $autre = (string)($row['secteur_autre'] ?? '');
    $adr1 = (string)($row['adresse_ligne1'] ?? '');
    $adr2 = (string)($row['adresse_ligne2'] ?? '');
    $prefix = $row ? 'edit_' : '';
    ?>
    <fieldset style="margin:0.85rem 0;padding:0.85rem 0.9rem;border:1px solid var(--border, #dbe1ea);border-radius:10px">
        <legend style="padding:0 0.35rem;font-size:0.85rem;font-weight:700;color:var(--text)">En-tête des factures / tickets</legend>
        <p class="card-lead" style="margin-top:0;font-size:0.85rem">Ces informations s’affichent en haut de chaque ticket de caisse et reçu.</p>
        <div style="margin-bottom:0.6rem">
            <label for="<?= h($prefix) ?>secteur">Secteur d’activité</label>
            <select id="<?= h($prefix) ?>secteur" name="secteur" required data-secteur-select>
                <option value="habillement"<?= $secteur === 'habillement' ? ' selected' : '' ?>>Habillement</option>
                <option value="quincaillerie"<?= $secteur === 'quincaillerie' ? ' selected' : '' ?>>Quincaillerie</option>
                <option value="autre"<?= $secteur === 'autre' ? ' selected' : '' ?>>Autre</option>
            </select>
        </div>
        <div style="margin-bottom:0.6rem<?= $secteur === 'autre' ? '' : ';display:none' ?>" data-secteur-autre-wrap>
            <label for="<?= h($prefix) ?>secteur_autre">Précisez le secteur</label>
            <input type="text" id="<?= h($prefix) ?>secteur_autre" name="secteur_autre" maxlength="120"
                   value="<?= h($autre) ?>" placeholder="ex. Cosmétiques, Électronique…">
        </div>
        <div style="margin-bottom:0.6rem">
            <label for="<?= h($prefix) ?>adresse_ligne1">Adresse (ligne 1)</label>
            <input type="text" id="<?= h($prefix) ?>adresse_ligne1" name="adresse_ligne1" maxlength="200"
                   value="<?= h($adr1) ?>" placeholder="ex. N° 231 Avenue Mandrandele">
        </div>
        <div style="margin-bottom:0.2rem">
            <label for="<?= h($prefix) ?>adresse_ligne2">Adresse (ligne 2)</label>
            <input type="text" id="<?= h($prefix) ?>adresse_ligne2" name="adresse_ligne2" maxlength="200"
                   value="<?= h($adr2) ?>" placeholder="ex. Quartier Latin, Kolwezi">
        </div>
    </fieldset>
    <?php
};
?>

<div class="card" style="margin-bottom:1rem">
    <h2>Nouvelle boutique</h2>
    <p class="card-lead">Le <strong>nom</strong> et le <strong>secteur</strong> deviennent l’en-tête des factures. Le code technique sert à la connexion multi-magasins. Compte admin initial : mot de passe <strong><?= h(defined('BOUTIQUE_NEW_ADMIN_PASSWORD') ? (string)BOUTIQUE_NEW_ADMIN_PASSWORD : '123456789') ?></strong>.</p>
    <form method="post" style="max-width:480px" data-boutique-facture-form>
        <input type="hidden" name="action" value="create">
        <div style="margin-bottom:0.6rem">
            <label for="nom">Nom de la boutique</label>
            <input type="text" id="nom" name="nom" required maxlength="160" placeholder="ex. La Rochelle">
        </div>
        <div style="margin-bottom:0.6rem">
            <label for="code">Code technique</label>
            <input type="text" id="code" name="code" required maxlength="32" placeholder="ex. magasin-centre">
        </div>
        <?php $renderFactureFields(null); ?>
        <button type="submit" class="btn btn-success">Créer</button>
    </form>
</div>

<?php if ($editRow): ?>
<div class="card" style="margin-bottom:1rem">
    <h2>Modifier le magasin</h2>
    <p class="card-lead">Mettre à jour le nom, le secteur et l’adresse (en-tête facture) ou le code technique.</p>
    <form method="post" style="max-width:480px" data-boutique-facture-form>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="boutique_id" value="<?= (int)$editRow['id'] ?>">
        <div style="margin-bottom:0.6rem">
            <label for="edit_nom">Nom de la boutique</label>
            <input type="text" id="edit_nom" name="nom" required maxlength="160" value="<?= h((string)$editRow['nom']) ?>">
        </div>
        <div style="margin-bottom:0.6rem">
            <label for="edit_code">Code technique</label>
            <input type="text" id="edit_code" name="code" required maxlength="32" value="<?= h((string)$editRow['code']) ?>">
        </div>
        <?php $renderFactureFields($editRow); ?>
        <button type="submit" class="btn btn-primary">Enregistrer</button>
        <a href="boutiques.php" class="btn" style="margin-left:0.5rem">Annuler</a>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h2>Boutiques enregistrées</h2>
    <p class="card-lead" style="margin-top:0"><strong>Désactiver</strong> : bloque l’accès sans effacer les données. <strong>Supprimer</strong> : efface définitivement le magasin.</p>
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
    <?php if ($liste === []): ?>
        <p class="empty-state">Aucune boutique.</p>
    <?php else: ?>
        <div class="data-table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Nom</th>
                    <th>Secteur</th>
                    <th>Code</th>
                    <th>Actif</th>
                    <th>Créée le</th>
                    <th>Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($liste as $b): ?>
                    <?php
                    $bid = (int)$b['id'];
                    $isActive = (int)$b['actif'] === 1;
                    ?>
                    <tr>
                        <td>
                            <strong><?= h((string)$b['nom']) ?></strong>
                            <?php if ($bidSession !== null && $bid === $bidSession): ?>
                                <span class="msg-ok" style="margin-left:0.35rem;font-size:0.85rem">(session)</span>
                            <?php endif; ?>
                            <?php
                            $a1 = trim((string)($b['adresse_ligne1'] ?? ''));
                            if ($a1 !== ''):
                                ?>
                                <div style="font-size:0.8rem;color:var(--muted);margin-top:0.15rem"><?= h($a1) ?></div>
                            <?php endif; ?>
                        </td>
                        <td><?= h($secteurLabelCourt($b)) ?></td>
                        <td><code><?= h((string)$b['code']) ?></code></td>
                        <td><?= $isActive ? 'Oui' : '<span style="color:var(--danger, #c00)">Non (bloqué)</span>' ?></td>
                        <td><?= h((string)$b['created_at']) ?></td>
                        <td style="white-space:normal;max-width:22rem">
                            <div style="display:flex;flex-wrap:wrap;gap:0.35rem;align-items:center">
                                <a class="btn btn-sm btn-primary" href="boutiques.php?edit=<?= $bid ?>">Modifier</a>
                                <form method="post" style="display:inline">
                                    <input type="hidden" name="action" value="toggle_actif">
                                    <input type="hidden" name="boutique_id" value="<?= $bid ?>">
                                    <input type="hidden" name="next_actif" value="<?= $isActive ? '0' : '1' ?>">
                                    <button type="submit" class="btn btn-sm <?= $isActive ? 'btn-gold' : 'btn-success' ?>"><?= $isActive ? 'Bloquer' : 'Réactiver' ?></button>
                                </form>
                            </div>
                            <form method="post" style="margin-top:0.5rem" onsubmit="return confirm('Supprimer DÉFINITIVEMENT ce magasin et toutes ses données ?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="boutique_id" value="<?= $bid ?>">
                                <input type="text" name="delete_confirm" placeholder="Code <?= h((string)$b['code']) ?>" autocomplete="off" style="max-width:11rem;padding:0.25rem 0.4rem;font-size:0.85rem" title="Saisir le code pour confirmer">
                                <button type="submit" class="btn btn-sm btn-danger">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
(function () {
    document.querySelectorAll('[data-boutique-facture-form]').forEach(function (form) {
        var sel = form.querySelector('[data-secteur-select]');
        var wrap = form.querySelector('[data-secteur-autre-wrap]');
        var input = form.querySelector('input[name="secteur_autre"]');
        if (!sel || !wrap) return;
        function sync() {
            var isAutre = sel.value === 'autre';
            wrap.style.display = isAutre ? '' : 'none';
            if (input) {
                input.required = isAutre;
                if (!isAutre) input.value = '';
            }
        }
        sel.addEventListener('change', sync);
        sync();
    });
})();
</script>

<?php
require __DIR__ . '/includes/shell_end.php';
