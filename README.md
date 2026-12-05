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
- Generalization hierarchies (parent and child entities, total or partial,
  disjoint or overlapping, nested), turned into tables with the method chosen
  for each one: one table per entity, one table for the whole hierarchy with
  a type column, or only the children's tables.
- Live conversion: relational model (text and tables), referential integrity
  constraints, constraints that foreign keys cannot express, the model read
  back as sentences, warnings about common mistakes.
- SQL for MySQL/MariaDB, PostgreSQL, SQLite and SQL Server.
- **Import from SQL**: paste `CREATE TABLE` statements (MySQL/MariaDB dumps,
  pg_dump, SQLite, SQL Server scripts with `GO`, plain DDL) and get the
  diagram, laid out automatically. Foreign keys become 1:N or 1:1
  relationships, junction tables become N:N relationships, keys that include
  a foreign key become weak entities, keys that *are* a foreign key become
  hierarchies. Column names are kept when the SQL is generated again. If the
  script declares no foreign keys at all, links are guessed from the column
  names and listed for checking. Available from File → Import from SQL and
  from the `/sql-to-er-diagram` landing page, which previews the diagram as
  you type and hands the script to the editor through `sessionStorage`
  (nothing is sent to the server).
- **Mermaid and DBML export** (tab “Mermaid / DBML” and File menu), for
  README files on GitHub/GitLab and for dbdiagram.io.
- Accounts: saved projects never expire, share links can be turned on and
  off. Guests can save and share too, but their projects are deleted after
  15 days; if a guest signs up in the same browser, the projects move into
  the new account.
- PNG, SVG, SQL, Mermaid, DBML and JSON export; JSON and SQL import.
- **English first, plus Italian, Spanish, French, German and Portuguese.**
- Cookieless visitor statistics with an admin dashboard (country, versions,
  devices, in-app browsers, campaigns, engagement, bots and AI crawlers).
- Privacy notice, cookie policy and terms of use written for Italian and EU
  law (GDPR, Garante cookie guidelines), in all six languages, with the
  controller's details entered from the admin area and hidden from search
  engines and email harvesters (see "Legal pages" below).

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

### 2. Clone the repository into the domain's folder

ERtoSQL lives entirely in the folder of its own domain, for example
`~/ertosql.com`. It never reads or writes anywhere else in the account: code,
settings, the SQLite database, sessions, logs and cache all stay inside that
folder. (A MySQL database is the one thing kept elsewhere, in the MySQL server,
as a database of its own.)

cPanel → **Git Version Control** → **Create**:

- *Clone URL*: `https://github.com/pizzomadone/ertosql.git`
- *Repository Path*: `ertosql.com`, the domain's folder itself.

Git only clones into an empty folder. If cPanel put something in it when the
domain was added (`cgi-bin`, a placeholder `index.html`, `.well-known`), delete
it first; AutoSSL recreates `.well-known` when it needs it.

### 3. Leave the domain as it is

The domain's document root stays `ertosql.com`. The `.htaccess` at the top of
the repository sends every request to `public/` and blocks the code, the
settings, the data and the `.git` folder. Updating is just “Update from
Remote”.

(Alternative: clone into a subfolder, e.g. *Repository Path*
`ertosql.com/ertosql`, and set the domain's document root in cPanel →
**Domains** to `ertosql.com/ertosql/public`. Everything still stays inside
`ertosql.com`.)

Never use a *Repository Path* outside the domain's folder (`repositories/…`,
`public_html`, another domain's folder). The repository has no `.cpanel.yml`
and must never get one: the *Deploy HEAD Commit* button stays disabled, so
nothing is ever copied anywhere else in the account.

### 4. Guided installation

Open the site in a browser and the installer starts. Enter the database
details and the administrator account. Settings are written to
`config/config.php`, which is excluded from Git, so updates never touch it.
If the `config/` folder is not writable, the page shows the file content to
create by hand.

### 5. HTTPS

Turn on the certificate in cPanel → **SSL/TLS Status** (AutoSSL) and make
sure `app_url` in `config/config.php` starts with `https://`. With
`canonical_redirect` on (the default) the site itself sends every `http://`
request to `https://`. Don't edit the `.htaccess` files of the repository:
any file changed on the server blocks “Update from Remote”.

## Administrator

The administrator account is created by the installer. It signs in from the
normal sign-in page (`/login`) and then sees **Admin** in the menu, which
opens `/admin` with four sections: statistics, users (promote to admin,
delete), projects (browse, delete, clean up expired guest projects) and
legal information (data controller and hosting provider, see below).

