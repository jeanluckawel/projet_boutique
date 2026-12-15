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
    $action = (string)($_POST['action'] ?? '');
    if ($action === 'mark_read') {
        $id = (int)($_POST['id'] ?? 0);
        notifications_mark_read($pdo, $bid, $id);
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        notifications_delete($pdo, $bid, $id);
    } elseif ($action === 'mark_all') {
        notifications_mark_all_read($pdo, $bid);
        set_flash('ok', 'Toutes les notifications ont été marquées comme lues.');
    } elseif ($action === 'clear_all') {
        notifications_clear_all($pdo, $bid);
        set_flash('ok', 'Toutes les notifications ont été effacées.');
    }
    $back = trim((string)($_POST['back'] ?? 'notifications.php'));
    if ($back === '' || str_contains($back, '://') || str_starts_with($back, '//')) {
        $back = 'notifications.php';
    }
    redirect($back);
}

$liste = notifications_list_recent($pdo, $bid, 50);
$unread = notifications_unread_count($pdo, $bid);

$notifRelTime = static function (string $createdAt): string {
    $ts = strtotime($createdAt);
    if ($ts === false) {
        return '';
    }
    $diff = max(0, time() - $ts);
    if ($diff < 60) {
        return 'À l’instant';
    }
    if ($diff < 3600) {
        return 'Il y a ' . (int)floor($diff / 60) . ' min';
    }
    if ($diff < 86400) {
        return 'Il y a ' . (int)floor($diff / 3600) . ' h';
    }
    if ($diff < 172800) {
        return 'Hier';
    }
    if ($diff < 604800) {
        return 'Il y a ' . (int)floor($diff / 86400) . ' j';
    }

    return date('d/m/Y H:i', $ts);
};

$adminShellNav = 'notifications';
$adminShellHeading = 'Notifications';
$pageTitle = 'Notifications — Administration — ' . APP_NAME;
$themeAssetsRoot = '../';

require __DIR__ . '/includes/shell_start.php';
?>

<?php
$m = flash('ok');
if ($m) {
    echo '<p class="msg-ok">' . h($m) . '</p>';
}
?>

<div class="card">
    <div class="card-heading-row">
        <div>
            <h2>Notifications<?= $unread > 0 ? ' <span class="admin-notif-count">(' . (int)$unread . ' non lue' . ($unread > 1 ? 's' : '') . ')</span>' : '' ?></h2>
            <p class="card-lead" style="margin:0.25rem 0 0">Entrées stock et alertes de la boutique.</p>
        </div>
        <?php if ($liste !== []): ?>
            <div class="card-heading-row-actions notif-toolbar">
                <?php if ($unread > 0): ?>
                    <form method="post">
                        <input type="hidden" name="action" value="mark_all">
                        <input type="hidden" name="back" value="notifications.php">
                        <button type="submit" class="btn btn-sm btn-primary">Tout marquer comme lu</button>
                    </form>
                <?php endif; ?>
                <form method="post" onsubmit="return confirm('Effacer toutes les notifications ?');">
                    <input type="hidden" name="action" value="clear_all">
                    <input type="hidden" name="back" value="notifications.php">
                    <button type="submit" class="btn btn-sm btn-ghost">Tout effacer</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($liste === []): ?>
        <p class="empty-state">Aucune notification pour le moment.</p>
    <?php else: ?>
        <ul class="admin-notif-list admin-notif-list--page">
            <?php foreach ($liste as $n):
                $unreadItem = (int)$n['lu'] === 0;
                ?>
                <li class="admin-notif-item<?= $unreadItem ? ' is-unread' : '' ?>">
                    <div class="admin-notif-item-main">
                        <div class="admin-notif-item-row">
                            <strong><?= h((string)$n['titre']) ?></strong>
                            <small><?= h($notifRelTime((string)$n['created_at'])) ?></small>
                        </div>
                        <span><?= h((string)$n['message']) ?></span>
                    </div>
                    <div class="admin-notif-actions">
                        <?php if ($unreadItem): ?>
                            <form method="post">
                                <input type="hidden" name="action" value="mark_read">
                                <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                <input type="hidden" name="back" value="notifications.php">
                                <button type="submit" class="btn btn-sm btn-primary">Marquer lu</button>
                            </form>
                        <?php endif; ?>
                        <form method="post">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                            <input type="hidden" name="back" value="notifications.php">
                            <button type="submit" class="btn btn-sm btn-ghost" title="Supprimer">Supprimer</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/shell_end.php'; ?>
