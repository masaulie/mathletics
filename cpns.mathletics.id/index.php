<?php
/* Jembatan untuk subdomain cpns.mathletics.id.
   cPanel membuat folder dokumen subdomain ini di dalam folder situs utama,
   jadi semua permintaan ke subdomain diteruskan ke aplikasi utama di folder induk. */
declare(strict_types=1);

if (!str_starts_with(strtolower((string)($_SERVER['HTTP_HOST'] ?? '')), 'cpns.')) {
    header('Location: https://cpns.mathletics.id/', true, 301);   // dibuka lewat mathletics.id/cpns.mathletics.id/
    exit;
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require dirname(__DIR__) . '/index.php';
