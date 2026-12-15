<?php
declare(strict_types=1);

function notifications_create(
    PDO $pdo,
    int $boutiqueId,
    string $type,
    string $titre,
    string $message = '',
    ?int $produitId = null,
    ?int $pointVenteId = null,
    ?int $utilisateurId = null,
    ?int $quantite = null
): bool {
    if ($boutiqueId < 1 || trim($titre) === '') {
        return false;
    }
    try {
        $st = $pdo->prepare(
            'INSERT INTO notifications_admin
                (boutique_id, type, titre, message, lu, produit_id, point_vente_id, utilisateur_id, quantite)
             VALUES (?,?,?,?,0,?,?,?,?)'
        );
        $st->execute([
            $boutiqueId,
            mb_substr($type, 0, 40, 'UTF-8'),
            mb_substr(trim($titre), 0, 200, 'UTF-8'),
            mb_substr(trim($message), 0, 500, 'UTF-8'),
            $produitId,
            $pointVenteId,
            $utilisateurId,
            $quantite,
        ]);

        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function notifications_unread_count(PDO $pdo, int $boutiqueId): int
{
    if ($boutiqueId < 1) {
        return 0;
    }
    try {
        $st = $pdo->prepare('SELECT COUNT(*) FROM notifications_admin WHERE boutique_id = ? AND lu = 0');
        $st->execute([$boutiqueId]);

        return (int)$st->fetchColumn();
    } catch (Throwable $e) {
        return 0;
    }
}



function notifications_list_recent(PDO $pdo, int $boutiqueId, int $limit = 20): array
{
    if ($boutiqueId < 1) {
        return [];
    }
    $limit = max(1, min(50, $limit));
    try {
        $st = $pdo->prepare(
            'SELECT n.*,
                    u.nom AS utilisateur_nom,
                    pv.nom AS point_nom,
                    pv.code AS point_code,
                    p.code AS produit_code,
                    p.nom AS produit_nom
             FROM notifications_admin n
             LEFT JOIN utilisateurs u ON u.id = n.utilisateur_id AND u.boutique_id = n.boutique_id
             LEFT JOIN points_vente pv ON pv.id = n.point_vente_id AND pv.boutique_id = n.boutique_id
             LEFT JOIN produits p ON p.id = n.produit_id AND p.boutique_id = n.boutique_id
             WHERE n.boutique_id = ?
             ORDER BY n.lu ASC, n.created_at DESC
             LIMIT ' . $limit
        );
        $st->execute([$boutiqueId]);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($rows as &$row) {
            if (isset($row['titre'])) {
                $row['titre'] = notifications_fix_accents((string)$row['titre']);
            }
            if (isset($row['message'])) {
                $row['message'] = notifications_fix_accents((string)$row['message']);
            }
        }
        unset($row);

        return $rows;
    } catch (Throwable $e) {
        return [];
    }
}

function notifications_mark_read(PDO $pdo, int $boutiqueId, int $id): bool
{
    if ($boutiqueId < 1 || $id < 1) {
        return false;
    }
    try {
        $st = $pdo->prepare('UPDATE notifications_admin SET lu = 1 WHERE id = ? AND boutique_id = ?');
        $st->execute([$id, $boutiqueId]);

        return $st->rowCount() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function notifications_mark_all_read(PDO $pdo, int $boutiqueId): bool
{
    if ($boutiqueId < 1) {
        return false;
    }
    try {
        $st = $pdo->prepare('UPDATE notifications_admin SET lu = 1 WHERE boutique_id = ? AND lu = 0');
        $st->execute([$boutiqueId]);

        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function notifications_delete(PDO $pdo, int $boutiqueId, int $id): bool
{
    if ($boutiqueId < 1 || $id < 1) {
        return false;
    }
    try {
        $st = $pdo->prepare('DELETE FROM notifications_admin WHERE id = ? AND boutique_id = ?');
        $st->execute([$id, $boutiqueId]);

        return $st->rowCount() > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function notifications_clear_all(PDO $pdo, int $boutiqueId): bool
{
    if ($boutiqueId < 1) {
        return false;
    }
    try {
        $st = $pdo->prepare('DELETE FROM notifications_admin WHERE boutique_id = ?');
        $st->execute([$boutiqueId]);

        return true;
    } catch (Throwable $e) {
        return false;
    }
}

function notifications_fix_accents(string $text): string
{
    if ($text === '' || !str_contains($text, '??')) {
        return $text;
    }

    $map = [
        'Entr??e' => 'Entrée',
        'entr??e' => 'entrée',
        'ajout??' => 'ajouté',
        'unit??' => 'unité',
        'marqu??es' => 'marquées',
        'effac??es' => 'effacées',
        'enregistr??' => 'enregistré',
        'cl??tur' => 'clôtur',
        'd??j??' => 'déjà',
        ' ??? ' => ' — ',
        ' ?? ' => ' · ',
    ];

    return strtr($text, $map);
}

function notifications_repair_accents(PDO $pdo): void
{
    try {
        $st = $pdo->query(
            "SELECT id, titre, message
             FROM notifications_admin
             WHERE titre LIKE '%??%' OR message LIKE '%??%'"
        );
        $rows = $st ? $st->fetchAll(PDO::FETCH_ASSOC) : [];
        if ($rows === []) {
            return;
        }
        $up = $pdo->prepare('UPDATE notifications_admin SET titre = ?, message = ? WHERE id = ?');
        foreach ($rows as $row) {
            $titre = notifications_fix_accents((string)$row['titre']);
            $message = notifications_fix_accents((string)$row['message']);
            if ($titre === (string)$row['titre'] && $message === (string)$row['message']) {
                continue;
            }
            $up->execute([$titre, $message, (int)$row['id']]);
        }
    } catch (Throwable $e) {
    }
}

function notifications_notify_stock_entree(
    PDO $pdo,
    int $boutiqueId,
    int $produitId,
    int $pointVenteId,
    int $quantite,
    string $produitLabel,
    string $pointLabel,
    ?int $utilisateurId = null,
    string $vendeurNom = ''
): void {
    $qui = $vendeurNom !== '' ? $vendeurNom : 'Un vendeur';
    $titre = 'Entrée stock · ' . $produitLabel;
    $message = $qui . ' a ajouté ' . $quantite . ' unité(s) sur ' . $pointLabel . '.';
    notifications_create(
        $pdo,
        $boutiqueId,
        'stock_entree',
        $titre,
        $message,
        $produitId,
        $pointVenteId,
        $utilisateurId,
        $quantite
    );
}
