<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\Projects;
use App\RateLimiter;
use App\Stats;
use App\SvgSanitizer;

/** API JSON usate dall'editor e dalla pagina "I miei progetti". */
final class ProjectApiController
{
    public function index(): void
    {
        $uid = Auth::id();
        if ($uid !== null) {
            $rows = Projects::listForUser($uid);
        } else {
            $g = Auth::guestId(false);
            $rows = $g ? Projects::listForGuest($g) : [];
        }
        json_response(['ok' => true, 'projects' => array_map([Projects::class, 'toApi'], $rows)]);
    }

    public function store(): void
    {
        Csrf::check();
        $this->throttleWrites();
        $in = json_input();
        $valid = Projects::validate($in['title'] ?? '', $in['notation'] ?? 'box', $in['data'] ?? null);
        if (is_string($valid)) {
            json_response(['ok' => false, 'error' => $valid], 422);
        }
        $thumb = isset($in['thumb']) && is_string($in['thumb']) ? SvgSanitizer::clean($in['thumb']) : null;
        $forkedFrom = isset($in['forkedFrom']) ? (int) $in['forkedFrom'] : null;
        $id = Projects::create($valid, $thumb, $forkedFrom ?: null);
        Stats::recordEvent('project_saved', Auth::check() ? 'user' : 'guest');
        $p = Projects::find($id);
        json_response(['ok' => true, 'project' => Projects::toApi((array) $p)], 201);
    }

    public function show(string $id): void
    {
        $p = $this->editable((int) $id);
        $out = Projects::toApi($p);
        $out['data'] = json_decode((string) $p['data'], true);
        json_response(['ok' => true, 'project' => $out]);
    }

    public function update(string $id): void
    {
        Csrf::check();
        $this->throttleWrites();
        $p = $this->editable((int) $id);
        $in = json_input();
        $valid = Projects::validate($in['title'] ?? $p['title'], $in['notation'] ?? $p['notation'], $in['data'] ?? $p['data']);
        if (is_string($valid)) {
            json_response(['ok' => false, 'error' => $valid], 422);
        }
        $fields = [
            'title' => $valid['title'],
            'notation' => $valid['notation'],
            'data' => $valid['data'],
            'updated_at' => now(),
        ];
        if (isset($in['thumb']) && is_string($in['thumb'])) {
            $clean = SvgSanitizer::clean($in['thumb']);
            if ($clean !== null) {
                $fields['thumb'] = $clean;
            }
        }
        db()->update('projects', $fields, 'id = :id', ['id' => (int) $p['id']]);
        json_response(['ok' => true, 'project' => Projects::toApi((array) Projects::find((int) $p['id']))]);
    }

    public function destroy(string $id): void
    {
        Csrf::check();
        $p = $this->editable((int) $id);
        db()->run('DELETE FROM projects WHERE id = ?', [(int) $p['id']]);
        json_response(['ok' => true]);
    }

    public function duplicate(string $id): void
    {
        Csrf::check();
        $this->throttleWrites();
        $p = $this->editable((int) $id);
        $valid = [
            'title' => mb_substr(t('dashboard.copy_of', ['title' => $p['title']]), 0, 150),
            'notation' => (string) $p['notation'],
            'data' => (string) $p['data'],
        ];
        $newId = Projects::create($valid, $p['thumb'] !== null ? (string) $p['thumb'] : null, (int) $p['id']);
        json_response(['ok' => true, 'project' => Projects::toApi((array) Projects::find($newId))], 201);
    }

    public function share(string $id): void
    {
        Csrf::check();
        $p = $this->editable((int) $id);
        $in = json_input();
        $fields = [];
        if (array_key_exists('enabled', $in)) {
            // Per gli ospiti il link resta sempre attivo
            $fields['share_enabled'] = (!empty($in['enabled']) || empty($p['user_id'])) ? 1 : 0;
        }
        if (!empty($in['regenerate'])) {
            $fields['share_token'] = Projects::newShareToken();
        }
        if ($fields) {
            db()->update('projects', $fields, 'id = :id', ['id' => (int) $p['id']]);
        }
        if (!empty($fields['share_enabled'])) {
            Stats::recordEvent('project_shared');
        }
        json_response(['ok' => true, 'project' => Projects::toApi((array) Projects::find((int) $p['id']))]);
    }

    public function event(): void
    {
        Csrf::check();
        $in = json_input();
        $name = (string) ($in['name'] ?? '');
        if (!RateLimiter::hit('event:' . client_ip(), 300, 3600)) {
            json_response(['ok' => false], 429);
        }
        Stats::recordEvent($name, isset($in['meta']) ? (string) $in['meta'] : null);
        json_response(['ok' => true]);
    }

    /**
     * Dati inviati dal browser con navigator.sendBeacon (schermo, fuso orario,
     * tempo sulla pagina...). Non serve il token CSRF: la richiesta vale solo
     * per la pagina vista identificata dal token casuale e può soltanto
     * completare quella riga delle statistiche.
     */
    public function hit(): void
    {
        if (Stats::enabled()) {
            try {
                Stats::recordBeacon(json_input());
            } catch (\Throwable $e) {
                \App\Log::error('Stats::recordBeacon ' . $e->getMessage());
            }
        }
        http_response_code(204);
    }

    /** @return array<string,mixed> */
    private function editable(int $id): array
    {
        $p = Projects::find($id);
        if (!$p) {
            json_response(['ok' => false, 'error' => t('errors.project_not_found')], 404);
        }
        if (!Projects::canEdit($p)) {
            json_response(['ok' => false, 'error' => t('errors.forbidden')], 403);
        }
        return $p;
    }

    private function throttleWrites(): void
    {
        $limit = Auth::check() ? 1200 : 600;
        $key = Auth::check() ? 'write:u' . Auth::id() : 'write:ip' . client_ip();
        if (!RateLimiter::hit($key, $limit, 3600)) {
            json_response(['ok' => false, 'error' => t('errors.too_many')], 429);
        }
        if (!Auth::check()) {
            // limite separato alla creazione di nuovi progetti da ospite
            $path = \App\App::get()->path;
            if ($path === '/api/projects' && !RateLimiter::hit('guestcreate:' . client_ip(), 40, 86400)) {
                json_response(['ok' => false, 'error' => t('errors.too_many_guest')], 429);
            }
        }
    }
}
