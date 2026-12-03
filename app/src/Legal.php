<?php
declare(strict_types=1);

namespace App;

/**
 * Dati del titolare per le pagine legali (privacy, cookie, termini).
 *
 * I dati si inseriscono dal pannello di amministrazione e restano nella
 * tabella settings. Nome, indirizzo ed email NON vengono mai scritti
 * nell'HTML delle pagine: compaiono solo dopo che una persona preme il
 * pulsante "Mostra", che invia una richiesta POST con il token CSRF della
 * sessione e un timbro firmato (vedi LegalController::contact). I motori di
 * ricerca non premono pulsanti e non inviano form, i programmi che raccolgono
 * indirizzi email leggono solo l'HTML: nessuno dei due vede questi dati.
 */
final class Legal
{
    /** Data dell'ultima modifica dei testi delle pagine legali */
    public const TEXT_VERSION = '2026-12-03';

    /** Campi e lunghezza massima */
    public const FIELDS = [
        'name' => 120,      // nome e cognome (o ragione sociale)
        'address' => 200,   // indirizzo postale (facoltativo)
        'email' => 191,     // email per le richieste sulla privacy
        'pec' => 191,       // posta elettronica certificata (facoltativa)
        'vat' => 40,        // partita IVA o codice fiscale (facoltativo)
        'hosting' => 120,   // fornitore di hosting
        'country' => 60,    // paese dei server
        'region' => 10,     // 'eea' (Spazio economico europeo) | 'outside' | ''
    ];

    /** Campi mostrati con il pulsante, nell'ordine */
    private const CONTACT = ['name', 'address', 'email', 'pec', 'vat'];

    /** Tempo minimo e massimo tra il caricamento della pagina e la richiesta dei dati */
    private const MIN_SECONDS = 1;
    private const MAX_SECONDS = 6 * 3600;

    /** @var array<string,string>|null */
    private static $cache = null;

    /** @return array<string,string> */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        $out = array_fill_keys(array_keys(self::FIELDS), '');
        $out['updated'] = '';
        try {
            if (App::get()->hasDb()) {
                foreach (db()->all("SELECT k, v FROM settings WHERE k LIKE 'legal.%'") as $row) {
                    $key = substr((string) $row['k'], 6);
                    if (array_key_exists($key, $out)) {
                        $out[$key] = (string) $row['v'];
                    }
                }
            }
        } catch (\Throwable $e) {
            // tabella non ancora creata: valori vuoti
        }
        return self::$cache = $out;
    }

    public static function get(string $key): string
    {
        return self::all()[$key] ?? '';
    }

    /**
     * Salva i dati (già validati). Se qualcosa cambia aggiorna la data di
     * ultima modifica mostrata nelle pagine.
     * @param array<string,string> $values
     */
    public static function save(array $values): void
    {
        $db = db();
        $current = self::all();
        $changed = false;
        foreach (self::FIELDS as $key => $max) {
            $v = trim((string) ($values[$key] ?? ''));
            $v = function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
            if ($v !== $current[$key]) {
                Settings::set($db, 'legal.' . $key, $v);
                $changed = true;
            }
        }
        if ($changed) {
            Settings::set($db, 'legal.updated', date('Y-m-d'));
        }
        self::$cache = null;
    }

    /** Il titolare ha inserito almeno nome ed email */
    public static function configured(): bool
    {
        return self::get('name') !== '' && self::get('email') !== '';
    }

    /**
     * Righe da mostrare dopo il pulsante: [etichetta, valore, tipo]
     * @return array<int,array{0:string,1:string,2:string}>
     */
    public static function contactRows(): array
    {
        $rows = [];
        foreach (self::CONTACT as $key) {
            $v = self::get($key);
            if ($v === '') {
                continue;
            }
            $kind = in_array($key, ['email', 'pec'], true) ? 'email' : 'text';
            $rows[] = [t('legal.field_' . $key), $v, $kind];
        }
        return $rows;
    }

    /** Data di ultimo aggiornamento delle pagine (Y-m-d) */
    public static function updated(): string
    {
        $saved = self::get('updated');
        return $saved !== '' && $saved > self::TEXT_VERSION ? $saved : self::TEXT_VERSION;
    }

    /** Timbro firmato con l'ora di caricamento della pagina */
    public static function stamp(): string
    {
        $t = (string) time();
        return $t . '.' . self::sign($t);
    }

    /** Il timbro è autentico, non troppo recente (bot istantanei) e non scaduto */
    public static function stampValid(string $stamp): bool
    {
        if (!preg_match('/^(\d{9,11})\.([a-f0-9]{32})$/', $stamp, $m)) {
            return false;
        }
        if (!hash_equals(self::sign($m[1]), $m[2])) {
            return false;
        }
        $age = time() - (int) $m[1];
        return $age >= self::MIN_SECONDS && $age <= self::MAX_SECONDS;
    }

    private static function sign(string $t): string
    {
        return substr(hash_hmac('sha256', 'legal-contact|' . $t, (string) config('app_key', 'ertosql')), 0, 32);
    }
}
