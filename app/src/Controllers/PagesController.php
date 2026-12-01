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
            'config' => [
                'lang' => \App\I18n::lang(),
                'i18n' => \App\I18n::jsStrings(['home']),
                'base' => url('/'),
            ],
        ]);
    }

    public function guide(): void
    {
        page('pages/guide', [
            'title' => t('guide.meta_title'),
            'description' => t('guide.meta_description'),
            'bodyClass' => 'page-guide',
        ]);
    }

    public function examples(): void
    {
        page('pages/examples', [
            'title' => t('examples.meta_title'),
            'description' => t('examples.meta_description'),
            'bodyClass' => 'page-examples',
            'config' => [
                'lang' => \App\I18n::lang(),
                'i18n' => \App\I18n::jsStrings(),
                'base' => url('/'),
            ],
        ]);
    }

    public function privacy(): void
    {
        page('pages/privacy', ['title' => t('privacy.title'), 'bodyClass' => 'page-text']);
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\n"
            . "Disallow: " . url('/api/') . "\n"
            . "Disallow: " . url('/admin') . "\n"
            . "Disallow: " . url('/p/') . "\n"
            . "Disallow: " . url('/thumb/') . "\n"
            . "Disallow: " . url('/account') . "\n"
            . "Disallow: " . url('/progetti') . "\n"
            . "Sitemap: " . absolute_url('/sitemap.xml') . "\n";
    }

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $pages = ['/', '/editor', '/guida', '/esempi', '/registrati', '/login', '/privacy'];
        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($pages as $p) {
            $out .= '  <url><loc>' . e(absolute_url($p)) . '</loc><changefreq>weekly</changefreq><priority>'
                . ($p === '/' ? '1.0' : '0.7') . '</priority></url>' . "\n";
        }
        $out .= '</urlset>' . "\n";
        echo $out;
    }
}
