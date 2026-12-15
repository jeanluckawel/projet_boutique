<?php
declare(strict_types=1);

function schema_boutiques_ensure(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS boutiques (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(160) NOT NULL,
            code VARCHAR(32) NOT NULL,
            secteur VARCHAR(32) NOT NULL DEFAULT 'habillement',
            secteur_autre VARCHAR(120) NULL,
            adresse_ligne1 VARCHAR(200) NOT NULL DEFAULT '',
            adresse_ligne2 VARCHAR(200) NOT NULL DEFAULT '',
            actif TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_boutiques_code (code)
        ) ENGINE=InnoDB"
    );

    schema_boutiques_facture_columns_ensure($pdo);

    $nbB = (int)$pdo->query('SELECT COUNT(*) FROM boutiques')->fetchColumn();
    if ($nbB === 0) {
        $pdo->exec("INSERT INTO boutiques (nom, code, secteur, actif) VALUES ('Boutique principale','default','habillement',1)");
    }

    $defaultBid = (int)$pdo->query('SELECT id FROM boutiques ORDER BY id ASC LIMIT 1')->fetchColumn();
    if ($defaultBid < 1) {
        return;
    }

    $tables = [
        'utilisateurs',
        'points_vente',
        'produits',
        'clients',
        'ventes',
        'mouvements',
        'creances',
        'depenses_jour',
        'points_vente_machines',
        'clotures_journalieres',
    ];

    foreach ($tables as $t) {
        if (!schema_btq_table_exists($pdo, $t)) {
            continue;
        }
        if (!schema_btq_column_exists($pdo, $t, 'boutique_id')) {
            try {
                $pdo->exec("ALTER TABLE `$t` ADD COLUMN boutique_id INT UNSIGNED NULL AFTER id");
            } catch (Throwable $e) {
                try {
                    $pdo->exec("ALTER TABLE `$t` ADD COLUMN boutique_id INT UNSIGNED NULL");
                } catch (Throwable $e2) {
                }
            }
        }
    }

    foreach ($tables as $t) {
        if (!schema_btq_table_exists($pdo, $t) || !schema_btq_column_exists($pdo, $t, 'boutique_id')) {
            continue;
        }
        try {
            $pdo->exec("UPDATE `$t` SET boutique_id = $defaultBid WHERE boutique_id IS NULL");
        } catch (Throwable $e) {
        }
    }

    foreach ($tables as $t) {
        if (!schema_btq_table_exists($pdo, $t) || !schema_btq_column_exists($pdo, $t, 'boutique_id')) {
            continue;
        }
        try {
            $pdo->exec("ALTER TABLE `$t` MODIFY boutique_id INT UNSIGNED NOT NULL");
        } catch (Throwable $e) {
        }
    }

    schema_btq_migrate_utilisateurs_indexes($pdo);
    schema_btq_migrate_points_vente_indexes($pdo);
    schema_btq_migrate_produits_indexes($pdo);
    schema_btq_migrate_clients_indexes($pdo);
    schema_btq_migrate_ventes_indexes($pdo);
    schema_btq_migrate_pvm_indexes($pdo);
    schema_btq_migrate_clotures_indexes($pdo);
    schema_btq_migrate_app_settings($pdo, $defaultBid);
    schema_btq_migrate_produits_prix_devise_et_lignes($pdo);

    try {
        $pdo->exec(
            'ALTER TABLE utilisateurs ADD CONSTRAINT fk_util_boutique_ensure FOREIGN KEY (boutique_id) REFERENCES boutiques(id)'
        );
    } catch (Throwable $e) {
    }
    foreach (['points_vente', 'produits', 'clients'] as $t) {
        if (!schema_btq_table_exists($pdo, $t)) {
            continue;
        }
        try {
            $pdo->exec(
                "ALTER TABLE `$t` ADD CONSTRAINT fk_{$t}_boutique_ensure FOREIGN KEY (boutique_id) REFERENCES boutiques(id)"
            );
        } catch (Throwable $e) {
        }
    }
}

function schema_btq_table_exists(PDO $pdo, string $table): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM INFORMATION_SCHEMA.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1'
    );
    $st->execute([$table]);

    return (bool)$st->fetchColumn();
}

function schema_btq_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ? LIMIT 1'
    );
    $st->execute([$table, $column]);

    return (bool)$st->fetchColumn();
}

