<?php
declare(strict_types=1);

namespace App;

/** Accesso ai progetti salvati. */
final class Projects
{
    public const NOTATIONS = ['box', 'chen', 'crow'];

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        $p = db()->one('SELECT * FROM projects WHERE id = ?', [$id]);
        if ($p && self::isExpired($p)) {
            return null;
        }
        return $p;
    }

    /** @return array<string,mixed>|null */
    public static function findByToken(string $token): ?array
    {
        $p = db()->one(
            'SELECT p.*, u.name AS author_name FROM projects p LEFT JOIN users u ON u.id = p.user_id WHERE p.share_token = ?',
            [$token]
        );
        if ($p && self::isExpired($p)) {
            return null;
        }
        return $p;
    }

    /** @param array<string,mixed> $p */
    public static function isExpired(array $p): bool
    {
        return !empty($p['expires_at']) && (string) $p['expires_at'] < now();
    }

    /** @param array<string,mixed> $p */
    public static function canEdit(array $p): bool
    {
        $uid = Auth::id();
        if ($uid !== null && (int) ($p['user_id'] ?? 0) === $uid) {
            return true;
        }
        if (empty($p['user_id']) && !empty($p['guest_id'])) {
            $g = Auth::guestId(false);
            return $g !== null && hash_equals((string) $p['guest_id'], $g);
        }
        return false;
    }

    /** @return array<int,array<string,mixed>> */
    public static function listForUser(int $userId): array
    {
        return db()->all(
            'SELECT id, title, notation, share_token, share_enabled, views, created_at, updated_at, expires_at,
                    CASE WHEN thumb IS NULL THEN 0 ELSE 1 END AS has_thumb
             FROM projects WHERE user_id = ? ORDER BY updated_at DESC',
            [$userId]
        );
    }

    /** @return array<int,array<string,mixed>> */
    public static function listForGuest(string $guestId): array
    {
        return db()->all(
            'SELECT id, title, notation, share_token, share_enabled, views, created_at, updated_at, expires_at,
                    CASE WHEN thumb IS NULL THEN 0 ELSE 1 END AS has_thumb
             FROM projects WHERE guest_id = ? AND user_id IS NULL AND (expires_at IS NULL OR expires_at > ?)
             ORDER BY updated_at DESC',
            [$guestId, now()]
        );
    }

    /**
     * Controlla titolo, notazione e dati JSON di un progetto.
     * @return array{title:string,notation:string,data:string}|string  dati validi oppure messaggio d'errore
     */
    public static function validate($title, $notation, $data)
    {
        $title = trim((string) $title);
        if ($title === '') {
            $title = t('editor.untitled');
        }
        $title = mb_substr($title, 0, 150);
        $notation = in_array($notation, self::NOTATIONS, true) ? (string) $notation : 'box';

        if (is_array($data)) {
            $json = json_encode($data, JSON_UNESCAPED_UNICODE);
        } else {
            $json = (string) $data;
            $decoded = json_decode($json, true);
            if (!is_array($decoded)) {
                return t('errors.invalid_project');
            }
        }
        if ($json === false || $json === '') {
            return t('errors.invalid_project');
        }
        if (strlen($json) > (int) config('max_project_bytes', 2000000)) {
            return t('errors.project_too_large');
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded) || !isset($decoded['entities']) || !is_array($decoded['entities'])) {
            return t('errors.invalid_project');
        }
        return ['title' => $title, 'notation' => $notation, 'data' => $json];
    }

    public static function newShareToken(): string
    {
        for ($i = 0; $i < 10; $i++) {
            $tok = random_token(12);
            if (!db()->value('SELECT id FROM projects WHERE share_token = ?', [$tok])) {
                return $tok;
            }
        }
        throw new \RuntimeException('Could not generate a unique token');
    }

    /**
     * Crea un progetto per l'utente collegato oppure per l'ospite corrente.
     * @param array{title:string,notation:string,data:string} $valid
     */
    public static function create(array $valid, ?string $thumb, ?int $forkedFrom = null): int
    {
        $uid = Auth::id();
        $now = now();
        $row = [
            'user_id' => $uid,
            'guest_id' => null,
            'title' => $valid['title'],
            'notation' => $valid['notation'],
            'data' => $valid['data'],
            'thumb' => $thumb,
            'share_token' => self::newShareToken(),
            'share_enabled' => 1,
            'views' => 0,
            'forked_from' => $forkedFrom,
            'created_at' => $now,
            'updated_at' => $now,
            'expires_at' => null,
        ];
        if ($uid === null) {
            $row['guest_id'] = Auth::guestId(true);
            $row['expires_at'] = date('Y-m-d H:i:s', time() + (int) config('guest_retention_days', 15) * 86400);
        }
        return db()->insert('projects', $row);
    }

    /** @param array<string,mixed> $p */
    public static function toApi(array $p): array
    {
        return [
            'id' => (int) $p['id'],
            'title' => (string) $p['title'],
            'notation' => (string) $p['notation'],
            'shareToken' => (string) $p['share_token'],
            'shareUrl' => absolute_url('/p/' . $p['share_token'], ''),
            'embedUrl' => absolute_url('/embed/' . $p['share_token']),
            'shareEnabled' => (bool) $p['share_enabled'],
            'editUrl' => url('/editor/' . (int) $p['id']),
            'isGuest' => empty($p['user_id']),
            'expiresAt' => $p['expires_at'] ?: null,
            'expiresLabel' => $p['expires_at'] ? format_date((string) $p['expires_at']) : null,
            'updatedAt' => (string) $p['updated_at'],
            'views' => (int) $p['views'],
        ];
    }
}
