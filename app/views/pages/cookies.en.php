<?php /** @var array $legal values from legal_vars() */ ?>
<header class="page-head wrap">
    <h1>Cookie policy</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Cookies are small text files that a website stores in your browser. Similar tools include the browser’s local storage (<code>localStorage</code>) and reading information about your device. This page lists everything ERtoSQL.com uses, as required by Article 122 of the Italian Personal Data Protection Code (Legislative Decree 196/2003) and by the Italian data protection authority’s guidelines on cookies and other tracking tools of 10 June 2021.</p>
    <p class="field-hint">This is a translation of the Italian original. If the two versions differ, the <a href="<?= e(url('/cookies', [], 'it')) ?>">Italian version</a> prevails.</p>

    <h2>In short</h2>
    <ul>
        <li>We use technical cookies only, the ones the site needs to work.</li>
        <li>We don’t use profiling, advertising or social media cookies, and no third-party cookies.</li>
        <li>Visit statistics don’t use cookies and don’t involve any outside service.</li>
    </ul>
    <p>The law does not require consent for technical tools, which is why the site doesn’t show a cookie banner.</p>

    <h2>Technical cookies</h2>
    <p>They are all first-party cookies (set and read only by ERtoSQL.com), page scripts cannot access them, and when the site uses HTTPS they travel only over encrypted connections.</p>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Name</th><th>What it does</th><th>Duration</th></tr></thead>
            <tbody>
                <tr><td><code>ertosql_sid</code></td><td>Keeps your browsing session and protects forms from forged submissions.</td><td>Until you close the browser</td></tr>
                <tr><td><code>ertosql_remember</code></td><td>Keeps you signed in if you choose “Keep me signed in on this device”.</td><td><?= e($legal['rememberDays']) ?> days</td></tr>
                <tr><td><code>ertosql_guest</code></td><td>Links the projects you create without an account to your browser.</td><td><?= e($legal['guestCookieDays']) ?> days</td></tr>
                <tr><td><code>ertosql_lang</code></td><td>Remembers the language you picked from the menu.</td><td>1 year</td></tr>
                <tr><td><code>ertosql_nostats</code></td><td>Remembers that you asked us not to count your visits in the statistics. Set only if you ask.</td><td>1 year</td></tr>
            </tbody>
        </table>
    </div>

    <h2>Browser local storage</h2>
    <p>Some editor preferences stay in your browser only and are never sent to the server:</p>
    <ul>
        <li><code>ertosql_draft</code>: the draft of a diagram you haven’t saved yet, so you don’t lose it if you close the page;</li>
        <li><code>ertosql_sql_options</code>: the options you chose for the SQL code;</li>
        <li><code>ertosql_snap</code>: snap to grid;</li>
        <li><code>ertosql_export_format</code>: whether you last chose Mermaid or DBML in the results panel;</li>
        <li><code>ertosql_import</code> (session storage, <code>sessionStorage</code>): the SQL you paste on the “SQL to ER diagram” page, handed to the editor and deleted as soon as the editor reads it;</li>
        <li><code>ertosql_panel_hidden</code>: whether you closed the properties panel on a computer;</li>
        <li><code>ertosql_sheet_h</code>: height of the panel that slides up from the bottom on a phone;</li>
        <li><code>ertosql_output_h</code> and <code>ertosql_output_collapsed</code>: height and state of the results panel.</li>
    </ul>
    <p>They stay until you clear them from your browser; the draft is also removed when you save the project or clear the sheet.</p>

    <h2 id="statistics">Visit statistics</h2>
    <p>Statistics are computed by our own server, without cookies and without third-party services. To count each day’s visitors the server derives a non-reversible code from the IP address, the browser and a secret value that changes every day; the IP address is not stored. After the page loads, a script on the site reads some information about your device (screen and window size, pixel density, time zone, light or dark theme, touch screen, connection type and loading time, and, if the browser provides them, operating system version and device model) and, when you leave the page, how long you used it and how far you scrolled.</p>
    <p>To recognise returning visits, the same script keeps in the browser’s local storage (<code>ertosql_seen</code>) only the dates of your first and latest visit, how many days you have visited and the site you first came from, and sends with each page whether you have been here before, after how many days and how many times. It contains no identifying code and lasts <?= e($legal['seenMonths']) ?> months from the first visit.</p>
    <p>These tools meet the conditions under which the Italian authority’s guidelines treat them like technical tools: only we use them, they serve only to produce aggregate statistics about this site, they don’t keep IP addresses, and they are not combined with other information or shared with anyone. If your browser sends a “Do Not Track” or “Global Privacy Control” signal, the device information is not read.</p>
    <p>You can still exclude your visits from this browser:</p>
    <?php include __DIR__ . '/_stats_optout.php'; ?>

    <h2>Managing cookies</h2>
    <p>You can view and delete cookies and local storage in your browser settings, usually in the section about privacy or site data. If you block ERtoSQL.com’s technical cookies, signing in and saving projects without an account won’t work.</p>

    <h2>More information</h2>
    <p>Who the data controller is, how we process personal data and what your rights are is explained in the <a href="<?= e(url('/privacy')) ?>">privacy notice</a>.</p>
</article>
