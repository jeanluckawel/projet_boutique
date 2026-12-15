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
    if ($action === 'set_admin_pin') {
        $pin = trim((string)($_POST['admin_pin'] ?? ''));
        $pinConfirm = trim((string)($_POST['admin_pin_confirm'] ?? ''));
        if ($pin === '' || $pinConfirm === '') {
            set_flash('err', 'Saisissez le PIN et sa confirmation.');
        } elseif ($pin !== $pinConfirm) {
            set_flash('err', 'Les deux PIN ne correspondent pas.');
        } elseif (!admin_pin_update($pdo, $pin)) {
            set_flash('err', 'PIN invalide. Utilisez 4 à 10 chiffres.');
        } else {
            set_flash('ok', 'PIN administrateur mis à jour.');
        }
        redirect('parametres.php#securite');
    }
}

$adminShellNav = 'parametres';
$adminShellHeading = 'Paramètres';
$pageTitle = 'Paramètres — Administration — ' . APP_NAME;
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

<div class="settings-page">
    <header class="settings-hero">
        <p class="settings-hero-kicker">Administration</p>
        <h1 class="settings-hero-title">Paramètres</h1>
        <p class="settings-hero-lead">Raccourcis de configuration et sécurité de l’appareil pour cette boutique.</p>
    </header>

    <section class="settings-section" aria-labelledby="settings-links-title">
        <div class="settings-section-head">
            <h2 id="settings-links-title">Accès rapides</h2>
            <p>Inventaire, historique et points de vente.</p>
        </div>
        <div class="settings-tiles">
            <a class="settings-tile" href="inventaire.php">
                <span class="settings-tile-ico" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
                </span>
                <span class="settings-tile-body">
                    <strong>Inventaire</strong>
                    <span>Comptage et écarts de stock</span>
                </span>
            </a>
            <a class="settings-tile" href="inventaire_historique.php">
                <span class="settings-tile-ico" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
                <span class="settings-tile-body">
                    <strong>Historique inventaires</strong>
                    <span>Rapports et sessions passées</span>
                </span>
            </a>
            <a class="settings-tile" href="points_vente.php">
                <span class="settings-tile-ico" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z"/></svg>
                </span>
                <span class="settings-tile-body">
                    <strong>Points de vente</strong>
                    <span>Activer ou gérer les points</span>
                </span>
            </a>
        </div>
    </section>

    <section class="settings-section settings-section--security" id="securite" aria-labelledby="settings-security-title">
        <div class="settings-security">
            <div class="settings-security-info">
                <h2 id="settings-security-title">Sécurité appareil</h2>
                <p>Le PIN sert à lier un nouvel appareil à un point de vente (première connexion vendeur).</p>
                <ul class="settings-security-hints">
                    <li>4 à 10 chiffres uniquement</li>
                    <li>Conservez-le hors de portée des vendeurs</li>
                    <li>Modifiable à tout moment ici</li>
                </ul>
            </div>
            <form method="post" class="settings-security-form">
                <input type="hidden" name="action" value="set_admin_pin">
                <div class="settings-field">
                    <label for="admin_pin">Nouveau PIN</label>
                    <input type="password" id="admin_pin" name="admin_pin" required pattern="[0-9]{4,10}" inputmode="numeric" autocomplete="new-password" placeholder="••••">
                </div>
                <div class="settings-field">
                    <label for="admin_pin_confirm">Confirmer le PIN</label>
                    <input type="password" id="admin_pin_confirm" name="admin_pin_confirm" required pattern="[0-9]{4,10}" inputmode="numeric" autocomplete="new-password" placeholder="••••">
                </div>
                <div class="settings-form-actions">
                    <button type="submit" class="btn btn-primary btn-sm">Mettre à jour le PIN</button>
                    <button type="reset" class="btn btn-secondary btn-sm">Effacer</button>
                </div>
            </form>
        </div>
    </section>
</div>

<?php
require __DIR__ . '/includes/shell_end.php';
