<?php
declare(strict_types=1);

const AUTH_SESSION_KEY = 'boutique_auth_user';

function auth_user(): ?array
{
    $u = $_SESSION[AUTH_SESSION_KEY] ?? null;
    if (!is_array($u) || !isset($u['id'], $u['role'])) {
        return null;
    }
    if (($u['role'] ?? '') === 'superadmin') {
        return $u;
    }

    return isset($u['boutique_id']) && (int)$u['boutique_id'] > 0 ? $u : null;
}

function auth_is_superadmin(): bool
{
    $u = auth_user();

    return $u !== null && ($u['role'] ?? '') === 'superadmin';
}

function auth_boutique_id(): ?int
{
    $u = auth_user();
    if ($u === null) {
        return null;
    }
    $b = (int)($u['boutique_id'] ?? 0);

    return $b > 0 ? $b : null;
}

function auth_boutique_info(): ?array
{
    $bid = auth_boutique_id();
    if ($bid === null || $bid < 1) {
        return null;
    }
    $cachedId = (int)($_SESSION['boutique_info_id'] ?? 0);
    if ($cachedId === $bid
        && isset($_SESSION['boutique_nom'], $_SESSION['boutique_secteur_libelle'])
        && trim((string)$_SESSION['boutique_nom']) !== ''
    ) {
        return [
            'nom' => (string)$_SESSION['boutique_nom'],
            'secteur' => (string)$_SESSION['boutique_secteur_libelle'],
        ];
    }
    try {
        $row = function_exists('boutiques_fetch') ? boutiques_fetch(db(), $bid) : null;
        if ($row === null) {
            $st = db()->prepare('SELECT nom, secteur, secteur_autre FROM boutiques WHERE id = ? LIMIT 1');
            $st->execute([$bid]);
            $fetched = $st->fetch(PDO::FETCH_ASSOC);
            $row = is_array($fetched) ? $fetched : null;
        }
    } catch (Throwable $e) {
        $row = null;
    }
    if ($row === null) {
        return null;
    }
    $nom = trim((string)($row['nom'] ?? ''));
    if ($nom === '') {
        return null;
    }
    $secteur = function_exists('boutiques_secteur_libelle')
        ? boutiques_secteur_libelle($row)
        : "Boutique d'habillement";
    $_SESSION['boutique_info_id'] = $bid;
    $_SESSION['boutique_nom'] = $nom;
    $_SESSION['boutique_secteur_libelle'] = $secteur;

    return ['nom' => $nom, 'secteur' => $secteur];
}

function auth_boutique_nom(): string
{
    $info = auth_boutique_info();

    return $info['nom'] ?? '';
}

function auth_boutique_secteur(): string
{
    $info = auth_boutique_info();

    return $info['secteur'] ?? '';
}

function auth_boutique_titre(): string
{
    $info = auth_boutique_info();
    if ($info === null) {
        return '';
    }
    $secteur = trim($info['secteur']);
    $nom = trim($info['nom']);
    if ($secteur !== '' && $nom !== '') {
        return $secteur . ' — ' . $nom;
    }

    return $nom !== '' ? $nom : $secteur;
}

function auth_is_admin(): bool
{
    return auth_user() !== null && auth_user()['role'] === 'admin';
}

function auth_is_vendeur(): bool
{
    $u = auth_user();
    if ($u === null) {
        return false;
    }
    $r = (string)$u['role'];
    return $r === 'vendeur' || $r === 'caisse';
}

function auth_login(PDO $pdo, string $login, string $password): bool
{
    $row = auth_credentials($pdo, $login, $password);
    if (!$row) {
        return false;
    }
    return auth_complete_login($pdo, $row, null);
}

