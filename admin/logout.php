<?php
/**
 * Laundry-ku · Logout Admin
 */
declare(strict_types=1);
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/helpers.php';

auth_start();
auth_logout();
flash_set('Anda telah berhasil keluar. Sampai jumpa! 👋', 'info');
redirect('admin/login.php');
