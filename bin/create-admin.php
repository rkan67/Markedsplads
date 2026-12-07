<?php
declare(strict_types=1);
/** Opret en administrator fra kommandolinjen: php bin/create-admin.php navn email */

if (PHP_SAPI !== 'cli') {
    exit('Kun CLI.');
}
define('ROOT', dirname(__DIR__));
require ROOT . '/src/helpers.php';
function env(string $key, ?string $default = null): ?string
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        foreach (@file(ROOT . '/.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $l) {
            if (str_contains($l, '=') && trim($l)[0] !== '#') {
                [$k, $v] = explode('=', $l, 2);
                $vars[trim($k)] = trim($v, " \t\"'");
            }
        }
    }
    return $vars[$key] ?? $default;
}
require ROOT . '/src/Db.php';

[, $name, $email] = $argv + [null, null, null];
if (!$name || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Brug: php bin/create-admin.php \"Navn\" email@eksempel.dk\n");
    exit(1);
}
echo 'Adgangskode (min. 8 tegn): ';
$pw = trim((string)fgets(STDIN));
if (strlen($pw) < 8) {
    fwrite(STDERR, "For kort adgangskode.\n");
    exit(1);
}
$email = strtolower($email);
$hash = password_hash($pw, PASSWORD_DEFAULT);
if ($id = Db::value('SELECT id FROM users WHERE email = ?', [$email])) {
    Db::query("UPDATE users SET role='admin', password_hash=?, is_blocked=0 WHERE id=?", [$hash, $id]);
    echo "Eksisterende bruger er nu administrator.\n";
} else {
    Db::query("INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,'admin')", [$name, $email, $hash]);
    echo "Administrator oprettet.\n";
}
