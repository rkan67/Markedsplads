<?php
declare(strict_types=1);

/**
 * Browserbaseret installationsguide (dansk). Selvstændig: bruger hverken bootstrap.php eller Db.php,
 * så den kan køre før .env og databasen findes.
 */
final class Installer
{
    private const MIN_PHP = '8.1.0';

    /** Installeret = lock-fil eller .env findes (så en fremmed ikke kan køre guiden igen). */
    public static function installed(string $root): bool
    {
        return is_file($root . '/storage/installed.lock') || is_file($root . '/.env');
    }

    /** Kører guiden og afslutter. $base er URL-præfikset (fx "" eller "/markedsplads"). */
    public static function run(string $root, string $base): never
    {
        (new self($root, $base))->handle();
        exit;
    }

    private function __construct(private string $root, private string $base)
    {
    }

    private function handle(): void
    {
        ini_set('display_errors', '0');
        session_name('MP_INSTALL');
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
        session_start();
        header('X-Robots-Tag: noindex');
        header('Cache-Control: no-store');

        $step = (int)($_GET['step'] ?? 1);
        $post = $_SERVER['REQUEST_METHOD'] === 'POST';
        if ($post && !hash_equals($_SESSION['csrf'] ??= bin2hex(random_bytes(16)), (string)($_POST['csrf'] ?? ''))) {
            http_response_code(400);
            $this->page('Ugyldig anmodning', '<p class="err">Sessionen er udløbet. <a href="?step=1">Start forfra</a>.</p>');
            return;
        }
        $_SESSION['csrf'] ??= bin2hex(random_bytes(16));

        $checks = $this->requirements();
        $ok = !in_array(false, array_column($checks, 'ok'), true);
        if (!$ok && $step > 1) {
            $this->redirect(1);
        }
        if ($step >= 3 && empty($_SESSION['db'])) {
            $this->redirect(2);
        }
        if ($step >= 4 && empty($_SESSION['admin'])) {
            $this->redirect(3);
        }

        match (true) {
            $step === 2 => $this->stepDatabase($post),
            $step === 3 => $this->stepAdmin($post),
            $step === 4 => $this->stepInstall($post),
            default => $this->stepRequirements($checks, $ok),
        };
    }

    // ---- Trin 1: krav ----

    /** @return list<array{label:string, ok:bool, info:string}> */
    private function requirements(): array
    {
        $r = $this->root;
        $rows = [[
            'PHP ' . self::MIN_PHP . ' eller nyere',
            version_compare(PHP_VERSION, self::MIN_PHP, '>='),
            'Din version: ' . PHP_VERSION,
        ]];
        foreach (['pdo_mysql', 'fileinfo', 'mbstring'] as $ext) {
            $rows[] = ["PHP-udvidelse $ext", extension_loaded($ext), extension_loaded($ext) ? 'Installeret' : 'Mangler – aktivér den hos din webhost'];
        }
        $rows[] = ['Filen schema.sql findes', is_readable($r . '/schema.sql'), 'Skal ligge i projektets rod'];
        foreach (['storage', 'public/uploads'] as $dir) {
            if (!is_dir("$r/$dir")) {
                @mkdir("$r/$dir", 0755, true);
            }
            $rows[] = ["Mappen $dir/ er skrivbar", is_dir("$r/$dir") && is_writable("$r/$dir"), 'Giv webserveren skriveadgang (chmod 755/775)'];
        }
        $rows[] = ['Projektmappen er skrivbar (til .env)', is_writable($r), 'Alternativt kan du oprette .env manuelt'];

        return array_map(fn($x) => ['label' => $x[0], 'ok' => $x[1], 'info' => $x[2]], $rows);
    }

    private function stepRequirements(array $checks, bool $ok): void
    {
        $h = '<p>Velkommen! Guiden sætter markedspladsen op i fire trin. Først tjekkes serverens krav.</p><ul class="checks">';
        foreach ($checks as $c) {
            $h .= '<li class="' . ($c['ok'] ? 'ok' : 'bad') . '"><b>' . ($c['ok'] ? '✔' : '✘') . '</b> '
                . $this->e($c['label']) . ' <small>' . $this->e($c['info']) . '</small></li>';
        }
        $h .= '</ul>';
        $h .= $ok
            ? '<p><a class="btn" href="?step=2">Fortsæt →</a></p>'
            : '<p class="err">Ret de markerede punkter og <a href="?step=1">tjek igen</a>.</p>';
        $this->page('Trin 1 af 4: Krav', $h, 1);
    }