function schema_btq_drop_index_if(PDO $pdo, string $table, string $indexName): void
{
    if (!schema_btq_index_exists($pdo, $table, $indexName)) {
        return;
    }
    try {
        $pdo->exec("ALTER TABLE `$table` DROP INDEX `$indexName`");
    } catch (Throwable $e) {
    }
}

function schema_btq_index_exists(PDO $pdo, string $table, string $indexName): bool
{
    $st = $pdo->prepare(
        'SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? LIMIT 1'
    );
    $st->execute([$table, $indexName]);

    return (bool)$st->fetchColumn();
}

function schema_btq_migrate_utilisateurs_indexes(PDO $pdo): void
{
    if (!schema_btq_table_exists($pdo, 'utilisateurs') || !schema_btq_column_exists($pdo, 'utilisateurs', 'boutique_id')) {
        return;
    }
    schema_btq_drop_index_if($pdo, 'utilisateurs', 'uq_util_login');
    if (!schema_btq_index_exists($pdo, 'utilisateurs', 'uq_util_boutique_login')) {
        try {
            $pdo->exec('ALTER TABLE utilisateurs ADD UNIQUE KEY uq_util_boutique_login (boutique_id, login)');
        } catch (Throwable $e) {
        }
    }
}

function schema_btq_migrate_points_vente_indexes(PDO $pdo): void
{
    if (!schema_btq_table_exists($pdo, 'points_vente') || !schema_btq_column_exists($pdo, 'points_vente', 'boutique_id')) {
        return;
    }
    schema_btq_drop_index_if($pdo, 'points_vente', 'uq_pv_code');
    if (!schema_btq_index_exists($pdo, 'points_vente', 'uq_pv_boutique_code')) {
        try {
            $pdo->exec('ALTER TABLE points_vente ADD UNIQUE KEY uq_pv_boutique_code (boutique_id, code)');
        } catch (Throwable $e) {
        }
    }
}

function schema_btq_migrate_produits_indexes(PDO $pdo): void
{
    if (!schema_btq_table_exists($pdo, 'produits') || !schema_btq_column_exists($pdo, 'produits', 'boutique_id')) {
        return;
    }
    schema_btq_drop_index_if($pdo, 'produits', 'code');
    if (!schema_btq_index_exists($pdo, 'produits', 'uq_prod_boutique_code')) {
        try {
            $pdo->exec('ALTER TABLE produits ADD UNIQUE KEY uq_prod_boutique_code (boutique_id, code)');
        } catch (Throwable $e) {
        }
    }
}

function schema_btq_migrate_clients_indexes(PDO $pdo): void
{
    if (!schema_btq_table_exists($pdo, 'clients') || !schema_btq_column_exists($pdo, 'clients', 'boutique_id')) {
        return;
    }
    
    foreach (['code', 'uq_clients_code'] as $ix) {
        schema_btq_drop_index_if($pdo, 'clients', $ix);
    }
    if (!schema_btq_index_exists($pdo, 'clients', 'uq_clients_boutique_code')) {
        try {
            $pdo->exec('ALTER TABLE clients ADD UNIQUE KEY uq_clients_boutique_code (boutique_id, code)');
        } catch (Throwable $e) {
        }
    }
}

function schema_btq_migrate_ventes_indexes(PDO $pdo): void
{
    if (!schema_btq_table_exists($pdo, 'ventes') || !schema_btq_column_exists($pdo, 'ventes', 'boutique_id')) {
        return;
    }
    foreach (['numero_facture', 'uq_ventes_facture'] as $ix) {
        schema_btq_drop_index_if($pdo, 'ventes', $ix);
    }
    if (!schema_btq_index_exists($pdo, 'ventes', 'uq_ventes_boutique_facture')) {
        try {
            $pdo->exec('ALTER TABLE ventes ADD UNIQUE KEY uq_ventes_boutique_facture (boutique_id, numero_facture)');
        } catch (Throwable $e) {
        }
    }
}

