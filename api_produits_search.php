<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

if (auth_user() === null) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'auth' => false, 'items' => [], 'error' => 'Connexion requise']);
    exit;
}

auth_require_active_boutique();

$pv = pv_load(db());
if (!$pv) {
    if (function_exists('auth_sync_point_for_vendeur')) {
        auth_sync_point_for_vendeur();
    }
    $pv = pv_load(db());
}
if (!$pv) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'items' => [], 'error' => 'Point de vente manquant']);
    exit;
}

$q = trim((string)($_GET['q'] ?? ''));
if (strlen($q) < 2) {
    echo json_encode(['ok' => true, 'items' => []]);
    exit;
}

$pdo = db();
$bid = auth_boutique_id();
if ($bid === null || $bid < 1) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'auth' => false, 'items' => []]);
    exit;
}
$pvId = (int)pv_current_id();
$like = '%' . $q . '%';

$st = $pdo->prepare(
    'SELECT p.id, p.code, p.nom, p.taille, p.couleur, p.prix_unitaire, COALESCE(p.prix_devise, \'CDF\') AS prix_devise, COALESCE(s.quantite,0) AS stock_actuel
     FROM produits p
     LEFT JOIN points_vente_stock s ON s.produit_id = p.id AND s.point_vente_id = ?
     WHERE p.boutique_id = ? AND p.point_vente_id = ? AND (LOWER(p.nom) LIKE LOWER(?) OR LOWER(p.code) LIKE LOWER(?)
        OR LOWER(p.taille) LIKE LOWER(?) OR LOWER(p.couleur) LIKE LOWER(?))
     ORDER BY p.nom LIMIT 50'
);
$st->execute([$pvId, $bid, $pvId, $like, $like, $like, $like]);
$items = $st->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['ok' => true, 'items' => $items]);