    // ---- Trin 2: database ----

    private function stepDatabase(bool $post): void
    {
        $v = $_SESSION['db'] ?? ['host' => 'localhost', 'port' => '3306', 'name' => '', 'user' => '', 'pass' => ''];
        $err = '';
        if ($post) {
            $v = [
                'host' => trim((string)($_POST['host'] ?? '')),
                'port' => trim((string)($_POST['port'] ?? '3306')),
                'name' => trim((string)($_POST['name'] ?? '')),
                'user' => trim((string)($_POST['user'] ?? '')),
                'pass' => (string)($_POST['pass'] ?? ''),
            ];
            if ($v['host'] === '' || $v['name'] === '' || $v['user'] === '' || !ctype_digit($v['port'])) {
                $err = 'Udfyld vært, port, databasenavn og brugernavn.';
            } elseif (!preg_match('/^[A-Za-z0-9_$\-]+$/', $v['name'])) {
                $err = 'Databasenavnet må kun indeholde bogstaver, tal, _ og -.';
            } elseif (preg_match('/[\r\n]/', $v['host'] . $v['user'] . $v['pass']) || $this->badEnvValue($v['pass'])) {
                $err = 'Adgangskoden må ikke indeholde linjeskift eller starte/slutte med mellemrum eller citationstegn.';
            } else {
                try {
                    $this->connect($v, true);
                    $_SESSION['db'] = $v;
                    $this->redirect(3);
                } catch (Throwable $e) {
                    $err = 'Kunne ikke forbinde: ' . $this->e($e->getMessage());
                }
            }
        }
        $f = $this->field('Databaseserver (vært)', 'host', $v['host']) . $this->field('Port', 'port', $v['port'])
            . $this->field('Databasenavn', 'name', $v['name']) . $this->field('Databasebruger', 'user', $v['user'])
            . $this->field('Databaseadgangskode', 'pass', $v['pass'], 'password');
        $this->page('Trin 2 af 4: Database', $this->form($f, 'Test forbindelse og fortsæt →') . '<p class="muted">Oplysningerne finder du hos din webhost. Hvis databasen ikke findes, forsøger guiden at oprette den.</p>', 2, $err);
    }

