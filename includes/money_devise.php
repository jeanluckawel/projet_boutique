<?php
declare(strict_types=1);

const MONEY_DEVISE_CDF = 'CDF';
const MONEY_DEVISE_USD = 'USD';

function money_normalize_devise(?string $d): string
{
    $u = strtoupper(trim((string)$d));

    return $u === MONEY_DEVISE_USD ? MONEY_DEVISE_USD : MONEY_DEVISE_CDF;
}

function money_devise_label(string $d): string
{
    return money_normalize_devise($d) === MONEY_DEVISE_USD ? 'USD' : 'CDF';
}

function money_cdf_per_usd(PDO $pdo, int $boutiqueId): float
{
    static $cache = [];
    if (isset($cache[$boutiqueId])) {
        return $cache[$boutiqueId];
    }
    $v = 2850.0;
    try {
        if (function_exists('schema_btq_column_exists') && schema_btq_column_exists($pdo, 'app_settings', 'boutique_id')) {
            $st = $pdo->prepare('SELECT setting_value FROM app_settings WHERE boutique_id = ? AND setting_key = ? LIMIT 1');
            $st->execute([$boutiqueId, 'taux_cdf_par_usd']);
            $row = $st->fetchColumn();
            if ($row !== false && $row !== null && trim((string)$row) !== '') {
                $v = max(0.0001, (float)str_replace(',', '.', preg_replace('/\s+/', '', (string)$row)));
            }
        }
    } catch (Throwable $e) {
    }
    $cache[$boutiqueId] = $v;

    return $v;
}

function money_convert_amount(float $amount, string $from, string $to, float $cdfPerUsd): float
{
    $from = money_normalize_devise($from);
    $to = money_normalize_devise($to);
    if ($from === $to) {
        return round($amount, 2);
    }
    if ($from === MONEY_DEVISE_USD && $to === MONEY_DEVISE_CDF) {
        return round($amount * $cdfPerUsd, 2);
    }
    if ($from === MONEY_DEVISE_CDF && $to === MONEY_DEVISE_USD) {
        return round($amount / $cdfPerUsd, 2);
    }

    return round($amount, 2);
}

function money_cart_devise_panier_homogene(array $cart): ?string
{
    if ($cart === []) {
        return null;
    }
    $dev = null;
    foreach ($cart as $line) {
        $d = money_normalize_devise(isset($line['devise']) ? (string)$line['devise'] : MONEY_DEVISE_CDF);
        if ($dev === null) {
            $dev = $d;
        } elseif ($dev !== $d) {
            return null;
        }
    }

    return $dev;
}

function money_cart_totaux_par_devise(array $cart): array
{
    $cdf = 0.0;
    $usd = 0.0;
    foreach ($cart as $line) {
        $d = money_normalize_devise(isset($line['devise']) ? (string)$line['devise'] : MONEY_DEVISE_CDF);
        $pt = (float)($line['pt'] ?? 0);
        if ($d === MONEY_DEVISE_USD) {
            $usd += $pt;
        } else {
            $cdf += $pt;
        }
    }

    return [
        MONEY_DEVISE_CDF => round($cdf, 2),
        MONEY_DEVISE_USD => round($usd, 2),
    ];
}

function money_cart_total_en_devise(array $cart, string $targetDevise, float $cdfPerUsd): float
{
    $targetDevise = money_normalize_devise($targetDevise);
    $sum = 0.0;
    foreach ($cart as $line) {
        $lineDev = money_normalize_devise(isset($line['devise']) ? (string)$line['devise'] : MONEY_DEVISE_CDF);
        $pt = (float)($line['pt'] ?? 0);
        $sum += money_convert_amount($pt, $lineDev, $targetDevise, $cdfPerUsd);
    }

    return round($sum, 2);
}
