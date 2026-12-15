<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login();
pv_require();

$pdo = db();
$bid = auth_boutique_id();
if ($bid === null || $bid < 1) {
    set_flash('err', 'Session invalide.');
    redirect('login.php');
}
$isAdmin = auth_is_admin();
$pvId = (int)pv_current_id();
if ($isAdmin) {
    $qs = $_SERVER['QUERY_STRING'] ?? '';
    redirect('admin/clients.php' . ($qs !== '' ? '?' . $qs : ''));
}
$pvCourant = pv_load($pdo, $pvId);
$pvNom = $pvCourant ? (string)$pvCourant['nom'] : 'Point courant';
$pvCode = $pvCourant ? (string)$pvCourant['code'] : '';
$pointsListe = [];
$pvFilterAdmin = 'all';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $nom = trim((string)($_POST['nom'] ?? ''));
        $tel = trim((string)($_POST['telephone'] ?? ''));
        if ($nom === '' || $tel === '') {
            set_flash('err', 'Nom et téléphone obligatoires.');
            redirect('clients.php?ajouter=1');
        } else {
            $st = $pdo->prepare('INSERT INTO clients (boutique_id, code, nom, telephone, point_vente_id) VALUES (?, NULL, ?, ?, ?)');
            $st->execute([$bid, $nom, $tel, $pvId]);
            $id = (int)$pdo->lastInsertId();
            $code = 'CLI' . str_pad((string)$id, 3, '0', STR_PAD_LEFT);
            $pdo->prepare('UPDATE clients SET code = ? WHERE id = ? AND boutique_id = ?')->execute([$code, $id, $bid]);
            set_flash('ok', 'Client enregistré : ' . $code);
        }
        $r = 'clients.php';
        if ($isAdmin && $pvFilterAdmin !== 'all') {
            $r .= '?pv=' . $pvFilterAdmin;
        }
        redirect($r);
    }

    if ($action === 'update') {
        if (!$isAdmin) {
            set_flash('err', 'Seul l’administrateur peut modifier un client.');
            redirect('clients.php');
        }
        $id = (int)($_POST['id'] ?? 0);
        $nom = trim((string)($_POST['nom'] ?? ''));
        $tel = trim((string)($_POST['telephone'] ?? ''));
        if ($id < 1 || $nom === '' || $tel === '') {
            set_flash('err', 'Données invalides.');
        } else {
            $pdo->prepare('UPDATE clients SET nom = ?, telephone = ? WHERE id = ? AND boutique_id = ?')->execute([$nom, $tel, $id, $bid]);
            set_flash('ok', 'Client mis à jour.');
        }
        $r = 'clients.php';
        if ($isAdmin && $pvFilterAdmin !== 'all') {
            $r .= '?pv=' . $pvFilterAdmin;
        }
        redirect($r);
    }

    if ($action === 'delete') {
        if (!$isAdmin) {
            set_flash('err', 'Seul l’administrateur peut supprimer un client.');
            redirect('clients.php');
        }
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $pdo->prepare('DELETE FROM clients WHERE id = ? AND boutique_id = ?')->execute([$id, $bid]);
            set_flash('ok', 'Client supprimé.');
        }
        $r = 'clients.php';
        if ($isAdmin && $pvFilterAdmin !== 'all') {
            $r .= '?pv=' . $pvFilterAdmin;
        }
        redirect($r);
    }
}

$editId = isset($_GET['edit']) ? (int)$_GET['edit'] : 0;
if ($editId > 0 && !$isAdmin) {
    set_flash('err', 'La modification est réservée à l’administrateur.');
    redirect('clients.php');
}

$showAddForm = isset($_GET['ajouter']);

$q = trim((string)($_GET['q'] ?? ''));
if ($q !== '') {
    $like = '%' . $q . '%';
    if ($isAdmin) {
        if ($pvFilterAdmin === 'all') {
            $st = $pdo->prepare(
                'SELECT * FROM clients WHERE boutique_id = ? AND (LOWER(nom) LIKE LOWER(?) OR telephone LIKE ? OR code LIKE ?) ORDER BY id DESC'
            );
            $st->execute([$bid, $like, $like, $like]);
        } else {
            $st = $pdo->prepare(
                'SELECT * FROM clients
                 WHERE boutique_id = ? AND point_vente_id = ?
                   AND (LOWER(nom) LIKE LOWER(?) OR telephone LIKE ? OR code LIKE ?)
                 ORDER BY id DESC'
            );
            $st->execute([$bid, (int)$pvFilterAdmin, $like, $like, $like]);
        }
    } else {
        $st = $pdo->prepare(
            'SELECT * FROM clients
             WHERE boutique_id = ? AND point_vente_id = ?
               AND (LOWER(nom) LIKE LOWER(?) OR telephone LIKE ? OR code LIKE ?)
             ORDER BY id DESC'
        );
        $st->execute([$bid, $pvId, $like, $like, $like]);
    }
} else {
    if ($isAdmin) {
        if ($pvFilterAdmin === 'all') {
            $st = $pdo->prepare('SELECT * FROM clients WHERE boutique_id = ? ORDER BY id DESC');
            $st->execute([$bid]);
        } else {
            $st = $pdo->prepare('SELECT * FROM clients WHERE boutique_id = ? AND point_vente_id = ? ORDER BY id DESC');
            $st->execute([$bid, (int)$pvFilterAdmin]);
        }
    } else {
        $st = $pdo->prepare('SELECT * FROM clients WHERE boutique_id = ? AND point_vente_id = ? ORDER BY id DESC');
        $st->execute([$bid, $pvId]);
    }
}
$clients = $st->fetchAll();

