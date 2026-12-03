<?php
declare(strict_types=1);

namespace App\Controllers;

final class PagesController
{
    public function home(): void
    {
        page('pages/home', [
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

    public function guide(): void
    {
        page('pages/guide', [
            'title' => t('guide.meta_title'),
            'description' => t('guide.meta_description'),
            'bodyClass' => 'page-guide',
            'ogType' => 'article',
            // i disegni della guida usano alcune stringhe dell'editor (lettere delle gerarchie)
            'config' => js_config(),
            'schema' => [
                [
                    '@type' => 'TechArticle',
                    'headline' => t('guide.meta_title'),
                    'description' => t('guide.meta_description'),
                    'inLanguage' => \App\I18n::lang(),
                    'url' => absolute_url('/guide'),
                    'image' => og_image(),
                    'dateModified' => date('c', self::modified('/guide')),
                    'author' => ['@id' => absolute_url('/', '') . '#organization'],
                    'publisher' => ['@id' => absolute_url('/', '') . '#organization'],
                    'about' => ['Entity-relationship model', 'Relational model', 'SQL'],
                    'isAccessibleForFree' => true,
                ],
                schema_publisher(),
                schema_breadcrumb([[t('nav.home'), '/'], [t('nav.guide'), '/guide']]),
            ],
        ]);
    }

    public function examples(): void
    {
        $items = [];
        foreach (['museums', 'hospital', 'school', 'movies', 'university'] as $i => $key) {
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
            '/' => ['pages/home.php', 'pages/_guide_figures.php'],
            '/editor' => ['editor.php'],
            '/examples' => ['pages/examples.php'],
            '/sql-to-er-diagram' => ['pages/sql-import.php'],
            '/guide' => ['pages/guide.' . $lang . '.php', 'pages/_guide_figures.php'],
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
        $pages = ['/' => '1.0', '/editor' => '0.9', '/sql-to-er-diagram' => '0.9', '/guide' => '0.8', '/examples' => '0.8'];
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
        $out .= '</urlset>' . "\n";
        echo $out;
    }
}
