<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/admin_auth.php';

require_admin();
pv_require();

$pdo = db();
$bid = auth_boutique_id();
if ($bid === null || $bid < 1) {
    set_flash('err', 'Session invalide.');
    redirect('../login.php');
}
$pvId = (int)pv_current_id();

$stPl = $pdo->prepare('SELECT id, nom, code FROM points_vente WHERE actif = 1 AND boutique_id = ? ORDER BY nom');
$stPl->execute([$bid]);
$pointsListe = $stPl->fetchAll();
$pvRaw = trim((string)($_GET['pv'] ?? ''));
if ($pvRaw === 'all') {
    $pvFilterAdmin = 'all';
} elseif ($pvRaw !== '' && ctype_digit($pvRaw) && (int)$pvRaw > 0) {
    $pvFilterAdmin = (string)((int)$pvRaw);
} else {

    $pvFilterAdmin = $pvId > 0 ? (string)$pvId : 'all';
}
$pvFilterNom = '';
$pvFilterCode = '';
if ($pvFilterAdmin !== 'all') {
    foreach ($pointsListe as $p) {
        if ((string)((int)$p['id']) === $pvFilterAdmin) {
            $pvFilterNom = (string)$p['nom'];
            $pvFilterCode = (string)$p['code'];
            break;
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $nom = trim((string)($_POST['nom'] ?? ''));
        $tel = trim((string)($_POST['telephone'] ?? ''));
        if ($nom === '' || $tel === '') {
            set_flash('err', 'Nom et téléphone obligatoires.');
            redirect('clients.php?ajouter=1' . ($pvFilterAdmin !== 'all' ? '&pv=' . $pvFilterAdmin : ''));
        }
        $createPv = (int)($_POST['point_vente_id'] ?? 0);
        if ($createPv < 1) {
            $createPv = $pvId;
        }
        $chkPv = $pdo->prepare('SELECT id FROM points_vente WHERE id = ? AND boutique_id = ? AND actif = 1');
        $chkPv->execute([$createPv, $bid]);
        if (!$chkPv->fetch()) {
            set_flash('err', 'Point de vente invalide.');
            redirect('clients.php');
        }
        $st = $pdo->prepare('INSERT INTO clients (boutique_id, code, nom, telephone, point_vente_id) VALUES (?, NULL, ?, ?, ?)');
        $st->execute([$bid, $nom, $tel, $createPv]);
        $id = (int)$pdo->lastInsertId();
        $code = 'CLI' . str_pad((string)$id, 3, '0', STR_PAD_LEFT);
        $pdo->prepare('UPDATE clients SET code = ? WHERE id = ? AND boutique_id = ?')->execute([$code, $id, $bid]);
        set_flash('ok', 'Client enregistré : ' . $code);
        redirect('clients.php' . ($pvFilterAdmin !== 'all' ? '?pv=' . $pvFilterAdmin : ''));
    }

    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $nom = trim((string)($_POST['nom'] ?? ''));
        $tel = trim((string)($_POST['telephone'] ?? ''));
        $editPv = (int)($_POST['point_vente_id'] ?? 0);
        if ($id < 1 || $nom === '' || $tel === '' || $editPv < 1) {
            set_flash('err', 'Données invalides.');
        } else {
            $chkPv2 = $pdo->prepare('SELECT id FROM points_vente WHERE id = ? AND boutique_id = ? AND actif = 1');
            $chkPv2->execute([$editPv, $bid]);
            if (!$chkPv2->fetch()) {
                set_flash('err', 'Point de vente invalide.');
            } else {
                $pdo->prepare('UPDATE clients SET nom = ?, telephone = ?, point_vente_id = ? WHERE id = ? AND boutique_id = ?')
                    ->execute([$nom, $tel, $editPv, $id, $bid]);
                set_flash('ok', 'Client mis à jour.');
            }
        }
        redirect('clients.php' . ($pvFilterAdmin !== 'all' ? '?pv=' . $pvFilterAdmin : ''));
    }

    if ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('DELETE FROM clients WHERE id = ? AND boutique_id = ?')->execute([$id, $bid]);
            set_flash('ok', 'Client supprimé.');
        }
        redirect('clients.php' . ($pvFilterAdmin !== 'all' ? '?pv=' . $pvFilterAdmin : ''));
    }
}

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
$showAddForm = isset($_GET['ajouter']);

