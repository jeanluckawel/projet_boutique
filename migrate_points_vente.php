<?php

declare(strict_types=1);

if (is_file(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
    if (defined('APP_ENV') && in_array(strtolower((string)APP_ENV), ['production', 'prod'], true)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Migration désactivée (APP_ENV=production).";
        exit;
    }
}

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$dbname = defined('DB_NAME') ? (string)DB_NAME : 'nexshop';

header('Content-Type: text/html; charset=utf-8');

function run(PDO $pdo, string $sql, string $label): void
{
    try {
        $pdo->exec($sql);
        echo '<p>OK — ' . htmlspecialchars($label) . '</p>';
    } catch (Throwable $e) {
        echo '<p style="color:#c60">Ignoré ou erreur — ' . htmlspecialchars($label) . ' : ' . htmlspecialchars($e->getMessage()) . '</p>';
    }
}

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    run($pdo, "CREATE TABLE IF NOT EXISTS points_vente (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(120) NOT NULL,
        code VARCHAR(16) NOT NULL,
        actif TINYINT(1) NOT NULL DEFAULT 1,
        UNIQUE KEY uq_code (code)
    ) ENGINE=InnoDB", 'table points_vente');

    $n = (int)$pdo->query('SELECT COUNT(*) FROM points_vente')->fetchColumn();
    if ($n === 0) {
        $pdo->exec("INSERT INTO points_vente (nom, code, actif) VALUES ('Kolwezi principal','KOL',1)");
        echo '<p>OK — point par défaut « Kolwezi principal » (KOL)</p>';
    }

    $defaultPv = (int)$pdo->query('SELECT id FROM points_vente ORDER BY id LIMIT 1')->fetchColumn();

    run($pdo, "CREATE TABLE IF NOT EXISTS points_vente_stock (
        point_vente_id INT UNSIGNED NOT NULL,
        produit_id INT UNSIGNED NOT NULL,
        quantite INT NOT NULL DEFAULT 0,
        PRIMARY KEY (point_vente_id, produit_id),
        CONSTRAINT fk_pvs_pv FOREIGN KEY (point_vente_id) REFERENCES points_vente(id) ON DELETE CASCADE,
        CONSTRAINT fk_pvs_prod FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
    ) ENGINE=InnoDB", 'table points_vente_stock');

    $migrStock = (int)$pdo->query('SELECT COUNT(*) FROM points_vente_stock')->fetchColumn();
    if ($migrStock === 0 && $defaultPv > 0) {
        $pdo->exec(
            'INSERT INTO points_vente_stock (point_vente_id, produit_id, quantite)
             SELECT ' . $defaultPv . ', id, stock_actuel FROM produits WHERE stock_actuel > 0'
        );
        echo '<p>OK — stock copié vers le point par défaut</p>';
    }

    run($pdo, 'ALTER TABLE ventes ADD COLUMN point_vente_id INT UNSIGNED NULL', 'colonne ventes.point_vente_id');
    $pdo->exec('UPDATE ventes SET point_vente_id = ' . (int)$defaultPv . ' WHERE point_vente_id IS NULL');
    run($pdo, 'ALTER TABLE ventes MODIFY point_vente_id INT UNSIGNED NOT NULL', 'ventes.point_vente_id NOT NULL');
    run($pdo, 'ALTER TABLE ventes ADD CONSTRAINT fk_ventes_pv FOREIGN KEY (point_vente_id) REFERENCES points_vente(id)', 'FK ventes → points_vente');

    run($pdo, 'ALTER TABLE mouvements ADD COLUMN point_vente_id INT UNSIGNED NULL', 'colonne mouvements.point_vente_id');
    $pdo->exec('UPDATE mouvements SET point_vente_id = ' . (int)$defaultPv . ' WHERE point_vente_id IS NULL');
    run($pdo, 'ALTER TABLE mouvements MODIFY point_vente_id INT UNSIGNED NOT NULL', 'mouvements.point_vente_id NOT NULL');
    run($pdo, 'ALTER TABLE mouvements ADD CONSTRAINT fk_mouv_pv FOREIGN KEY (point_vente_id) REFERENCES points_vente(id)', 'FK mouvements → points_vente');

    echo '<p><strong>Migration terminée.</strong> <a href="index.php">Accueil</a></p>';
    echo '<p style="color:#c00">Supprimez <code>migrate_points_vente.php</code> après usage.</p>';
} catch (Throwable $e) {
    echo '<p style="color:red">' . htmlspecialchars($e->getMessage()) . '</p>';
}