    private function connect(array $v, bool $create = false): PDO
    {
        $opts = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 8];
        $dsn = fn(string $db) => sprintf('mysql:host=%s;port=%s;%scharset=utf8mb4', $v['host'], $v['port'], $db);
        try {
            return new PDO($dsn('dbname=' . $v['name'] . ';'), $v['user'], $v['pass'], $opts);
        } catch (PDOException $e) {
            if (!$create || ($e->errorInfo[1] ?? 0) !== 1049) {
                throw $e;
            }
        }
        $pdo = new PDO($dsn(''), $v['user'], $v['pass'], $opts);
        $pdo->exec('CREATE DATABASE `' . $v['name'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_danish_ci');
        return new PDO($dsn('dbname=' . $v['name'] . ';'), $v['user'], $v['pass'], $opts);
    }

    // ---- Trin 3: administrator ----

    private function stepAdmin(bool $post): void
    {
        $v = $_SESSION['admin'] ?? ['site' => 'Markedsplads', 'name' => '', 'email' => ''];
        $err = '';
        if ($post) {
            $v = [
                'site' => trim((string)($_POST['site'] ?? '')),
                'name' => trim((string)($_POST['name'] ?? '')),
                'email' => strtolower(trim((string)($_POST['email'] ?? ''))),
            ];
            $pw = (string)($_POST['pass'] ?? '');
            if ($v['site'] === '' || preg_match('/[\r\n"\']/', $v['site']) || mb_strlen($v['site']) > 60) {
                $err = 'Angiv et sidenavn (maks. 60 tegn, uden citationstegn).';
            } elseif ($v['name'] === '' || mb_strlen($v['name']) > 80) {
                $err = 'Angiv administratorens navn (maks. 80 tegn).';
            } elseif (!filter_var($v['email'], FILTER_VALIDATE_EMAIL) || strlen($v['email']) > 190) {
                $err = 'Angiv en gyldig e-mailadresse.';
            } elseif (strlen($pw) < 8) {
                $err = 'Adgangskoden skal være mindst 8 tegn.';
            } elseif ($pw !== (string)($_POST['pass2'] ?? '')) {
                $err = 'De to adgangskoder er ikke ens.';
            } else {
                $_SESSION['admin'] = $v + ['hash' => password_hash($pw, PASSWORD_DEFAULT)];
                $this->redirect(4);
            }
        }
        $f = $this->field('Navn på siden', 'site', $v['site']) . $this->field('Administratorens navn', 'name', $v['name'])
            . $this->field('E-mail', 'email', $v['email'], 'email') . $this->field('Adgangskode (min. 8 tegn)', 'pass', '', 'password')
            . $this->field('Gentag adgangskode', 'pass2', '', 'password');
        $this->page('Trin 3 af 4: Administrator', $this->form($f, 'Fortsæt →'), 3, $err);
    }

    // ---- Trin 4: installér ----

    private function stepInstall(bool $post): void
    {
        $db = $_SESSION['db'];
        $adm = $_SESSION['admin'];
        $err = '';
        if ($post) {
            try {
                $this->install($db, $adm);
                session_destroy();
                $this->page('Installationen er færdig', '<p class="ok-box">✔ Databasen er sat op, administratoren er oprettet og <code>.env</code> er gemt.</p>'
                    . '<p><a class="btn" href="' . $this->e($this->base . '/login') . '">Gå til login →</a></p>'
                    . '<p class="muted">Guiden er nu låst og kan ikke køres igen. Du kan slette <code>src/Installer.php</code> hvis du vil. Slet <code>storage/installed.lock</code> og <code>.env</code> kun hvis du vil installere forfra.</p>', 5);
                return;
            } catch (Throwable $e) {
                $err = 'Installationen fejlede: ' . $this->e($e->getMessage());
            }
        }
        $sum = '<table class="sum"><tr><th>Database</th><td>' . $this->e("{$db['user']}@{$db['host']}:{$db['port']}/{$db['name']}") . '</td></tr>'
            . '<tr><th>Sidenavn</th><td>' . $this->e($adm['site']) . '</td></tr>'
            . '<tr><th>Administrator</th><td>' . $this->e($adm['name'] . ' <' . $adm['email'] . '>') . '</td></tr>'
            . '<tr><th>Sti (BASE_PATH)</th><td>' . ($this->base === '' ? '<i>(rod)</i>' : $this->e($this->base)) . '</td></tr></table>';
        $this->page('Trin 4 af 4: Installér', $sum . $this->form('', 'Installér nu'), 4, $err);
    }

    private function install(array $db, array $adm): void
    {
        $pdo = $this->connect($db, true);
        foreach ($this->statements((string)file_get_contents($this->root . '/schema.sql')) as $sql) {
            $pdo->exec($sql);
        }
        if ($id = $pdo->query('SELECT id FROM users WHERE email = ' . $pdo->quote($adm['email']))->fetchColumn()) {
            $pdo->prepare("UPDATE users SET name=?, role='admin', password_hash=?, is_blocked=0 WHERE id=?")->execute([$adm['name'], $adm['hash'], $id]);
        } else {
            $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?,?,?,'admin')")->execute([$adm['name'], $adm['email'], $adm['hash']]);
        }

        $env = "APP_NAME={$adm['site']}\nAPP_DEBUG=false\nBASE_PATH={$this->base}\n\n"
            . "DB_HOST={$db['host']}\nDB_PORT={$db['port']}\nDB_NAME={$db['name']}\nDB_USER={$db['user']}\nDB_PASS=\"{$db['pass']}\"\n\n"
            . "UPLOAD_MAX_MB=5\nUPLOAD_MAX_FILES=5\n";
        $storage = $this->root . '/storage';
        if (!is_dir($storage)) {
            mkdir($storage, 0755, true);
        }
        file_put_contents($storage . '/.htaccess', "Require all denied\n");
        if (file_put_contents($this->root . '/.env', $env, LOCK_EX) === false) {
            throw new RuntimeException('Kunne ikke skrive .env – tjek skriveadgang til projektmappen.');
        }
        @chmod($this->root . '/.env', 0640);
        if (file_put_contents($storage . '/installed.lock', 'Installeret ' . date('c') . "\n", LOCK_EX) === false) {
            throw new RuntimeException('Kunne ikke skrive storage/installed.lock.');
        }
    }

