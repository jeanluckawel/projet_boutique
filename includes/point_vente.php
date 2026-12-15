<?php
declare(strict_types=1);

const PV_SESSION_KEY = 'point_vente_id';

function pv_current_id(): ?int
{
    $v = $_SESSION[PV_SESSION_KEY] ?? null;
    if ($v === null || $v === '') {
        return null;
    }
    $id = (int)$v;
    return $id > 0 ? $id : null;
}

function pv_set(int $id): void
{
    $_SESSION[PV_SESSION_KEY] = $id;
    unset($_SESSION['cart']);
}

function pv_clear(): void
{
    unset($_SESSION[PV_SESSION_KEY]);
    unset($_SESSION['cart']);
}

function pv_init_auto(PDO $pdo): void
{
    if (!empty($_SESSION[PV_SESSION_KEY])) {
        return;
    }
    $bid = function_exists('auth_boutique_id') ? auth_boutique_id() : null;
    if ($bid === null || $bid < 1) {
        return;
    }
    try {
        $st = $pdo->prepare('SELECT COUNT(*) FROM points_vente WHERE actif = 1 AND boutique_id = ?');
        $st->execute([$bid]);
        $n = (int)$st->fetchColumn();
        if ($n === 1) {
            $st2 = $pdo->prepare('SELECT id FROM points_vente WHERE actif = 1 AND boutique_id = ? LIMIT 1');
            $st2->execute([$bid]);
            $id = (int)$st2->fetchColumn();
            if ($id > 0) {
                $_SESSION[PV_SESSION_KEY] = $id;
            }
        }
    } catch (Throwable $e) {

    }
}

function pv_load(PDO $pdo, ?int $id = null): ?array
{
    $id = $id ?? pv_current_id();
    if (!$id) {
        return null;
    }
    $bid = auth_boutique_id();
    if ($bid === null || $bid < 1) {
        return null;
    }
    $st = $pdo->prepare('SELECT * FROM points_vente WHERE id = ? AND actif = 1 AND boutique_id = ?');
    $st->execute([$id, $bid]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function pv_require(): void
{
    $pdo = db();
    $pv = pv_load($pdo);
    if ($pv) {
        return;
    }

    if (function_exists('auth_is_vendeur') && auth_is_vendeur()) {
        if (function_exists('auth_sync_point_for_vendeur')) {
            auth_sync_point_for_vendeur();
        }
        $pv = pv_load($pdo);
        if ($pv) {
            return;
        }
        $u = function_exists('auth_user') ? auth_user() : null;
        $bid = function_exists('auth_boutique_id') ? auth_boutique_id() : null;
        $pid = (int)($u['point_vente_id'] ?? 0);
        if ($pid < 1 && $bid !== null && $bid > 0 && function_exists('machine_point_vente_id')) {
            try {
                $pid = (int)(machine_point_vente_id($pdo, $bid) ?? 0);
            } catch (Throwable $e) {
                $pid = 0;
            }
        }
        if ($pid > 0) {
            pv_set($pid);
            $pv = pv_load($pdo);
            if ($pv) {
                if (defined('AUTH_SESSION_KEY') && is_array($_SESSION[AUTH_SESSION_KEY] ?? null)) {
                    $_SESSION[AUTH_SESSION_KEY]['point_vente_id'] = $pid;
                }
                return;
            }
        }
        set_flash('err', 'Point de vente introuvable ou inactif pour ce compte vendeur. Contactez l’administrateur.');
        $login = function_exists('auth_login_url') ? auth_login_url() : 'login.php';
        if (function_exists('auth_logout')) {
            auth_logout();
        }
        pv_clear();
        redirect($login);
    }

    set_flash('err', 'Choisissez un point de vente actif.');
    $choix = (function_exists('auth_is_admin_area') && auth_is_admin_area()) ? '../choix_point.php' : 'choix_point.php';
    redirect($choix);
}

function pv_list_actifs_for_boutique(PDO $pdo, int $boutiqueId): array
{
    if ($boutiqueId < 1) {
        return [];
    }
    $st = $pdo->prepare('SELECT * FROM points_vente WHERE actif = 1 AND boutique_id = ? ORDER BY nom');
    $st->execute([$boutiqueId]);

    return $st->fetchAll(PDO::FETCH_ASSOC);
}

function pv_list_actifs(PDO $pdo): array
{
    $bid = auth_boutique_id();
    if ($bid === null || $bid < 1) {
        return [];
    }

    return pv_list_actifs_for_boutique($pdo, $bid);
}

function stock_quantite(PDO $pdo, int $pointVenteId, int $produitId): int
{
    $st = $pdo->prepare('SELECT quantite FROM points_vente_stock WHERE point_vente_id = ? AND produit_id = ?');
    $st->execute([$pointVenteId, $produitId]);
    $v = $st->fetchColumn();
    return $v !== false ? (int)$v : 0;
}

function stock_entrer(PDO $pdo, int $pointVenteId, int $produitId, int $qte): void
{
    if ($qte <= 0) {
        return;
    }
    $pdo->prepare(
        'INSERT INTO points_vente_stock (point_vente_id, produit_id, quantite) VALUES (?,?,?)
         ON DUPLICATE KEY UPDATE quantite = quantite + VALUES(quantite)'
    )->execute([$pointVenteId, $produitId, $qte]);
    sync_produit_totaux($pdo, $produitId);
}

function stock_sortir(PDO $pdo, int $pointVenteId, int $produitId, int $qte): bool
{
    if ($qte <= 0) {
        return true;
    }
    $st = $pdo->prepare(
        'UPDATE points_vente_stock SET quantite = quantite - ? WHERE point_vente_id = ? AND produit_id = ? AND quantite >= ?'
    );
    $st->execute([$qte, $pointVenteId, $produitId, $qte]);
    if ($st->rowCount() === 0) {
        return false;
    }
    sync_produit_totaux($pdo, $produitId);
    return true;
}

function stock_definir_point(PDO $pdo, int $pointVenteId, int $produitId, int $quantite): void
{
    $quantite = max(0, $quantite);
    if ($quantite === 0) {
        $pdo->prepare('DELETE FROM points_vente_stock WHERE point_vente_id = ? AND produit_id = ?')
            ->execute([$pointVenteId, $produitId]);
    } else {
        $pdo->prepare(
            'INSERT INTO points_vente_stock (point_vente_id, produit_id, quantite) VALUES (?,?,?)
             ON DUPLICATE KEY UPDATE quantite = VALUES(quantite)'
        )->execute([$pointVenteId, $produitId, $quantite]);
    }
    sync_produit_totaux($pdo, $produitId);
}

function sync_produit_totaux(PDO $pdo, int $produitId): void
{
    $stBid = $pdo->prepare('SELECT boutique_id FROM produits WHERE id = ?');
    $stBid->execute([$produitId]);
    $bid = (int)$stBid->fetchColumn();
    if ($bid < 1) {
        return;
    }
    $st = $pdo->prepare(
        'SELECT COALESCE(SUM(pvs.quantite),0) FROM points_vente_stock pvs
         INNER JOIN points_vente pv ON pv.id = pvs.point_vente_id
         WHERE pvs.produit_id = ? AND pv.boutique_id = ?'
    );
    $st->execute([$produitId, $bid]);
    $sum = (int)$st->fetchColumn();
    $pdo->prepare('UPDATE produits SET stock_actuel = ? WHERE id = ? AND boutique_id = ?')->execute([$sum, $produitId, $bid]);
}
