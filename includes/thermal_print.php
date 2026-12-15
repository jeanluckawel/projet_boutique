<?php
declare(strict_types=1);




function thermal_printer_name(): string
{
    if (defined('THERMAL_PRINTER_NAME') && trim((string)THERMAL_PRINTER_NAME) !== '') {
        return trim((string)THERMAL_PRINTER_NAME);
    }
    return '';
}

function thermal_silent_enabled(): bool
{
    if (defined('THERMAL_SILENT_PRINT') && !THERMAL_SILENT_PRINT) {
        return false;
    }
    return strtoupper(substr(PHP_OS, 0, 3)) === 'WIN';
}

function thermal_escpos_text(string $s): string
{
    $s = str_replace(["\r\n", "\r"], "\n", $s);

    $map = [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'ò' => 'o', 'ô' => 'o', 'ö' => 'o',
        'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n',
        'À' => 'A', 'Â' => 'A', 'Ä' => 'A',
        'È' => 'E', 'É' => 'E', 'Ê' => 'E',
        'Ù' => 'U', 'Û' => 'U',
        'Ç' => 'C', 'œ' => 'oe', 'Œ' => 'OE',
        '’' => "'", '‘' => "'", '“' => '"', '”' => '"',
        '–' => '-', '—' => '-', '…' => '...',
    ];
    $s = strtr($s, $map);
    $out = @iconv('UTF-8', 'CP437//TRANSLIT//IGNORE', $s);
    if ($out === false || $out === '') {
        $out = preg_replace('/[^\x20-\x7E\n\t]/', '?', $s) ?? $s;
    }
    return $out;
}

function thermal_wrap_line(string $line, int $width = 32): array
{
    $line = trim($line);
    if ($line === '') {
        return [''];
    }
    $rows = [];
    while (strlen($line) > $width) {
        $chunk = substr($line, 0, $width);
        $break = strrpos($chunk, ' ');
        if ($break !== false && $break > 8) {
            $rows[] = substr($line, 0, $break);
            $line = ltrim(substr($line, $break + 1));
        } else {
            $rows[] = $chunk;
            $line = substr($line, $width);
        }
    }
    $rows[] = $line;
    return $rows;
}

function thermal_escpos_shop_header(string $title, int $w = 32, ?int $boutiqueId = null): string
{
    $ESC = "\x1B";
    $sep = str_repeat('-', $w);
    $buf = '';
    $buf .= $ESC . '@';
    $buf .= $ESC . 'a' . "\x01";

    $headerLines = [];
    try {
        if (function_exists('boutiques_facture_header_lines')) {
            $headerLines = boutiques_facture_header_lines(db(), $boutiqueId);
        }
    } catch (Throwable $e) {
        $headerLines = [];
    }
    if ($headerLines === []) {
        $headerLines = ["BOUTIQUE D'HABILLEMENT", defined('APP_NAME') ? (string)APP_NAME : 'BOUTIQUE'];
    }

    foreach (array_merge($headerLines, [$sep, $title, $sep]) as $line) {
        $buf .= thermal_escpos_text((string)$line) . "\n";
    }
    $buf .= $ESC . 'a' . "\x00";
    return $buf;
}

function thermal_escpos_lines(array $lines, int $w = 32): string
{
    $buf = '';
    foreach ($lines as $line) {
        foreach (thermal_wrap_line((string)$line, $w) as $row) {
            $buf .= thermal_escpos_text($row) . "\n";
        }
    }
    return $buf;
}


function thermal_line_lr(string $left, string $right, int $w = 32): string
{
    $left = trim($left);
    $right = trim($right);

    $l = thermal_escpos_text($left);
    $r = thermal_escpos_text($right);
    $maxRight = (int)min($w, max(8, (int)floor($w * 0.55)));
    if (strlen($r) > $maxRight) {
        $r = substr($r, -$maxRight);
    }
    $space = $w - strlen($l) - strlen($r);
    if ($space < 1) {
        $keep = $w - strlen($r) - 1;
        if ($keep < 4) {
            $keep = 4;
            $r = substr($r, -($w - $keep - 1));
        }
        $l = substr($l, 0, max(0, $keep));
        $space = $w - strlen($l) - strlen($r);
        if ($space < 1) {
            $space = 1;
            $l = substr($l, 0, $w - strlen($r) - 1);
        }
    }

    return $l . str_repeat(' ', $space) . $r;
}

