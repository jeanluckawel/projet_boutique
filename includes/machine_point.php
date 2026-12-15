<?php
declare(strict_types=1);

const MACHINE_COOKIE_KEY = 'btq_machine_key';
const MACHINE_COOKIE_TTL = 315360000;

function machine_key_current(): string
{
    $key = trim((string)($_COOKIE[MACHINE_COOKIE_KEY] ?? ''));
    if ($key !== '') {
        return $key;
    }

    $key = bin2hex(random_bytes(16));
    if (!headers_sent()) {
        setcookie(MACHINE_COOKIE_KEY, $key, [
            'expires' => time() + MACHINE_COOKIE_TTL,
            'path' => '/',
            'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }
    $_COOKIE[MACHINE_COOKIE_KEY] = $key;
    return $key;
}

function machine_point_vente_id(PDO $pdo, ?int $boutiqueId = null): ?int
{
    $key = machine_key_current();
    $sql = 'SELECT pvm.point_vente_id
         FROM points_vente_machines pvm
         INNER JOIN points_vente pv ON pv.id = pvm.point_vente_id
         WHERE pvm.machine_key = ? AND pvm.actif = 1 AND pv.actif = 1';
    $params = [$key];
    if ($boutiqueId !== null && $boutiqueId > 0) {
        $sql .= ' AND pvm.boutique_id = ? AND pv.boutique_id = ?';
        $params[] = $boutiqueId;
        $params[] = $boutiqueId;
    }
    $sql .= ' LIMIT 1';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $id = $st->fetchColumn();
    if ($id === false) {
        return null;
    }
    $pvId = (int)$id;
    return $pvId > 0 ? $pvId : null;
}

function machine_bind_point_vente(PDO $pdo, int $pointVenteId, string $libelle = ''): void
{
    if ($pointVenteId < 1) {
        return;
    }
    $stPv = $pdo->prepare('SELECT boutique_id FROM points_vente WHERE id = ? AND actif = 1 LIMIT 1');
    $stPv->execute([$pointVenteId]);
    $bid = (int)$stPv->fetchColumn();
    if ($bid < 1) {
        return;
    }
    $key = machine_key_current();
    $pdo->prepare(
        'INSERT INTO points_vente_machines (boutique_id, machine_key, point_vente_id, libelle, actif)
         VALUES (?,?,?,?,1)
         ON DUPLICATE KEY UPDATE
            point_vente_id = VALUES(point_vente_id),
            libelle = VALUES(libelle),
            actif = 1'
    )->execute([$bid, $key, $pointVenteId, trim($libelle)]);
}
