<?php
declare(strict_types=1);

final class Auth
{
    private static ?array $user = null;
    private static bool $loaded = false;

    public static function user(): ?array
    {
        if (!self::$loaded) {
            self::$loaded = true;
            if (!empty($_SESSION['uid'])) {
                $u = Db::one('SELECT id, name, email, role, is_blocked FROM users WHERE id = ?', [$_SESSION['uid']]);
                if ($u && !$u['is_blocked']) {
                    self::$user = $u;
                } else {
                    unset($_SESSION['uid']);
                }
            }
        }
        return self::$user;
    }

    public static function id(): ?int
    {
        $u = self::user();
        return $u ? (int)$u['id'] : null;
    }

    public static function isAdmin(): bool
    {
        return (self::user()['role'] ?? '') === 'admin';
    }

    public static function login(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['uid'] = $id;
        self::$loaded = false;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
        self::$loaded = false;
        self::$user = null;
    }

    public static function require(): array
    {
        $u = self::user();
        if (!$u) {
            flash('Du skal være logget ind.', 'err');
            redirect('/login');
        }
        return $u;
    }

    public static function requireAdmin(): array
    {
        $u = self::require();
        if ($u['role'] !== 'admin') {
            abort(403, 'Kun administratorer har adgang.');
        }
        return $u;
    }
}
