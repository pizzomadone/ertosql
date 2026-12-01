# ERtoSQL.com

Web app in PHP per disegnare diagrammi E/R e ottenere in automatico il
modello logico relazionale e il codice SQL.

- Due notazioni: **a riquadri** (come nei libri di testo delle superiori:
  attributi dentro le entità, linee continue/tratteggiate, zampa di gallina,
  freccia del verso di lettura) e **classica di Chen** (rombi ed ellissi,
  cardinalità `(min,max)`). Si sceglie all'inizio e si può cambiare in ogni momento.
- Commenti sul diagramma collegati a entità, associazioni o attributi.
- Attributi delle associazioni, associazioni ricorsive con ruoli,
  identificatori esterni (entità deboli), attributi multivalore, chiavi composte.
- Conversione in tempo reale: modello logico (testuale e a tabelle), vincoli
  di integrità referenziale, vincoli non esprimibili con le chiavi esterne,
  «lettura del modello» in italiano, avvisi sugli errori tipici.
- SQL per MySQL/MariaDB, PostgreSQL, SQLite e SQL Server.
- Account utente: progetti salvati senza scadenza, link di condivisione
  attivabile/disattivabile. Senza account i progetti si salvano e si
  condividono lo stesso, ma vengono eliminati dopo 15 giorni; se l'ospite si
  registra dallo stesso browser, i suoi progetti passano nell'account.
- Esportazione PNG, SVG, SQL e JSON; importazione JSON.
- Statistiche delle visite senza cookie e senza IP, con pannello di amministrazione.
- Predisposta per più lingue (oggi solo italiano).

Nessuna dipendenza esterna: PHP puro, JavaScript in moduli ES senza build,
font inclusi nel repository (nessuna chiamata a Google Fonts).

## Requisiti

- PHP 7.4 o superiore (consigliato 8.1+) con le estensioni `pdo_mysql`
  (oppure `pdo_sqlite`), `mbstring`, `dom`.
- MySQL 5.7+ / MariaDB 10.3+ oppure SQLite 3.24+.
- Apache con `mod_rewrite` (standard su cPanel).

## Installazione su cPanel con «Git Version Control»

### 1. Crea il database (consigliato MySQL)

cPanel → **Database MySQL**: crea un database (es. `account_ertosql`), un
utente con password e assegna all'utente **tutti i privilegi** sul database.
Se preferisci non usare MySQL puoi scegliere SQLite durante l'installazione.

### 2. Clona il repository

cPanel → **Git Version Control** → **Crea**:

- *Clone URL*: `https://github.com/pizzomadone/ertosql.git`
- *Repository Path*: per esempio `repositories/ertosql`

### 3. Collega il dominio — scegli una delle due strade

**A. Dominio dedicato (consigliata).** Se `ertosql.com` è un dominio
aggiuntivo o un sottodominio, in cPanel → **Domini** imposta come *document
root* la cartella `repositories/ertosql/public`. Il codice resta fuori dalla
parte pubblica e per gli aggiornamenti basta «Update from Remote».

**B. Dominio principale (`public_html`).** Se il sito deve stare in
`public_html`, usa il deploy di cPanel: in *Git Version Control* → *Manage* →
*Pull or Deploy* premi **Deploy HEAD Commit**. Il file `.cpanel.yml` copia il
codice in `~/ertosql_app` (non raggiungibile dal web) e il contenuto di
`public/` in `~/public_html`. Attenzione: i file di `public/` sovrascrivono
quelli con lo stesso nome già presenti in `public_html`.

In alternativa la document root può puntare alla cartella del repository: il
file `.htaccess` principale inoltra tutto a `public/` e blocca l'accesso a
codice, configurazione e dati.

### 4. Installazione guidata

Apri il sito nel browser: compare l'installazione guidata. Inserisci i dati
del database e dell'amministratore. Le impostazioni vengono scritte in
`config/config.php`, escluso da Git, quindi gli aggiornamenti non le
toccano. Se la cartella `config/` non è scrivibile, la pagina mostra il
contenuto del file da creare a mano.

