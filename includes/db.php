<?php
declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            $isProd = defined('APP_ENV') && in_array(strtolower((string)APP_ENV), ['production', 'prod'], true);

            if ($isProd || (string)$e->getCode() !== '1049') {
                throw $e;
            }
            $adminDsn = 'mysql:host=' . DB_HOST . ';charset=' . DB_CHARSET;
            $adminPdo = new PDO($adminDsn, DB_USER, DB_PASS, $options);
            $safeDbName = str_replace('`', '``', DB_NAME);
            $adminPdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDbName}` CHARACTER SET " . DB_CHARSET . " COLLATE " . DB_CHARSET . "_unicode_ci");
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        }
    }
    return $pdo;
}
