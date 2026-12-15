<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

const LOGIN_PENDING_MACHINE_BIND = 'login_pending_machine_bind';

if (auth_user() !== null) {

    unset($_SESSION['_flash']['err']);
    $r = trim((string)($_GET['redirect'] ?? ''));
    if ($r === '' && isset($_SESSION['_login_redirect'])) {
        $r = trim((string)$_SESSION['_login_redirect']);
        unset($_SESSION['_login_redirect']);
    }
    if ($r !== '' && !str_contains($r, '..') && !str_starts_with($r, '/')) {
        redirect($r);
    }
    if (auth_is_superadmin()) {
        redirect('admin/boutiques.php');
    }
    redirect(auth_is_admin() ? 'admin/index.php' : 'vente.php');
}

$error = '';
$flashErr = flash('err');
$flashOk = flash('ok');
if ($flashErr !== null && $flashErr !== '') {
    $error = $flashErr;
}
$redirect = trim((string)($_GET['redirect'] ?? ''));
if ($redirect === '' && isset($_SESSION['_login_redirect'])) {
    $redirect = trim((string)$_SESSION['_login_redirect']);
}
$bindMode = false;
$bindPoints = [];
$bindLoginLabel = '';
$boutiqueNomSaisi = '';

$boutiquesListe = boutiques_list_actives(db());

if (isset($_SESSION[LOGIN_PENDING_MACHINE_BIND]) && is_array($_SESSION[LOGIN_PENDING_MACHINE_BIND])) {
    $bindMode = true;
    $bindLoginLabel = (string)($_SESSION[LOGIN_PENDING_MACHINE_BIND]['login'] ?? '');
}