function auth_credentials(PDO $pdo, string $login, string $password, ?int $boutiqueId = null): ?array
{
    $login = trim($login);
    if ($login === '' || $password === '') {
        return null;
    }

    $valid = auth_collect_login_matches_password($pdo, $login, $password);

    $allowConfigLogin = !defined('APP_ENV')
        || !in_array(strtolower((string)APP_ENV), ['production', 'prod'], true);

    if ($allowConfigLogin && $valid === []) {
        if (defined('SUPERADMIN_LOGIN') && hash_equals((string)SUPERADMIN_LOGIN, $login) && defined('SUPERADMIN_PASSWORD') && hash_equals((string)SUPERADMIN_PASSWORD, $password)) {
            $repaired = auth_repair_superadmin_account($pdo);
            if (is_array($repaired)) {
                $valid[] = $repaired;
            }
        }
    }
    if ($allowConfigLogin && $valid === []) {
        if ($login === ADMIN_LOGIN && hash_equals(ADMIN_PASSWORD, $password)) {
            $repaired = auth_repair_default_admin_account($pdo);
            if (is_array($repaired)) {
                if ($boutiqueId === null || $boutiqueId < 1 || (int)$repaired['boutique_id'] === $boutiqueId) {
                    $valid[] = $repaired;
                }
            }
        }
    }

    foreach ($valid as $r) {
        if (($r['role'] ?? '') === 'superadmin') {
            return $r;
        }
    }

    if (count($valid) === 1) {
        $only = $valid[0];
        if ($boutiqueId !== null && $boutiqueId > 0 && (int)($only['boutique_id'] ?? 0) !== $boutiqueId) {
            return null;
        }

        return $only;
    }

    if ($boutiqueId !== null && $boutiqueId > 0) {
        foreach ($valid as $r) {
            if ((int)($r['boutique_id'] ?? 0) === $boutiqueId) {
                return $r;
            }
        }
    }

    return null;
}

function auth_collect_login_matches_password(PDO $pdo, string $login, string $password): array
{
    $st = $pdo->prepare('SELECT * FROM utilisateurs WHERE login = ? AND actif = 1');
    $st->execute([$login]);
    $out = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $row) {
        if (password_verify($password, (string)$row['mot_de_passe_hash'])) {
            $out[] = $row;
        }
    }

    return $out;
}

function auth_complete_login(PDO $pdo, array $row, ?int $forcedPointVenteId = null): bool
{
    $role = (string)$row['role'];
    if ($role === 'superadmin') {
        $_SESSION[AUTH_SESSION_KEY] = [
            'id' => (int)$row['id'],
            'login' => (string)$row['login'],
            'nom' => (string)$row['nom'],
            'role' => 'superadmin',
            'point_vente_id' => null,
            'boutique_id' => 0,
        ];
        unset($_SESSION['boutique_admin_auth']);

        return true;
    }

    $boutiqueIdRow = isset($row['boutique_id']) ? (int)$row['boutique_id'] : 0;
    $machinePvId = auth_machine_point_vente_id($pdo, $boutiqueIdRow > 0 ? $boutiqueIdRow : null);
    $assignedPvId = $row['point_vente_id'] !== null ? (int)$row['point_vente_id'] : 0;
    if ($assignedPvId < 1) {
        $assignedPvId = 0;
    }
    $forced = $forcedPointVenteId !== null && $forcedPointVenteId > 0 ? $forcedPointVenteId : null;

    if (($role === 'vendeur' || $role === 'caisse') && $assignedPvId > 0) {
        $effectivePointVenteId = $forced ?: $assignedPvId;
    } else {
        $effectivePointVenteId = $forced ?: $machinePvId ?: ($assignedPvId > 0 ? $assignedPvId : null);
    }
    $needsPoint = ($role === 'vendeur' || $role === 'caisse') && ($effectivePointVenteId === null || $effectivePointVenteId < 1);
    if ($needsPoint) {
        return false;
    }
    if ($boutiqueIdRow < 1 && $role !== 'superadmin') {
        return false;
    }
    if ($effectivePointVenteId !== null && $effectivePointVenteId > 0 && $boutiqueIdRow > 0) {
        $stPv = $pdo->prepare('SELECT id FROM points_vente WHERE id = ? AND boutique_id = ? AND actif = 1');
        $stPv->execute([$effectivePointVenteId, $boutiqueIdRow]);
        if (!$stPv->fetchColumn()) {
            return false;
        }
    }
    $_SESSION[AUTH_SESSION_KEY] = [
        'id' => (int)$row['id'],
        'login' => (string)$row['login'],
        'nom' => (string)$row['nom'],
        'role' => $role === 'caisse' ? 'vendeur' : $role,
        'point_vente_id' => $effectivePointVenteId,
        'boutique_id' => $boutiqueIdRow > 0 ? $boutiqueIdRow : 0,
    ];
    unset($_SESSION['boutique_admin_auth']);
    if ($effectivePointVenteId !== null && $effectivePointVenteId > 0 && function_exists('pv_set')) {
        pv_set($effectivePointVenteId);
    }
    return true;
}

