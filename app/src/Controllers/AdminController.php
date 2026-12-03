<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\Legal;
use App\Maintenance;
use App\Stats;
use App\StatsReport;
use App\StatsRollup;

final class AdminController
{
    private const RANGES = [7, 30, 90, 365];

    public function stats(): void
    {
        Auth::requireAdmin();
        $days = (int) ($_GET['days'] ?? 30);
        if (!in_array($days, self::RANGES, true)) {
            $days = 30;
        }
        $to = date('Y-m-d');
        $from = date('Y-m-d', strtotime('-' . ($days - 1) . ' days'));
        $prevTo = date('Y-m-d', strtotime($from . ' -1 day'));
        $prevFrom = date('Y-m-d', strtotime($prevTo . ' -' . ($days - 1) . ' days'));

        // Prima di mostrare i dati si riassumono gli eventuali giorni rimasti indietro
        try {
            StatsRollup::catchUp(5.0);
        } catch (\Throwable $e) {
            \App\Log::error('StatsRollup: ' . $e->getMessage());
        }
        $r = new StatsReport($from, $to);
        $prev = new StatsReport($prevFrom, $prevTo);

        page('admin/stats', [
            'title' => t('admin.stats_title'),
            'days' => $days,
            'ranges' => self::RANGES,
            'from' => $from,
            'to' => $to,
            'summary' => $r->summary(),
            'previous' => $prev->summary(),
            'daily' => $r->daily(),
            'pages' => $r->top('route', 12, 'views'),
            'referrers' => $r->top('referrer', 12),
            'refPages' => $r->top('ref_page', 12),
            'utmSources' => $r->top('utm_source', 8),
            'utmMediums' => $r->top('utm_medium', 8),
            'utmCampaigns' => $r->top('utm_campaign', 8),
            'devices' => $r->top('device', 5),
            'browsers' => $r->top('browser', 8),
            'browserVersions' => $r->top('browser_ver', 12),
            'systems' => $r->top('os', 8),
            'systemVersions' => $r->top('os_ver', 12),
            'deviceModels' => $r->top('model', 12),
            'inApp' => $r->top('in_app', 8),
            'screens' => $r->top('screen', 10),
            'viewports' => $r->top('viewport', 6),
            'densities' => $r->top('dpr', 6),
            'connections' => $r->top('connection', 5),
            'languages' => $r->top('lang', 10),
            'pageLangs' => $r->top('page_lang', 8),
            'countries' => $r->top('country', 20),
            'countrySources' => $r->top('country_src', 3),
            'timezones' => $r->top('timezone', 10),
            'entries' => $r->top('entry', 8, 'views'),
            'exits' => $r->top('exit', 8, 'views'),
            'engagement' => $r->engagementByPage(),
            'quality' => $r->quality(),
            'bots' => $r->bots(),
            'hourly' => $r->hourly(),
            'events' => $r->events(),
            'storage' => StatsReport::storage(),
            'live' => Stats::liveVisitors(5),
            'totals' => Stats::totals(),
            'noindex' => true,
            'bodyClass' => 'page-admin',
            'adminTab' => 'stats',
        ]);
    }

    public function users(): void
    {
        Auth::requireAdmin();
        $q = trim((string) ($_GET['q'] ?? ''));
        $params = [];
        $where = '';
        if ($q !== '') {
            $where = 'WHERE u.name LIKE ? OR u.email LIKE ?';
            $params = ['%' . $q . '%', '%' . $q . '%'];
        }
        $users = db()->all(
            "SELECT u.id, u.name, u.email, u.role, u.created_at, u.last_login_at,
                    (SELECT COUNT(*) FROM projects p WHERE p.user_id = u.id) AS projects
             FROM users u {$where} ORDER BY u.created_at DESC LIMIT 500",
            $params
        );
        page('admin/users', [
            'title' => t('admin.users_title'),
            'users' => $users,
            'q' => $q,
            'noindex' => true,
            'bodyClass' => 'page-admin',
            'adminTab' => 'users',
        ]);
    }

