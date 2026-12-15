<?php
declare(strict_types=1);

$qs = isset($_SERVER['QUERY_STRING']) && (string)$_SERVER['QUERY_STRING'] !== ''
    ? '?' . (string)$_SERVER['QUERY_STRING']
    : '';
header('Location: ../choix_point.php' . $qs, true, 302);
exit;