To create another administrator, or to get back in if you forgot the
password, use the cPanel **Terminal** (or SSH):

```bash
php ~/ertosql.com/cli/create-admin.php you@example.com
php ~/ertosql.com/cli/create-admin.php you@example.com --name="First" --surname="Last" --password="..."
```

If the email does not exist a new administrator is created; if it exists the
user becomes an administrator and, if you give a password, the password is
replaced. Without `--password` the script asks for it without showing it.

### Email confirmation

New accounts stay inactive until the link sent by email is opened (the page
asks for one click, because some mail programs open links on their own to
check them). Signing in before that shows the “check your email” page with a
button to send the link again. Signing up again with an address that was
never confirmed replaces that registration, so nobody can hold an address
they don't own; resetting the password also confirms the address.
Unconfirmed accounts are deleted after 7 days. In Admin → Users they are
marked “to be confirmed” and can be activated by hand.

This needs the site to send email, the same as password reset. See
“Sending email” below; if mail doesn't work yet, set `signup.verify_email`
to `false` until it does.

### Sending email

*Admin → Email* sets how the site sends its emails and has a button that
sends a test message and shows the mail server's answer, plus the last
failed sends.

- **Mail server (recommended).** Create a mailbox on your domain, for example
  `noreply@yourdomain.com`, with your host's email service, then enter its
  outgoing server, port, username and password. The password is stored
  encrypted with `app_key`. Mail sent this way is signed by the email service,
  so Gmail and Outlook accept it.
- **PHP `mail()`**, used when the server field is empty. It needs nothing, but
  the messages go out unsigned: many providers, and almost every throwaway
  inbox service, drop them or file them as spam without telling anyone.

The domain's DNS needs the MX, SPF and DKIM records of the email service you
use; most services add them when you set up the mailbox. With Spaceship
hosting the mailboxes are on Spacemail (server `mail.spacemail.com`, port 465,
SSL/TLS, username = full address).

The same settings can go in `config/config.php` (`mail_from` and the `smtp`
group); what is saved in the admin page takes precedence.

## Updates

*Git Version Control* → *Manage* → *Pull or Deploy* → **Update from Remote**.
Database changes are
applied automatically on the first visit after the update (migrations in
`app/migrations.php`).

If the site doesn't change after an update, look at *HEAD Commit* in the
*Pull or Deploy* tab:

- **it shows the latest commit**: the files are up to date; check that the
  domain's document root points at the repository's `public/` folder (or at
  the repository folder) and empty any cache (LiteSpeed Cache, Cloudflare);
- **it still shows the old commit**: the pull was refused, usually because a
  file inside the repository folder was changed on the server (an edited
  `.htaccess`, a file changed with the File Manager). In cPanel → *Terminal*
  run `cd ~/ertosql.com && git status` to see which one, then
  `git checkout -- <file>` to restore it (or `git stash`), and update again.
  `config/config.php` is not tracked by Git and is never touched.

## Automatic cleanup

Expired guest projects, old tokens and abandoned session files are removed, finished days of
statistics are summarized and old visit details deleted automatically, at
most once an hour, right after a normal visit has been answered.
If you prefer a fixed time, add a cPanel **Cron Job**, for example every night:

```
php /home/ACCOUNT/ertosql.com/cli/cleanup.php
```


## Configuration

All options and their defaults are in `config/defaults.php`; override them in
`config/config.php`. The main ones:

| Option | Meaning |
|---|---|
| `app_url` | public URL of the site, used in share links, emails, canonical and hreflang tags |
| `guest_retention_days` | how long projects created without an account live (15) |
| `registration_open` | `false` closes new sign-ups |
| `mail_from`, `smtp.host`, `smtp.port`, `smtp.secure`, `smtp.user`, `smtp.pass` | sender and mail server for the site's emails (empty host = PHP `mail()`); also editable in *Admin → Email*, which wins |
| `signup.verify_email`, `signup.link_hours`, `signup.delete_unverified_days` | new accounts are activated from a link sent by email (on, link valid 48 hours, unconfirmed accounts deleted after 7 days) |
| `antibot.enabled`, `antibot.max_number` | bot check on sign-up and password reset: the browser solves a small SHA-256 puzzle while the form is filled in, no external service and no cookies (on, 500000) |
| `branding.signature` | “Made with ERtoSQL.com” in the corner of exported PNG and SVG images (on) |
| `branding.embed` | diagrams can be embedded in other websites (on) |
| `stats.enabled`, `stats.exclude_admins` | visitor statistics on/off, skip administrators |
| `stats.raw_days` | days of visit-by-visit detail (page Visits) before it is summarized and deleted (30) |
| `stats.session_gap_minutes` | break after which the same visitor's page views start a new visit (30) |
| `stats.seen_days` | days after the first visit when the browser forgets the visit dates (395, 13 months) |
| `stats.retention_days` | days the daily totals are kept (1825, five years) |
| `stats.top_values` | values kept per item and per day; the rest is summed as “Other” (100) |
| `stats.max_views_per_visitor` | pages per day recorded for the same visitor, against floods (300) |
| `canonical_redirect` | `true` redirects www/non-www and http→https to the address in `app_url` |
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

