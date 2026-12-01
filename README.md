# ERtoSQL.com

A PHP web app for drawing entity-relationship diagrams that turns them, as you
draw, into a relational model and SQL code.

- **Three notations**, chosen when you start and switchable at any time:
  - **boxes**, the high school textbook style: attributes inside the entities,
    solid or dashed lines, crow’s foot, reading-direction arrow;
  - **Chen**, with diamonds, ovals and `(min,max)` cardinalities;
  - **crow’s foot with tables**, in the style of Visual Paradigm or MySQL
    Workbench: each entity is a table with columns, data types, PK/FK icons and
    nullable badges, colored headers, dashed or solid (identifying) lines, and
    N:N relationships drawn with their junction table.
- Comments on the diagram, attached to entities, relationships or attributes.
- Relationship attributes, recursive relationships with roles, external
  identifiers (weak entities), multivalued attributes, composite keys.
- Live conversion: relational model (text and tables), referential integrity
  constraints, constraints that foreign keys cannot express, the model read
  back as sentences, warnings about common mistakes.
- SQL for MySQL/MariaDB, PostgreSQL, SQLite and SQL Server.
- Accounts: saved projects never expire, share links can be turned on and
  off. Guests can save and share too, but their projects are deleted after
  15 days; if a guest signs up in the same browser, the projects move into
  the new account.
- PNG, SVG, SQL and JSON export; JSON import.
- **English first, plus Italian, Spanish, French, German and Portuguese.**
- Cookieless visitor statistics with an admin dashboard (country, versions,
  devices, in-app browsers, campaigns, engagement, bots and AI crawlers).

No external dependencies: plain PHP, ES-module JavaScript with no build step,
fonts bundled in the repository (no calls to Google Fonts).

## Requirements

- PHP 7.4 or later (8.1+ recommended) with `pdo_mysql` (or `pdo_sqlite`),
  `mbstring` and `dom`. `intl` is optional: with it, the admin dashboard shows
  country and language names instead of codes.
- MySQL 5.7+ / MariaDB 10.3+, or SQLite 3.24+.
- Apache with `mod_rewrite` (standard on cPanel).

## Installing on cPanel with “Git Version Control”

### 1. Create the database (MySQL recommended)

cPanel → **MySQL Databases**: create a database (e.g. `account_ertosql`) and a
user with a password, then give the user **all privileges** on the database.
If you would rather not use MySQL, pick SQLite during installation.

### 2. Clone the repository

cPanel → **Git Version Control** → **Create**:

- *Clone URL*: `https://github.com/pizzomadone/ertosql.git`
- *Repository Path*: for example `repositories/ertosql`

### 3. Point the domain at it (pick one)

**A. Dedicated domain (recommended).** If `ertosql.com` is an addon domain or
a subdomain, set its *document root* in cPanel → **Domains** to
`repositories/ertosql/public`. The code stays out of the public folder and
updating is just “Update from Remote”.

**B. Main domain (`public_html`).** If the site must live in `public_html`,
use the cPanel deploy: *Git Version Control* → *Manage* → *Pull or Deploy* →
**Deploy HEAD Commit**. The `.cpanel.yml` file copies the code to
`~/ertosql_app` (not reachable from the web) and the contents of `public/` to
`~/public_html`. Files from `public/` overwrite files with the same name that
are already in `public_html`.

**C.** The document root can also point at the repository folder itself: the
top-level `.htaccess` forwards everything to `public/` and blocks access to
code, configuration and data.

### 4. Guided installation

Open the site in a browser and the installer starts. Enter the database
details and the administrator account. Settings are written to
`config/config.php`, which is excluded from Git, so updates never touch it.
If the `config/` folder is not writable, the page shows the file content to
create by hand.

### 5. HTTPS

Turn on the certificate in cPanel → **SSL/TLS Status** (AutoSSL). To force
HTTPS, add at the top of `public/.htaccess`:

```apache
RewriteEngine On
RewriteCond %{HTTPS} off
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

## Administrator

The administrator account is created by the installer. It signs in from the
normal sign-in page (`/login`) and then sees **Admin** in the menu, which
opens `/admin` with three sections: statistics, users (promote to admin,
delete) and projects (browse, delete, clean up expired guest projects).

To create another administrator, or to get back in if you forgot the
password, use the cPanel **Terminal** (or SSH):

```bash
php ~/repositories/ertosql/cli/create-admin.php you@example.com
php ~/repositories/ertosql/cli/create-admin.php you@example.com --name="Your Name" --password="..."
```

If the email does not exist a new administrator is created; if it exists the
user becomes an administrator and, if you give a password, the password is
replaced. Without `--password` the script asks for it without showing it.
(With deploy option B the path is `~/ertosql_app/cli/create-admin.php`.)

## Updates

*Git Version Control* → *Manage* → *Pull or Deploy* → **Update from Remote**
(and, with option B, **Deploy HEAD Commit** as well). Database changes are
applied automatically on the first visit after the update (migrations in
`app/migrations.php`).

## Automatic cleanup

Expired guest projects, old tokens and statistics older than the retention
period are removed automatically, at most once an hour, during normal visits.
If you prefer a fixed time, add a cPanel **Cron Job**, for example every night:

```
php /home/ACCOUNT/repositories/ertosql/cli/cleanup.php
```

(with option B the path is `/home/ACCOUNT/ertosql_app/cli/cleanup.php`).

## Configuration

All options and their defaults are in `config/defaults.php`; override them in
`config/config.php`. The main ones:

| Option | Meaning |
|---|---|
| `app_url` | public URL of the site, used in share links, emails, canonical and hreflang tags |
| `guest_retention_days` | how long projects created without an account live (15) |
| `registration_open` | `false` closes new sign-ups |
| `mail_from` | sender of password reset emails |
| `stats.enabled`, `stats.retention_days`, `stats.exclude_admins` | visitor statistics |
| `languages`, `default_lang` | available languages and the default one (English) |
| `debug` | `true` shows error details (development only) |

## Languages

English is the default language and has no URL prefix (`/guide`). The other
languages live under their own prefix: `/it/guide`, `/es/guide`, `/fr/guide`,
`/de/guide`, `/pt/guide`. Every page declares its translations with
`hreflang` tags and the sitemap (`/sitemap.xml`) lists all of them, so search
engines index each language separately.

A visitor arriving on an English page without a prefix is sent to their
language when they prefer another one: first the language picked from the
menu (remembered in a cookie), then the one saved in their account, then the
browser’s `Accept-Language`. Search engines are never redirected.

Interface strings are in `lang/<code>.php`; the long pages (guide, privacy)
have one file per language in `app/views/pages/`. See
[`lang/README.md`](lang/README.md) to add a language.

## Visitor statistics

No cookies and no stored IP addresses. Visitors are counted with an anonymous
fingerprint (IP + browser + a salt that changes every day), so the same
person is recognized only within one day. Administrators are excluded by
default.

Recorded on the server for each page view:

- page, date and hour, referring site **and page**, UTM parameters
  (`utm_source`, `utm_medium`, `utm_campaign`);
- browser and version, operating system and version, device type, brand and
  model (Android), **in-app browsers** (Instagram, Facebook, TikTok,
  LinkedIn, Snapchat, WeChat, Google app, Android WebView…);
- browser language, site language viewed, **country**: from the hosting or
  CDN header when present (Cloudflare `CF-IPCountry`, CloudFront, mod_geoip…),
  otherwise from the browser time zone (sent by the browser, mapped with the
  IANA database in `app/data/timezones.php`) or from the region in
  `Accept-Language`. No IP geolocation database is needed.

Sent by the browser after the page loads (`public/assets/js/beacon.js`, via
`navigator.sendBeacon` to `/api/hit`): screen resolution, window width, pixel
density, time zone, dark mode, touch screen, connection type, load time, the
real OS version and phone model through User-Agent Client Hints (this is how
Windows 11 is told apart from Windows 10), and, when the visitor leaves, the
active time on the page and the scroll depth. Browsers that send Do Not
Track or Global Privacy Control skip these extra details.

**Bots and crawlers** are not counted as visits but stored separately by
name and category: search engines (Googlebot, Bingbot…), AI crawlers
(GPTBot, ClaudeBot, PerplexityBot, CCBot, Bytespider…), SEO tools, link
previews (WhatsApp, Telegram, Slack…), monitoring, scripts.

The dashboard at `/admin` shows traffic, countries, languages, time zones,
bounce rate, active time, scroll depth, load time, entry and exit pages,
referrers and campaigns, devices and versions, screens, in-app browsers, bots
and editor actions (SQL copied/downloaded, exports, examples opened).

## Structure

```
app/
  bootstrap.php, helpers.php, routes.php, migrations.php
  data/           time zone → country map
  src/            PHP classes (App, Router, Database, Auth, Stats, UserAgent, ...)
  src/Controllers/
  views/          PHP templates; pages/*.xx.php are the per-language long pages
cli/              cleanup.php, create-admin.php
config/           defaults.php (+ config.php written by the installer)
lang/             translations (en is the reference)
public/           document root: index.php, .htaccess, assets/
  assets/js/core/     model, E/R → relational → SQL conversion, examples
  assets/js/render/   SVG drawing of the three notations
  assets/js/editor/   graphic editor
  assets/js/beacon.js statistics sent by the browser
storage/          SQLite database and logs (not public)
tests/            conversion tests and translation check
```

## Local development

```bash
php -S 127.0.0.1:8000 -t public public/index.php   # then open http://127.0.0.1:8000
node tests/convert.test.mjs                         # conversion tests, all languages
python3 tests/i18n-keys.py                          # missing or extra translation keys
```

`tests/render.html` draws the examples with the rendering engine when the
server runs on the repository folder (`php -S 127.0.0.1:8090 -t .`, then
`/tests/render.html?ex=movies&lang=en`).