function thermal_money_compact(float $amount): string
{
    return number_format($amount, 2, ',', '');
}



function thermal_cols_desig_qte_pu_pt(string $desig, string $qte, string $pu, string $pt, int $w = 32): string
{
    $wDes = 10;
    $wQt = 3;
    $wPu = 8;
    $wPt = 8;
    if ($w > 32) {
        $extra = $w - 32;
        $wDes += $extra;
    }

    $d = thermal_escpos_text(trim($desig));
    $q = thermal_escpos_text(trim($qte));
    $p = thermal_escpos_text(trim($pu));
    $t = thermal_escpos_text(trim($pt));

    if (strlen($d) > $wDes) {
        $d = substr($d, 0, $wDes);
    } else {
        $d = str_pad($d, $wDes, ' ', STR_PAD_RIGHT);
    }
    if (strlen($q) > $wQt) {
        $q = substr($q, -$wQt);
    } else {
        $q = str_pad($q, $wQt, ' ', STR_PAD_LEFT);
    }
    if (strlen($p) > $wPu) {
        $p = substr($p, -$wPu);
    } else {
        $p = str_pad($p, $wPu, ' ', STR_PAD_LEFT);
    }
    if (strlen($t) > $wPt) {
        $t = substr($t, -$wPt);
    } else {
        $t = str_pad($t, $wPt, ' ', STR_PAD_LEFT);
    }

    return $d . ' ' . $q . ' ' . $p . ' ' . $t;
}


function thermal_cols_header(int $w = 32): string
{
    return thermal_cols_desig_qte_pu_pt('DESIG', 'QT', 'PU', 'PT', $w);
}



function thermal_article_line(string $designation, int $qte, float $pu, float $pt, int $w = 32): string
{
    return thermal_cols_desig_qte_pu_pt(
        $designation,
        (string)$qte,
        thermal_money_compact($pu),
        thermal_money_compact($pt),
        $w
    );
}

function thermal_escpos_footer(): string
{
    $GS = "\x1D";
    return "\n\n\n" . $GS . 'V' . "\x00";
}



