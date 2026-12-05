<?php
declare(strict_types=1);

namespace App;

/**
 * Articoli e categorie.
 *
 * Un articolo ha una sola categoria e una versione per lingua (article_texts),
 * ciascuna con titolo, indirizzo, testo e stato (bozza/pubblicata) propri.
 * Anche le categorie hanno nome e indirizzo per lingua; se in una lingua
 * mancano si usa quello della lingua predefinita.
 *
 * Un articolo senza categoria è una "pagina a sé" (come la guida): il suo
 * indirizzo sta subito dopo la lingua (/it/guide) e non compare negli elenchi.
 */
final class Articles
{
    /**
     * Indirizzi che una categoria o una pagina a sé non possono avere: sono le pagine
     * fisse del sito (categorie e pagine a sé stanno subito dopo la lingua: /it/esercizi-svolti).
     * Anche tutte le parole di due lettere sono escluse: sono i codici delle lingue.
     */
    public const RESERVED_CATEGORY_SLUGS = [
        'articles', 'editor', 'examples', 'sql-to-er-diagram', 'privacy', 'cookies', 'terms',
        'p', 'embed', 'thumb', 'login', 'register', 'verify-email', 'logout', 'forgot-password',
        'reset-password', 'projects', 'account', 'api', 'admin', 'install', 'media', 'assets',
        'sitemap', 'robots', 'index', 'manifest', 'public', 'storage', 'app', 'config', 'lang',
    ];

    /** @var array<int,array>|null */
    private static $categories = null;

    // ------------------------------------------------------------------
    // Categorie
    // ------------------------------------------------------------------

    /** @return array<int,array{id:int,position:int,texts:array<string,array<string,string>>}> in ordine */
    public static function categories(): array
    {
        if (self::$categories !== null) {
            return self::$categories;
        }
        $out = [];
        foreach (db()->all('SELECT * FROM article_categories ORDER BY position, id') as $c) {
            $out[(int) $c['id']] = ['id' => (int) $c['id'], 'position' => (int) $c['position'], 'texts' => []];
        }
        foreach (db()->all('SELECT * FROM article_category_texts') as $t) {
            if (isset($out[(int) $t['category_id']])) {
                $out[(int) $t['category_id']]['texts'][(string) $t['lang']] = $t;
            }
        }
        return self::$categories = $out;
    }

    /** Dopo una modifica delle categorie */
    public static function forgetCategories(): void
    {
        self::$categories = null;
    }

    public static function reservedCategorySlug(string $slug): bool
    {
        return in_array($slug, self::RESERVED_CATEGORY_SLUGS, true) || preg_match('/^[a-z]{2}$/', $slug) === 1;
    }

    /** Nome, indirizzo e descrizione della categoria nella lingua chiesta (o in quella predefinita) */
    public static function categoryText(array $cat, string $lang): array
    {
        $texts = $cat['texts'] ?? [];
        $t = $texts[$lang] ?? $texts[(string) config('default_lang', 'en')] ?? (reset($texts) ?: null);
        return [
            'name' => (string) ($t['name'] ?? ('#' . ($cat['id'] ?? ''))),
            'slug' => (string) ($t['slug'] ?? ('c' . ($cat['id'] ?? ''))),
            'description' => isset($texts[$lang]) ? (string) $texts[$lang]['description'] : '',
            'translated' => isset($texts[$lang]),
        ];
    }

    /** Pagina della categoria: /esercizi-svolti */
    public static function categoryPath(array $cat, string $lang): string
    {
        return '/' . self::categoryText($cat, $lang)['slug'];
    }