Interface strings are in `lang/<code>.php`; the long pages (guide, privacy,
cookies, terms) have one file per language in `app/views/pages/`. See
[`lang/README.md`](lang/README.md) to add a language.

## Legal pages

`/privacy`, `/cookies` and `/terms` are written for a site run from Italy
(GDPR, Italian Privacy Code, Garante guidelines on cookies of 10 June 2021).
The Italian text is the reference; the other languages say so. Retention
periods, cookie durations and the minimum age (`legal.min_age`, 14) come from
the configuration, so the texts follow it.

Before going live, fill in **Admin → Legal information**: name, contact
email (required), optional address, PEC and VAT number, hosting provider and
where its servers are. Your details are never written in the page HTML:
visitors see them only after pressing "Show the controller's details", which
sends a POST request with the session's CSRF token and a signed timestamp
(at least one second old, at most six hours). Bots, requests without a
session and more than 30 requests an hour from the same address get nothing.
The legal pages are `noindex` and left out of the sitemap.

The cookie policy has a button to exclude your own visits from the
statistics (cookie `ertosql_nostats`). Rate-limit keys are stored as HMAC
codes, and error logs older than `logs_retention_days` (90) are deleted.

## Visitor statistics

No cookies and no stored IP addresses. Visitors are counted with an anonymous
fingerprint (IP + browser + a salt that changes every day), so the server
recognizes the same person only within one day. Page views by the same
visitor with no break longer than `stats.session_gap_minutes` (30) form a
**visit**. Administrators are excluded by default.

**Returning visitors** are recognized by the visitor's own browser, without
any identifier: `beacon.js` keeps in `localStorage` (`ertosql_seen`) only the
day of the first visit, the last two visit days, how many different days the
person came and the site they first came from. With each page it sends
“visit number 5, back after 12 days, first came 40 days ago from google.com”.
Nothing links visits made on different days on the server. The record starts
over after `stats.seen_days` (395 days, 13 months).

Recorded on the server for each page view:

- page, date and hour, referring site **and page**, UTM parameters
  (`utm_source`, `utm_medium`, `utm_campaign`);
- browser and version, operating system and version, device type, brand and
  model (Android), **in-app browsers** (Instagram, Facebook, TikTok,
  LinkedIn, Snapchat, WeChat, Google app, Android WebView…);
- the editor actions of the visit (SQL copied or downloaded, exports, project
  saved, shared or imported, sign-up), linked to the visit;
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

**Bots and crawlers** are not counted as visits but as a daily counter per
bot and category: search engines (Googlebot, Bingbot…), AI crawlers
(GPTBot, ClaudeBot, PerplexityBot, CCBot, Bytespider…), SEO tools, link
previews (WhatsApp, Telegram, Slack…), monitoring, scripts.

### How the database stays small

Each page view is first stored with all its details. Once a day is over
(plus six hours, so late browser data can still arrive) it is summarized
into one row of daily totals (`stats_day`) and one row per value of each
item (`stats_daily`: country = IT, browser = Chrome 131, page = guide…).
Only the 100 most frequent values per item and per day are kept, the rest
is summed as “Other”. After `stats.raw_days` days (30) the detailed rows and
the editor actions linked to them are deleted; the totals stay for five
years. Bots never create one row per request: they increase a daily counter.

Since visitors are recognized only within a day, the visitors of a period
are the sum of the daily visitors: the totals give exactly the same numbers
as the detailed rows. The summary runs by itself after a normal page view,
at most once an hour, once the response has been sent, so nobody waits for
it.

In practice: with 10,000 page views a day the detailed table holds about
300,000 rows (around a hundred MB), while the totals grow by a few hundred
small rows a day, whatever the traffic. The admin dashboard shows both
numbers at the bottom of the page.

### The dashboard

The dashboard at `/admin` shows traffic, countries, languages, time zones,
new and returning visitors, how many days they take to come back, bounce
rate, active time, scroll depth, load time, entry and exit pages, channels
(direct, search engines, AI assistants, social, schools and universities,
email, ads, campaigns, other sites), referrers and campaigns, devices and
versions, screens, in-app browsers, bots and editor actions.