$finishLoginRedirect = static function () use (&$redirect): void {
    unset($_SESSION['_flash']['err'], $_SESSION['_login_redirect']);
    $u = auth_user();
    $next = trim((string)($_POST['redirect'] ?? ''));
    if ($next === '') {
        $next = $redirect;
    }
    if ($next !== '' && !str_contains($next, '..') && !str_starts_with($next, '/')) {
        redirect($next);
    }
    if ($u && ($u['role'] ?? '') === 'superadmin') {
        redirect('admin/boutiques.php');
    }
    if ($u && ($u['role'] ?? '') === 'admin') {
        redirect('admin/index.php');
    }
    redirect('vente.php');
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo = db();
    $stage = (string)($_POST['stage'] ?? 'credentials');

    if ($stage === 'bind_machine') {
        $pending = $_SESSION[LOGIN_PENDING_MACHINE_BIND] ?? null;
        if (!is_array($pending) || empty($pending['user_id'])) {
            $error = 'Session expirée. Reconnectez-vous.';
            unset($_SESSION[LOGIN_PENDING_MACHINE_BIND]);
            $bindMode = false;
        } else {
            $pin = trim((string)($_POST['admin_pin'] ?? ''));
            $pointId = (int)($_POST['point_vente_id'] ?? 0);
            $bidPending = (int)($pending['boutique_id'] ?? 0);
            if ($bidPending < 1) {
                $stb = $pdo->prepare('SELECT boutique_id FROM utilisateurs WHERE id = ? LIMIT 1');
                $stb->execute([(int)$pending['user_id']]);
                $bidPending = (int)$stb->fetchColumn();
            }
            $stPv = $pdo->prepare('SELECT id FROM points_vente WHERE id = ? AND actif = 1 AND boutique_id = ?');
            $stPv->execute([$pointId, $bidPending]);
            $pvOk = (bool)$stPv->fetchColumn();
            if (!$pvOk) {
                $error = 'Point de vente invalide.';
                $bindMode = true;
                $bindLoginLabel = (string)($pending['login'] ?? '');
            } elseif (!admin_pin_verify($pdo, $pin, $bidPending > 0 ? $bidPending : null)) {
                $error = 'PIN administrateur incorrect.';
                $bindMode = true;
                $bindLoginLabel = (string)($pending['login'] ?? '');
            } else {
                if (function_exists('machine_bind_point_vente')) {
                    try {
                        machine_bind_point_vente($pdo, $pointId, 'Enregistrement depuis login');
                    } catch (Throwable $e) {
                    }
                }
                $st = $pdo->prepare('SELECT * FROM utilisateurs WHERE id = ? AND actif = 1 AND boutique_id = ?');
                $st->execute([(int)$pending['user_id'], $bidPending]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                unset($_SESSION[LOGIN_PENDING_MACHINE_BIND]);
                if (!$row || !auth_complete_login($pdo, $row, $pointId)) {
                    $error = 'Impossible de finaliser la connexion.';
                    $bindMode = false;
                } else {
                    auth_sync_point_for_vendeur();
                    $finishLoginRedirect();
                }
            }
        }
    } else {
        $login = trim((string)($_POST['login'] ?? ''));
        $pass = (string)($_POST['password'] ?? '');
        $boutiqueHint = trim((string)($_POST['boutique_nom'] ?? ''));
        $boutiqueNomSaisi = $boutiqueHint;

        $boutiqueAuth = null;
        if ($boutiquesListe !== []) {
            if ($boutiqueHint === '') {
                $isSuperLogin = defined('SUPERADMIN_LOGIN')
                    && trim($login) !== ''
                    && hash_equals((string)SUPERADMIN_LOGIN, $login);
                if (!$isSuperLogin) {
                    $error = 'Indiquez le nom (ou le code technique) de votre magasin tel qu’il apparaît pour votre équipe.';
                }
            } else {
                $boutiqueAuth = boutiques_resolve_active_id($pdo, $boutiqueHint);
                if ($boutiqueAuth === null) {
                    $error = 'Aucun magasin actif ne correspond à cette saisie, ou plusieurs magasins correspondent — utilisez le code technique affiché par le super-administrateur.';
                }
            }
        }

        $row = null;
        if ($error === '') {
            $row = auth_credentials($pdo, $login, $pass, $boutiqueAuth);
        }
        if ($error === '' && !$row) {
            $error = 'Identifiant ou mot de passe incorrect (ou compte vendeur sans point de vente).';
        }
        if ($error === '' && $row) {
            $role = (string)($row['role'] ?? '');
            $bidRow = (int)($row['boutique_id'] ?? 0);
            $machinePvId = auth_machine_point_vente_id($pdo, $bidRow > 0 ? $bidRow : null);
            $assignedPvId = isset($row['point_vente_id']) && $row['point_vente_id'] !== null
                ? (int)$row['point_vente_id']
                : 0;
            $needsBind = ($role === 'vendeur' || $role === 'caisse')
                && $machinePvId === null
                && $assignedPvId < 1;
            if ($needsBind) {
                $_SESSION[LOGIN_PENDING_MACHINE_BIND] = [
                    'user_id' => (int)$row['id'],
                    'login' => (string)$row['login'],
                    'boutique_id' => $bidRow,
                    'created_at' => time(),
                ];
                $bindMode = true;
                $bindLoginLabel = (string)$row['login'];
            } elseif (auth_complete_login($pdo, $row, null)) {
                auth_sync_point_for_vendeur();

                if (($role === 'vendeur' || $role === 'caisse') && function_exists('machine_bind_point_vente')) {
                    $pvBind = (int)(auth_user()['point_vente_id'] ?? 0);
                    if ($pvBind > 0 && $machinePvId !== $pvBind) {
                        try {
                            machine_bind_point_vente($pdo, $pvBind, 'Aligné sur le point du compte vendeur');
                        } catch (Throwable $e) {
                        }
                    }
                }
                $finishLoginRedirect();
            } else {
                $error = 'Identifiant ou mot de passe incorrect (ou compte vendeur sans point de vente actif).';
            }
        }
    }
}

if ($bindMode) {
    try {
        $pending = $_SESSION[LOGIN_PENDING_MACHINE_BIND] ?? [];
        $bidList = (int)($pending['boutique_id'] ?? 0);
        if ($bidList < 1 && !empty($pending['user_id'])) {
            $stb = db()->prepare('SELECT boutique_id FROM utilisateurs WHERE id = ? LIMIT 1');
            $stb->execute([(int)$pending['user_id']]);
            $bidList = (int)$stb->fetchColumn();
        }
        $bindPoints = $bidList > 0 ? pv_list_actifs_for_boutique(db(), $bidList) : [];
    } catch (Throwable $e) {
        $bindPoints = [];
    }
}

$pageTitle = 'Connexion — ' . APP_NAME;
$themeAssetsRoot = '';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($pageTitle) ?></title>
    <?php require __DIR__ . '/includes/theme_head.php'; ?>
    <?php require_once __DIR__ . '/includes/css_version.php'; ?>
    <link rel="stylesheet" href="assets/css/theme.css?v=<?= h($appCssV) ?>">
    <link rel="stylesheet" href="assets/css/app.css?v=<?= h($appCssV) ?>">
    <link rel="stylesheet" href="assets/css/login-page.css?v=<?= h($appCssV) ?>">
    <link rel="stylesheet" href="assets/css/pos-model.css?v=<?= h($appCssV) ?>">
</head>
<body class="app-shell login-page">
<?php require_once __DIR__ . '/includes/brand.php'; ?>
<div class="login-page-topbar no-print">
    <?php require __DIR__ . '/includes/theme_toggle.php'; ?>
</div>

<main class="login-main" id="login-form">
    <div class="container login-swap<?= $bindMode ? ' is-bind' : '' ?>" id="login-swap">
        <?php if (!$bindMode): ?>
            <div class="form-box login">
                <form method="post" autocomplete="on">
                    <h1>Connexion</h1>
                    <?php if ($error !== ''): ?>
                        <p class="msg-err"><?= h($error) ?></p>
                    <?php elseif (!empty($flashOk)): ?>
                        <p class="msg-ok"><?= h((string)$flashOk) ?></p>
                    <?php endif; ?>
                    <?php if ($redirect !== ''): ?>
                        <input type="hidden" name="redirect" value="<?= h($redirect) ?>">
                    <?php endif; ?>
                    <input type="hidden" name="stage" value="credentials">

                    <?php if ($boutiquesListe !== []): ?>
                        <div class="input-box">
                            <input type="text" id="boutique_nom" name="boutique_nom" autocomplete="organization"
                                   placeholder="Nom du magasin ou code"
                                   value="<?= h($boutiqueNomSaisi) ?>" autofocus>
                            <i class="bx bxs-store"></i>
                        </div>
                        <span class="form-hint-mini">Super-admin : laissez le magasin vide</span>
                    <?php endif; ?>

                    <div class="input-box">
                        <input type="text" id="login" name="login" autocomplete="username" required
                               placeholder="Identifiant"
                               <?= $boutiquesListe === [] ? 'autofocus' : '' ?>>
                        <i class="bx bxs-user"></i>
                    </div>

                    <div class="input-box">
                        <input type="password" id="password" name="password" autocomplete="current-password" required
                               placeholder="Mot de passe">
                        <button type="button" class="toggle-pass" id="toggle-password" aria-label="Afficher le mot de passe">
                            <i class="bx bx-show"></i>
                        </button>
                        <i class="bx bxs-lock-alt"></i>
                    </div>

                    <button type="submit" class="btn">Se connecter</button>
                    <p>ou continuer avec</p>
                    <div class="social-icons">
                        <a href="#" aria-label="Google" tabindex="-1" onclick="return false;"><i class="bx bxl-google"></i></a>
                        <a href="#" aria-label="Facebook" tabindex="-1" onclick="return false;"><i class="bx bxl-facebook"></i></a>
                        <a href="#" aria-label="GitHub" tabindex="-1" onclick="return false;"><i class="bx bxl-github"></i></a>
                        <a href="#" aria-label="LinkedIn" tabindex="-1" onclick="return false;"><i class="bx bxl-linkedin"></i></a>
                    </div>
                </form>
            </div>

            <div class="form-box register">
                <form action="#" method="get" onsubmit="return false;">
                    <h1>Inscription</h1>
                    <div class="input-box">
                        <input type="text" placeholder="Identifiant" readonly tabindex="-1">
                        <i class="bx bxs-user"></i>
                    </div>
                    <div class="input-box">
                        <input type="email" placeholder="E-mail" readonly tabindex="-1">
                        <i class="bx bxs-envelope"></i>
                    </div>
                    <div class="input-box">
                        <input type="password" placeholder="Mot de passe" readonly tabindex="-1" value="">
                        <i class="bx bxs-lock-alt"></i>
                    </div>
                    <button type="button" class="btn" id="register-info-btn">S’inscrire</button>
                    <p>ou s’inscrire avec</p>
                    <div class="social-icons">
                        <a href="#" aria-label="Google" tabindex="-1" onclick="return false;"><i class="bx bxl-google"></i></a>
                        <a href="#" aria-label="Facebook" tabindex="-1" onclick="return false;"><i class="bx bxl-facebook"></i></a>
                        <a href="#" aria-label="GitHub" tabindex="-1" onclick="return false;"><i class="bx bxl-github"></i></a>
                        <a href="#" aria-label="LinkedIn" tabindex="-1" onclick="return false;"><i class="bx bxl-linkedin"></i></a>
                    </div>
                    <p id="register-note" class="register-note">
                        Les comptes sont créés par l’administrateur du magasin.
                    </p>
                </form>
            </div>

            <div class="toggle-box">
                <div class="toggle-panel toggle-left">
                    <?= brand_logo_img('', 'app-logo app-logo--login-toggle', '', 'logo-nexshop-login.png') ?>
                    <div class="toggle-panel-copy">
                        <h1>Bonjour&nbsp;!</h1>
                        <p>Pas encore de compte&nbsp;?</p>
                        <button type="button" class="btn register-btn">S’inscrire</button>
                    </div>
                </div>
                <div class="toggle-panel toggle-right">
                    <?= brand_logo_img('', 'app-logo app-logo--login-toggle', '', 'logo-nexshop-login.png') ?>
                    <div class="toggle-panel-copy">
                        <h1>Bienvenue&nbsp;!</h1>
                        <p>Vous avez déjà un compte&nbsp;?</p>
                        <button type="button" class="btn login-btn">Connexion</button>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="form-box login">
                <form method="post">
                    <h1>Appareil</h1>
                    <p class="login-form-lead">Lier cet appareil pour <strong><?= h($bindLoginLabel) ?></strong></p>
                    <?php if ($error !== ''): ?>
                        <p class="msg-err"><?= h($error) ?></p>
                    <?php endif; ?>
                    <?php if ($redirect !== ''): ?>
                        <input type="hidden" name="redirect" value="<?= h($redirect) ?>">
                    <?php endif; ?>
                    <input type="hidden" name="stage" value="bind_machine">
                    <div class="input-box">
                        <select name="point_vente_id" id="point_vente_id" required>
                            <option value="">— Point de vente —</option>
                            <?php foreach ($bindPoints as $pv): ?>
                                <option value="<?= (int)$pv['id'] ?>"><?= h((string)$pv['nom']) ?> (<?= h((string)$pv['code']) ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="input-box">
                        <input type="password" id="admin_pin" name="admin_pin" inputmode="numeric"
                               autocomplete="one-time-code" required autofocus placeholder="PIN administrateur">
                        <i class="bx bxs-lock-alt"></i>
                    </div>
                    <button type="submit" class="btn">Valider l’appareil</button>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <p class="login-foot">
        Accès réservé au personnel · <?= h(APP_NAME) ?> v<?= h(defined('APP_VERSION') ? (string)APP_VERSION : '1.0') ?>
    </p>
</main>
<script src="assets/js/theme.js" defer></script>
<script>
(function () {
    var container = document.getElementById('login-swap');
    if (!container) {
        container = document.querySelector('.container.login-swap');
    }
    var registerBtn = document.querySelector('.register-btn');
    var loginBtn = document.querySelector('.login-btn');

    function setSwap(active) {
        if (!container) return;
        if (active) {
            container.classList.add('active');
        } else {
            container.classList.remove('active');
        }
        void container.offsetWidth;
    }

    if (container && registerBtn && loginBtn) {
        registerBtn.addEventListener('click', function (e) {
            e.preventDefault();
            setSwap(true);
        });
        loginBtn.addEventListener('click', function (e) {
            e.preventDefault();
            setSwap(false);
        });
    }

    var togglePass = document.getElementById('toggle-password');
    var passInput = document.getElementById('password');
    if (togglePass && passInput) {
        togglePass.addEventListener('click', function () {
            var show = passInput.type === 'password';
            passInput.type = show ? 'text' : 'password';
            var icon = togglePass.querySelector('i');
            if (icon) {
                icon.className = show ? 'bx bx-hide' : 'bx bx-show';
            }
        });
    }

    var regInfo = document.getElementById('register-info-btn');
    var regNote = document.getElementById('register-note');
    if (regInfo && regNote) {
        regInfo.addEventListener('click', function () {
            regNote.classList.add('is-visible');
        });
    }
})();
</script>
</body>
</html>