function thermal_build_escpos(array $vente, array $lignes): string
{
    $w = 32;
    $sep = str_repeat('-', $w);
    $ESC = "\x1B";
    $devise = (string)($vente['devise'] ?? 'CDF');
    $clientNom = trim((string)($vente['client_nom'] ?? ''));
    if ($clientNom === '') {
        $clientNom = '-';
    }
    $date = '';
    if (!empty($vente['date_vente'])) {
        $ts = strtotime((string)$vente['date_vente']);
        $date = $ts ? date('d/m/Y H:i', $ts) : (string)$vente['date_vente'];
    }

    $bidHdr = isset($vente['boutique_id']) ? (int)$vente['boutique_id'] : null;
    $buf = thermal_escpos_shop_header('TICKET DE CAISSE', $w, $bidHdr > 0 ? $bidHdr : null);

    $meta = [
        'Facture N : ' . (string)($vente['numero_facture'] ?? ''),
        $date,
    ];
    if (!empty($vente['point_nom'])) {
        $pn = (string)$vente['point_nom'];
        if (!empty($vente['point_code'])) {
            $pn .= ' (' . (string)$vente['point_code'] . ')';
        }
        $meta[] = $pn;
    }
    $meta[] = 'Client : ' . $clientNom;
    $meta[] = 'Mode : ' . (string)($vente['mode_paiement'] ?? '');
    $meta[] = 'Devise : ' . $devise;
    $meta[] = $sep;
    $buf .= thermal_escpos_lines($meta, $w);

    $buf .= thermal_cols_header($w) . "\n";
    $buf .= thermal_escpos_text($sep) . "\n";

    if ($lignes === []) {
        $buf .= thermal_escpos_text('Aucune ligne') . "\n";
    } else {
        foreach ($lignes as $L) {
            $buf .= thermal_article_line(
                (string)($L['designation'] ?? ''),
                (int)($L['quantite'] ?? 0),
                (float)($L['prix_unitaire'] ?? 0),
                (float)($L['sous_total'] ?? 0),
                $w
            ) . "\n";
        }
    }

    $totalAmt = thermal_money_compact((float)($vente['montant_total'] ?? 0)) . ' ' . $devise;
    $mode = (string)($vente['mode_paiement'] ?? '');
    $foot = $mode === 'Crédit' ? 'A CREDIT - montant du' : 'Vente au comptant - paye';

    $buf .= thermal_escpos_text($sep) . "\n";
    $buf .= $ESC . 'E' . "\x01";
    $buf .= thermal_line_lr('TOTAL', $totalAmt, $w) . "\n";
    $buf .= $ESC . 'E' . "\x00";
    $buf .= thermal_escpos_text($sep) . "\n";
    $buf .= thermal_escpos_lines([$foot, 'Merci de votre visite !'], $w);

    require_once __DIR__ . '/facture_qr.php';
    $qrPayload = facture_qr_payload($vente);
    if ($qrPayload !== '') {
        $buf .= "\n";
        $buf .= "\x1B" . 'a' . "\x01";
        $buf .= facture_qr_escpos($qrPayload, 4);
        $buf .= "\n";
        $buf .= "\x1B" . 'a' . "\x00";
    }

    $buf .= thermal_escpos_footer();

    return $buf;
}



function thermal_build_escpos_reglement(array $row): string
{
    $w = 32;
    $sep = str_repeat('-', $w);
    $ESC = "\x1B";
    $devise = (string)($row['devise'] ?? 'CDF');
    $regId = (int)($row['reglement_id'] ?? 0);
    $date = '';
    if (!empty($row['date_heure'])) {
        $ts = strtotime((string)$row['date_heure']);
        $date = $ts ? date('d/m/Y H:i', $ts) : (string)$row['date_heure'];
    }

    $bidHdr = isset($row['boutique_id']) ? (int)$row['boutique_id'] : null;
    $buf = thermal_escpos_shop_header('RECU DE REGLEMENT', $w, $bidHdr > 0 ? $bidHdr : null);
    $lines = [
        'Recu N : REG-' . str_pad((string)$regId, 6, '0', STR_PAD_LEFT),
        $date,
    ];
    if (!empty($row['point_nom'])) {
        $pn = (string)$row['point_nom'];
        if (!empty($row['point_code'])) {
            $pn .= ' (' . (string)$row['point_code'] . ')';
        }
        $lines[] = $pn;
    }
    if (!empty($row['caissier_nom'])) {
        $lines[] = 'Par : ' . (string)$row['caissier_nom'];
    }
    $lines[] = $sep;
    $lines[] = 'Facture dette : ' . (string)($row['num_facture'] ?? '');
    $lines[] = 'Client : ' . trim((string)($row['client_code'] ?? '') . ' ' . (string)($row['client_nom'] ?? ''));
    $lines[] = 'Tel : ' . (string)($row['client_tel'] ?? '');
    $lines[] = $sep;
    $buf .= thermal_escpos_lines($lines, $w);

    $verse = number_format((float)($row['reg_montant'] ?? 0), 2, ',', ' ') . ' ' . $devise;
    $buf .= $ESC . 'E' . "\x01";
    $buf .= thermal_escpos_lines(['Montant verse :', $verse], $w);
    $buf .= $ESC . 'E' . "\x00";
    $buf .= thermal_escpos_text($sep) . "\n";

    $solde = (float)($row['solde_restant'] ?? 0);
    $foot = [
        'Ref vente : ' . (string)($row['vente_numero'] ?? ''),
        'Dette initiale : ' . number_format((float)($row['montant_du'] ?? 0), 2, ',', ' ') . ' ' . $devise,
        'Total paye : ' . number_format((float)($row['montant_paye'] ?? 0), 2, ',', ' ') . ' ' . $devise,
    ];
    if ($solde <= 0.009) {
        $foot[] = 'SOLDE : DETTE SOLDEE';
    } else {
        $foot[] = 'RESTE A PAYER : ' . number_format($solde, 2, ',', ' ') . ' ' . $devise;
    }
    $foot[] = $sep;
    $foot[] = 'Conservez ce recu';
    $foot[] = 'Merci de votre fidelite !';
    $buf .= thermal_escpos_lines($foot, $w);
    $buf .= thermal_escpos_footer();

    return $buf;
}