function schema_btq_migrate_pvm_indexes(PDO $pdo): void
{
    if (!schema_btq_table_exists($pdo, 'points_vente_machines') || !schema_btq_column_exists($pdo, 'points_vente_machines', 'boutique_id')) {
        return;
    }
    schema_btq_drop_index_if($pdo, 'points_vente_machines', 'uq_pvm_machine_key');
    if (!schema_btq_index_exists($pdo, 'points_vente_machines', 'uq_pvm_boutique_machine')) {
        try {
            $pdo->exec(
                'ALTER TABLE points_vente_machines ADD UNIQUE KEY uq_pvm_boutique_machine (boutique_id, machine_key)'
            );
        } catch (Throwable $e) {
        }
    }
}

function schema_btq_migrate_clotures_indexes(PDO $pdo): void
{
    if (!schema_btq_table_exists($pdo, 'clotures_journalieres') || !schema_btq_column_exists($pdo, 'clotures_journalieres', 'boutique_id')) {
        return;
    }
    schema_btq_drop_index_if($pdo, 'clotures_journalieres', 'uq_cloture_date_point');
    if (!schema_btq_index_exists($pdo, 'clotures_journalieres', 'uq_cloture_btq_date_point')) {
        try {
            $pdo->exec(
                'ALTER TABLE clotures_journalieres ADD UNIQUE KEY uq_cloture_btq_date_point (boutique_id, date_jour, point_vente_id)'
            );
        } catch (Throwable $e) {
        }
    }
}

function schema_btq_migrate_produits_prix_devise_et_lignes(PDO $pdo): void
{
    if (schema_btq_table_exists($pdo, 'produits') && !schema_btq_column_exists($pdo, 'produits', 'prix_devise')) {
        try {
            $pdo->exec("ALTER TABLE produits ADD COLUMN prix_devise VARCHAR(8) NOT NULL DEFAULT 'CDF' AFTER prix_unitaire");
        } catch (Throwable $e) {
        }
    }
    if (schema_btq_table_exists($pdo, 'vente_lignes') && !schema_btq_column_exists($pdo, 'vente_lignes', 'devise')) {
        try {
            $pdo->exec("ALTER TABLE vente_lignes ADD COLUMN devise VARCHAR(8) NOT NULL DEFAULT 'CDF' AFTER sous_total");
        } catch (Throwable $e) {
        }
    }
    if (!schema_btq_table_exists($pdo, 'app_settings') || !schema_btq_column_exists($pdo, 'app_settings', 'boutique_id')) {
        return;
    }
    try {
        $ids = $pdo->query('SELECT id FROM boutiques')->fetchAll(PDO::FETCH_COLUMN);
    } catch (Throwable $e) {
        return;
    }
    foreach ($ids as $bid) {
        $bid = (int)$bid;
        if ($bid < 1) {
            continue;
        }
        try {
            $st = $pdo->prepare('SELECT 1 FROM app_settings WHERE boutique_id = ? AND setting_key = ? LIMIT 1');
            $st->execute([$bid, 'taux_cdf_par_usd']);
            if ($st->fetchColumn()) {
                continue;
            }
            $ins = $pdo->prepare('INSERT INTO app_settings (boutique_id, setting_key, setting_value) VALUES (?, ?, ?)');
            $ins->execute([$bid, 'taux_cdf_par_usd', '2850']);
        } catch (Throwable $e) {
        }
    }
}

function schema_btq_migrate_app_settings(PDO $pdo, int $defaultBid): void
{
    if (!schema_btq_table_exists($pdo, 'app_settings')) {
        return;
    }
    if (!schema_btq_column_exists($pdo, 'app_settings', 'boutique_id')) {
        try {
            $pdo->exec('ALTER TABLE app_settings ADD COLUMN boutique_id INT UNSIGNED NULL FIRST');
        } catch (Throwable $e) {
            return;
        }
        try {
            $pdo->exec("UPDATE app_settings SET boutique_id = $defaultBid WHERE boutique_id IS NULL");
            $pdo->exec('ALTER TABLE app_settings MODIFY boutique_id INT UNSIGNED NOT NULL');
        } catch (Throwable $e) {
        }
    }

    
    $pkCols = $pdo->query(
        "SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'app_settings' AND CONSTRAINT_NAME = 'PRIMARY'
         ORDER BY ORDINAL_POSITION"
    )->fetchAll(PDO::FETCH_COLUMN);
    if ($pkCols !== false && count($pkCols) === 1 && (string)$pkCols[0] === 'setting_key') {
        try {
            $pdo->exec('ALTER TABLE app_settings DROP PRIMARY KEY, ADD PRIMARY KEY (boutique_id, setting_key)');
        } catch (Throwable $e) {
        }
    }

    try {
        $pdo->exec(
            'ALTER TABLE app_settings ADD CONSTRAINT fk_app_settings_boutique FOREIGN KEY (boutique_id) REFERENCES boutiques(id) ON DELETE CASCADE'
        );
    } catch (Throwable $e) {
    }
}


