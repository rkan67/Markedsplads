<?php
declare(strict_types=1);

/** Indlæser .env og returnerer konfigurationsværdi. */
function env(string $key, ?string $default = null): ?string
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $file = ROOT . '/.env';
        if (is_readable($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $vars[trim($k)] = trim($v, " \t\"'");
            }
        }
    }
    return $vars[$key] ?? $default;
}

require ROOT . '/src/helpers.php';
require ROOT . '/src/Db.php';
require ROOT . '/src/Router.php';
require ROOT . '/src/Auth.php';
require ROOT . '/src/Csrf.php';
require ROOT . '/src/Upload.php';
foreach (glob(ROOT . '/src/Controllers/*.php') as $f) {
    require $f;
}

if (env('APP_DEBUG') === 'true') {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']),
]);
session_start();