$editRow = null;
if ($editId > 0) {
    if ($isAdmin) {
        $st = $pdo->prepare('SELECT * FROM clients WHERE id = ? AND boutique_id = ?');
        $st->execute([$editId, $bid]);
    } else {
        $st = $pdo->prepare('SELECT * FROM clients WHERE id = ? AND point_vente_id = ? AND boutique_id = ?');
        $st->execute([$editId, $pvId, $bid]);
    }
    $editRow = $st->fetch();
}

$pageTitle = 'Clients — ' . APP_NAME;
$appSidebarActive = 'clients';
require __DIR__ . '/includes/layout_header.php';

foreach (['ok' => 'msg-ok', 'err' => 'msg-err'] as $k => $cls) {
    $m = flash($k === 'ok' ? 'ok' : 'err');
    if ($m) {
        echo '<p class="' . $cls . '">' . h($m) . '</p>';
    }
}
?>

<div class="card">
    <div class="card-heading-row">
        <h2>Clients · <?= h($pvNom) ?><?= $pvCode !== '' ? ' (' . h($pvCode) . ')' : '' ?></h2>
        <div class="card-heading-row-actions">
            <form method="get" class="page-toolbar">
                <?php if ($isAdmin && $pvFilterAdmin !== 'all'): ?>
                    <input type="hidden" name="pv" value="<?= h($pvFilterAdmin) ?>">
                <?php endif; ?>
                <input type="search" name="q" value="<?= h($q) ?>" placeholder="Nom, téléphone, code…" aria-label="Recherche">
                <button type="submit" class="btn btn-primary btn-sm">Rechercher</button>
                <?php if ($q !== ''): ?>
                    <a href="clients.php<?= $isAdmin && $pvFilterAdmin !== 'all' ? '?pv=' . urlencode($pvFilterAdmin) : '' ?>" class="btn btn-gold btn-sm">Tout afficher</a>
                <?php endif; ?>
            </form>
            <a href="clients.php?ajouter=1<?= $isAdmin && $pvFilterAdmin !== 'all' ? '&amp;pv=' . urlencode($pvFilterAdmin) : '' ?>" class="btn-add-fab" title="Nouveau client" aria-label="Ajouter un client">+</a>
        </div>
    </div>

    <?php if ($isAdmin): ?>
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
    <?php endif; ?>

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
                <th class="no-print">Historique</th>
                <?php if ($isAdmin): ?>
                    <th class="no-print">Actions</th>
                <?php endif; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($clients as $c): ?>
                <tr>
                    <td><?= h((string)$c['code']) ?></td>
                    <td><?= h((string)$c['nom']) ?></td>
                    <td><?= h((string)$c['telephone']) ?></td>
                    <td class="no-print">
                        <a class="btn btn-primary btn-sm" href="historique_client.php?id=<?= (int)$c['id'] ?>">Dettes / ventes</a>
                    </td>
                    <?php if ($isAdmin): ?>
                        <td class="no-print">
                            <a class="btn btn-primary btn-sm" href="clients.php?edit=<?= (int)$c['id'] ?>">Modifier</a>
                            <form method="post" style="display:inline" onsubmit="return confirm('Supprimer ce client ?');">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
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

<?php if ($editRow && $isAdmin): ?>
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
        <div class="row-actions">
            <button type="submit" class="btn btn-primary">Enregistrer</button>
            <a class="btn btn-gold" href="clients.php">Annuler</a>
        </div>
    </form>
</div>
<?php elseif ($showAddForm && !$editRow): ?>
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
        <div class="row-actions">
            <button type="submit" class="btn btn-success">Enregistrer</button>
            <a class="btn btn-gold" href="clients.php">Annuler</a>
        </div>
    </form>
</div>
<?php endif; ?>

<?php require __DIR__ . '/includes/layout_footer.php'; ?>
