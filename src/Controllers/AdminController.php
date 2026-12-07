<?php
declare(strict_types=1);

final class AdminController
{
    public static function index(): void
    {
        Auth::requireAdmin();
        render('admin/index', [
            'title' => 'Administration',
            'users' => Db::all('SELECT id, name, email, role, is_blocked, created_at FROM users ORDER BY id DESC LIMIT 200'),
            'listings' => Db::all(
                'SELECT l.id, l.title, l.price, l.created_at, u.name AS seller FROM listings l
                 JOIN users u ON u.id = l.user_id ORDER BY l.id DESC LIMIT 200'
            ),
            'categories' => Db::all(
                'SELECT c.*, (SELECT COUNT(*) FROM listings l WHERE l.category_id = c.id) AS cnt FROM categories c ORDER BY c.name'
            ),
        ]);
    }

    public static function toggleBlock(string $id): void
    {
        $admin = Auth::requireAdmin();
        if ((int)$id === (int)$admin['id']) {
            flash('Du kan ikke blokere dig selv.', 'err');
        } else {
            Db::query('UPDATE users SET is_blocked = 1 - is_blocked WHERE id = ? AND role <> \'admin\'', [(int)$id]);
            flash('Brugerens status er opdateret.');
        }
        redirect('/admin');
    }

    public static function deleteListing(string $id): void
    {
        Auth::requireAdmin();
        ListingController::remove((int)$id);
        flash('Annoncen er slettet.');
        redirect('/admin');
    }

    public static function addCategory(): void
    {
        Auth::requireAdmin();
        $name = trim((string)($_POST['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 80) {
            flash('Angiv et kategorinavn (maks. 80 tegn).', 'err');
        } elseif (Db::value('SELECT id FROM categories WHERE name = ?', [$name])) {
            flash('Kategorien findes allerede.', 'err');
        } else {
            Db::query('INSERT INTO categories (name) VALUES (?)', [$name]);
            flash('Kategorien er oprettet.');
        }
        redirect('/admin');
    }

    public static function deleteCategory(string $id): void
    {
        Auth::requireAdmin();
        if (Db::value('SELECT COUNT(*) FROM listings WHERE category_id = ?', [(int)$id]) > 0) {
            flash('Kategorien bruges af annoncer og kan ikke slettes.', 'err');
        } else {
            Db::query('DELETE FROM categories WHERE id = ?', [(int)$id]);
            flash('Kategorien er slettet.');
        }
        redirect('/admin');
    }
}
