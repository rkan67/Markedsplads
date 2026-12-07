<?php
declare(strict_types=1);

final class ListingController
{
    private static function find(string $id): array
    {
        $l = Db::one(
            'SELECT l.*, c.name AS category_name, u.name AS seller_name
             FROM listings l JOIN categories c ON c.id = l.category_id JOIN users u ON u.id = l.user_id
             WHERE l.id = ?',
            [(int)$id]
        );
        $l || abort(404, 'Annoncen findes ikke.');
        return $l;
    }

    private static function ownedOrAdmin(array $l): void
    {
        $u = Auth::require();
        if ((int)$l['user_id'] !== (int)$u['id'] && $u['role'] !== 'admin') {
            abort(403, 'Du kan kun ændre dine egne annoncer.');
        }
    }

    private static function images(int $id): array
    {
        return Db::all('SELECT * FROM listing_images WHERE listing_id = ? ORDER BY id', [$id]);
    }

    /** @return array{0: array, 1: string[]} validerede data og fejl */
    private static function validate(): array
    {
        $d = [
            'title' => trim((string)($_POST['title'] ?? '')),
            'description' => trim((string)($_POST['description'] ?? '')),
            'category_id' => (int)($_POST['category_id'] ?? 0),
            'price' => str_replace(',', '.', trim((string)($_POST['price'] ?? '0'))),
        ];
        $errors = [];
        if ($d['title'] === '' || mb_strlen($d['title']) > 120) {
            $errors[] = 'Titel er påkrævet (maks. 120 tegn).';
        }
        if ($d['description'] === '' || mb_strlen($d['description']) > 5000) {
            $errors[] = 'Beskrivelse er påkrævet (maks. 5000 tegn).';
        }
        if (!is_numeric($d['price']) || (float)$d['price'] < 0 || (float)$d['price'] > 99999999) {
            $errors[] = 'Pris skal være et tal på 0 eller derover.';
        }
        if (!Db::value('SELECT id FROM categories WHERE id = ?', [$d['category_id']])) {
            $errors[] = 'Vælg en gyldig kategori.';
        }
        return [$d, $errors];
    }

    private static function form(array $listing, array $errors, array $images = [], int $status = 200): void
    {
        render('listings/form', [
            'title' => isset($listing['id']) ? 'Rediger annonce' : 'Opret annonce',
            'listing' => $listing, 'errors' => $errors, 'images' => $images,
            'categories' => Db::all('SELECT * FROM categories ORDER BY name'),
            'maxFiles' => (int)env('UPLOAD_MAX_FILES', '5'),
        ], $status);
    }

    public static function createForm(): void
    {
        Auth::require();
        self::form(['title' => '', 'description' => '', 'price' => '', 'category_id' => 0], []);
    }

    public static function store(): void
    {
        $u = Auth::require();
        [$d, $errors] = self::validate();
        $up = Upload::handle('images', (int)env('UPLOAD_MAX_FILES', '5'));
        $errors = array_merge($errors, $up['errors']);
        if ($errors) {
            array_map([Upload::class, 'delete'], $up['saved']);
            self::form($d, $errors, [], 422);
            return;
        }
        $id = Db::insert(
            'INSERT INTO listings (user_id, category_id, title, description, price) VALUES (?,?,?,?,?)',
            [$u['id'], $d['category_id'], $d['title'], $d['description'], $d['price']]
        );
        foreach ($up['saved'] as $f) {
            Db::query('INSERT INTO listing_images (listing_id, filename) VALUES (?, ?)', [$id, $f]);
        }
        flash('Annoncen er oprettet.');
        redirect('/listings/' . $id);
    }

    public static function show(string $id): void
    {
        $l = self::find($id);
        render('listings/show', [
            'title' => $l['title'], 'l' => $l, 'images' => self::images((int)$l['id']),
            'canEdit' => Auth::id() && (Auth::id() === (int)$l['user_id'] || Auth::isAdmin()),
        ]);
    }

    public static function mine(): void
    {
        $u = Auth::require();
        $rows = Db::all(
            'SELECT l.*, c.name AS category_name,
                    (SELECT filename FROM listing_images i WHERE i.listing_id = l.id ORDER BY i.id LIMIT 1) AS image
             FROM listings l JOIN categories c ON c.id = l.category_id
             WHERE l.user_id = ? ORDER BY l.created_at DESC',
            [$u['id']]
        );
        render('listings/mine', ['title' => 'Mine annoncer', 'listings' => $rows]);
    }

    public static function editForm(string $id): void
    {
        $l = self::find($id);
        self::ownedOrAdmin($l);
        self::form($l, [], self::images((int)$l['id']));
    }

    public static function update(string $id): void
    {
        $l = self::find($id);
        self::ownedOrAdmin($l);
        $existing = self::images((int)$l['id']);
        [$d, $errors] = self::validate();
        $room = max(0, (int)env('UPLOAD_MAX_FILES', '5') - count($existing));
        $up = Upload::handle('images', $room);
        $errors = array_merge($errors, $up['errors']);
        if ($errors) {
            array_map([Upload::class, 'delete'], $up['saved']);
            self::form($d + ['id' => $l['id']], $errors, $existing, 422);
            return;
        }
        Db::query(
            'UPDATE listings SET category_id = ?, title = ?, description = ?, price = ? WHERE id = ?',
            [$d['category_id'], $d['title'], $d['description'], $d['price'], $l['id']]
        );
        foreach ($up['saved'] as $f) {
            Db::query('INSERT INTO listing_images (listing_id, filename) VALUES (?, ?)', [$l['id'], $f]);
        }
        flash('Annoncen er opdateret.');
        redirect('/listings/' . $l['id']);
    }

    public static function deleteImage(string $id, string $imageId): void
    {
        $l = self::find($id);
        self::ownedOrAdmin($l);
        $img = Db::one('SELECT * FROM listing_images WHERE id = ? AND listing_id = ?', [(int)$imageId, $l['id']]);
        if ($img) {
            Db::query('DELETE FROM listing_images WHERE id = ?', [$img['id']]);
            Upload::delete($img['filename']);
            flash('Billedet er slettet.');
        }
        redirect('/listings/' . $l['id'] . '/edit');
    }

    public static function destroy(string $id): void
    {
        $l = self::find($id);
        self::ownedOrAdmin($l);
        self::remove((int)$l['id']);
        flash('Annoncen er slettet.');
        redirect('/my-listings');
    }

    /** Sletter annonce og tilhørende billedfiler. */
    public static function remove(int $id): void
    {
        foreach (self::images($id) as $img) {
            Upload::delete($img['filename']);
        }
        Db::query('DELETE FROM listings WHERE id = ?', [$id]);
    }
}