function thermal_build_escpos_inventaire(string $ref, array $head, array $rows, string $dateRapport): string
{
    $w = 32;
    $sep = str_repeat('-', $w);
    $bidHdr = isset($head['boutique_id']) ? (int)$head['boutique_id'] : null;
    $buf = thermal_escpos_shop_header('RAPPORT INVENTAIRE', $w, $bidHdr > 0 ? $bidHdr : null);
    $meta = [
        'Ref : ' . $ref,
        'Date : ' . $dateRapport,
    ];
    if (!empty($head['point_nom'])) {
        $pn = (string)$head['point_nom'];
        if (!empty($head['point_code'])) {
            $pn .= ' (' . (string)$head['point_code'] . ')';
        }
        $meta[] = $pn;
    }
    if (!empty($head['utilisateur_nom'])) {
        $meta[] = 'Par : ' . (string)$head['utilisateur_nom'];
    }
    $meta[] = 'Lignes : ' . (string)count($rows);
    $meta[] = $sep;
    $buf .= thermal_escpos_lines($meta, $w);

    foreach ($rows as $r) {
        $label = trim((string)($r['code'] ?? '') . ' ' . (string)($r['nom'] ?? ''));
        $detail = trim((string)($r['taille'] ?? '') . ' ' . (string)($r['couleur'] ?? ''));
        $type = (string)($r['type_mouvement'] ?? '');
        $qte = (int)($r['quantite'] ?? 0);
        $buf .= thermal_escpos_lines([
            $label,
            $detail !== '' ? $detail : $type,
            $type . ' : ' . $qte,
        ], $w);
        $buf .= thermal_escpos_text($sep) . "\n";
    }

    $buf .= thermal_escpos_lines(['Fin du rapport'], $w);
    $buf .= thermal_escpos_footer();

    return $buf;
}

