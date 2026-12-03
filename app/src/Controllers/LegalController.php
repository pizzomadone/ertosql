<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Csrf;
use App\Legal;
use App\RateLimiter;
use App\Session;
use App\Stats;
use App\UserAgent;

/**
 * Pagine legali: informativa privacy, cookie policy, termini d'uso.
 * Le pagine non vengono indicizzate (noindex) e i dati personali del titolare
 * arrivano solo su richiesta esplicita (vedi App\Legal).
 */
final class LegalController
{
    public function privacy(): void
    {
        $this->render('privacy', 'legal.privacy_title', 'legal.privacy_description');
    }

    public function cookies(): void
    {
        $this->render('cookies', 'legal.cookies_title', 'legal.cookies_description');
    }

    public function terms(): void
    {
        $this->render('terms', 'legal.terms_title', 'legal.terms_description');
    }

    /**
     * Dati del titolare, solo con una richiesta POST fatta dal pulsante della pagina.
     * Con JavaScript risponde in JSON; senza JavaScript mostra di nuovo la pagina
     * con i dati visibili.
     */
    public function contact(): void
    {
        Csrf::check();
        $this->noIndexHeaders();
        $json = strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;

        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        $allowed = Legal::configured()
            && $ua !== '' && UserAgent::bot($ua) === null
            && Legal::stampValid((string) ($_POST['t'] ?? ''))
            && RateLimiter::hit('legal:' . client_ip(), 30, 3600);

        if (!$allowed) {
            if ($json) {
                json_response(['ok' => false, 'error' => t('legal.contact_error')], 403);
            }
            flash('error', t('legal.contact_error'));
            redirect('/privacy');
        }
        if ($json) {
            json_response(['ok' => true, 'rows' => Legal::contactRows()]);
        }
        $this->render('privacy', 'legal.privacy_title', 'legal.privacy_description', ['revealed' => Legal::contactRows()]);
    }

    /** Esclude o include di nuovo le visite di questo browser nelle statistiche */
    public function statsPreference(): void
    {
        Csrf::check();
        if (($_POST['choice'] ?? '') === 'out') {
            Session::setCookie(Stats::OPT_OUT_COOKIE, '1', time() + 365 * 86400);
            flash('success', t('legal.stats_out_done'));
        } else {
            Session::setCookie(Stats::OPT_OUT_COOKIE, '', time() - 3600);
            flash('success', t('legal.stats_in_done'));
        }
        redirect('/cookies#statistics');
    }

    private function render(string $view, string $titleKey, string $descriptionKey, array $extra = []): void
    {
        page('pages/' . $view, array_merge([
            'title' => t($titleKey),
            'description' => t($descriptionKey),
            'bodyClass' => 'page-text page-legal',
            'noindex' => true,
            'legal' => legal_vars(),
            'schema' => [schema_breadcrumb([[t('nav.home'), '/'], [t($titleKey), '/' . $view]])],
        ], $extra));
    }

    private function noIndexHeaders(): void
    {
        if (!headers_sent()) {
            header('X-Robots-Tag: noindex, nofollow, noarchive, nosnippet');
            header('Cache-Control: no-store');
        }
    }
}