`/admin/visits` lists every visit of the last 30 days, day by day: time,
country, channel and referring site, new or returning visitor (after how
many days, which visit), pages in order with active time, device, and what
the visitor did in the editor. Filters by channel, visitor type, action and
country; CSV export of one day or of all days (semicolon-separated, opens
in Excel). On top, the 30-day picture: for each channel, referring site,
country, device, landing page and day of the week, the visits, the share of
returning visitors, pages per visit, median active time, the share of visits
that open the editor and that get a result (SQL copied or downloaded,
export, project saved or shared, import) and sign-ups. Signed-in visitors
appear only as “signed in”, never by name. Any visit can be removed from
the statistics (open it, “Remove from statistics”): its pages and actions
are deleted and the totals of that day recalculated.

Administrators are never counted. When an administrator signs in, the
browser gets the `ertosql_nostats` cookie, so it stays excluded after
signing out too, and the pages it opened in the same browser session just
before signing in are removed. A phone or another computer is excluded from
the first time the administrator signs in on it.

## SEO

- One address per page: `www`/non-`www` and `http`/`https` are redirected to
  `app_url`, trailing slashes and `/index.php` are removed (301 redirects).
- Titles, descriptions and main headings written around what people search
  in each language (“ER diagram online”, “diagramma E/R”, “MCD en ligne”,
  “ER-Diagramm erstellen”…), canonical and `hreflang` tags for the six
  languages, multilingual sitemap with modification dates.
- Structured data (schema.org JSON-LD): WebSite, Organization,
  WebApplication (free, in the browser), TechArticle for the guide,
  CollectionPage for the examples, WebPage and FAQPage for “SQL to ER
  diagram”, breadcrumbs.
- Link previews: Open Graph and Twitter tags with a 1200×630 image per
  language, icons for phones and the web app manifest.
- `noindex` on sign-in, sign-up, password, account, dashboard, admin and
  shared projects; `robots.txt` keeps crawlers out of private areas and of
  the language-switch links.
- Speed: fonts preloaded, long cache for images and fonts, compression, pages
  that the browser can restore instantly with the back button.

### Signature and embedding

Every exported PNG or SVG carries a small “Made with ERtoSQL.com” in the
bottom right corner (a link in the SVG). The Share window also gives an
embed code for blogs, Moodle, Google Sites and course pages: an iframe that
shows the diagram (`/embed/{token}`, the only page allowed inside other
sites) followed by one line of text with two plain links, one to the shared
diagram and one to the home page. That line stays in the host page, so it
counts as a link to the site; the iframe alone would not. The embedded
diagram follows the saved project and stops working if sharing is turned
off or a guest project expires.

Embedded diagrams are not counted as visits. Each view adds one to the
website that shows it (taken from the Referer, no visitor data), listed in
the dashboard under “Embedded diagrams”; clicks from inside the frame come
with `utm_source=embed`. A visitor who opens a shared link sees an
invitation to draw their own diagram.

After publishing, add the site to Google Search Console and Bing Webmaster
Tools and submit `https://your-domain/sitemap.xml`.

To regenerate the preview images and icons (for example after changing the
home page title), start `php -S 127.0.0.1:8090 -t .` in the repository folder
and run `python3 tools/make-images.py` (requires Python with Playwright).

## Articles

*Admin → Articles* holds three things: the articles, their categories and the
uploaded images. Articles look like the guide (contents box on the left, same
type and figures) and are written with a block editor: paragraph, heading,
list, image, table, code, note, HTML and diagram. Inside paragraphs, list
items, notes, captions and table cells, selecting words shows a small bar for
bold, italic, link, code (Ctrl+B, Ctrl+I, Ctrl+K, Ctrl+E) and keyboard keys.
A heading can have its own anchor (`#notations`) and a shorter name for the
contents box; a note can also be a highlighted sentence, like the model
reading in the guide.

- **One category per article.** A category has a name, an address and an
  optional description per language; empty languages fall back to the default
  language's name. A category with articles can't be deleted.
- **One version per language.** Each version has its own title, address,
  description, text, images and status (draft or published). Opening a
  missing language in the editor starts from a copy of an existing version,
  so you only translate the words and swap the images that contain text.
- **Addresses** carry the category, in the article's language:
  `/it/esercizi-svolti` for a category and
  `/it/esercizi-svolti/esercizio-svolto-la-biblioteca` for an article (English
  has no language prefix: `/worked-examples/...`). `/articles` lists them all.
  Category addresses can't take the name of a fixed page (`editor`,
  `examples`, `login`…) or a two-letter word (language codes). If an article moves to
  another category, or a category is renamed, the old address redirects to
  the new one. The language menu of an article goes to its translation, or
  to the article list when there isn't one; Google only gets `hreflang` links
  to versions that exist. These pages don't send visitors to their browser
  language automatically, because the address differs per language.
