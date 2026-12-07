<?php
declare(strict_types=1);

final class AuthController
{
    public static function registerForm(): void
    {
        Auth::id() && redirect('/');
        render('auth/register', ['title' => 'Opret bruger', 'errors' => []]);
    }

    public static function register(): void
    {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $pw = (string)($_POST['password'] ?? '');
        $pw2 = (string)($_POST['password2'] ?? '');

        $errors = [];
        if ($name === '' || mb_strlen($name) > 80) {
            $errors[] = 'Angiv et navn (maks. 80 tegn).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $errors[] = 'Angiv en gyldig e-mailadresse.';
        }
        if (strlen($pw) < 8) {
            $errors[] = 'Adgangskoden skal være mindst 8 tegn.';
        }
        if ($pw !== $pw2) {
            $errors[] = 'Adgangskoderne er ikke ens.';
        }
        if (!$errors && Db::value('SELECT id FROM users WHERE email = ?', [$email])) {
            $errors[] = 'E-mailadressen er allerede i brug.';
        }
        if ($errors) {
            render('auth/register', ['title' => 'Opret bruger', 'errors' => $errors], 422);
            return;
        }
        $id = Db::insert(
            'INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)',
            [$name, $email, password_hash($pw, PASSWORD_DEFAULT)]
        );
        Auth::login($id);
        flash('Velkommen til! Din bruger er oprettet.');
        redirect('/');
    }

    public static function loginForm(): void
    {
        Auth::id() && redirect('/');
        render('auth/login', ['title' => 'Log ind', 'error' => null]);
    }

    public static function login(): void
    {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $pw = (string)($_POST['password'] ?? '');
        $u = Db::one('SELECT * FROM users WHERE email = ?', [$email]);

        // Altid en hash-verifikation for at undgå timing-forskelle
        $hash = $u['password_hash'] ?? '$2y$10$usesomesillystringforsaltuoD9yQ5s0n7x1e0Y9wzLQmJ1cq6e2';
        $ok = password_verify($pw, $hash) && $u && !$u['is_blocked'];

        if (!$ok) {
            render('auth/login', ['title' => 'Log ind', 'error' => 'Forkert e-mail eller adgangskode.'], 401);
            return;
        }
        if (password_needs_rehash($u['password_hash'], PASSWORD_DEFAULT)) {
            Db::query('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        }
        Auth::login((int)$u['id']);
        redirect('/');
    }

    public static function logout(): void
    {
        Auth::logout();
        flash('Du er logget ud.');
        redirect('/');
    }
}
