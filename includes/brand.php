<?php
declare(strict_types=1);

function brand_logo_url(string $assetsRoot = '', string $file = 'logo-nexshop.png'): string
{
    $root = rtrim($assetsRoot, '/\\');
    if ($root !== '') {
        $root .= '/';
    }
    $file = basename(str_replace('\\', '/', $file));
    if ($file === '' || !preg_match('/^[a-zA-Z0-9._-]+$/', $file)) {
        $file = 'logo-nexshop.png';
    }

    return $root . 'assets/img/' . $file;
}

function brand_logo_img(string $assetsRoot = '', string $class = 'app-logo', string $alt = '', string $file = 'logo-nexshop.png'): string
{
    if ($alt === '') {
        $alt = defined('APP_NAME') ? (string)APP_NAME : 'NexShop';
    }
    return '<img class="' . h($class) . '" src="' . h(brand_logo_url($assetsRoot, $file)) . '" alt="' . h($alt) . '" decoding="async">';
}
