<?php
declare(strict_types=1);


function schema_points_vente_machines_ensure(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS points_vente_machines (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            machine_key VARCHAR(128) NOT NULL,
            point_vente_id INT UNSIGNED NOT NULL,
            libelle VARCHAR(120) NOT NULL DEFAULT '',
            actif TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_pvm_machine_key (machine_key),
            KEY ix_pvm_point (point_vente_id),
            CONSTRAINT fk_pvm_point FOREIGN KEY (point_vente_id) REFERENCES points_vente(id) ON DELETE CASCADE
        ) ENGINE=InnoDB"
    );
}
