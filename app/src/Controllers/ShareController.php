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

        $config = [
            'project' => [
                'id' => (int) $p['id'],
                'title' => (string) $p['title'],
                'notation' => (string) $p['notation'],
                'data' => json_decode((string) $p['data'], true),
                'shareToken' => (string) $p['share_token'],
            ],
            'csrf' => csrf_token(),
            'base' => url('/'),
            'lang' => \App\I18n::lang(),
            'i18n' => \App\I18n::jsStrings(),
            'fonts' => [
                'regular' => asset('fonts/atkinson-hyperlegible-latin-400-normal.woff2'),
                'bold' => asset('fonts/atkinson-hyperlegible-latin-700-normal.woff2'),
                'italic' => asset('fonts/atkinson-hyperlegible-latin-400-italic.woff2'),
            ],
        ];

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
