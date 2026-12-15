<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login();

header('Content-Type: application/json; charset=utf-8');

$raw = trim((string)($_GET['phone'] ?? ''));
if ($raw === '') {
    echo json_encode(['ok' => false], JSON_THROW_ON_ERROR);
    exit;
}

$pdo = db();
$bid = auth_boutique_id();
if ($bid === null || $bid < 1) {
    echo json_encode(['ok' => false], JSON_THROW_ON_ERROR);
    exit;
}

$pvId = (int)(pv_current_id() ?? 0);
if ($pvId < 1) {
    echo json_encode(['ok' => false, 'error' => 'point_vente_requis'], JSON_THROW_ON_ERROR);
    exit;
}

$sql = 'SELECT id, nom, telephone, COALESCE(points_fidelite, 0) AS points_fidelite
        FROM clients
        WHERE boutique_id = ?
          AND point_vente_id = ?
          AND (telephone = ? OR telephone LIKE ?)
        ORDER BY (telephone = ?) DESC
        LIMIT 1';
$st = $pdo->prepare($sql);
$st->execute([$bid, $pvId, $raw, '%' . $raw . '%', $raw]);
$row = $st->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    echo json_encode(['ok' => false], JSON_THROW_ON_ERROR);
    exit;
}

echo json_encode(
    [
        'ok' => true,
        'client' => [
            'id' => (int)$row['id'],
            'nom' => (string)$row['nom'],
            'telephone' => (string)$row['telephone'],
            'points_fidelite' => (int)$row['points_fidelite'],
        ],
    ],
    JSON_THROW_ON_ERROR
);
