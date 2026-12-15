<?php
declare(strict_types=1);

function schema_mouvements_utilisateur_ensure(PDO $pdo): void
{
    $r = $pdo->query("SHOW COLUMNS FROM mouvements LIKE 'utilisateur_id'")->fetch(PDO::FETCH_ASSOC);
    if ($r !== false) {
        return;
    }
    $pdo->exec('ALTER TABLE mouvements ADD COLUMN utilisateur_id INT UNSIGNED NULL AFTER reference');
    $pdo->exec('ALTER TABLE mouvements ADD KEY ix_mouv_user (utilisateur_id)');
    try {
        $pdo->exec(
            'ALTER TABLE mouvements ADD CONSTRAINT fk_mouv_utilisateur
             FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE SET NULL'
        );
    } catch (Throwable $e) {

    }
}