### 5. HTTPS

Attiva il certificato da cPanel → **SSL/TLS Status** (AutoSSL). Se vuoi
forzare HTTPS aggiungi in cima a `public/.htaccess`:

```apache
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

## Aggiornamenti

*Git Version Control* → *Manage* → *Pull or Deploy* → **Update from Remote**
(e, se usi la strada B, anche **Deploy HEAD Commit**). Eventuali modifiche al
database vengono applicate da sole alla prima visita (migrazioni in
`app/migrations.php`).

## Pulizia automatica

I progetti ospite scaduti, i token vecchi e le statistiche oltre il periodo
di conservazione vengono eliminati in automatico al massimo una volta l'ora,
durante le normali visite. Se preferisci un orario fisso, in cPanel → **Cron
Job** aggiungi per esempio ogni notte:

```
php /home/ACCOUNT/repositories/ertosql/cli/cleanup.php
```

(con la strada B il percorso è `/home/ACCOUNT/ertosql_app/cli/cleanup.php`).

## Configurazione

Tutte le opzioni, con i valori predefiniti, sono in `config/defaults.php`;
si sovrascrivono in `config/config.php`. Le principali:

| Opzione | Significato |
|---|---|
| `app_url` | URL pubblico del sito, usato nei link di condivisione e nelle email |
| `guest_retention_days` | giorni di vita dei progetti creati senza account (15) |
| `registration_open` | `false` per chiudere le nuove registrazioni |
| `mail_from` | mittente delle email di recupero password |
| `stats.enabled`, `stats.retention_days`, `stats.exclude_admins` | statistiche delle visite |
| `languages`, `default_lang` | lingue disponibili (vedi sotto) |
| `debug` | `true` mostra i dettagli degli errori (solo in sviluppo) |

## Statistiche delle visite

Ogni pagina vista viene registrata con percorso, sito di provenienza,
dispositivo, browser, sistema operativo e lingua. I visitatori sono contati
con un'impronta anonima (IP + browser + sale giornaliero) che cambia ogni
giorno: nessun cookie, nessun IP salvato. Bot e crawler sono esclusi, così
come (per impostazione) le visite degli amministratori. Vengono contate anche
alcune azioni nell'editor (SQL copiato/scaricato, esportazioni, esempi aperti).
Il pannello è in `/admin` per gli utenti con ruolo amministratore.

## Lingue

Il sito è predisposto per la traduzione: tutte le stringhe sono in
`lang/it.php` e le pagine lunghe (guida, privacy) hanno una versione per
lingua (`app/views/pages/guide.it.php`). Le istruzioni per aggiungere una
lingua sono in [`lang/README.md`](lang/README.md).

## Struttura

```
app/
  bootstrap.php, helpers.php, routes.php, migrations.php
  src/            classi PHP (App, Router, Database, Auth, Stats, ...)
  src/Controllers/
  views/          pagine PHP
cli/cleanup.php   pulizia da riga di comando
config/           defaults.php (+ config.php creato in installazione)
lang/             traduzioni
public/           document root: index.php, .htaccess, assets/
  assets/js/core/     modello, conversione E/R → relazionale → SQL
  assets/js/render/   disegno SVG delle due notazioni
  assets/js/editor/   editor grafico
storage/          database SQLite e log (non pubblico)
tests/            test della conversione e controllo delle traduzioni
```

## Sviluppo in locale

```bash
php -S 127.0.0.1:8000 -t public public/index.php   # poi apri http://127.0.0.1:8000
node tests/convert.test.mjs                         # test della conversione
python3 tests/i18n-keys.py                          # chiavi di traduzione mancanti
```

`tests/render.html` mostra gli esempi disegnati dal motore grafico se il
server viene avviato sulla cartella del repository
(`php -S 127.0.0.1:8090 -t .` e poi `/tests/render.html?ex=scuola`).
