<?php
declare(strict_types=1);

namespace App;

/**
 * Immagini caricate dal pannello per gli articoli.
 *
 * Ogni immagine viene controllata, ruotata secondo la foto (EXIF), rimpicciolita
 * (al massimo MAX_WIDTH di larghezza) e salvata di nuovo: così sparisce qualsiasi
 * dato nascosto (posizione GPS, programmi) e le pagine restano leggere.
 * Se è larga più di SMALL_WIDTH si salva anche una copia piccola per i telefoni.
 * I file stanno in public/media/, che Git ignora: gli aggiornamenti non li toccano.
 */
final class Media
{
    public const MAX_WIDTH = 1600;
    public const MAX_HEIGHT = 2400;
    public const SMALL_WIDTH = 800;
    /** Oltre questi pixel la libreria grafica rischia di esaurire la memoria del server */
    private const MAX_PIXELS = 30000000;
    private const TYPES = [
        IMAGETYPE_JPEG => ['image/jpeg', 'jpg'],
        IMAGETYPE_PNG => ['image/png', 'png'],
        IMAGETYPE_GIF => ['image/gif', 'gif'],
        IMAGETYPE_WEBP => ['image/webp', 'webp'],
    ];

    public static function dir(): string
    {
        return ERTOSQL_ROOT . '/public/media';
    }

    public static function url(string $file): string
    {
        return url('/media/' . $file, [], '');
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        return db()->one('SELECT * FROM media WHERE id = ?', [$id]);
    }