function auth_machine_point_vente_id(PDO $pdo, ?int $boutiqueId = null): ?int
{
    if (!function_exists('machine_point_vente_id')) {
        return null;
    }
    try {
        return machine_point_vente_id($pdo, $boutiqueId);
    } catch (Throwable $e) {
        return null;
    }
}

function auth_repair_default_admin_account(PDO $pdo): ?array
{
    $bid = auth_default_boutique_id($pdo);
    if ($bid < 1) {
        return null;
    }
    $hash = password_hash(ADMIN_PASSWORD, PASSWORD_DEFAULT);
    $pdo->prepare(
        'INSERT INTO utilisateurs (boutique_id, login, mot_de_passe_hash, nom, role, point_vente_id, actif)
         VALUES (?,?,?,?,?,NULL,1)
         ON DUPLICATE KEY UPDATE
             mot_de_passe_hash = VALUES(mot_de_passe_hash),
             nom = VALUES(nom),
             role = VALUES(role),
             point_vente_id = NULL,
             actif = 1'
    )->execute([$bid, ADMIN_LOGIN, $hash, 'Administrateur', 'admin']);

    $st = $pdo->prepare('SELECT * FROM utilisateurs WHERE login = ? AND boutique_id = ? AND actif = 1');
    $st->execute([ADMIN_LOGIN, $bid]);
    $row = $st->fetch(PDO::FETCH_ASSOC);

    return $row ?: null;
}

function auth_default_boutique_id(PDO $pdo): int
{
    try {
        $id = (int)$pdo->query('SELECT id FROM boutiques ORDER BY id ASC LIMIT 1')->fetchColumn();
        return $id > 0 ? $id : 0;
    } catch (Throwable $e) {
        return 0;
    }
}

function auth_repair_superadmin_account(PDO $pdo): ?array
{
    if (!defined('SUPERADMIN_LOGIN') || (string)SUPERADMIN_LOGIN === '' || !defined('SUPERADMIN_PASSWORD')) {
        return null;
    }
    $hash = password_hash((string)SUPERADMIN_PASSWORD, PASSWORD_DEFAULT);
    $st = $pdo->prepare("SELECT id FROM utilisateurs WHERE login = ? AND role = 'superadmin' LIMIT 1");
    $st->execute([SUPERADMIN_LOGIN]);
    $existingId = $st->fetchColumn();
    if ($existingId !== false && (int)$existingId > 0) {
        $pdo->prepare('UPDATE utilisateurs SET mot_de_passe_hash = ?, actif = 1 WHERE id = ?')->execute([$hash, (int)$existingId]);
    } else {
        try {
            $pdo->prepare(
                "INSERT INTO utilisateurs (boutique_id, login, mot_de_passe_hash, nom, role, point_vente_id, actif)
                 VALUES (NULL, ?, ?, ?, 'superadmin', NULL, 1)"
            )->execute([SUPERADMIN_LOGIN, $hash, 'Super administrateur NexShop']);
        } catch (Throwable $e) {
            return null;
        }
    }
    $st2 = $pdo->prepare("SELECT * FROM utilisateurs WHERE login = ? AND role = 'superadmin' AND actif = 1 LIMIT 1");
    $st2->execute([SUPERADMIN_LOGIN]);
    $row = $st2->fetch(PDO::FETCH_ASSOC);

    return is_array($row) ? $row : null;
}

