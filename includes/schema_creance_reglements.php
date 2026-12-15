<?php
declare(strict_types=1);

function schema_creance_reglements_ensure(PDO $pdo): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS creance_reglements (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            creance_id INT UNSIGNED NOT NULL,
            montant DECIMAL(12,2) NOT NULL,
            date_heure DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            utilisateur_id INT UNSIGNED NULL,
            KEY ix_cr_creance (creance_id),
            KEY ix_cr_date (date_heure),
            CONSTRAINT fk_cr_creance FOREIGN KEY (creance_id) REFERENCES creances(id) ON DELETE CASCADE,
            CONSTRAINT fk_cr_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
        ) ENGINE=InnoDB'
    );
}
