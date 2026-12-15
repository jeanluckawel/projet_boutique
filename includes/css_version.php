<?php
declare(strict_types=1);

if (!isset($appCssV)) {
    $base = dirname(__DIR__) . '/assets/css';
    $files = ['theme.css', 'app.css', 'admin_dashboard.css', 'login-page.css', 'pos-model.css'];
    $max = 1;
    foreach ($files as $f) {
        $path = $base . '/' . $f;
        if (is_file($path)) {
            $max = max($max, (int) filemtime($path));
        }
    }
    $appCssV = (string) $max;
}