function boutiques_list_actives(PDO $pdo): array
{
    try {
        return $pdo->query('SELECT id, nom, code FROM boutiques WHERE actif = 1 ORDER BY nom')->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        return [];
    }
}


function boutiques_resolve_active_id(PDO $pdo, string $hint): ?int
{
    $hint = trim($hint);
    if ($hint === '') {
        return null;
    }

    $nomCompare = mb_strtolower($hint, 'UTF-8');
    $codeCompare = strtolower(preg_replace('/[^a-z0-9_-]/i', '', $hint));
    if ($codeCompare === '') {
        $codeCompare = $nomCompare;
    }

    try {
        $st = $pdo->prepare(
            'SELECT id FROM boutiques WHERE actif = 1 AND (
                LOWER(TRIM(nom)) = ?
                OR LOWER(TRIM(code)) = ?
            )'
        );
        $st->execute([$nomCompare, $codeCompare]);
        $ids = [];
        while (($id = $st->fetchColumn()) !== false) {
            $ids[] = (int)$id;
        }
        $ids = array_values(array_unique($ids));
        if (count($ids) === 1) {
            return $ids[0];
        }

        return null;
    } catch (Throwable $e) {
        return null;
    }
}


const BOUTIQUE_DEFAULT_NEW_ADMIN_PASSWORD = '123456789';


function boutiques_secteurs_allowed(): array
{
    return ['habillement', 'quincaillerie', 'autre'];
}

function schema_boutiques_facture_columns_ensure(PDO $pdo): void
{
    $cols = [
        'secteur' => "ALTER TABLE boutiques ADD COLUMN secteur VARCHAR(32) NOT NULL DEFAULT 'habillement' AFTER code",
        'secteur_autre' => 'ALTER TABLE boutiques ADD COLUMN secteur_autre VARCHAR(120) NULL AFTER secteur',
        'adresse_ligne1' => "ALTER TABLE boutiques ADD COLUMN adresse_ligne1 VARCHAR(200) NOT NULL DEFAULT '' AFTER secteur_autre",
        'adresse_ligne2' => "ALTER TABLE boutiques ADD COLUMN adresse_ligne2 VARCHAR(200) NOT NULL DEFAULT '' AFTER adresse_ligne1",
        'email_notif' => 'ALTER TABLE boutiques ADD COLUMN email_notif VARCHAR(190) NULL AFTER adresse_ligne2',
    ];
    foreach ($cols as $name => $sql) {
        if (!schema_btq_column_exists($pdo, 'boutiques', $name)) {
            try {
                $pdo->exec($sql);
            } catch (Throwable $e) {
            }
        }
    }
}

function boutiques_normalize_secteur(string $secteur): string
{
    $secteur = strtolower(trim($secteur));
    if (!in_array($secteur, boutiques_secteurs_allowed(), true)) {
        return 'habillement';
    }

    return $secteur;
}



function boutiques_secteur_libelle(array $boutique): string
{
    $secteur = boutiques_normalize_secteur((string)($boutique['secteur'] ?? 'habillement'));
    if ($secteur === 'quincaillerie') {
        return "Boutique de quincaillerie";
    }
    if ($secteur === 'autre') {
        $autre = trim((string)($boutique['secteur_autre'] ?? ''));
        if ($autre !== '') {
            return $autre;
        }

        return 'Boutique';
    }

    return "Boutique d'habillement";
}



function boutiques_secteur_entete(array $boutique): string
{
    return mb_strtoupper(boutiques_secteur_libelle($boutique), 'UTF-8');
}



