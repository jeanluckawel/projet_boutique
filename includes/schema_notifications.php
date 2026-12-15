<?php
declare(strict_types=1);

function schema_notifications_ensure(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS notifications_admin (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            boutique_id INT UNSIGNED NOT NULL,
            type VARCHAR(40) NOT NULL DEFAULT 'stock_entree',
            titre VARCHAR(200) NOT NULL,
            message VARCHAR(500) NOT NULL DEFAULT '',
            lu TINYINT(1) NOT NULL DEFAULT 0,
            produit_id INT UNSIGNED NULL,
            point_vente_id INT UNSIGNED NULL,
            utilisateur_id INT UNSIGNED NULL,
            quantite INT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_notif_btq_lu (boutique_id, lu, created_at),
            KEY ix_notif_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}
