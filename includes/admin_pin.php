<?php
declare(strict_types=1);

const ADMIN_PIN_SETTING_KEY = 'admin_pin_hash';

function admin_pin_hash_from_db(PDO $pdo, ?int $boutiqueId = null): ?string
{
    $boutiqueId = $boutiqueId ?? auth_boutique_id();
    if ($boutiqueId === null || $boutiqueId < 1) {
        return null;
    }
    $st = $pdo->prepare('SELECT setting_value FROM app_settings WHERE boutique_id = ? AND setting_key = ? LIMIT 1');
    $st->execute([$boutiqueId, ADMIN_PIN_SETTING_KEY]);
    $v = $st->fetchColumn();
    if ($v === false) {
        return null;
    }
    $hash = trim((string)$v);
    return $hash !== '' ? $hash : null;
}

function admin_pin_verify(PDO $pdo, string $pin, ?int $boutiqueId = null): bool
{
    $pin = trim($pin);
    if ($pin === '') {
        return false;
    }
    $hash = admin_pin_hash_from_db($pdo, $boutiqueId);
    if ($hash !== null) {
        return password_verify($pin, $hash);
    }
    if (defined('ADMIN_PIN')) {
        return hash_equals((string)ADMIN_PIN, $pin);
    }
    return false;
}

function admin_pin_update(PDO $pdo, string $newPin): bool
{
    $newPin = trim($newPin);
    if (!preg_match('/^\d{4,10}$/', $newPin)) {
        return false;
    }
    $bid = auth_boutique_id();
    if ($bid === null || $bid < 1) {
        return false;
    }
    $hash = password_hash($newPin, PASSWORD_DEFAULT);
    $pdo->prepare(
        'INSERT INTO app_settings (boutique_id, setting_key, setting_value)
         VALUES (?,?,?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    )->execute([$bid, ADMIN_PIN_SETTING_KEY, $hash]);

    return true;
}
