<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Auth;
use App\Csrf;
use App\Legal;
use App\Mailer;
use App\Maintenance;
use App\Stats;
use App\StatsReport;
use App\StatsRollup;
use App\StatsSessions;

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
            'embeds' => $r->top('embed', 12, 'views'),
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
            'retention' => $r->retention(),
            'channels' => $r->channels(),
            'storage' => StatsReport::storage(),
            'live' => Stats::liveVisitors(5),
            'totals' => Stats::totals(),
            'noindex' => true,
            'bodyClass' => 'page-admin',
            'adminTab' => 'stats',
        ]);
    }

    // ------------------------------------------------------------------
    // Visite in dettaglio (ultimi stats.raw_days giorni)
    // ------------------------------------------------------------------
    public const CHANNELS = ['direct', 'search', 'ai', 'social', 'education', 'email', 'ads', 'campaign', 'referral'];

    /** Filtri dalla richiesta, già controllati */
    private function visitFilters(): array
    {
        $f = [
            'channel' => (string) ($_GET['channel'] ?? ''),
            'type' => (string) ($_GET['type'] ?? ''),
            'did' => (string) ($_GET['did'] ?? ''),
            'country' => strtoupper((string) ($_GET['country'] ?? '')),
        ];
        if (!in_array($f['channel'], self::CHANNELS, true)) {
            $f['channel'] = '';
        }
        if (!in_array($f['type'], ['new', 'returning', 'unknown'], true)) {
            $f['type'] = '';
        }
        if (!in_array($f['did'], ['editor', 'action', 'signup'], true)) {
            $f['did'] = '';
        }
        if (!preg_match('/^[A-Z]{2}$/', $f['country'])) {
            $f['country'] = '';
        }
        return $f;
    }

    public function visits(): void
    {
        Auth::requireAdmin();
        $days = StatsSessions::days();
        $day = (string) ($_GET['day'] ?? '');
        if (!isset($days[$day])) {
            $day = $days ? (string) array_key_first($days) : date('Y-m-d');
        }
        $filters = $this->visitFilters();
        $all = isset($days[$day]) ? StatsSessions::forDay($day) : [];
        $countries = [];
        foreach ($all as $s) {
            if ($s['country']) {
                $countries[strtoupper((string) $s['country'])] = true;
            }
        }
        ksort($countries);
        $sessions = StatsSessions::filter($all, $filters);
        $pages = max(1, (int) ceil(count($sessions) / StatsSessions::PER_PAGE));
        $page = max(1, min($pages, (int) ($_GET['page'] ?? 1)));

        page('admin/visits', [
            'title' => t('admin.visits_title'),
            'noindex' => true,
            'bodyClass' => 'page-admin',
            'adminTab' => 'visits',
            'rawDays' => (int) config('stats.raw_days', 30),
            'days' => $days,
            'day' => $day,
            'filters' => $filters,
            'channels' => self::CHANNELS,
            'countries' => array_keys($countries),
            'dayTotals' => StatsSessions::totals($all),
            'filteredCount' => count($sessions),
            'sessions' => array_slice($sessions, ($page - 1) * StatsSessions::PER_PAGE, StatsSessions::PER_PAGE),
            'page' => $page,
            'pages' => $pages,
            'overview' => StatsSessions::overview(),
        ]);
    }

    /** Toglie una visita dalle statistiche (es. una propria, fatta prima di entrare) */
    public function deleteVisit(): void
    {
        Auth::requireAdmin();
        Csrf::check();
        $day = (string) ($_POST['day'] ?? '');
        $key = (string) ($_POST['key'] ?? '');
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) && preg_match('/^[a-f0-9]{16}$/', $key)) {
            Stats::deleteSession($day, $key);
            flash('success', t('admin.v_deleted'));
        }
        redirect('/admin/visits?' . http_build_query(['day' => $day]) . '#byday');
    }

    /** Visite in CSV: un giorno (con i filtri) oppure tutti i giorni disponibili */
    public function visitsCsv(): void
    {
        Auth::requireAdmin();
        $days = StatsSessions::days();
        $day = (string) ($_GET['day'] ?? '');
        $list = $day === 'all' ? array_reverse(array_keys($days)) : (isset($days[$day]) ? [$day] : []);
        $filters = $this->visitFilters();
        $name = 'ertosql-visits-' . ($day === 'all' ? 'last-' . count($days) . '-days' : $day) . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // così Excel riconosce le lettere accentate
        $header = true;
        foreach ($list as $d) {
            $sessions = StatsSessions::filter(array_reverse(StatsSessions::forDay($d)), $filters);
            foreach (StatsSessions::csvRows($sessions) as $i => $row) {
                if ($i === 0) {
                    if (!$header) {
                        continue;
                    }
                    $header = false;
                }
                fputcsv($out, $row, ';');
            }
        }
        if ($header) {
            foreach (StatsSessions::csvRows([]) as $row) {
                fputcsv($out, $row, ';');
            }
        }
        fclose($out);
        exit;
    }

    public function users(): void
    {
        Auth::requireAdmin();
        $q = trim((string) ($_GET['q'] ?? ''));
        $nat = strtoupper(trim((string) ($_GET['nat'] ?? '')));
        $params = [];
        $conds = [];
        if ($q !== '') {
            $conds[] = '(u.name LIKE ? OR u.surname LIKE ? OR u.email LIKE ?)';
            array_push($params, '%' . $q . '%', '%' . $q . '%', '%' . $q . '%');
        }
        if ($nat === 'NONE') {
            $conds[] = 'u.nationality IS NULL';
        } elseif (preg_match('/^[A-Z]{2}$/', $nat)) {
            $conds[] = 'u.nationality = ?';
            $params[] = $nat;
        } else {
            $nat = '';
        }
        $where = $conds ? 'WHERE ' . implode(' AND ', $conds) : '';
        // Iscritti per nazionalità (tutti, non solo quelli filtrati)
        $nationalities = db()->all('SELECT nationality, COUNT(*) AS n FROM users GROUP BY nationality ORDER BY n DESC, nationality');
        $users = db()->all(
            "SELECT u.id, u.name, u.surname, u.nationality, u.email, u.email_verified_at, u.role, u.created_at, u.last_login_at,
                    (SELECT COUNT(*) FROM projects p WHERE p.user_id = u.id) AS projects
             FROM users u {$where} ORDER BY u.created_at DESC LIMIT 500",
            $params
        );
        page('admin/users', [
            'title' => t('admin.users_title'),
            'users' => $users,
            'q' => $q,
            'nat' => $nat,
            'nationalities' => $nationalities,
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

    /** Attiva a mano un account che non ha ricevuto (o non trova) l'email di conferma */
    public function verifyUser(string $id): void
    {
        Auth::requireAdmin();
        Csrf::check();
        \App\EmailVerification::markVerified((int) $id);
        flash('success', t('admin.user_verified'));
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
                    p.expires_at, u.name AS author, u.surname AS author_surname, u.email AS author_email, LENGTH(p.data) AS size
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

    // ------------------------------------------------------------------
    // Invio delle email (SMTP o mail() di PHP) e prova
    // ------------------------------------------------------------------
    public function email(): void
    {
        Auth::requireAdmin();
        $this->emailPage(Mailer::settings(), []);
    }

    public function saveEmail(): void
    {
        Auth::requireAdmin();
        Csrf::check();
        $one = function (string $key, int $max): string {
            return mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($_POST[$key] ?? '')) ?? ''), 0, $max);
        };
        $values = [
            'from' => mb_strtolower($one('from', 191)),
            'host' => mb_strtolower($one('host', 191)),
            'port' => $one('port', 5),
            'secure' => $one('secure', 4),
            'user' => $one('user', 191),
        ];
        $pass = (string) ($_POST['pass'] ?? '');
        $errors = [];
        if ($values['from'] !== '' && !filter_var($values['from'], FILTER_VALIDATE_EMAIL)) {
            $errors['from'] = t('admin.legal_invalid_email');
        }
        if ($values['host'] !== '' && !preg_match('/^[a-z0-9]([a-z0-9.-]*[a-z0-9])?$/', $values['host'])) {
            $errors['host'] = t('admin.email_err_host');
        }
        if (!in_array($values['secure'], ['ssl', 'tls', 'none'], true)) {
            $values['secure'] = 'ssl';
        }
        $port = (int) $values['port'];
        if ($values['port'] === '') {
            $port = $values['secure'] === 'ssl' ? 465 : 587;
        }
        if ($port < 1 || $port > 65535) {
            $errors['port'] = t('admin.email_err_port');
        }
        $values['port'] = (string) $port;
        if ($values['host'] === '') {
            // con mail() di PHP utente e password non servono
            $values['user'] = '';
            $pass = '';
            $keepPass = false;
        } else {
            $keepPass = $pass === '' && empty($_POST['clear_pass']);
        }
        if ($errors) {
            $this->emailPage(array_merge(Mailer::settings(), $values), $errors);
            return;
        }
        Mailer::save($values, $keepPass ? null : $pass);
        flash('success', t('admin.email_saved'));
        redirect('/admin/email');
    }

    public function testEmail(): void
    {
        Auth::requireAdmin();
        Csrf::check();
        $user = (array) Auth::user();
        $to = mb_strtolower(trim((string) ($_POST['to'] ?? '')));
        if ($to === '') {
            $to = (string) ($user['email'] ?? '');
        }
        $_SESSION['_mail_test_to'] = $to;
        if (!\App\RateLimiter::hit('mailtest:' . (int) Auth::id(), 20, 3600)) {
            flash('error', t('auth.too_many_attempts'));
            redirect('/admin/email');
        }
        $s = Mailer::settings();
        $how = $s['host'] !== '' ? $s['host'] . ':' . $s['port'] : 'mail()';
        $ok = Mailer::send($to, t('admin.email_test_subject'), t('admin.email_test_body', [
            'site' => absolute_url('/'),
            'how' => $how,
            'from' => Mailer::fromAddress(),
            'time' => date('Y-m-d H:i:s'),
        ]));
        if ($ok) {
            flash('success', t($s['host'] !== '' ? 'admin.email_test_ok_smtp' : 'admin.email_test_ok_php', ['email' => $to]));
        } else {
            flash('error', t('admin.email_test_fail', ['error' => Mailer::lastError()]));
        }
        redirect('/admin/email');
    }

    /** @param array<string,string> $values */
    private function emailPage(array $values, array $errors): void
    {
        $user = (array) Auth::user();
        page('admin/email', [
            'title' => t('admin.email_title'),
            'noindex' => true,
            'values' => $values,
            'errors' => $errors,
            'hasPass' => Mailer::settings()['pass'] !== '',
            'from' => Mailer::fromAddress(),
            'testTo' => (string) ($_SESSION['_mail_test_to'] ?? ($user['email'] ?? '')),
            'failures' => $this->mailFailures(8),
        ]);
    }

    /** @return string[] ultimi invii non riusciti, dal registro degli errori (i più recenti per primi) */
    private function mailFailures(int $max): array
    {
        $files = glob(ERTOSQL_ROOT . '/storage/logs/app-*.log') ?: [];
        rsort($files);
        $out = [];
        foreach (array_slice($files, 0, 2) as $file) {
            $lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
            for ($i = count($lines) - 1; $i >= 0 && count($out) < $max; $i--) {
                if (strpos($lines[$i], '] ERROR [mail] ') !== false) {
                    $out[] = str_replace('] ERROR [mail] ', '] ', $lines[$i]);
                }
            }
        }
        return $out;
    }
}