$q = trim((string)($_GET['q'] ?? ''));
if ($q !== '') {
    $like = '%' . $q . '%';
    if ($pvFilterAdmin === 'all') {
        $st = $pdo->prepare(
            'SELECT c.*, pv.nom AS point_nom, pv.code AS point_code
             FROM clients c
             LEFT JOIN points_vente pv ON pv.id = c.point_vente_id AND pv.boutique_id = c.boutique_id
             WHERE c.boutique_id = ? AND (LOWER(c.nom) LIKE LOWER(?) OR c.telephone LIKE ? OR c.code LIKE ?)
             ORDER BY c.id DESC'
        );
        $st->execute([$bid, $like, $like, $like]);
    } else {
        $st = $pdo->prepare(
            'SELECT c.*, pv.nom AS point_nom, pv.code AS point_code
             FROM clients c
             LEFT JOIN points_vente pv ON pv.id = c.point_vente_id AND pv.boutique_id = c.boutique_id
             WHERE c.boutique_id = ? AND c.point_vente_id = ?
               AND (LOWER(c.nom) LIKE LOWER(?) OR c.telephone LIKE ? OR c.code LIKE ?)
             ORDER BY c.id DESC'
        );
        $st->execute([$bid, (int)$pvFilterAdmin, $like, $like, $like]);
    }
} else {
    if ($pvFilterAdmin === 'all') {
        $st = $pdo->prepare(
            'SELECT c.*, pv.nom AS point_nom, pv.code AS point_code
             FROM clients c
             LEFT JOIN points_vente pv ON pv.id = c.point_vente_id AND pv.boutique_id = c.boutique_id
             WHERE c.boutique_id = ?
             ORDER BY c.id DESC'
        );
        $st->execute([$bid]);
    } else {
        $st = $pdo->prepare(
            'SELECT c.*, pv.nom AS point_nom, pv.code AS point_code
             FROM clients c
             LEFT JOIN points_vente pv ON pv.id = c.point_vente_id AND pv.boutique_id = c.boutique_id
             WHERE c.boutique_id = ? AND c.point_vente_id = ?
             ORDER BY c.id DESC'
        );
        $st->execute([$bid, (int)$pvFilterAdmin]);
    }
}
$clients = $st->fetchAll();

$editRow = null;
if ($editId > 0) {
    $st = $pdo->prepare('SELECT * FROM clients WHERE id = ? AND boutique_id = ?');
    $st->execute([$editId, $bid]);
    $editRow = $st->fetch();
}

$adminShellNav = 'clients';
$adminShellHeading = 'Clients';
$pageTitle = 'Clients — Administration — ' . APP_NAME;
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
?>

