<?php
declare(strict_types=1);

/**
 * Indgang når dokumentroden er projektens rod (public/ kan stadig bruges som webroot i stedet).
 * Starter installationsguiden første gang, serverer derefter appen og statiske filer fra public/.
 */

define('ROOT', __DIR__);

// Automatisk BASE_PATH: mappen index.php ligger i, set fra webroden
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
define('AUTO_BASE_PATH', $scriptDir === '/' || $scriptDir === '.' ? '' : rtrim($scriptDir, '/'));

require ROOT . '/src/Installer.php';
if (!Installer::installed(ROOT)) {
    Installer::run(ROOT, AUTO_BASE_PATH);
}

// Statiske filer fra public/ (fallback til php -S, nginx m.fl.; Apache klarer det via .htaccess)
$path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
if (AUTO_BASE_PATH !== '' && str_starts_with($path, AUTO_BASE_PATH . '/')) {
    $path = substr($path, strlen(AUTO_BASE_PATH));
}
$mime = [
    'css' => 'text/css; charset=utf-8', 'js' => 'application/javascript; charset=utf-8',
    'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif',
    'webp' => 'image/webp', 'svg' => 'image/svg+xml', 'ico' => 'image/x-icon',
];
if (preg_match('#^/(css|uploads)/.+#', $path) && !str_contains($path, '..')) {
    $publicDir = realpath(ROOT . '/public');
    $file = realpath(ROOT . '/public' . $path);
    $ext = $file !== false ? strtolower(pathinfo($file, PATHINFO_EXTENSION)) : '';
    if ($file !== false && is_file($file) && isset($mime[$ext]) && str_starts_with($file, $publicDir . DIRECTORY_SEPARATOR)) {
        header('Content-Type: ' . $mime[$ext]);
        header('Content-Length: ' . filesize($file));
        header('X-Content-Type-Options: nosniff');
        readfile($file);
        exit;
    }
}

require ROOT . '/src/bootstrap.php';

$router = new Router();
require ROOT . '/src/routes.php';

$router->dispatch($_SERVER['REQUEST_METHOD'], request_path());