    public function toggleRole(string $id): void
    {
        Auth::requireAdmin();
        Csrf::check();
        $id = (int) $id;
        if ($id === Auth::id()) {
            flash('error', t('admin.cannot_change_self'));
            redirect('/admin/users');
        }
        $u = db()->one('SELECT role FROM users WHERE id = ?', [$id]);
        if ($u) {
            db()->update('users', ['role' => $u['role'] === 'admin' ? 'user' : 'admin'], 'id = :id', ['id' => $id]);
            flash('success', t('admin.role_changed'));
        }
        redirect('/admin/users');
    }

    public function deleteUser(string $id): void
    {
        Auth::requireAdmin();
        Csrf::check();
        $id = (int) $id;
        if ($id === Auth::id()) {
            flash('error', t('admin.cannot_change_self'));
            redirect('/admin/users');
        }
        db()->run('DELETE FROM projects WHERE user_id = ?', [$id]);
        db()->run('DELETE FROM users WHERE id = ?', [$id]);
        flash('success', t('admin.user_deleted'));
        redirect('/admin/users');
    }

    public function projects(): void
    {
        Auth::requireAdmin();
        $filter = (string) ($_GET['type'] ?? 'all');
        $where = '';
        if ($filter === 'guests') {
            $where = 'WHERE p.user_id IS NULL';
        } elseif ($filter === 'users') {
            $where = 'WHERE p.user_id IS NOT NULL';
        }
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 50;
        $total = (int) db()->value("SELECT COUNT(*) FROM projects p {$where}");
        $rows = db()->all(
            "SELECT p.id, p.title, p.notation, p.share_token, p.share_enabled, p.views, p.created_at, p.updated_at,
                    p.expires_at, u.name AS author, u.email AS author_email, LENGTH(p.data) AS size
             FROM projects p LEFT JOIN users u ON u.id = p.user_id {$where}
             ORDER BY p.updated_at DESC LIMIT " . $perPage . ' OFFSET ' . (($page - 1) * $perPage)
        );
        page('admin/projects', [
            'title' => t('admin.projects_title'),
            'projects' => $rows,
            'filter' => $filter,
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $perPage)),
            'total' => $total,
            'noindex' => true,
            'bodyClass' => 'page-admin',
            'adminTab' => 'projects',
        ]);
    }

    public function deleteProject(string $id): void
    {
        Auth::requireAdmin();
        Csrf::check();
        db()->run('DELETE FROM projects WHERE id = ?', [(int) $id]);
        flash('success', t('admin.project_deleted'));
        redirect('/admin/projects');
    }

    public function maintenance(): void
    {
        Auth::requireAdmin();
        Csrf::check();
        $res = Maintenance::run(db());
        flash('success', t('admin.maintenance_done', ['count' => (string) ($res['expired_projects'] ?? 0)]));
        redirect('/admin/projects');
    }

    // ------------------------------------------------------------------
    // Dati legali (titolare del trattamento, hosting)
    // ------------------------------------------------------------------
    public function legal(): void
    {
        Auth::requireAdmin();
        page('admin/legal', [
            'title' => t('admin.legal_title'),
            'noindex' => true,
            'values' => Legal::all(),
            'errors' => [],
        ]);
    }

    public function saveLegal(): void
    {
        Auth::requireAdmin();
        Csrf::check();
        $values = [];
        foreach (array_keys(Legal::FIELDS) as $key) {
            // niente a capo: i dati vengono mostrati su una riga
            $values[$key] = trim(preg_replace('/\s+/u', ' ', (string) ($_POST[$key] ?? '')) ?? '');
        }
        $errors = [];
        if ($values['name'] === '') {
            $errors['name'] = t('admin.legal_required');
        }
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = t('admin.legal_invalid_email');
        }
        if ($values['pec'] !== '' && !filter_var($values['pec'], FILTER_VALIDATE_EMAIL)) {
            $errors['pec'] = t('admin.legal_invalid_email');
        }
        if (!in_array($values['region'], ['', 'eea', 'outside'], true)) {
            $values['region'] = '';
        }
        if ($errors) {
            page('admin/legal', [
                'title' => t('admin.legal_title'),
                'noindex' => true,
                'values' => array_merge(Legal::all(), $values),
                'errors' => $errors,
            ]);
            return;
        }
        Legal::save($values);
        flash('success', t('admin.legal_saved'));
        redirect('/admin/legal');
    }
}