function thermal_print_raw(string $raw, ?string $printerName = null): bool
{
    if (!thermal_silent_enabled()) {
        return false;
    }
    $printerName = $printerName !== null ? trim($printerName) : thermal_printer_name();

    $tmp = tempnam(sys_get_temp_dir(), 'tkt');
    if ($tmp === false) {
        return false;
    }
    $bin = $tmp . '.bin';
    @unlink($tmp);
    if (@file_put_contents($bin, $raw) === false) {
        return false;
    }

    $ps1 = $tmp . '.ps1';
    $printerPs = $printerName !== ''
        ? "'" . str_replace("'", "''", $printerName) . "'"
        : '(Get-CimInstance Win32_Printer | Where-Object {$_.Default -eq $true} | Select-Object -First 1 -ExpandProperty Name)';

    $binPs = str_replace("'", "''", $bin);
    $script = <<<PS
\$ErrorActionPreference = 'Stop'
\$printerName = $printerPs
if (-not \$printerName) { throw 'Aucune imprimante par defaut' }
\$bytes = [System.IO.File]::ReadAllBytes('$binPs')
Add-Type -TypeDefinition @"
using System;
using System.IO;
using System.Runtime.InteropServices;
public class RawPrinterHelper {
  [StructLayout(LayoutKind.Sequential, CharSet=CharSet.Ansi)]
  public class DOCINFOA {
    [MarshalAs(UnmanagedType.LPStr)] public string pDocName;
    [MarshalAs(UnmanagedType.LPStr)] public string pOutputFile;
    [MarshalAs(UnmanagedType.LPStr)] public string pDataType;
  }
  [DllImport("winspool.Drv", EntryPoint="OpenPrinterA", SetLastError=true, CharSet=CharSet.Ansi)]
  public static extern bool OpenPrinter([MarshalAs(UnmanagedType.LPStr)] string szPrinter, out IntPtr hPrinter, IntPtr pd);
  [DllImport("winspool.Drv", EntryPoint="ClosePrinter", SetLastError=true)]
  public static extern bool ClosePrinter(IntPtr hPrinter);
  [DllImport("winspool.Drv", EntryPoint="StartDocPrinterA", SetLastError=true, CharSet=CharSet.Ansi)]
  public static extern bool StartDocPrinter(IntPtr hPrinter, Int32 level, [In] DOCINFOA di);
  [DllImport("winspool.Drv", EntryPoint="EndDocPrinter", SetLastError=true)]
  public static extern bool EndDocPrinter(IntPtr hPrinter);
  [DllImport("winspool.Drv", EntryPoint="StartPagePrinter", SetLastError=true)]
  public static extern bool StartPagePrinter(IntPtr hPrinter);
  [DllImport("winspool.Drv", EntryPoint="EndPagePrinter", SetLastError=true)]
  public static extern bool EndPagePrinter(IntPtr hPrinter);
  [DllImport("winspool.Drv", EntryPoint="WritePrinter", SetLastError=true)]
  public static extern bool WritePrinter(IntPtr hPrinter, IntPtr pBytes, Int32 dwCount, out Int32 dwWritten);
  public static bool SendBytes(string printerName, byte[] bytes) {
    IntPtr hPrinter;
    if (!OpenPrinter(printerName, out hPrinter, IntPtr.Zero)) return false;
    DOCINFOA di = new DOCINFOA();
    di.pDocName = "Ticket caisse";
    di.pDataType = "RAW";
    if (!StartDocPrinter(hPrinter, 1, di)) { ClosePrinter(hPrinter); return false; }
    if (!StartPagePrinter(hPrinter)) { EndDocPrinter(hPrinter); ClosePrinter(hPrinter); return false; }
    IntPtr p = Marshal.AllocCoTaskMem(bytes.Length);
    Marshal.Copy(bytes, 0, p, bytes.Length);
    int written;
    bool ok = WritePrinter(hPrinter, p, bytes.Length, out written);
    Marshal.FreeCoTaskMem(p);
    EndPagePrinter(hPrinter);
    EndDocPrinter(hPrinter);
    ClosePrinter(hPrinter);
    return ok;
  }
}
"@
\$ok = [RawPrinterHelper]::SendBytes(\$printerName, \$bytes)
if (-not \$ok) { throw 'Echec WritePrinter' }
PS;
    if (@file_put_contents($ps1, $script) === false) {
        @unlink($bin);
        return false;
    }

    $cmd = 'powershell -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg($ps1);
    $out = [];
    $code = 1;
    @exec($cmd . ' 2>&1', $out, $code);

    @unlink($bin);
    @unlink($ps1);

    return $code === 0;
}



function thermal_print_vente(array $vente, array $lignes): bool
{
    if (!thermal_silent_enabled()) {
        return false;
    }
    return thermal_print_raw(thermal_build_escpos($vente, $lignes));
}



function thermal_print_reglement(array $row): bool
{
    if (!thermal_silent_enabled()) {
        return false;
    }
    return thermal_print_raw(thermal_build_escpos_reglement($row));
}



function thermal_print_inventaire(string $ref, array $head, array $rows, string $dateRapport): bool
{
    if (!thermal_silent_enabled()) {
        return false;
    }
    return thermal_print_raw(thermal_build_escpos_inventaire($ref, $head, $rows, $dateRapport));
}
