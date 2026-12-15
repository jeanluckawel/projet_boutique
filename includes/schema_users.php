<?php
declare(strict_types=1);

function schema_users_migrate_role_to_vendeur(PDO $pdo): void
{
    try {
        $col = $pdo->query("SHOW COLUMNS FROM utilisateurs LIKE 'role'")->fetch(PDO::FETCH_ASSOC);
        if (!$col || strpos($col['Type'], 'caisse') === false) {
            return;
        }
        $pdo->exec("ALTER TABLE utilisateurs MODIFY role ENUM('admin','caisse','vendeur') NOT NULL DEFAULT 'vendeur'");
        $pdo->exec("UPDATE utilisateurs SET role = 'vendeur' WHERE role = 'caisse'");
        $pdo->exec("ALTER TABLE utilisateurs MODIFY role ENUM('admin','vendeur') NOT NULL DEFAULT 'vendeur'");
    } catch (Throwable $e) {

    }
}

function schema_users_ensure(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS utilisateurs (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        login VARCHAR(64) NOT NULL,
        mot_de_passe_hash VARCHAR(255) NOT NULL,
        nom VARCHAR(120) NOT NULL,
        role ENUM('admin','vendeur') NOT NULL DEFAULT 'vendeur',
        point_vente_id INT UNSIGNED NULL,
        actif TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_util_login (login),
        KEY ix_util_point (point_vente_id)
    ) ENGINE=InnoDB");

    schema_users_migrate_role_to_vendeur($pdo);

    try {
        $pdo->exec(
            'ALTER TABLE utilisateurs ADD CONSTRAINT fk_util_pv_ensure FOREIGN KEY (point_vente_id) REFERENCES points_vente(id) ON DELETE SET NULL'
        );
    } catch (Throwable $e) {

    }

    $n = (int)$pdo->query('SELECT COUNT(*) FROM utilisateurs')->fetchColumn();
    if ($n === 0) {
        $hash = password_hash(ADMIN_PASSWORD, PASSWORD_DEFAULT);
        if (function_exists('schema_btq_column_exists') && schema_btq_column_exists($pdo, 'utilisateurs', 'boutique_id')) {
            try {
                $bid = (int)$pdo->query('SELECT id FROM boutiques ORDER BY id ASC LIMIT 1')->fetchColumn();
            } catch (Throwable $e) {
                $bid = 0;
            }
            if ($bid > 0) {
                $pdo->prepare(
                    'INSERT INTO utilisateurs (boutique_id, login, mot_de_passe_hash, nom, role, point_vente_id, actif)
                     VALUES (?,?,?,?,?,NULL,1)'
                )->execute([$bid, ADMIN_LOGIN, $hash, 'Administrateur', 'admin']);
            }
        } else {
            $pdo->prepare(
                'INSERT INTO utilisateurs (login, mot_de_passe_hash, nom, role, point_vente_id, actif)
                 VALUES (?,?,?,?,NULL,1)'
            )->execute([ADMIN_LOGIN, $hash, 'Administrateur', 'admin']);
        }
    }
}