    /** Categoria dal suo indirizzo, in qualsiasi lingua (con $onlyLang solo in quella lingua) */
    public static function categoryBySlug(string $slug, string $lang, bool $onlyLang = false): ?array
    {
        $all = self::categories();
        $id = db()->value('SELECT category_id FROM article_category_texts WHERE lang = ? AND slug = ?', [$lang, $slug]);
        if ($onlyLang) {
            return $id && isset($all[(int) $id]) ? $all[(int) $id] : null;
        }
        if (!$id) {
            $id = db()->value('SELECT category_id FROM article_category_texts WHERE slug = ? ORDER BY lang LIMIT 1', [$slug]);
        }
        if (!$id && preg_match('/^c(\d+)$/', $slug, $m)) {
            $id = $m[1];
        }
        return $id && isset($all[(int) $id]) ? $all[(int) $id] : null;
    }

    /** Lingue in cui la categoria ha almeno un articolo pubblicato */
    public static function categoryLangs(int $categoryId): array
    {
        return array_column(db()->all(
            "SELECT DISTINCT t.lang FROM article_texts t JOIN articles a ON a.id = t.article_id WHERE a.category_id = ? AND t.status = 'published'",
            [$categoryId]
        ), 'lang');
    }

    // ------------------------------------------------------------------
    // Articoli
    // ------------------------------------------------------------------

    /**
     * Pagina dell'articolo: /esercizi-svolti/la-biblioteca (categoria nella lingua dell'articolo).
     * Senza categoria è una pagina a sé: /guide
     */
    public static function path(string $slug, $categoryId, string $lang): string
    {
        $cat = self::categories()[(int) $categoryId] ?? null;
        return $cat ? self::categoryPath($cat, $lang) . '/' . $slug : '/' . $slug;
    }

    /** Pagina a sé (articolo senza categoria) dal suo indirizzo nella lingua */
    public static function findPage(string $lang, string $slug): ?array
    {
        return db()->one(
            'SELECT t.*, a.category_id, a.position FROM article_texts t JOIN articles a ON a.id = t.article_id WHERE t.lang = ? AND t.slug = ? AND a.category_id IS NULL',
            [$lang, $slug]
        );
    }

    /**
     * Problema dell'indirizzo di una pagina a sé in una lingua (null se va bene):
     * non può essere quello di una pagina fissa del sito né di una categoria.
     * @return array{0:string,1:array<string,string>}|null chiave della frase e valori
     */
    public static function pageSlugProblem(string $lang, string $slug): ?array
    {
        if (self::reservedCategorySlug($slug)) {
            return ['article_admin.err_slug_reserved', ['slug' => $slug]];
        }
        if (self::categoryBySlug($slug, $lang, true) !== null) {
            return ['article_admin.err_slug_category', ['slug' => $slug]];
        }
        return null;
    }

    /** L'indirizzo è quello di una pagina a sé in quella lingua (per non darlo a una categoria) */
    public static function pageSlugTaken(string $lang, string $slug): bool
    {
        return (bool) db()->value(
            'SELECT t.id FROM article_texts t JOIN articles a ON a.id = t.article_id WHERE t.lang = ? AND t.slug = ? AND a.category_id IS NULL',
            [$lang, $slug]
        );
    }

    /** Versione di un articolo dal suo indirizzo e lingua */
    public static function findText(string $lang, string $slug): ?array
    {
        return db()->one(
            'SELECT t.*, a.category_id, a.position FROM article_texts t JOIN articles a ON a.id = t.article_id WHERE t.lang = ? AND t.slug = ?',
            [$lang, $slug]
        );
    }

    /** @return array<string,array<string,mixed>> lingua → versione (senza il testo) */
    public static function translations(int $articleId): array
    {
        $out = [];
        foreach (db()->all('SELECT id, lang, slug, title, status, published_at, updated_at FROM article_texts WHERE article_id = ?', [$articleId]) as $r) {
            $out[(string) $r['lang']] = $r;
        }
        return $out;
    }

