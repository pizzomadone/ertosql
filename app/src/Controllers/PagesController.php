<?php
declare(strict_types=1);

namespace App\Controllers;

final class PagesController
{
    public function home(): void
    {
        // ultimi articoli nella lingua della pagina (solo se ce ne sono)
        $lang = \App\I18n::lang();
        $articles = in_array($lang, \App\Articles::publishedLangs(), true) ? \App\Articles::published($lang, null, 3, 0, true) : [];
        page('pages/home', [
            'articles' => $articles,
            'articleCovers' => \App\Media::findMany(array_column($articles, 'cover_media')),
            'title' => t('home.meta_title'),
            'description' => t('home.meta_description'),
            'bodyClass' => 'page-home',
            'config' => js_config([], ['home']),
            'schema' => [
                [
                    '@type' => 'WebSite',
                    '@id' => absolute_url('/', '') . '#website',
                    'name' => 'ERtoSQL',
                    'url' => absolute_url('/'),
                    'description' => t('home.meta_description'),
                    'inLanguage' => \App\I18n::lang(),
                    'publisher' => ['@id' => absolute_url('/', '') . '#organization'],
                ],
                schema_publisher(),
                schema_app(),
            ],
        ]);
    }

    public function examples(): void
    {
        $items = [];
        foreach (['music', 'kennel', 'school', 'movies', 'university'] as $i => $key) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $i + 1,
                'name' => t('examples.' . $key . '_title'),
                'url' => absolute_url('/editor') . '?example=' . $key,
            ];
        }
        page('pages/examples', [
            'title' => t('examples.meta_title'),
            'description' => t('examples.meta_description'),
            'bodyClass' => 'page-examples',
            'config' => js_config(),
            'schema' => [
                [
                    '@type' => 'CollectionPage',
                    'name' => t('examples.meta_title'),
                    'description' => t('examples.meta_description'),
                    'url' => absolute_url('/examples'),
                    'inLanguage' => \App\I18n::lang(),
                    'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => $items],
                ],
                schema_breadcrumb([[t('nav.home'), '/'], [t('nav.examples'), '/examples']]),
            ],
        ]);
    }

    /** Pagina "Da SQL a diagramma E/R": incolla i CREATE TABLE e apri l'editor */
    public function sqlImport(): void
    {
        $faq = [];
        foreach ([1, 2, 3, 4, 5] as $i) {
            $faq[] = [
                '@type' => 'Question',
                'name' => t('sqlpage.q_' . $i),
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => t('sqlpage.a_' . $i)],
            ];
        }
        page('pages/sql-import', [
            'title' => t('sqlpage.meta_title'),
            'description' => t('sqlpage.meta_description'),
            'bodyClass' => 'page-sql-import',
            'config' => js_config(['editorUrl' => url('/editor', ['import' => '1'])]),
            'schema' => [
                [
                    '@type' => 'WebPage',
                    'name' => t('sqlpage.title'),
                    'description' => t('sqlpage.meta_description'),
                    'url' => absolute_url('/sql-to-er-diagram'),
                    'inLanguage' => \App\I18n::lang(),
                    'dateModified' => date('c', self::modified('/sql-to-er-diagram')),
                    'isPartOf' => ['@id' => absolute_url('/', '') . '#website'],
                ],
                ['@type' => 'FAQPage', 'mainEntity' => $faq],
                schema_app(),
                schema_breadcrumb([[t('nav.home'), '/'], [t('sqlpage.title'), '/sql-to-er-diagram']]),
            ],
        ]);
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        $lines = ["User-agent: *", 'Disallow: ' . url('/api/', [], ''), 'Disallow: ' . url('/thumb/', [], '')];
        foreach (array_keys(\App\I18n::available()) as $code) {
            // Le pagine di accesso e registrazione restano visitabili ma hanno "noindex"
            foreach (['/p/', '/admin', '/account', '/projects', '/reset-password/', '/privacy/contact', '/cookies/statistics'] as $path) {
                $lines[] = 'Disallow: ' . url($path, [], $code);
            }
        }
        // Link del menu lingue (?lang=xx): rimandano alla pagina tradotta, già nella sitemap
        $lines[] = 'Disallow: /*?lang=';
        $lines[] = 'Disallow: /*&lang=';
        $lines[] = '';
        $lines[] = 'Sitemap: ' . absolute_url('/sitemap.xml', '');
        echo implode("\n", array_unique($lines)) . "\n";
    }

    /** Data dell'ultima modifica di una pagina: il file della vista o delle traduzioni più recente */
    private static function modified(string $page, ?string $lang = null): int
    {
        $lang = $lang ?? \App\I18n::lang();
        $views = [
            '/' => ['pages/home.php'],
            '/editor' => ['editor.php'],
            '/examples' => ['pages/examples.php'],
            '/sql-to-er-diagram' => ['pages/sql-import.php'],
            '/privacy' => ['pages/privacy.' . $lang . '.php'],
        ];
        $files = [ERTOSQL_ROOT . '/lang/' . $lang . '.php'];
        foreach ($views[$page] ?? [] as $v) {
            $files[] = ERTOSQL_ROOT . '/app/views/' . $v;
        }
        $t = 0;
        foreach ($files as $f) {
            if (is_file($f)) {
                $t = max($t, (int) filemtime($f));
            }
        }
        return $t ?: time();
    }

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        // Le pagine legali sono noindex: non vanno nella mappa del sito
        $pages = ['/' => '1.0', '/editor' => '0.9', '/sql-to-er-diagram' => '0.9', '/examples' => '0.8'];
        $langs = array_keys(\App\I18n::available());
        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($pages as $p => $priority) {
            foreach ($langs as $lang) {
                $out .= '  <url><loc>' . e(absolute_url($p, $lang)) . '</loc>';
                $out .= '<lastmod>' . date('Y-m-d', self::modified($p, $lang)) . '</lastmod>';
                foreach ($langs as $alt) {
                    $out .= '<xhtml:link rel="alternate" hreflang="' . e($alt) . '" href="' . e(absolute_url($p, $alt)) . '"/>';
                }
                $out .= '<xhtml:link rel="alternate" hreflang="x-default" href="' . e(absolute_url($p, (string) config('default_lang', 'en'))) . '"/>';
                $out .= '<priority>' . $priority . '</priority></url>' . "\n";
            }
        }
        $out .= self::standalonePagesSitemap($langs);
        $out .= self::articlesSitemap($langs);
        $out .= '</urlset>' . "\n";
        echo $out;
    }

    /** Pagine a sé pubblicate (come la guida), con i collegamenti tra le lingue in cui esistono */
    private static function standalonePagesSitemap(array $langs): string
    {
        $rows = db()->all(
            "SELECT t.article_id, t.lang, t.slug, t.updated_at FROM article_texts t JOIN articles a ON a.id = t.article_id
             WHERE t.status = 'published' AND a.category_id IS NULL ORDER BY t.article_id, t.lang"
        );
        $byPage = [];
        foreach ($rows as $r) {
            if (in_array($r['lang'], $langs, true)) {
                $byPage[(int) $r['article_id']][(string) $r['lang']] = $r;
            }
        }
        $default = (string) config('default_lang', 'en');
        $out = '';
        foreach ($byPage as $texts) {
            $alts = [];
            foreach ($texts as $lang => $r) {
                $alts[$lang] = '/' . $r['slug'];
            }
            foreach ($texts as $lang => $r) {
                $out .= '  <url><loc>' . e(absolute_url($alts[$lang], $lang)) . '</loc>';
                $out .= '<lastmod>' . date('Y-m-d', strtotime((string) $r['updated_at']) ?: time()) . '</lastmod>';
                if (count($alts) > 1) {
                    foreach ($alts as $alt => $altPath) {
                        $out .= '<xhtml:link rel="alternate" hreflang="' . e($alt) . '" href="' . e(absolute_url($altPath, $alt)) . '"/>';
                    }
                    if (isset($alts[$default])) {
                        $out .= '<xhtml:link rel="alternate" hreflang="x-default" href="' . e(absolute_url($alts[$default], $default)) . '"/>';
                    }
                }
                $out .= '<priority>0.8</priority></url>' . "\n";
            }
        }
        return $out;
    }

    /** Articoli pubblicati, categorie ed elenco, con i collegamenti tra le lingue che esistono */
    private static function articlesSitemap(array $langs): string
    {
        $langsWith = array_values(array_intersect($langs, \App\Articles::publishedLangs()));
        if (!$langsWith) {
            return '';
        }
        $entry = function (string $lang, string $path, array $alts, string $lastmod, string $priority): string {
            $x = '  <url><loc>' . e(absolute_url($path, $lang)) . '</loc><lastmod>' . e($lastmod) . '</lastmod>';
            if (count($alts) > 1) {
                foreach ($alts as $alt => $altPath) {
                    $x .= '<xhtml:link rel="alternate" hreflang="' . e($alt) . '" href="' . e(absolute_url($altPath, $alt)) . '"/>';
                }
            }
            return $x . '<priority>' . $priority . '</priority></url>' . "\n";
        };
        $rows = db()->all(
            "SELECT t.article_id, t.lang, t.slug, t.updated_at, a.category_id FROM article_texts t JOIN articles a ON a.id = t.article_id
             WHERE t.status = 'published' AND a.category_id IS NOT NULL ORDER BY t.article_id, t.lang"
        );
        $byArticle = [];
        $catLangs = [];
        $latest = [];
        foreach ($rows as $r) {
            if (!in_array($r['lang'], $langsWith, true)) {
                continue;
            }
            $byArticle[(int) $r['article_id']][(string) $r['lang']] = $r;
            $catLangs[(int) $r['category_id']][(string) $r['lang']] = max($catLangs[(int) $r['category_id']][(string) $r['lang']] ?? '', (string) $r['updated_at']);
            $latest[(string) $r['lang']] = max($latest[(string) $r['lang']] ?? '', (string) $r['updated_at']);
        }
        $out = '';
        $indexAlts = array_fill_keys(array_keys($latest), '/articles');
        foreach ($latest as $lang => $date) {
            $out .= $entry($lang, '/articles', $indexAlts, date('Y-m-d', strtotime($date) ?: time()), '0.7');
        }
        $cats = \App\Articles::categories();
        foreach ($catLangs as $catId => $byLang) {
            if (!isset($cats[$catId])) {
                continue;
            }
            $alts = [];
            foreach (array_keys($byLang) as $lang) {
                $alts[$lang] = \App\Articles::categoryPath($cats[$catId], $lang);
            }
            foreach ($byLang as $lang => $date) {
                $out .= $entry($lang, $alts[$lang], $alts, date('Y-m-d', strtotime($date) ?: time()), '0.6');
            }
        }
        foreach ($byArticle as $texts) {
            $alts = [];
            foreach ($texts as $lang => $r) {
                $alts[$lang] = \App\Articles::path((string) $r['slug'], $r['category_id'], $lang);
            }
            foreach ($texts as $lang => $r) {
                $out .= $entry($lang, $alts[$lang], $alts, date('Y-m-d', strtotime((string) $r['updated_at']) ?: time()), '0.7');
            }
        }
        return $out;
    }
}
