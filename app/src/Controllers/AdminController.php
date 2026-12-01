<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\Maintenance;
use App\Stats;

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

        page('admin/stats', [
            'title' => t('admin.stats_title'),
            'days' => $days,
            'ranges' => self::RANGES,
            'from' => $from,
            'to' => $to,
            'summary' => Stats::summary($from, $to),
            'previous' => Stats::summary($prevFrom, $prevTo),
            'daily' => Stats::daily($from, $to),
            'pages' => Stats::breakdown('route', $from, $to, 12),
            'referrers' => Stats::breakdown('referrer', $from, $to, 12),
            'refPages' => Stats::breakdown('ref_page', $from, $to, 12),
            'utmSources' => Stats::breakdown('utm_source', $from, $to, 8),
            'utmMediums' => Stats::breakdown('utm_medium', $from, $to, 8),
            'utmCampaigns' => Stats::breakdown('utm_campaign', $from, $to, 8),
            'devices' => Stats::breakdown('device', $from, $to, 5),
            'browsers' => Stats::breakdown('browser', $from, $to, 8),
            'browserVersions' => Stats::breakdown2('browser', 'browser_ver', $from, $to, 12),
            'systems' => Stats::breakdown('os', $from, $to, 8),
            'systemVersions' => Stats::breakdown2('os', 'os_ver', $from, $to, 12),
            'deviceModels' => Stats::breakdown2('device_brand', 'device_model', $from, $to, 12),
            'inApp' => Stats::breakdown('in_app', $from, $to, 8),
            'screens' => Stats::breakdown('screen', $from, $to, 10),
            'viewports' => Stats::viewports($from, $to),
            'densities' => Stats::breakdown('dpr', $from, $to, 6),
            'connections' => Stats::breakdown('connection', $from, $to, 5),
            'languages' => Stats::breakdown('lang', $from, $to, 10),
            'pageLangs' => Stats::breakdown('page_lang', $from, $to, 8),
            'countries' => Stats::breakdown('country', $from, $to, 20),
            'countrySources' => Stats::breakdown('country_src', $from, $to, 3),
            'timezones' => Stats::breakdown('timezone', $from, $to, 10),
            'entries' => Stats::entryExit($from, $to, true),
            'exits' => Stats::entryExit($from, $to, false),
            'engagement' => Stats::engagementByPage($from, $to),
            'quality' => Stats::quality($from, $to),
            'bots' => Stats::bots($from, $to),
            'hourly' => Stats::hourly($from, $to),
            'events' => Stats::events($from, $to),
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
}
