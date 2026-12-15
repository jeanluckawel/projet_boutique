<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';

function require_superadmin(): void
{
    require_login();
    if (!auth_is_superadmin()) {
        set_flash('err', 'Accès réservé au super-administrateur plateforme.');
        redirect(auth_is_admin_area() ? 'index.php' : 'admin/index.php');
    }
}
