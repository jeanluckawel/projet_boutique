<?php
declare(strict_types=1);

function schema_clients_fidelite_ensure(PDO $pdo): void
{
    $r = $pdo->query("SHOW COLUMNS FROM clients LIKE 'points_fidelite'")->fetch(PDO::FETCH_ASSOC);
    if ($r === false) {
        $pdo->exec('ALTER TABLE clients ADD COLUMN points_fidelite INT UNSIGNED NOT NULL DEFAULT 0');
    }

    $pvCol = $pdo->query("SHOW COLUMNS FROM clients LIKE 'point_vente_id'")->fetch(PDO::FETCH_ASSOC);
    if ($pvCol === false) {
        $pdo->exec('ALTER TABLE clients ADD COLUMN point_vente_id INT UNSIGNED NULL');
        $pdo->exec('ALTER TABLE clients ADD INDEX ix_clients_point_vente_id (point_vente_id)');
    }

    $orphans = $pdo->query(
        'SELECT c.id, c.boutique_id
         FROM clients c
         WHERE c.point_vente_id IS NULL OR c.point_vente_id = 0'
    )->fetchAll(PDO::FETCH_ASSOC);

    foreach ($orphans as $o) {
        $cid = (int)$o['id'];
        $bid = (int)$o['boutique_id'];
        $pv = 0;
        if ($bid > 0) {
            $st = $pdo->prepare(
                'SELECT v.point_vente_id, COUNT(*) AS n
                 FROM ventes v
                 WHERE v.client_id = ? AND v.boutique_id = ? AND v.point_vente_id IS NOT NULL
                 GROUP BY v.point_vente_id
                 ORDER BY n DESC
                 LIMIT 1'
            );
            $st->execute([$cid, $bid]);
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
            $pdo->prepare('UPDATE clients SET point_vente_id = ? WHERE id = ?')->execute([$pv, $cid]);
        }
    }
}