    /**
     * @param int[] $ids
     * @return array<int,array<string,mixed>> id → riga
     */
    public static function findMany(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return [];
        }
        $out = [];
        foreach (db()->all('SELECT * FROM media WHERE id IN (' . implode(',', $ids) . ')') as $row) {
            $out[(int) $row['id']] = $row;
        }
        return $out;
    }

    /** Dati per il JavaScript del pannello */
    public static function toApi(array $m): array
    {
        return [
            'id' => (int) $m['id'],
            'url' => self::url((string) $m['file']),
            'thumb' => self::url((string) ($m['small'] ?: $m['file'])),
            'width' => (int) $m['width'],
            'height' => (int) $m['height'],
            'bytes' => (int) $m['bytes'],
            'name' => (string) $m['name'],
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public static function all(): array
    {
        return db()->all('SELECT * FROM media ORDER BY id DESC');
    }

    /**
     * Salva un file arrivato da un modulo ($_FILES['...']).
     * @return array<string,mixed>|string la riga salvata oppure il messaggio d'errore
     */
    public static function upload(array $file)
    {
        $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            return t('article_admin.media_err_size', ['mb' => (string) self::maxMb()]);
        }
        if ($err !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            return t('article_admin.media_err_upload');
        }
        $tmp = (string) $file['tmp_name'];
        if ((int) filesize($tmp) > self::maxMb() * 1048576) {
            return t('article_admin.media_err_size', ['mb' => (string) self::maxMb()]);
        }
        $info = @getimagesize($tmp);
        if (!$info || !isset(self::TYPES[$info[2]])) {
            return t('article_admin.media_err_type');
        }
        [$w, $h, $type] = [(int) $info[0], (int) $info[1], (int) $info[2]];
        if ($w < 1 || $h < 1 || $w * $h > self::MAX_PIXELS) {
            return t('article_admin.media_err_pixels');
        }
        [$mime, $ext] = self::TYPES[$type];
        if (!function_exists('imagecreatetruecolor')) {
            return t('article_admin.media_err_gd');
        }
        $dir = self::dir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return t('article_admin.media_err_write');
        }
        $name = mb_substr(trim(preg_replace('/[^\p{L}\p{N} ._()-]+/u', '', (string) ($file['name'] ?? '')) ?? ''), 0, 190);
        // nome del file leggibile, preso da quello caricato: diagramma-biblioteca.jpg
        $base = self::freeBase(Slug::make((string) pathinfo($name, PATHINFO_FILENAME), 80) ?: 'image', $ext);
        $name = $name !== '' ? $name : $base . '.' . $ext;

        if ($type === IMAGETYPE_GIF) {
            // le GIF possono essere animate: si tengono così come sono
            $main = $base . '.gif';
            if (!@copy($tmp, $dir . '/' . $main)) {
                return t('article_admin.media_err_write');
            }
            $small = null;
            $outW = $w;
            $outH = $h;
        } else {
            $img = self::load($tmp, $type);
            if (!$img) {
                return t('article_admin.media_err_type');
            }
            $img = self::orient($img, $tmp, $type);
            $outW = imagesx($img);
            $outH = imagesy($img);
            $scale = min(1, self::MAX_WIDTH / $outW, self::MAX_HEIGHT / $outH);
            if ($scale < 1) {
                $img = self::resize($img, (int) round($outW * $scale), (int) round($outH * $scale));
                $outW = imagesx($img);
                $outH = imagesy($img);
            }
            $main = $base . '.' . $ext;
            if (!self::save($img, $dir . '/' . $main, $type)) {
                imagedestroy($img);
                return t('article_admin.media_err_write');
            }
            $small = null;
            if ($outW > self::SMALL_WIDTH * 1.2) {
                $copy = self::resize($img, self::SMALL_WIDTH, (int) round($outH * self::SMALL_WIDTH / $outW), false);
                $small = $base . '-' . self::SMALL_WIDTH . '.' . $ext;
                if (!self::save($copy, $dir . '/' . $small, $type)) {
                    $small = null;
                }
                imagedestroy($copy);
            }
            imagedestroy($img);
        }
        $row = [
            'file' => $main,
            'small' => $small,
            'mime' => $mime,
            'width' => $outW,
            'height' => $outH,
            'bytes' => (int) filesize($dir . '/' . $main),
            'name' => $name,
            'created_by' => Auth::id(),
            'created_at' => now(),
        ];
        $row['id'] = db()->insert('media', $row);
        return $row;
    }

    /**
     * Cambia il nome del file (senza estensione). Le pagine degli articoli che
     * usano l'immagine vengono preparate di nuovo con il nuovo indirizzo.
     * @return string|null null se riuscito, altrimenti il messaggio d'errore
     */
    public static function rename(int $id, string $base): ?string
    {
        $m = self::find($id);
        if (!$m) {
            return t('errors.http_404');
        }
        $base = strtolower(trim($base));
        $ext = (string) pathinfo((string) $m['file'], PATHINFO_EXTENSION);
        if (!Slug::valid($base) || strlen($base) > 80) {
            return t('article_admin.media_err_name');
        }
        if ($base . '.' . $ext === $m['file']) {
            return null;
        }
        if (self::taken($base, $ext)) {
            return t('article_admin.media_err_name_taken');
        }
        $dir = self::dir();
        $file = $base . '.' . $ext;
        $small = $m['small'] ? $base . '-' . self::SMALL_WIDTH . '.' . $ext : null;
        if (!@rename($dir . '/' . $m['file'], $dir . '/' . $file)) {
            return t('article_admin.media_err_write');
        }
        if ($small !== null && !@rename($dir . '/' . $m['small'], $dir . '/' . $small)) {
            $small = null;
        }
        db()->update('media', ['file' => $file, 'small' => $small], 'id = :id', ['id' => $id]);
        foreach (db()->all('SELECT id, blocks FROM article_texts WHERE media_ids LIKE ?', ['%,' . $id . ',%']) as $t) {
            $cols = Articles::renderColumns(ArticleRenderer::normalize((string) $t['blocks']));
            unset($cols['blocks']);
            db()->update('article_texts', $cols, 'id = :id', ['id' => (int) $t['id']]);
        }
        return null;
    }

    /** Nome libero: diagramma, diagramma-2, diagramma-3... */
    private static function freeBase(string $base, string $ext): string
    {
        $try = $base;
        for ($n = 2; self::taken($try, $ext); $n++) {
            $try = $base . '-' . $n;
        }
        return $try;
    }

    private static function taken(string $base, string $ext): bool
    {
        // anche la copia piccola (nome-800) non deve finire sopra un altro file
        foreach ([$base . '.' . $ext, $base . '-' . self::SMALL_WIDTH . '.' . $ext] as $f) {
            if (is_file(self::dir() . '/' . $f)) {
                return true;
            }
        }
        return (bool) db()->value('SELECT id FROM media WHERE file = ? OR small = ?', [$base . '.' . $ext, $base . '.' . $ext]);
    }

    /** Quante versioni di articoli usano l'immagine */
    public static function usage(int $id): int
    {
        return (int) db()->value("SELECT COUNT(*) FROM article_texts WHERE media_ids LIKE ?", ['%,' . $id . ',%']);
    }

    /** Cancella l'immagine se nessun articolo la usa. @return bool cancellata */
    public static function delete(int $id): bool
    {
        $m = self::find($id);
        if (!$m || self::usage($id) > 0) {
            return false;
        }
        foreach ([$m['file'], $m['small']] as $f) {
            $path = self::dir() . '/' . basename((string) $f);
            if ($f && is_file($path)) {
                @unlink($path);
            }
        }
        db()->run('DELETE FROM media WHERE id = ?', [$id]);
        return true;
    }

    public static function maxMb(): int
    {
        $limits = [(int) config('articles.max_upload_mb', 10)];
        foreach (['upload_max_filesize', 'post_max_size'] as $ini) {
            $bytes = self::iniBytes((string) ini_get($ini));
            if ($bytes > 0) {
                $limits[] = (int) floor($bytes / 1048576);
            }
        }
        return max(1, min($limits));
    }

    // ------------------------------------------------------------------
    /** @return resource|\GdImage|false */
    private static function load(string $path, int $type)
    {
        switch ($type) {
            case IMAGETYPE_JPEG:
                return function_exists('imagecreatefromjpeg') ? @imagecreatefromjpeg($path) : false;
            case IMAGETYPE_PNG:
                return function_exists('imagecreatefrompng') ? @imagecreatefrompng($path) : false;
            case IMAGETYPE_WEBP:
                return function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : false;
        }
        return false;
    }

    /** Le foto dei telefoni sono spesso salvate "di lato" con l'indicazione per ruotarle */
    private static function orient($img, string $path, int $type)
    {
        if ($type !== IMAGETYPE_JPEG || !function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $o = (int) ($exif['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($angle !== 0) {
            $rotated = imagerotate($img, $angle, 0);
            if ($rotated) {
                imagedestroy($img);
                return $rotated;
            }
        }
        return $img;
    }

    private static function resize($img, int $w, int $h, bool $destroy = true)
    {
        $out = imagecreatetruecolor(max(1, $w), max(1, $h));
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 255, 255, 255, 127));
        imagecopyresampled($out, $img, 0, 0, 0, 0, $w, $h, imagesx($img), imagesy($img));
        if ($destroy) {
            imagedestroy($img);
        }
        return $out;
    }

    private static function save($img, string $path, int $type): bool
    {
        switch ($type) {
            case IMAGETYPE_JPEG:
                imageinterlace($img, true);
                return @imagejpeg($img, $path, 82);
            case IMAGETYPE_PNG:
                imagesavealpha($img, true);
                return @imagepng($img, $path, 9);
            case IMAGETYPE_WEBP:
                imagesavealpha($img, true);
                return function_exists('imagewebp') && @imagewebp($img, $path, 80);
        }
        return false;
    }

    private static function iniBytes(string $v): int
    {
        $v = trim($v);
        if ($v === '' || $v === '-1') {
            return 0;
        }
        $n = (int) $v;
        switch (strtolower(substr($v, -1))) {
            case 'g':
                return $n * 1073741824;
            case 'm':
                return $n * 1048576;
            case 'k':
                return $n * 1024;
        }
        return $n;
    }
}
