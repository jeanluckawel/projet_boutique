<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';

$appEnv = defined('APP_ENV') ? strtolower((string)APP_ENV) : 'local';
$appIsProd = ($appEnv === 'production' || $appEnv === 'prod');

if ($appIsProd) {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL & ~E_NOTICE & ~E_DEPRECATED);
} else {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

if (!headers_sent()) {
    header('Content-Type: text/html; charset=UTF-8');
}
mb_internal_encoding('UTF-8');
ini_set('default_charset', 'UTF-8');

if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443);
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/schema_boutiques.php';
require_once __DIR__ . '/schema_points_vente.php';

try {
    schema_points_vente_ensure(db());
} catch (Throwable $e) {
}

require_once __DIR__ . '/schema_users.php';

try {
    schema_users_ensure(db());
} catch (Throwable $e) {
}

require_once __DIR__ . '/schema_mouvements_utilisateur.php';

try {
    schema_mouvements_utilisateur_ensure(db());
} catch (Throwable $e) {
}

require_once __DIR__ . '/schema_creance_reglements.php';

try {
    schema_creance_reglements_ensure(db());
} catch (Throwable $e) {
}

require_once __DIR__ . '/schema_clients_fidelite.php';

try {
    schema_clients_fidelite_ensure(db());
} catch (Throwable $e) {
}

require_once __DIR__ . '/schema_produits_point.php';

try {
    schema_produits_point_ensure(db());
} catch (Throwable $e) {
}

require_once __DIR__ . '/schema_notifications.php';

try {
    schema_notifications_ensure(db());
} catch (Throwable $e) {
}

require_once __DIR__ . '/notifications.php';

try {
    notifications_repair_accents(db());
} catch (Throwable $e) {
}

require_once __DIR__ . '/schema_day_closure.php';

try {
    schema_day_closure_ensure(db());
} catch (Throwable $e) {
}

require_once __DIR__ . '/schema_depenses_jour.php';

try {
    schema_depenses_jour_ensure(db());
} catch (Throwable $e) {
}

require_once __DIR__ . '/schema_points_vente_machines.php';

try {
    schema_points_vente_machines_ensure(db());
} catch (Throwable $e) {
}

require_once __DIR__ . '/schema_app_settings.php';

try {
    schema_app_settings_ensure(db());
} catch (Throwable $e) {
}

try {
    schema_boutiques_ensure(db());
} catch (Throwable $e) {
}

require_once __DIR__ . '/money_devise.php';

require_once __DIR__ . '/schema_superadmin.php';

try {
    schema_superadmin_ensure(db());
} catch (Throwable $e) {
}

require_once __DIR__ . '/point_vente.php';
require_once __DIR__ . '/machine_point.php';
require_once __DIR__ . '/admin_pin.php';

require_once __DIR__ . '/auth.php';

try {
    pv_init_auto(db());
} catch (Throwable $e) {
}

try {
    auth_sync_point_for_vendeur();
} catch (Throwable $e) {
}

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

function flash(string $key): ?string
{
    if (!isset($_SESSION['_flash'][$key])) {
        return null;
    }
    $m = $_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);
    return $m;
}

function set_flash(string $key, string $message): void
{
    $_SESSION['_flash'][$key] = $message;
}
