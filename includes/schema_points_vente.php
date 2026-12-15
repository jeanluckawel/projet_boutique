<?php
declare(strict_types=1);

function schema_points_vente_ensure(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS points_vente (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(120) NOT NULL,
        code VARCHAR(16) NOT NULL,
        actif TINYINT(1) NOT NULL DEFAULT 1,
        UNIQUE KEY uq_pv_code (code)
    ) ENGINE=InnoDB");

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS points_vente_stock (
            point_vente_id INT UNSIGNED NOT NULL,
            produit_id INT UNSIGNED NOT NULL,
            quantite INT NOT NULL DEFAULT 0,
            PRIMARY KEY (point_vente_id, produit_id),
            CONSTRAINT fk_pvs_pv_ensure FOREIGN KEY (point_vente_id) REFERENCES points_vente(id) ON DELETE CASCADE,
            CONSTRAINT fk_pvs_prod_ensure FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
    } catch (Throwable $e) {

    }

    try {
        $n = (int)$pdo->query('SELECT COUNT(*) FROM points_vente')->fetchColumn();
        if ($n === 0) {
            $pdo->exec("INSERT INTO points_vente (nom, code, actif) VALUES ('Kolwezi principal','KOL',1)");
        }
    } catch (Throwable $e) {
        return;
    }

    $defaultPv = (int)$pdo->query('SELECT id FROM points_vente ORDER BY id LIMIT 1')->fetchColumn();
    if ($defaultPv < 1) {
        return;
    }

    try {
        $migrStock = (int)$pdo->query('SELECT COUNT(*) FROM points_vente_stock')->fetchColumn();
        if ($migrStock === 0) {
            $hasProduits = (int)$pdo->query(
                "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produits'"
            )->fetchColumn();
            if ($hasProduits) {
                $pdo->exec(
                    'INSERT INTO points_vente_stock (point_vente_id, produit_id, quantite)
                     SELECT ' . $defaultPv . ', id, stock_actuel FROM produits WHERE stock_actuel > 0'
                );
            }
        }
    } catch (Throwable $e) {

    }

    try {
        $hasVentes = (int)$pdo->query(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventes'"
        )->fetchColumn();
        if ($hasVentes === 0) {
            return;
        }

        $hasCol = (int)$pdo->query(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'ventes' AND COLUMN_NAME = 'point_vente_id'"
        )->fetchColumn();

        if ($hasCol === 0) {
            $pdo->exec('ALTER TABLE ventes ADD COLUMN point_vente_id INT UNSIGNED NULL');
            $pdo->exec('UPDATE ventes SET point_vente_id = ' . $defaultPv . ' WHERE point_vente_id IS NULL');
            $pdo->exec('ALTER TABLE ventes MODIFY point_vente_id INT UNSIGNED NOT NULL');
            try {
                $pdo->exec('ALTER TABLE ventes ADD CONSTRAINT fk_ventes_pv_ensure FOREIGN KEY (point_vente_id) REFERENCES points_vente(id)');
            } catch (Throwable $e) {

            }
        }
    } catch (Throwable $e) {

    }

    try {
        $hasMouvTbl = (int)$pdo->query(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mouvements'"
        )->fetchColumn();
        if ($hasMouvTbl === 0) {
            return;
        }

        $hasMouvCol = (int)$pdo->query(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mouvements' AND COLUMN_NAME = 'point_vente_id'"
        )->fetchColumn();

        if ($hasMouvCol === 0) {
            $pdo->exec('ALTER TABLE mouvements ADD COLUMN point_vente_id INT UNSIGNED NULL');
            $pdo->exec('UPDATE mouvements SET point_vente_id = ' . $defaultPv . ' WHERE point_vente_id IS NULL');
            $pdo->exec('ALTER TABLE mouvements MODIFY point_vente_id INT UNSIGNED NOT NULL');
            try {
                $pdo->exec('ALTER TABLE mouvements ADD CONSTRAINT fk_mouv_pv_ensure FOREIGN KEY (point_vente_id) REFERENCES points_vente(id)');
            } catch (Throwable $e) {

            }
        }
    } catch (Throwable $e) {

    }
}
