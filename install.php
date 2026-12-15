<?php

declare(strict_types=1);

if (is_file(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
    if (defined('APP_ENV') && in_array(strtolower((string)APP_ENV), ['production', 'prod'], true)) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo "Installation désactivée (APP_ENV=production).";
        exit;
    }
}

$host = '127.0.0.1';
$user = 'root';
$pass = '';
$dbname = defined('DB_NAME') ? (string)DB_NAME : 'nexshop';

header('Content-Type: text/html; charset=utf-8');

try {
    $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE `$dbname`");

    $statements = [
        "CREATE TABLE IF NOT EXISTS clients (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(20) NULL UNIQUE,
            nom VARCHAR(200) NOT NULL,
            telephone VARCHAR(40) NOT NULL,
            point_vente_id INT UNSIGNED NULL,
            points_fidelite INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY ix_clients_point_vente_id (point_vente_id)
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS produits (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            code VARCHAR(64) NOT NULL UNIQUE,
            nom VARCHAR(200) NOT NULL,
            taille VARCHAR(64) NOT NULL DEFAULT '',
            couleur VARCHAR(64) NOT NULL DEFAULT '',
            prix_unitaire DECIMAL(12,2) NOT NULL DEFAULT 0,
            prix_devise VARCHAR(8) NOT NULL DEFAULT 'CDF',
            stock_initial INT NOT NULL DEFAULT 0,
            stock_actuel INT NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS points_vente (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(120) NOT NULL,
            code VARCHAR(16) NOT NULL,
            actif TINYINT(1) NOT NULL DEFAULT 1,
            UNIQUE KEY uq_pv_code (code)
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS points_vente_stock (
            point_vente_id INT UNSIGNED NOT NULL,
            produit_id INT UNSIGNED NOT NULL,
            quantite INT NOT NULL DEFAULT 0,
            PRIMARY KEY (point_vente_id, produit_id),
            CONSTRAINT fk_pvs_pv FOREIGN KEY (point_vente_id) REFERENCES points_vente(id) ON DELETE CASCADE,
            CONSTRAINT fk_pvs_prod FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS ventes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            date_vente DATETIME NOT NULL,
            numero_facture VARCHAR(40) NULL UNIQUE,
            point_vente_id INT UNSIGNED NOT NULL,
            client_id INT UNSIGNED NULL,
            client_nom VARCHAR(200) NOT NULL DEFAULT '',
            devise VARCHAR(8) NOT NULL DEFAULT 'CDF',
            mode_paiement ENUM('Cash','Crédit') NOT NULL,
            montant_total DECIMAL(12,2) NOT NULL DEFAULT 0,
            FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE SET NULL,
            FOREIGN KEY (point_vente_id) REFERENCES points_vente(id)
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS mouvements (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            produit_id INT UNSIGNED NOT NULL,
            point_vente_id INT UNSIGNED NOT NULL,
            quantite INT NOT NULL,
            type_mouvement ENUM('Entrée','Sortie') NOT NULL DEFAULT 'Entrée',
            reference VARCHAR(40) DEFAULT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE,
            FOREIGN KEY (point_vente_id) REFERENCES points_vente(id)
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS vente_lignes (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            vente_id INT UNSIGNED NOT NULL,
            produit_id INT UNSIGNED NULL,
            designation TEXT NOT NULL,
            quantite INT NOT NULL,
            prix_unitaire DECIMAL(12,2) NOT NULL,
            sous_total DECIMAL(12,2) NOT NULL,
            devise VARCHAR(8) NOT NULL DEFAULT 'CDF',
            FOREIGN KEY (vente_id) REFERENCES ventes(id) ON DELETE CASCADE,
            FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE SET NULL
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS creances (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            client_id INT UNSIGNED NOT NULL,
            vente_id INT UNSIGNED NOT NULL,
            num_facture VARCHAR(40) NOT NULL,
            montant_du DECIMAL(12,2) NOT NULL,
            montant_paye DECIMAL(12,2) NOT NULL DEFAULT 0,
            solde_restant DECIMAL(12,2) NOT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE CASCADE,
            FOREIGN KEY (vente_id) REFERENCES ventes(id) ON DELETE CASCADE,
            UNIQUE KEY uq_vente (vente_id)
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS utilisateurs (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            login VARCHAR(64) NOT NULL,
            mot_de_passe_hash VARCHAR(255) NOT NULL,
            nom VARCHAR(120) NOT NULL,
            role ENUM('admin','vendeur') NOT NULL DEFAULT 'vendeur',
            point_vente_id INT UNSIGNED NULL,
            actif TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_util_login (login)
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS creance_reglements (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            creance_id INT UNSIGNED NOT NULL,
            montant DECIMAL(12,2) NOT NULL,
            date_heure DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            utilisateur_id INT UNSIGNED NULL,
            KEY ix_cr_creance (creance_id),
            KEY ix_cr_date (date_heure),
            CONSTRAINT fk_cr_creance FOREIGN KEY (creance_id) REFERENCES creances(id) ON DELETE CASCADE,
            CONSTRAINT fk_cr_user FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL
        ) ENGINE=InnoDB",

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
        ) ENGINE=InnoDB",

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
        ) ENGINE=InnoDB",

        "CREATE TABLE IF NOT EXISTS app_settings (
            setting_key VARCHAR(64) NOT NULL PRIMARY KEY,
            setting_value TEXT NOT NULL,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB",
    ];

    foreach ($statements as $sql) {
        $pdo->exec($sql);
    }

    $n = (int)$pdo->query('SELECT COUNT(*) FROM points_vente')->fetchColumn();
    if ($n === 0) {
        $pdo->exec("INSERT INTO points_vente (nom, code, actif) VALUES ('Kolwezi principal','KOL',1)");
    }

    echo '<p>Installation terminée. Base <strong>' . htmlspecialchars($dbname) . '</strong> prête.</p>';
    echo '<p><a href="index.php">Ouvrir l’application</a></p>';
    echo '<p style="color:#c00">Supprimez <code>install.php</code> après installation.</p>';
} catch (Throwable $e) {
    echo '<p style="color:red">Erreur : ' . htmlspecialchars($e->getMessage()) . '</p>';
}
