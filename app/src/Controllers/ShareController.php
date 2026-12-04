<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Projects;

final class ShareController
{
    public function show(string $token): void
    {
        $p = Projects::findByToken($token);
        if (!$p) {
            // Potrebbe essere un progetto ospite scaduto
            http_response_code(404);
            page('errors/expired', ['title' => t('share.not_found_title'), 'noindex' => true]);
            return;
        }
        $owner = Projects::canEdit($p);
        if ((int) $p['share_enabled'] !== 1 && !$owner) {
            abort(404, t('share.disabled'));
        }

        if (!$owner) {
            $seen = $_SESSION['_seen_projects'] ?? [];
            if (!in_array((int) $p['id'], $seen, true)) {
                db()->run('UPDATE projects SET views = views + 1 WHERE id = ?', [(int) $p['id']]);
                $seen[] = (int) $p['id'];
                $_SESSION['_seen_projects'] = array_slice($seen, -100);
            }
        }

        $config = js_config([
            'project' => [
                'id' => (int) $p['id'],
                'title' => (string) $p['title'],
                'notation' => (string) $p['notation'],
                'data' => json_decode((string) $p['data'], true),
                'shareToken' => (string) $p['share_token'],
            ],
            'fonts' => [
                'regular' => asset('fonts/atkinson-hyperlegible-latin-400-normal.woff2'),
                'bold' => asset('fonts/atkinson-hyperlegible-latin-700-normal.woff2'),
                'italic' => asset('fonts/atkinson-hyperlegible-latin-400-italic.woff2'),
            ],
        ]);

        page('share', [
            'title' => (string) $p['title'],
            'project' => $p,
            'owner' => $owner,
            'config' => $config,
            'noindex' => true,
            'bodyClass' => 'page-share',
            'ogImage' => null,
        ]);
    }

    /**
     * Diagramma da incorporare in altri siti (blog, Moodle, siti dei corsi) con un iframe.
     * Pagina minima: il disegno in sola lettura e, sotto, il titolo e "Creato con ERtoSQL".
     */
    public function embed(string $token): void
    {
        // questa pagina, e solo questa, si può mostrare dentro siti di altri
        header_remove('X-Frame-Options');
        header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; frame-ancestors *; base-uri 'self'; form-action 'self'");
        header('X-Robots-Tag: noindex');

        $p = config('branding.embed', true) ? Projects::findByToken($token) : null;
        if (!$p || (int) $p['share_enabled'] !== 1) {
            http_response_code(404);
            echo view('embed', ['project' => null, 'config' => null, 'utm' => []]);
            return;
        }
        $host = \App\Stats::recordEmbed();
        // i clic dall'incorporamento arrivano dal nostro dominio: senza questi
        // parametri nelle statistiche sembrerebbero visite dirette
        $utm = ['utm_source' => 'embed', 'utm_medium' => 'referral'] + ($host !== null ? ['utm_content' => $host] : []);
        $config = js_config([
            'project' => [
                'id' => (int) $p['id'],
                'title' => (string) $p['title'],
                'notation' => (string) $p['notation'],
                'data' => json_decode((string) $p['data'], true),
            ],
        ]);
        echo view('embed', ['project' => $p, 'config' => $config, 'utm' => $utm]);
    }

    public function thumb(string $id): void
    {
        $p = Projects::find((int) $id);
        if (!$p || empty($p['thumb']) || (!Projects::canEdit($p) && (int) $p['share_enabled'] !== 1)) {
            http_response_code(404);
            exit;
        }
        header_remove('Content-Security-Policy');
        header('Content-Type: image/svg+xml; charset=utf-8');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
        header('Cache-Control: private, max-age=300');
        echo $p['thumb'];
    }
}
