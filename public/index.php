<?php
declare(strict_types=1);

// Med php -S: lad den indbyggede server levere statiske filer (css, uploads)
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && basename($file) !== 'index.php' && !str_ends_with($file, '.php')) {
        return false;
    }
}

define('ROOT', dirname(__DIR__));

require ROOT . '/src/Installer.php';
if (!Installer::installed(ROOT)) {
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    Installer::run(ROOT, $dir === '/' || $dir === '.' ? '' : rtrim($dir, '/'));
}

require ROOT . '/src/bootstrap.php';

$router = new Router();
require ROOT . '/src/routes.php';

$router->dispatch($_SERVER['REQUEST_METHOD'], request_path());