function auth_logout(): void
{
    unset($_SESSION[AUTH_SESSION_KEY]);
    unset($_SESSION['boutique_admin_auth']);
    unset(
        $_SESSION['boutique_nom'],
        $_SESSION['boutique_nom_id'],
        $_SESSION['boutique_info_id'],
        $_SESSION['boutique_secteur_libelle']
    );
}

function auth_is_admin_area(): bool
{
    return str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/');
}

function auth_login_url(): string
{
    return auth_is_admin_area() ? '../login.php' : 'login.php';
}

function auth_app_index_url(): string
{
    return auth_is_admin_area() ? '../index.php' : 'index.php';
}

function auth_vendeur_entry_url(): string
{
    return auth_is_admin_area() ? '../vente.php' : 'vente.php';
}

function auth_require_active_boutique(): void
{
    $u = auth_user();
    if ($u === null || auth_is_superadmin()) {
        return;
    }
    $bid = (int)($u['boutique_id'] ?? 0);
    if ($bid < 1 || !function_exists('db')) {
        return;
    }
    try {
        $pdo = db();
        $st = $pdo->prepare('SELECT actif FROM boutiques WHERE id = ? LIMIT 1');
        $st->execute([$bid]);
        $actif = $st->fetchColumn();
        if ($actif === false || (int)$actif !== 1) {
            auth_logout();
            set_flash('err', 'Ce magasin est désactivé ou plus disponible. Contactez le super-administrateur.');
            redirect(auth_login_url());
        }
    } catch (Throwable $e) {
    }
}

function require_login(): void
{
    if (auth_user() === null) {
        $script = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($script !== '' && $script !== 'login.php' && !str_contains((string)($_SERVER['SCRIPT_NAME'] ?? ''), '/login.php')) {
            $qs = (string)($_SERVER['QUERY_STRING'] ?? '');
            $back = $script . ($qs !== '' ? '?' . $qs : '');
            if (!str_contains($back, '..')) {
                $_SESSION['_login_redirect'] = $back;
            }
        }
        set_flash('err', 'Connexion requise.');
        redirect(auth_login_url());
    }
    auth_require_active_boutique();
}

function require_admin(): void
{
    require_login();
    if (auth_is_superadmin()) {
        redirect(auth_is_admin_area() ? 'boutiques.php' : 'admin/boutiques.php');
    }
    if (!auth_is_admin()) {
        set_flash('err', 'Espace réservé à l’administrateur.');
        redirect(auth_vendeur_entry_url());
    }
}

function auth_sync_point_for_vendeur(): void
{
    $u = auth_user();
    if (!$u) {
        return;
    }
    $role = (string)$u['role'];
    if ($role !== 'vendeur' && $role !== 'caisse') {
        return;
    }
    $pid = (int)($u['point_vente_id'] ?? 0);
    if ($pid < 1) {
        return;
    }
    $bid = (int)($u['boutique_id'] ?? 0);
    if ($bid > 0 && function_exists('db')) {
        try {
            $st = db()->prepare('SELECT id FROM points_vente WHERE id = ? AND boutique_id = ? AND actif = 1');
            $st->execute([$pid, $bid]);
            if (!$st->fetchColumn()) {
                return;
            }
        } catch (Throwable $e) {
            return;
        }
    }
    if (function_exists('pv_current_id') && pv_current_id() === $pid) {
        return;
    }
    if (function_exists('pv_set')) {
        pv_set($pid);
    }
}
