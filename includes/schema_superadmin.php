<?php
declare(strict_types=1);


function schema_superadmin_ensure(PDO $pdo): void
{
    if (!function_exists('schema_btq_table_exists') || !schema_btq_table_exists($pdo, 'utilisateurs')) {
        return;
    }

    try {
        $pdo->exec("ALTER TABLE utilisateurs MODIFY role ENUM('superadmin','admin','vendeur') NOT NULL DEFAULT 'vendeur'");
    } catch (Throwable $e) {
    }

    if (function_exists('schema_btq_column_exists') && schema_btq_column_exists($pdo, 'utilisateurs', 'boutique_id')) {
        try {
            $pdo->exec('ALTER TABLE utilisateurs MODIFY boutique_id INT UNSIGNED NULL');
        } catch (Throwable $e) {
        }
    }

    try {
        $n = (int)$pdo->query("SELECT COUNT(*) FROM utilisateurs WHERE role = 'superadmin'")->fetchColumn();
    } catch (Throwable $e) {
        return;
    }

    if ($n === 0 && defined('SUPERADMIN_LOGIN') && (string)SUPERADMIN_LOGIN !== '') {
        $hash = password_hash((string)SUPERADMIN_PASSWORD, PASSWORD_DEFAULT);
        try {
            $pdo->prepare(
                "INSERT INTO utilisateurs (boutique_id, login, mot_de_passe_hash, nom, role, point_vente_id, actif)
                 VALUES (NULL, ?, ?, ?, 'superadmin', NULL, 1)"
            )->execute([SUPERADMIN_LOGIN, $hash, 'Super administrateur NexShop']);
        } catch (Throwable $e) {
        }
    }
}