<div class="card">
    <div class="card-heading-row">
        <h2><?php if ($pvFilterAdmin === 'all'): ?>Tous les clients<?php else: ?>Clients · <?= h($pvFilterNom !== '' ? $pvFilterNom : 'Point') ?><?= $pvFilterCode !== '' ? ' (' . h($pvFilterCode) . ')' : '' ?><?php endif; ?></h2>
        <div class="card-heading-row-actions">
            <form method="get" class="page-toolbar">
                <?php if ($pvFilterAdmin !== 'all'): ?>
                    <input type="hidden" name="pv" value="<?= h($pvFilterAdmin) ?>">
                <?php endif; ?>
                <input type="search" name="q" value="<?= h($q) ?>" placeholder="Nom, téléphone, code…" aria-label="Recherche">
                <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
                <?php if ($q !== ''): ?>
                    <a href="clients.php<?= $pvFilterAdmin !== 'all' ? '?pv=' . urlencode($pvFilterAdmin) : '' ?>" class="btn btn-gold btn-sm">Tout afficher</a>
                <?php endif; ?>
            </form>
            <a href="clients.php?ajouter=1<?= $pvFilterAdmin !== 'all' ? '&amp;pv=' . urlencode($pvFilterAdmin) : '' ?>" class="btn-add-fab" title="Nouveau client" aria-label="Ajouter un client">+</a>
        </div>
    </div>

    <div class="page-toolbar" style="margin:0 0 0.9rem 0;gap:0.45rem;flex-wrap:wrap">
        <a class="btn btn-sm <?= $pvFilterAdmin === 'all' ? 'btn-primary' : 'btn-gold' ?>" href="clients.php?q=<?= urlencode($q) ?>">Tous les clients</a>
        <?php foreach ($pointsListe as $pv): ?>
            <?php $pvBtnId = (string)((int)$pv['id']); ?>
            <a
                class="btn btn-sm <?= $pvFilterAdmin === $pvBtnId ? 'btn-primary' : 'btn-gold' ?>"
                href="clients.php?pv=<?= (int)$pv['id'] ?>&amp;q=<?= urlencode($q) ?>"
            >
                <?= h((string)$pv['code']) ?> - <?= h((string)$pv['nom']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($clients === []): ?>
        <p class="empty-state">Aucun client.</p>
    <?php else: ?>
        <div class="data-table-wrap">
            <table class="data">
                <thead>
                <tr>
                    <th>Code</th>
                    <th>Nom</th>
                    <th>Téléphone</th>
                    <th>Point</th>
                    <th class="no-print">Historique</th>
                    <th class="no-print">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($clients as $c): ?>
                    <tr>
                        <td><?= h((string)$c['code']) ?></td>
                        <td><?= h((string)$c['nom']) ?></td>
                        <td><?= h((string)$c['telephone']) ?></td>
                        <td><?= !empty($c['point_nom']) ? h((string)$c['point_nom']) . ' (' . h((string)$c['point_code']) . ')' : '—' ?></td>
                        <td class="no-print">
                            <a class="btn btn-primary btn-sm" href="../historique_client.php?id=<?= (int)$c['id'] ?>&amp;from=admin">Dettes / ventes</a>
                        </td>
                        <td class="no-print">
                            <a class="btn btn-primary btn-sm" href="clients.php?edit=<?= (int)$c['id'] ?><?= $pvFilterAdmin !== 'all' ? '&amp;pv=' . urlencode($pvFilterAdmin) : '' ?>">Modifier</a>
                            <form method="post" style="display:inline" onsubmit="return confirm('Supprimer ce client ?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                <?php if ($pvFilterAdmin !== 'all'): ?>
                                    <input type="hidden" name="pv" value="<?= h($pvFilterAdmin) ?>">
                                <?php endif; ?>
                                <button type="submit" class="btn btn-danger btn-sm">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php if ($editRow): ?>
<div class="card">
    <h2>Modifier le client</h2>
    <form method="post" class="form-stack">
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= (int)$editRow['id'] ?>">
        <p><strong>Code :</strong> <?= h((string)$editRow['code']) ?></p>
        <div>
            <label for="nom">Nom</label>
            <input type="text" id="nom" name="nom" value="<?= h((string)$editRow['nom']) ?>" required>
        </div>
        <div>
            <label for="telephone">Téléphone</label>
            <input type="tel" id="telephone" name="telephone" value="<?= h((string)$editRow['telephone']) ?>" required>
        </div>
        <div>
            <label for="point_vente_id">Point de vente</label>
            <select id="point_vente_id" name="point_vente_id" required>
                <option value="">—</option>
                <?php foreach ($pointsListe as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" <?= (int)($editRow['point_vente_id'] ?? 0) === (int)$p['id'] ? 'selected' : '' ?>>
                        <?= h((string)$p['nom']) ?> (<?= h((string)$p['code']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="row-actions">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a class="btn btn-gold" href="clients.php<?= $pvFilterAdmin !== 'all' ? '?pv=' . urlencode($pvFilterAdmin) : '' ?>">Annuler</a>
        </div>
    </form>
</div>
<?php elseif ($showAddForm): ?>
<div class="card">
    <h2>Nouveau client</h2>
    <form method="post" class="form-stack">
        <input type="hidden" name="action" value="create">
        <div>
            <label for="nom_new">Nom</label>
            <input type="text" id="nom_new" name="nom" required autofocus>
        </div>
        <div>
            <label for="telephone_new">Téléphone</label>
            <input type="tel" id="telephone_new" name="telephone" required>
        </div>
        <div>
            <label for="point_vente_id_new">Point de vente</label>
            <select id="point_vente_id_new" name="point_vente_id" required>
                <option value="">—</option>
                <?php foreach ($pointsListe as $p): ?>
                    <option value="<?= (int)$p['id'] ?>" <?= (int)$p['id'] === $pvId ? 'selected' : '' ?>>
                        <?= h((string)$p['nom']) ?> (<?= h((string)$p['code']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="row-actions">
            <button type="submit" class="btn btn-success">Enregistrer</button>
            <a class="btn btn-gold" href="clients.php<?= $pvFilterAdmin !== 'all' ? '?pv=' . urlencode($pvFilterAdmin) : '' ?>">Annuler</a>
        </div>
    </form>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/shell_end.php'; ?>
