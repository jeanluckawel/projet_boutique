<?php
declare(strict_types=1);



function facture_qr_payload(array $vente): string
{
    $num = trim((string)($vente['numero_facture'] ?? ''));
    $id = (int)($vente['id'] ?? 0);
    $total = number_format((float)($vente['montant_total'] ?? 0), 2, '.', '');
    $devise = trim((string)($vente['devise'] ?? 'CDF'));
    $date = '';
    if (!empty($vente['date_vente'])) {
        $ts = strtotime((string)$vente['date_vente']);
        $date = $ts ? date('Y-m-d H:i', $ts) : (string)$vente['date_vente'];
    }
    $app = defined('APP_NAME') ? (string)APP_NAME : 'Boutique';

    return $app
        . "\nFacture: " . ($num !== '' ? $num : ('#' . $id))
        . "\nTotal: " . $total . ' ' . $devise
        . ($date !== '' ? "\nDate: " . $date : '');
}



function facture_qr_img_url(string $payload, int $size = 110): string
{
    $size = max(80, min(300, $size));

    return 'https://api.qrserver.com/v1/create-qr-code/?' . http_build_query([
        'size' => $size . 'x' . $size,
        'margin' => 0,
        'data' => $payload,
    ]);
}



function facture_qr_escpos(string $payload, int $moduleSize = 4): string
{
    $payload = substr($payload, 0, 200);
    if ($payload === '') {
        return '';
    }
    $moduleSize = max(3, min(8, $moduleSize));
    $GS = "\x1D";
    $len = strlen($payload) + 3;
    $pL = $len & 0xFF;
    $pH = ($len >> 8) & 0xFF;


    return $GS . "(k\x04\x00\x31\x41\x32\x00"
        . $GS . "(k\x03\x00\x31\x43" . chr($moduleSize)
        . $GS . "(k\x03\x00\x31\x45\x31"
        . $GS . '(k' . chr($pL) . chr($pH) . "\x31\x50\x30" . $payload
        . $GS . "(k\x03\x00\x31\x51\x30";
}
