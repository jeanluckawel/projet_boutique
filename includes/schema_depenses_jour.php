<?php
declare(strict_types=1);

function schema_depenses_jour_ensure(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS depenses_jour (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            date_jour DATE NOT NULL,
            point_vente_id INT UNSIGNED NOT NULL,
            libelle VARCHAR(200) NOT NULL,
            montant DECIMAL(12,2) NOT NULL DEFAULT 0,
            devise VARCHAR(8) NOT NULL DEFAULT 'CDF',
            utilisateur_id INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_dep_date_pv (date_jour, point_vente_id),
            CONSTRAINT fk_dep_pv FOREIGN KEY (point_vente_id) REFERENCES points_vente(id) ON DELETE CASCADE,
            CONSTRAINT fk_dep_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
        ) ENGINE=InnoDB"
    );

    if (function_exists('schema_btq_table_exists') && function_exists('schema_btq_column_exists')
        && schema_btq_table_exists($pdo, 'depenses_jour')
        && !schema_btq_column_exists($pdo, 'depenses_jour', 'devise')) {
        try {
            $pdo->exec("ALTER TABLE depenses_jour ADD COLUMN devise VARCHAR(8) NOT NULL DEFAULT 'CDF' AFTER montant");
        } catch (Throwable $e) {
        }
    }
}
