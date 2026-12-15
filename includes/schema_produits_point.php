<?php
declare(strict_types=1);



function schema_produits_point_ensure(PDO $pdo): void
{
    $hasProduits = (int)$pdo->query(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'produits'"
    )->fetchColumn();
    if ($hasProduits < 1) {
        return;
    }

    $pvCol = $pdo->query("SHOW COLUMNS FROM produits LIKE 'point_vente_id'")->fetch(PDO::FETCH_ASSOC);
    if ($pvCol === false) {
        $pdo->exec('ALTER TABLE produits ADD COLUMN point_vente_id INT UNSIGNED NULL AFTER boutique_id');
        $pdo->exec('ALTER TABLE produits ADD INDEX ix_produits_point_vente_id (point_vente_id)');
    }


    $orphans = $pdo->query(
        'SELECT p.id, p.boutique_id
         FROM produits p
         WHERE p.point_vente_id IS NULL OR p.point_vente_id = 0'
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($orphans as $o) {
        $pid = (int)$o['id'];
        $bid = (int)$o['boutique_id'];
        $pv = 0;
        if ($bid > 0) {
            $st = $pdo->prepare(
                'SELECT s.point_vente_id
                 FROM points_vente_stock s
                 INNER JOIN points_vente pv ON pv.id = s.point_vente_id AND pv.boutique_id = ?
                 WHERE s.produit_id = ?
                 ORDER BY s.quantite DESC, s.point_vente_id ASC
                 LIMIT 1'
            );
            $st->execute([$bid, $pid]);
            $pv = (int)$st->fetchColumn();
            if ($pv < 1) {
                $st2 = $pdo->prepare(
                    'SELECT id FROM points_vente WHERE boutique_id = ? AND actif = 1 ORDER BY id ASC LIMIT 1'
                );
                $st2->execute([$bid]);
                $pv = (int)$st2->fetchColumn();
            }
        }
        if ($pv > 0) {
            $pdo->prepare('UPDATE produits SET point_vente_id = ? WHERE id = ?')->execute([$pv, $pid]);
        }
    }


    $idx = $pdo->query("SHOW INDEX FROM produits WHERE Key_name = 'uq_prod_boutique_code'")->fetch(PDO::FETCH_ASSOC);
    if ($idx !== false) {
        try {
            $pdo->exec('ALTER TABLE produits DROP INDEX uq_prod_boutique_code');
        } catch (Throwable $e) {
        }
    }
    $idx2 = $pdo->query("SHOW INDEX FROM produits WHERE Key_name = 'uq_prod_boutique_pv_code'")->fetch(PDO::FETCH_ASSOC);
    if ($idx2 === false) {
        try {
            $pdo->exec(
                'ALTER TABLE produits ADD UNIQUE KEY uq_prod_boutique_pv_code (boutique_id, point_vente_id, code)'
            );
        } catch (Throwable $e) {
        }
    }
}
