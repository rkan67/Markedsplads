<?php
declare(strict_types=1);

final class HomeController
{
    private const PER_PAGE = 12;

    public static function index(): void
    {
        $q = trim((string)($_GET['q'] ?? ''));
        $cat = (int)($_GET['category'] ?? 0);
        $page = max(1, (int)($_GET['page'] ?? 1));

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(l.title LIKE ? OR l.description LIKE ?)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            array_push($params, $like, $like);
        }
        if ($cat > 0) {
            $where[] = 'l.category_id = ?';
            $params[] = $cat;
        }
        $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $total = (int)Db::value("SELECT COUNT(*) FROM listings l $w", $params);
        $pages = max(1, (int)ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        $offset = ($page - 1) * self::PER_PAGE;

        $listings = Db::all(
            "SELECT l.*, c.name AS category_name,
                    (SELECT filename FROM listing_images i WHERE i.listing_id = l.id ORDER BY i.id LIMIT 1) AS image
             FROM listings l JOIN categories c ON c.id = l.category_id
             $w ORDER BY l.created_at DESC, l.id DESC LIMIT " . self::PER_PAGE . " OFFSET $offset",
            $params
        );

        render('home', [
            'title' => 'Forside',
            'listings' => $listings,
            'categories' => Db::all('SELECT * FROM categories ORDER BY name'),
            'q' => $q, 'cat' => $cat, 'page' => $page, 'pages' => $pages, 'total' => $total,
        ]);
    }
}