    /**
     * Articoli pubblicati in una lingua, nell'ordine scelto o dal più recente
     * (eventualmente di una sola categoria).
     * @return array<int,array<string,mixed>>
     */
    public static function published(string $lang, ?int $categoryId = null, int $limit = 0, int $exceptArticle = 0, bool $newestFirst = false): array
    {
        $sql = "SELECT t.article_id, t.slug, t.title, t.description, t.excerpt, t.cover_media, t.published_at, t.updated_at, a.category_id
                FROM article_texts t JOIN articles a ON a.id = t.article_id
                WHERE t.lang = ? AND t.status = 'published' AND a.category_id IS NOT NULL";
        $params = [$lang];
        if ($categoryId !== null) {
            $sql .= ' AND a.category_id = ?';
            $params[] = $categoryId;
        }
        if ($exceptArticle > 0) {
            $sql .= ' AND a.id <> ?';
            $params[] = $exceptArticle;
        }
        $sql .= $newestFirst ? ' ORDER BY t.published_at DESC, t.id DESC' : ' ORDER BY a.position, t.published_at DESC, t.id DESC';
        if ($limit > 0) {
            $sql .= ' LIMIT ' . $limit;
        }
        return db()->all($sql, $params);
    }

    /** Lingue con almeno un articolo pubblicato (salvate in settings, per non contare a ogni pagina) */
    public static function publishedLangs(): array
    {
        static $cache = null;
        if ($cache === null) {
            $v = App::get()->hasDb() ? Settings::get(db(), 'articles_langs', '') : '';
            $cache = array_values(array_filter(explode(',', (string) $v)));
        }
        return $cache;
    }

    public static function refreshPublishedLangs(): void
    {
        $langs = array_column(db()->all(
            "SELECT DISTINCT t.lang FROM article_texts t JOIN articles a ON a.id = t.article_id WHERE t.status = 'published' AND a.category_id IS NOT NULL ORDER BY t.lang"
        ), 'lang');
        Settings::set(db(), 'articles_langs', implode(',', $langs));
    }

    public static function slugTaken(string $lang, string $slug, int $exceptText = 0): bool
    {
        return (bool) db()->value('SELECT id FROM article_texts WHERE lang = ? AND slug = ? AND id <> ?', [$lang, $slug, $exceptText]);
    }

    /** Indirizzo libero partendo da $slug (aggiunge -2, -3, ...) */
    public static function freeSlug(string $lang, string $slug, int $exceptText = 0): string
    {
        $base = $slug !== '' ? $slug : 'article';
        $try = $base;
        for ($n = 2; self::slugTaken($lang, $try, $exceptText); $n++) {
            $try = $base . '-' . $n;
        }
        return $try;
    }

    /**
     * Prepara l'HTML di una versione e restituisce le colonne da salvare.
     * @param array<int,array<string,mixed>> $blocks blocchi già ripuliti
     */
    public static function renderColumns(array $blocks): array
    {
        $r = ArticleRenderer::render($blocks);
        return [
            'blocks' => (string) json_encode($blocks, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'html' => $r['html'],
            'toc' => (string) json_encode($r['toc'], JSON_UNESCAPED_UNICODE),
            'media_ids' => $r['media'] ? ',' . implode(',', $r['media']) . ',' : '',
            'cover_media' => $r['cover'],
            'cover_alt' => mb_substr($r['coverAlt'], 0, 300),
            'excerpt' => mb_substr($r['excerpt'], 0, 300),
            'render_version' => ArticleRenderer::VERSION,
        ];
    }

    /** Rigenera l'HTML se è stato preparato da una versione precedente del programma */
    public static function ensureRendered(array $text): array
    {
        if ((int) $text['render_version'] >= ArticleRenderer::VERSION) {
            return $text;
        }
        $cols = self::renderColumns(ArticleRenderer::normalize((string) $text['blocks']));
        unset($cols['blocks']);
        db()->update('article_texts', $cols, 'id = :id', ['id' => (int) $text['id']]);
        return array_merge($text, $cols);
    }

    public static function deleteArticle(int $id): void
    {
        db()->run('DELETE FROM article_texts WHERE article_id = ?', [$id]);
        db()->run('DELETE FROM articles WHERE id = ?', [$id]);
        self::refreshPublishedLangs();
    }
}
