<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Projects;

final class EditorController
{
    /** Nuovo progetto: ?notation=box|chen, ?example=nome, ?fork=token */
    public function create(): void
    {
        $notation = in_array($_GET['notation'] ?? '', Projects::NOTATIONS, true) ? (string) $_GET['notation'] : null;
        $example = preg_match('/^[a-z0-9-]{1,40}$/', (string) ($_GET['example'] ?? '')) ? (string) $_GET['example'] : null;
        $initial = null;

        $fork = (string) ($_GET['fork'] ?? '');
        if ($fork !== '' && preg_match('/^[A-Za-z0-9]{6,64}$/', $fork)) {
            $src = Projects::findByToken($fork);
            if ($src && ((int) $src['share_enabled'] === 1 || Projects::canEdit($src))) {
                $initial = [
                    'id' => null,
                    'title' => mb_substr(t('dashboard.copy_of', ['title' => $src['title']]), 0, 150),
                    'notation' => (string) $src['notation'],
                    'data' => json_decode((string) $src['data'], true),
                    'forkedFrom' => (int) $src['id'],
                ];
            }
        }

        $this->render([
            'project' => $initial,
            'notation' => $notation,
            'example' => $example,
            // arrivo dalla pagina "Da SQL a diagramma E/R": lo script è nel sessionStorage
            'import' => ($_GET['import'] ?? '') === '1' && !$initial && !$example,
        ]);
    }

    public function edit(string $id): void
    {
        $p = Projects::find((int) $id);
        if (!$p) {
            abort(404, t('errors.project_not_found_long'));
        }
        if (!Projects::canEdit($p)) {
            if ((int) $p['share_enabled'] === 1) {
                redirect('/p/' . $p['share_token']);
            }
            abort(403);
        }
        $api = Projects::toApi($p);
        $api['data'] = json_decode((string) $p['data'], true);
        $this->render(['project' => $api, 'notation' => null, 'example' => null]);
    }

    /** @param array<string,mixed> $boot */
    private function render(array $boot): void
    {
        $user = Auth::user();
        $config = js_config(array_merge($boot, [
            'user' => $user ? ['name' => $user['name'], 'email' => $user['email']] : null,
            'guestDays' => (int) config('guest_retention_days', 15),
            'fonts' => [
                'regular' => asset('fonts/atkinson-hyperlegible-latin-400-normal.woff2'),
                'bold' => asset('fonts/atkinson-hyperlegible-latin-700-normal.woff2'),
                'italic' => asset('fonts/atkinson-hyperlegible-latin-400-italic.woff2'),
            ],
        ]));
        $title = !empty($boot['project']['id']) ? (string) $boot['project']['title'] : t('editor.meta_title');
        echo view('editor', ['config' => $config, 'title' => $title]);
    }
}
