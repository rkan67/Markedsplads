<?php
declare(strict_types=1);

/** HTML-escape (XSS-beskyttelse). Brug altid i skabeloner. */
function e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_path(): string
{
    // Rod-index.php registrerer stien automatisk; ellers bruges BASE_PATH fra .env
    return rtrim(defined('AUTO_BASE_PATH') ? AUTO_BASE_PATH : (string)env('BASE_PATH', ''), '/');
}

function url(string $path = '/'): string
{
    return base_path() . $path;
}

function request_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $base = base_path();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    return '/' . trim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

/** Viser en skabelon inde i layoutet. */
function render(string $template, array $data = [], int $status = 200): void
{
    http_response_code($status);
    extract($data, EXTR_SKIP);
    ob_start();
    require ROOT . '/templates/' . $template . '.php';
    $content = ob_get_clean();
    require ROOT . '/templates/layout.php';
}

function abort(int $status, string $msg = ''): never
{
    $titles = [403 => 'Ingen adgang', 404 => 'Siden blev ikke fundet', 405 => 'Metode ikke tilladt'];
    render('error', ['title' => $titles[$status] ?? 'Fejl', 'msg' => $msg], $status);
    exit;
}

function format_price(float|string $p): string
{
    return number_format((float)$p, 0, ',', '.') . ' kr.';
}

function fmt_date(string $d): string
{
    return date('d-m-Y H:i', strtotime($d));
}

function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}