    /** @return list<string> */
    private function statements(string $sql): array
    {
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        return array_values(array_filter(array_map('trim', preg_split('/;\s*(?:\R|$)/', $sql))));
    }

    // ---- Hjælpere ----

    private function badEnvValue(string $v): bool
    {
        return $v !== '' && ($v !== trim($v, " \t\"'"));
    }

    private function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function redirect(int $step): never
    {
        header('Location: ?step=' . $step);
        exit;
    }

    private function field(string $label, string $name, string $value, string $type = 'text'): string
    {
        $val = $type === 'password' ? '' : ' value="' . $this->e($value) . '"';
        return '<label>' . $this->e($label) . '<input type="' . $type . '" name="' . $name . '"' . $val . ' required autocomplete="off"></label>';
    }

    private function form(string $fields, string $button): string
    {
        return '<form method="post" class="form"><input type="hidden" name="csrf" value="' . $this->e($_SESSION['csrf']) . '">'
            . $fields . '<button class="btn" type="submit">' . $this->e($button) . '</button></form>';
    }

    private function page(string $title, string $body, int $step = 0, string $error = ''): void
    {
        $steps = '';
        if ($step > 0) {
            foreach (['Krav', 'Database', 'Administrator', 'Installér'] as $i => $n) {
                $steps .= '<li class="' . ($i + 1 === $step ? 'cur' : ($i + 1 < $step ? 'done' : '')) . '">' . $n . '</li>';
            }
            $steps = "<ol class=\"steps\">$steps</ol>";
        }
        echo '<!doctype html><html lang="da"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<meta name="robots" content="noindex"><title>' . $this->e($title) . ' – Installation</title><style>'
            . 'body{margin:0;font:16px/1.5 system-ui,sans-serif;color:#222;background:#f5f6f8}main{max-width:640px;margin:32px auto;background:#fff;padding:24px 28px;border-radius:8px;box-shadow:0 1px 3px #0002}'
            . 'h1{margin-top:0;font-size:1.4rem}a{color:#0b63c5}.btn{display:inline-block;background:#0b63c5;color:#fff;border:0;border-radius:6px;padding:8px 16px;cursor:pointer;text-decoration:none;font:inherit}'
            . '.form{display:flex;flex-direction:column;gap:12px}label{display:flex;flex-direction:column;gap:4px;font-weight:600}input{font:inherit;padding:8px;border:1px solid #bbb;border-radius:6px;font-weight:400}'
            . '.err{background:#fde4e1;padding:10px 14px;border-radius:6px}.ok-box{background:#e3f4e7;padding:10px 14px;border-radius:6px}.muted{color:#777;font-size:.9rem}'
            . '.checks{list-style:none;padding:0}.checks li{padding:4px 0}.checks .ok b{color:#0a7a2f}.checks .bad b{color:#c0392b}.checks small{color:#777;display:block;margin-left:1.4em}'
            . '.steps{display:flex;gap:8px;list-style:none;padding:0;margin:0 0 20px;font-size:.85rem;color:#888}.steps li{flex:1;border-top:4px solid #ddd;padding-top:4px}.steps .done,.steps .cur{border-color:#0b63c5;color:#222}.steps .cur{font-weight:700}'
            . '.sum th{text-align:left;padding-right:16px;vertical-align:top}code{background:#eee;padding:1px 5px;border-radius:4px}'
            . '</style></head><body><main><h1>Markedsplads – installation</h1>' . $steps . '<h2>' . $this->e($title) . '</h2>'
            . ($error !== '' ? '<p class="err">' . $error . '</p>' : '') . $body . '</main></body></html>';
    }
}