- **Standalone pages.** An article with no category is a standalone page:
  its address comes right after the language (`/guide`, `/it/guide`), it has
  no breadcrumb or dates, and it isn't listed among the articles or on the
  home page (the editor warns about this while you write). The guide is one
  of them: it was a fixed page until version 10 of the database, which
  imports it from `app/data/guide.json` with the same addresses, anchors and
  text in every language. Like the other pages without a language prefix, a
  standalone page sends visitors who prefer another language to its
  translation. Its address can't be a fixed page's, a category's or a
  two-letter word.
- **Menu, home page and sitemap.** *Articles* appears in the menu and footer,
  and the home page shows the three latest articles, only in the languages
  with at least one published article; published articles, their categories
  and the list pages are added to `sitemap.xml`.
- **Search and social previews.** The description appears under the title
  and is the page's meta description; left empty, the article's opening
  lines (up to 160 characters) are used instead, also in the lists. The
  optional *title for Google* and *description for Google* replace them in
  the browser tab, in search results and in social previews only. Article pages carry the
  publication and update dates and the category for social previews, and the
  first image (with its alt text) as the preview image.
- **Images** are checked, turned upright, scaled down to 1,600 px wide and
  saved again, which removes hidden data such as the GPS position; wider ones
  also get an 800 px copy for phones. The file keeps a readable name taken
  from the uploaded one (`library-diagram.jpg`, then `-2`, `-3` if taken),
  which can be changed on the Images page; the articles using it are
  updated. GIFs are kept as they are (they may be
  animated). Files go to `public/media/`, which Git ignores: updates never
  touch them, but back the folder up together with the database. An image in
  use can't be deleted. Size limit: `articles.max_upload_mb` (10) and the
  server's `upload_max_filesize` / `post_max_size`, whichever is lower.
  Publishing requires alt text on every image.
- **Diagram block.** Pick one of your projects: it is drawn on the page like
  the guide's figures and can show a link to open it in ERtoSQL (when the
  project is shared). The article keeps the diagram as it was when inserted;
  *Update from project* brings in later changes.
- **HTML block.** Pasted code goes in as written (unclosed tags are closed).
  ERtoSQL embeds work; the site's security rules block scripts and frames
  from other sites. Allowing YouTube or similar would mean changing those
  rules and adding a cookie banner, since such services set their own cookies.
- **Preview** shows unsaved changes in a new tab. Drafts are visible only to
  admins.
- **No work for visitors.** The page HTML is prepared when you save; a visit
  is a single database read. When a new version of ERtoSQL changes how blocks
  are drawn, each article is redrawn once on its next visit.

## Structure

```
app/
  bootstrap.php, helpers.php, routes.php, migrations.php
  data/           time zone → country map
  src/            PHP classes (App, Router, Database, Auth, Stats, StatsRollup, StatsReport, UserAgent, ...)
  src/Controllers/
  views/          PHP templates; pages/*.xx.php are the per-language long pages
cli/              cleanup.php, create-admin.php
tools/            preview image template and generator (not public)
config/           defaults.php (+ config.php written by the installer)
lang/             translations (en is the reference)
public/           document root: index.php, .htaccess, assets/
  assets/js/core/     model, hierarchy restructuring, E/R → relational → SQL conversion, examples,
                      SQL import (sqlimport.js), Mermaid/DBML export (exports.js)
  assets/js/render/   SVG drawing of the three notations, automatic layout (autolayout.js)
  assets/js/editor/   graphic editor
  assets/js/pages/    page scripts (article-editor.js: block editor of the articles)
  media/              images uploaded for the articles (ignored by Git)
  assets/js/beacon.js statistics sent by the browser
storage/          SQLite database and logs (not public)
tests/            conversion, SQL import and article tests, translation and folder checks
```

## Local development

```bash
php -S 127.0.0.1:8000 -t public public/index.php   # then open http://127.0.0.1:8000
node tests/convert.test.mjs                         # conversion tests, all languages
node tests/sqlimport.test.mjs                       # SQL import, Mermaid and DBML export
python3 tests/i18n-keys.py                          # missing or extra translation keys
```

`tests/render.html` draws the examples with the rendering engine when the
server runs on the repository folder (`php -S 127.0.0.1:8090 -t .`, then
`/tests/render.html?ex=movies&lang=en`).
