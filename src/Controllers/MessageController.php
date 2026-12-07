<?php
declare(strict_types=1);

final class MessageController
{
    public static function inbox(): void
    {
        $u = Auth::require();
        $me = (int)$u['id'];
        // Seneste besked pr. (annonce, modpart)
        $rows = Db::all(
            'SELECT m.listing_id, l.title,
                    IF(m.sender_id = :me, m.recipient_id, m.sender_id) AS other_id,
                    u.name AS other_name, MAX(m.id) AS last_id,
                    SUM(m.recipient_id = :me2 AND m.is_read = 0) AS unread
             FROM messages m
             JOIN listings l ON l.id = m.listing_id
             JOIN users u ON u.id = IF(m.sender_id = :me3, m.recipient_id, m.sender_id)
             WHERE m.sender_id = :me4 OR m.recipient_id = :me5
             GROUP BY m.listing_id, l.title, other_id, u.name
             ORDER BY last_id DESC',
            ['me' => $me, 'me2' => $me, 'me3' => $me, 'me4' => $me, 'me5' => $me]
        );
        foreach ($rows as &$r) {
            $r['last'] = Db::one('SELECT body, created_at FROM messages WHERE id = ?', [$r['last_id']]);
        }
        render('messages/inbox', ['title' => 'Beskeder', 'threads' => $rows]);
    }

    private static function context(string $listingId, string $userId): array
    {
        $u = Auth::require();
        $listing = Db::one('SELECT * FROM listings WHERE id = ?', [(int)$listingId]);
        $other = Db::one('SELECT id, name FROM users WHERE id = ?', [(int)$userId]);
        ($listing && $other) || abort(404);
        (int)$other['id'] !== (int)$u['id'] || abort(404, 'Du kan ikke skrive til dig selv.');
        return [$u, $listing, $other];
    }

    public static function thread(string $listingId, string $userId): void
    {
        [$u, $listing, $other] = self::context($listingId, $userId);
        $msgs = Db::all(
            'SELECT m.*, s.name AS sender_name FROM messages m JOIN users s ON s.id = m.sender_id
             WHERE m.listing_id = ? AND ((m.sender_id = ? AND m.recipient_id = ?) OR (m.sender_id = ? AND m.recipient_id = ?))
             ORDER BY m.id',
            [$listing['id'], $u['id'], $other['id'], $other['id'], $u['id']]
        );
        Db::query(
            'UPDATE messages SET is_read = 1 WHERE listing_id = ? AND sender_id = ? AND recipient_id = ?',
            [$listing['id'], $other['id'], $u['id']]
        );
        render('messages/thread', [
            'title' => 'Samtale', 'listing' => $listing, 'other' => $other, 'msgs' => $msgs, 'me' => (int)$u['id'],
        ]);
    }

    public static function send(string $listingId, string $userId): void
    {
        [$u, $listing, $other] = self::context($listingId, $userId);
        $body = trim((string)($_POST['body'] ?? ''));
        if ($body === '' || mb_strlen($body) > 2000) {
            flash('Beskeden skal være mellem 1 og 2000 tegn.', 'err');
        } else {
            Db::query(
                'INSERT INTO messages (listing_id, sender_id, recipient_id, body) VALUES (?,?,?,?)',
                [$listing['id'], $u['id'], $other['id'], $body]
            );
            flash('Beskeden er sendt.');
        }
        redirect("/messages/{$listing['id']}/{$other['id']}");
    }
}
