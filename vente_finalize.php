<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

require_login();

if (auth_is_superadmin()) {
    redirect('admin/boutiques.php');
}

pv_require();

$pvId = pv_current_id();
if (!$pvId) {
    set_flash('err', 'Aucun point de vente sélectionné.');
    redirect('choix_point.php?redirect=vente.php');
}

$pdo = db();
$bid = auth_boutique_id();
if ($bid === null || $bid < 1) {
    set_flash('err', 'Session invalide. Reconnectez-vous.');
    redirect('login.php');
}
$pv = pv_load($pdo, $pvId);
if (!$pv) {
    pv_clear();
    set_flash('err', 'Point de vente invalide.');
    redirect(auth_is_vendeur() ? 'vente.php' : 'choix_point.php');
}
if (function_exists('day_is_closed_for_point') && day_is_closed_for_point($pdo, (int)$pvId)) {
    set_flash('err', 'Journée déjà clôturée pour ce point de vente. Vente bloquée.');
    redirect('vente.php');
}

$cart = $_SESSION['cart'] ?? [];
if (!is_array($cart) || $cart === []) {
    set_flash('err', 'Panier vide.');
    redirect('vente.php');
}

$devise = money_normalize_devise((string)($_POST['devise'] ?? 'CDF'));
$mode = $_POST['mode_paiement'] ?? 'Cash';
if (!in_array($mode, ['Cash', 'Crédit'], true)) {
    $mode = 'Cash';
}
$clientId = (int)($_POST['client_id'] ?? 0);
$nomLibre = trim((string)($_POST['client_nom'] ?? ''));
$telLibre = trim((string)($_POST['client_telephone'] ?? ''));

if ($mode === 'Crédit' && $clientId < 1) {
    set_flash('err', 'Pour une vente à crédit, le client doit être enregistré (reconnaître son numéro).');
    redirect('vente.php');
}

$clientNom = '';
if ($clientId > 0) {
    $st = $pdo->prepare('SELECT nom FROM clients WHERE id = ? AND point_vente_id = ? AND boutique_id = ?');
    $st->execute([$clientId, (int)$pvId, $bid]);
    $row = $st->fetch();
    if (!$row) {
        set_flash('err', 'Client introuvable pour ce point de vente.');
        redirect('vente.php');
    }
    $clientNom = (string)$row['nom'];
} else {
    $parts = [];
    if ($nomLibre !== '') {
        $parts[] = $nomLibre;
    }
    if ($telLibre !== '') {
        $parts[] = $telLibre;
    }
    $clientNom = $parts !== [] ? implode(' · ', $parts) : '';
}

try {
    $pdo->beginTransaction();

    foreach ($cart as $line) {
        $pid = (int)$line['produit_id'];
        $qte = (int)$line['qte'];
        $st = $pdo->prepare(
            'SELECT s.quantite
             FROM points_vente_stock s
             INNER JOIN produits p ON p.id = s.produit_id AND p.boutique_id = ? AND p.point_vente_id = ?
             WHERE s.point_vente_id = ? AND s.produit_id = ?
             FOR UPDATE'
        );
        $st->execute([$bid, $pvId, $pvId, $pid]);
        $row = $st->fetch();
        $dispo = $row ? (int)$row['quantite'] : 0;
        if ($dispo < $qte) {
            $pdo->rollBack();
            set_flash('err', 'Stock insuffisant pour un ou plusieurs articles sur ce point de vente.');
            redirect('vente.php');
        }
    }

    $cdfPerUsd = money_cdf_per_usd($pdo, $bid);
    $montantTotal = money_cart_total_en_devise($cart, $devise, $cdfPerUsd);

    $st = $pdo->prepare(
        'INSERT INTO ventes (boutique_id, date_vente, numero_facture, point_vente_id, client_id, client_nom, devise, mode_paiement, montant_total)
         VALUES (?, NOW(), NULL, ?, ?, ?, ?, ?, ?)'
    );
    $cid = $clientId > 0 ? $clientId : null;
    $st->execute([$bid, $pvId, $cid, $clientNom, $devise, $mode, $montantTotal]);
    $venteId = (int)$pdo->lastInsertId();

    $codePv = strtoupper(preg_replace('/[^A-Z0-9]/i', '', (string)$pv['code']) ?: 'PV');
    $num = 'FAC-' . $codePv . '-' . str_pad((string)$venteId, 6, '0', STR_PAD_LEFT);
    $pdo->prepare('UPDATE ventes SET numero_facture = ? WHERE id = ? AND boutique_id = ?')->execute([$num, $venteId, $bid]);

    $stLine = $pdo->prepare(
        'INSERT INTO vente_lignes (vente_id, produit_id, designation, quantite, prix_unitaire, sous_total, devise)
         VALUES (?,?,?,?,?,?,?)'
    );
    $stMouv = $pdo->prepare(
        'INSERT INTO mouvements (boutique_id, produit_id, point_vente_id, quantite, type_mouvement, reference) VALUES (?,?,?,?,?,?)'
    );

    foreach ($cart as $line) {
        $pid = (int)$line['produit_id'];
        $qte = (int)$line['qte'];
        $lineDev = money_normalize_devise(isset($line['devise']) ? (string)$line['devise'] : MONEY_DEVISE_CDF);
        $stLine->execute([
            $venteId,
            $pid,
            $line['designation'],
            $qte,
            $line['pu'],
            $line['pt'],
            $lineDev,
        ]);
        if (!stock_sortir($pdo, $pvId, $pid, $qte)) {
            $pdo->rollBack();
            set_flash('err', 'Erreur de déstockage.');
            redirect('vente.php');
        }
        $stMouv->execute([$bid, $pid, $pvId, $qte, 'Sortie', $num]);
    }

    if ($mode === 'Crédit') {
        $pdo->prepare(
            'INSERT INTO creances (boutique_id, client_id, vente_id, num_facture, montant_du, montant_paye, solde_restant)
             VALUES (?,?,?,?,?,?,?)'
        )->execute([$bid, $clientId, $venteId, $num, $montantTotal, 0, $montantTotal]);
    }

    $pdo->commit();
    $_SESSION['cart'] = [];
    $_SESSION['last_vente_id'] = $venteId;
    $_SESSION['vente_reset_ui'] = 1;

    require_once __DIR__ . '/includes/thermal_print.php';
    $stV = $pdo->prepare(
        'SELECT v.*, pv.nom AS point_nom, pv.code AS point_code
         FROM ventes v
         LEFT JOIN points_vente pv ON pv.id = v.point_vente_id AND pv.boutique_id = v.boutique_id
         WHERE v.id = ? AND v.boutique_id = ?'
    );
    $stV->execute([$venteId, $bid]);
    $venteRow = $stV->fetch(PDO::FETCH_ASSOC) ?: [];
    $stL = $pdo->prepare(
        'SELECT designation, quantite, prix_unitaire, sous_total, COALESCE(devise,\'CDF\') AS devise
         FROM vente_lignes WHERE vente_id = ? ORDER BY id'
    );
    $stL->execute([$venteId]);
    $lignesPrint = $stL->fetchAll(PDO::FETCH_ASSOC);

    $printed = false;
    if ($venteRow !== []) {
        try {
            $printed = thermal_print_vente($venteRow, $lignesPrint);
        } catch (Throwable $e) {
            $printed = false;
        }
    }

    if ($printed) {
        redirect('vente.php?fresh=1');
    }

    redirect('ticket.php?id=' . $venteId . '&ticket=1&autoprint=1');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('err', 'Erreur : ' . $e->getMessage());
    redirect('vente.php');
}
