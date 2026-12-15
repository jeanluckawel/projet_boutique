<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

auth_logout();
pv_clear();
set_flash('ok', 'Vous êtes déconnecté.');
redirect('login.php');