function boutiques_facture_header_lines(PDO $pdo, ?int $boutiqueId = null): array
{
    if ($boutiqueId === null || $boutiqueId < 1) {
        if (function_exists('auth_boutique_id')) {
            $boutiqueId = auth_boutique_id();
        }
    }
    $row = null;
    if ($boutiqueId !== null && $boutiqueId > 0) {
        $row = boutiques_fetch($pdo, $boutiqueId);
    }
    if ($row === null) {
        return [
            "BOUTIQUE D'HABILLEMENT",
            defined('APP_NAME') ? (string)APP_NAME : 'BOUTIQUE',
        ];
    }

    $lines = [boutiques_secteur_entete($row)];
    $nom = trim((string)($row['nom'] ?? ''));
    if ($nom !== '') {
        $lines[] = mb_strtoupper($nom, 'UTF-8');
    }
    $a1 = trim((string)($row['adresse_ligne1'] ?? ''));
    $a2 = trim((string)($row['adresse_ligne2'] ?? ''));
    if ($a1 !== '') {
        $lines[] = $a1;
    }
    if ($a2 !== '') {
        $lines[] = $a2;
    }

    return $lines;
}

function boutiques_admin_login_from_nom(string $nom): string
{
    $nom = trim($nom);
    if ($nom === '') {
        return '';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($nom, 0, 64, 'UTF-8');
    }

    return substr($nom, 0, 64);
}



