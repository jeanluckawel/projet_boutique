<?php
declare(strict_types=1);

function schema_day_closure_ensure(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS clotures_journalieres (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            date_jour DATE NOT NULL,
            point_vente_id INT UNSIGNED NULL,
            cloture_par_user_id INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_cloture_date_point (date_jour, point_vente_id),
            KEY ix_cloture_point (point_vente_id),
            KEY ix_cloture_user (cloture_par_user_id),
            CONSTRAINT fk_cloture_user FOREIGN KEY (cloture_par_user_id) REFERENCES utilisateurs(id) ON DELETE SET NULL,
            CONSTRAINT fk_cloture_point FOREIGN KEY (point_vente_id) REFERENCES points_vente(id) ON DELETE SET NULL
        ) ENGINE=InnoDB"
    );

    try {
        $hasPoint = $pdo->query("SHOW COLUMNS FROM clotures_journalieres LIKE 'point_vente_id'")->fetch(PDO::FETCH_ASSOC);
        if ($hasPoint === false) {
            $pdo->exec('ALTER TABLE clotures_journalieres ADD COLUMN point_vente_id INT UNSIGNED NULL AFTER date_jour');
        }
    } catch (Throwable $e) {
    }

    try {
        $idx = $pdo->query("SHOW INDEX FROM clotures_journalieres WHERE Key_name = 'uq_cloture_date'")->fetch(PDO::FETCH_ASSOC);
        if ($idx) {
            $pdo->exec('ALTER TABLE clotures_journalieres DROP INDEX uq_cloture_date');
        }
    } catch (Throwable $e) {
    }

    try {
        $idx2 = $pdo->query("SHOW INDEX FROM clotures_journalieres WHERE Key_name = 'uq_cloture_date_point'")->fetch(PDO::FETCH_ASSOC);
        if (!$idx2) {
            $pdo->exec('ALTER TABLE clotures_journalieres ADD UNIQUE KEY uq_cloture_date_point (date_jour, point_vente_id)');
        }
    } catch (Throwable $e) {
    }

    try {
        $ixPoint = $pdo->query("SHOW INDEX FROM clotures_journalieres WHERE Key_name = 'ix_cloture_point'")->fetch(PDO::FETCH_ASSOC);
        if (!$ixPoint) {
            $pdo->exec('ALTER TABLE clotures_journalieres ADD INDEX ix_cloture_point (point_vente_id)');
        }
    } catch (Throwable $e) {
    }
}

function day_is_closed(PDO $pdo, ?string $dateJour = null): bool
{
    $dateJour = $dateJour ?: date('Y-m-d');
    $st = $pdo->prepare('SELECT id FROM clotures_journalieres WHERE date_jour = ? LIMIT 1');
    $st->execute([$dateJour]);
    return (bool)$st->fetchColumn();
}

function day_close(PDO $pdo, int $adminUserId, ?string $dateJour = null): void
{
    $dateJour = $dateJour ?: date('Y-m-d');
    $st = $pdo->prepare(
        'INSERT INTO clotures_journalieres (date_jour, cloture_par_user_id)
         VALUES (?, ?)
         ON DUPLICATE KEY UPDATE cloture_par_user_id = VALUES(cloture_par_user_id)'
    );
    $st->execute([$dateJour, $adminUserId > 0 ? $adminUserId : null]);
}

function day_reopen(PDO $pdo, ?string $dateJour = null): void
{
    $dateJour = $dateJour ?: date('Y-m-d');
    $st = $pdo->prepare('DELETE FROM clotures_journalieres WHERE date_jour = ?');
    $st->execute([$dateJour]);
}

function day_is_closed_for_point(PDO $pdo, int $pointVenteId, ?string $dateJour = null): bool
{
    if ($pointVenteId < 1) {
        return false;
    }
    $bid = function_exists('auth_boutique_id') ? auth_boutique_id() : null;
    if ($bid === null || $bid < 1) {
        return false;
    }
    $dateJour = $dateJour ?: date('Y-m-d');
    $st = $pdo->prepare(
        'SELECT id FROM clotures_journalieres WHERE boutique_id = ? AND date_jour = ? AND point_vente_id = ? LIMIT 1'
    );
    $st->execute([$bid, $dateJour, $pointVenteId]);

    return (bool)$st->fetchColumn();
}

function day_close_for_point(PDO $pdo, int $pointVenteId, int $userId, ?string $dateJour = null): void
{
    if ($pointVenteId < 1) {
        return;
    }
    $bid = auth_boutique_id();
    if ($bid === null || $bid < 1) {
        return;
    }
    $dateJour = $dateJour ?: date('Y-m-d');
    $st = $pdo->prepare(
        'INSERT INTO clotures_journalieres (boutique_id, date_jour, point_vente_id, cloture_par_user_id)
         VALUES (?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE cloture_par_user_id = VALUES(cloture_par_user_id)'
    );
    $st->execute([$bid, $dateJour, $pointVenteId, $userId > 0 ? $userId : null]);
}

function day_reopen_for_point(PDO $pdo, int $pointVenteId, ?string $dateJour = null): void
{
    if ($pointVenteId < 1) {
        return;
    }
    $bid = auth_boutique_id();
    if ($bid === null || $bid < 1) {
        return;
    }
    $dateJour = $dateJour ?: date('Y-m-d');
    $st = $pdo->prepare(
        'DELETE FROM clotures_journalieres WHERE boutique_id = ? AND date_jour = ? AND point_vente_id = ?'
    );
    $st->execute([$bid, $dateJour, $pointVenteId]);
}
