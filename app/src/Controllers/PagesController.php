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
            'config' => js_config(),
        ]);
    }

    public function privacy(): void
    {
        page('pages/privacy', ['title' => t('privacy.title'), 'bodyClass' => 'page-text']);
    }

    public function robots(): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        $lines = ["User-agent: *", 'Disallow: ' . url('/api/', [], ''), 'Disallow: ' . url('/thumb/', [], '')];
        foreach (array_keys(\App\I18n::available()) as $code) {
            foreach (['/p/', '/admin', '/account', '/projects', '/reset-password/'] as $path) {
                $lines[] = 'Disallow: ' . url($path, [], $code);
            }
        }
        $lines[] = 'Sitemap: ' . absolute_url('/sitemap.xml', '');
        echo implode("\n", array_unique($lines)) . "\n";
    }

    public function sitemap(): void
    {
        header('Content-Type: application/xml; charset=utf-8');
        $pages = ['/' => '1.0', '/editor' => '0.9', '/examples' => '0.8', '/guide' => '0.8', '/register' => '0.5', '/login' => '0.4', '/privacy' => '0.3'];
        $langs = array_keys(\App\I18n::available());
        $out = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $out .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">' . "\n";
        foreach ($pages as $p => $priority) {
            foreach ($langs as $lang) {
                $out .= '  <url><loc>' . e(absolute_url($p, $lang)) . '</loc>';
                foreach ($langs as $alt) {
                    $out .= '<xhtml:link rel="alternate" hreflang="' . e($alt) . '" href="' . e(absolute_url($p, $alt)) . '"/>';
                }
                $out .= '<changefreq>weekly</changefreq><priority>' . $priority . '</priority></url>' . "\n";
            }
        }
        $out .= '</urlset>' . "\n";
        echo $out;
    }
}