function boutiques_create(PDO $pdo, string $nom, string $code, array $facture = []): bool
{
    $nom = trim($nom);
    $code = strtolower(preg_replace('/[^a-z0-9_-]/i', '', $code));
    if ($nom === '' || strlen($code) < 2) {
        return false;
    }
    $secteur = boutiques_normalize_secteur((string)($facture['secteur'] ?? 'habillement'));
    $secteurAutre = trim((string)($facture['secteur_autre'] ?? ''));
    if ($secteur !== 'autre') {
        $secteurAutre = '';
    }
    if ($secteur === 'autre' && $secteurAutre === '') {
        return false;
    }
    $adr1 = trim((string)($facture['adresse_ligne1'] ?? ''));
    $adr2 = trim((string)($facture['adresse_ligne2'] ?? ''));
    try {
        $pdo->prepare(
            'INSERT INTO boutiques (nom, code, secteur, secteur_autre, adresse_ligne1, adresse_ligne2, actif)
             VALUES (?,?,?,?,?,?,1)'
        )->execute([$nom, $code, $secteur, $secteurAutre !== '' ? $secteurAutre : null, $adr1, $adr2]);
        $newId = (int)$pdo->lastInsertId();
        $loginDefault = boutiques_admin_login_from_nom($nom);
        if ($newId > 0 && $loginDefault !== '') {
            try {
                $newAdminPass = defined('BOUTIQUE_NEW_ADMIN_PASSWORD') && (string)BOUTIQUE_NEW_ADMIN_PASSWORD !== ''
                    ? (string)BOUTIQUE_NEW_ADMIN_PASSWORD
                    : BOUTIQUE_DEFAULT_NEW_ADMIN_PASSWORD;
                $hash = password_hash($newAdminPass, PASSWORD_DEFAULT);
                $pdo->prepare(
                    'INSERT INTO utilisateurs (boutique_id, login, mot_de_passe_hash, nom, role, point_vente_id, actif)
                     VALUES (?,?,?,?,?,NULL,1)'
                )->execute([$newId, $loginDefault, $hash, 'Administrateur', 'admin']);
            } catch (Throwable $e) {
                
            }
        }

        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function boutiques_fetch(PDO $pdo, int $id): ?array
{
    if ($id < 1) {
        return null;
    }
    try {
        $st = $pdo->prepare(
            'SELECT id, nom, code, secteur, secteur_autre, adresse_ligne1, adresse_ligne2, email_notif, actif, created_at
             FROM boutiques WHERE id = ? LIMIT 1'
        );
        $st->execute([$id]);
        $row = $st->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    } catch (Throwable $e) {
        return null;
    }
}



function boutiques_update(PDO $pdo, int $id, string $nom, string $code, array $facture = []): bool
{
    $nom = trim($nom);
    $code = strtolower(preg_replace('/[^a-z0-9_-]/i', '', trim($code)));
    if ($id < 1 || $nom === '' || strlen($code) < 2) {
        return false;
    }
    $secteur = boutiques_normalize_secteur((string)($facture['secteur'] ?? 'habillement'));
    $secteurAutre = trim((string)($facture['secteur_autre'] ?? ''));
    if ($secteur !== 'autre') {
        $secteurAutre = '';
    }
    if ($secteur === 'autre' && $secteurAutre === '') {
        return false;
    }
    $adr1 = trim((string)($facture['adresse_ligne1'] ?? ''));
    $adr2 = trim((string)($facture['adresse_ligne2'] ?? ''));
    try {
        $st = $pdo->prepare('SELECT COUNT(*) FROM boutiques WHERE code = ? AND id <> ?');
        $st->execute([$code, $id]);
        if ((int)$st->fetchColumn() > 0) {
            return false;
        }
        $pdo->prepare(
            'UPDATE boutiques SET nom = ?, code = ?, secteur = ?, secteur_autre = ?, adresse_ligne1 = ?, adresse_ligne2 = ?
             WHERE id = ?'
        )->execute([$nom, $code, $secteur, $secteurAutre !== '' ? $secteurAutre : null, $adr1, $adr2, $id]);

        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function boutiques_set_actif(PDO $pdo, int $id, bool $actif): bool
{
    if ($id < 1) {
        return false;
    }
    try {
        $pdo->prepare('UPDATE boutiques SET actif = ? WHERE id = ?')->execute([$actif ? 1 : 0, $id]);

        return true;
    } catch (Throwable $e) {
        return false;
    }
}


function boutiques_delete_cascade(PDO $pdo, int $boutiqueId): bool
{
    if ($boutiqueId < 1) {
        return false;
    }
    $totalBtq = (int)$pdo->query('SELECT COUNT(*) FROM boutiques')->fetchColumn();
    if ($totalBtq <= 1) {
        return false;
    }

    try {
        $pdo->beginTransaction();
        $bid = $boutiqueId;

        $pdo->prepare(
            'DELETE cr FROM creance_reglements cr
             INNER JOIN creances c ON c.id = cr.creance_id
             WHERE c.boutique_id = ?'
        )->execute([$bid]);
        $pdo->prepare('DELETE FROM creances WHERE boutique_id = ?')->execute([$bid]);

        $pdo->prepare(
            'DELETE vl FROM vente_lignes vl
             INNER JOIN ventes v ON v.id = vl.vente_id
             WHERE v.boutique_id = ?'
        )->execute([$bid]);
        $pdo->prepare('DELETE FROM ventes WHERE boutique_id = ?')->execute([$bid]);
        $pdo->prepare('DELETE FROM mouvements WHERE boutique_id = ?')->execute([$bid]);

        if (schema_btq_column_exists($pdo, 'depenses_jour', 'boutique_id')) {
            $pdo->prepare('DELETE FROM depenses_jour WHERE boutique_id = ?')->execute([$bid]);
        } else {
            $pdo->exec(
                'DELETE d FROM depenses_jour d
                 INNER JOIN points_vente pv ON pv.id = d.point_vente_id AND pv.boutique_id = ' . (int)$bid
            );
        }

        $pdo->prepare('DELETE FROM clotures_journalieres WHERE boutique_id = ?')->execute([$bid]);
        $pdo->prepare('DELETE FROM points_vente_machines WHERE boutique_id = ?')->execute([$bid]);

        $pdo->prepare(
            'DELETE pvs FROM points_vente_stock pvs
             INNER JOIN points_vente pv ON pv.id = pvs.point_vente_id
             WHERE pv.boutique_id = ?'
        )->execute([$bid]);

        $pdo->prepare('DELETE FROM utilisateurs WHERE boutique_id = ?')->execute([$bid]);
        $pdo->prepare('DELETE FROM points_vente WHERE boutique_id = ?')->execute([$bid]);
        $pdo->prepare('DELETE FROM produits WHERE boutique_id = ?')->execute([$bid]);
        $pdo->prepare('DELETE FROM clients WHERE boutique_id = ?')->execute([$bid]);

        if (schema_btq_table_exists($pdo, 'app_settings') && schema_btq_column_exists($pdo, 'app_settings', 'boutique_id')) {
            $pdo->prepare('DELETE FROM app_settings WHERE boutique_id = ?')->execute([$bid]);
        }

        $pdo->prepare('DELETE FROM boutiques WHERE id = ?')->execute([$bid]);
        $pdo->commit();

        return true;
    } catch (Throwable $e) {
        try {
            $pdo->rollBack();
        } catch (Throwable $e2) {
        }

        return false;
    }
}
