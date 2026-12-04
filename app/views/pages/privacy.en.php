<?php
/** @var array $legal values from legal_vars() */
$host = $legal['hosting'] !== '' ? '<strong>' . e($legal['hosting']) . '</strong>, the hosting provider that runs' : 'the hosting provider that runs';
?>
<header class="page-head wrap">
    <h1>Privacy notice</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>This notice explains what personal data ERtoSQL.com processes, why, for how long, and how you can exercise your rights, as required by Articles 13 and 14 of Regulation (EU) 2016/679 (the “GDPR”) and by the Italian Personal Data Protection Code (Legislative Decree 196/2003). Cookies and similar tools are described in the <a href="<?= e(url('/cookies')) ?>">cookie policy</a>.</p>
    <p class="field-hint">This is a translation of the Italian original. If the two versions differ, the <a href="<?= e(url('/privacy', [], 'it')) ?>">Italian version</a> prevails.</p>

    <h2>Data controller</h2>
    <p>The data controller is the person who runs ERtoSQL.com. No data protection officer (DPO) has been appointed, because the law does not require one for this site.</p>
    <?php include __DIR__ . '/_legal_contact.php'; ?>

    <h2>What data we process and why</h2>

    <h3>Browsing and security</h3>
    <p>When you open a page, your browser sends the server some technical information: IP address, date and time, the page requested, the referring site, and the type and version of your browser and operating system. We need it to show you the pages and to protect the site from abuse.</p>
    <ul>
        <li>The site’s software does not store your IP address. It uses it only for a moment to limit repeated attempts (for example at signing in, signing up or resetting a password): in those cases it saves a non-reversible code derived from the address, which is deleted within 24 hours.</li>
        <li>The hosting provider may record requests in the server logs for security reasons and keeps them for a limited time, under its own rules.</li>
    </ul>
    <p><em>Legal basis:</em> legitimate interest in running the site and keeping it secure (Article 6(1)(f) GDPR).</p>

    <h3>Account</h3>
    <p>If you sign up we process your first and last name, nationality, email address, password (stored only as an encrypted hash, never in plain text), preferred language, sign-up date and last sign-in date. We need them to let you sign in and to keep your projects. When you sign up we send you an email to confirm the address: if you don't confirm it within 7 days, the account and its data are deleted. We use your nationality only in overall counts, to see which countries our users come from and to improve the site for them, for example by adding languages. You can change them or delete your account at any time from the <a href="<?= e(url('/account')) ?>">Account</a> page: deleting it also deletes all your projects straight away.</p>
    <p><em>Legal basis:</em> performance of the service you asked for (Article 6(1)(b) GDPR).</p>

    <h3>Projects</h3>
    <p>The diagrams you save are stored on the server. Those created without an account are linked to your browser by a technical cookie and are deleted automatically after <?= e($legal['guestDays']) ?> days. If you turn on the share link, anyone with the link can see the project until you turn the link off or delete the project. Please don’t put other people’s personal data in your diagrams.</p>
    <p><em>Legal basis:</em> performance of the service you asked for (Article 6(1)(b) GDPR).</p>

    <h3>Service emails</h3>
    <p>We only email you when the account needs it, for example to reset your password. We don’t send newsletters or advertising.</p>
    <p><em>Legal basis:</em> performance of the service (Article 6(1)(b) GDPR).</p>

    <h3>If you write to us</h3>
    <p>If you contact the controller by email, your address and your message are used only to reply to you and are kept for as long as it takes to handle your request.</p>
    <p><em>Legal basis:</em> legitimate interest in answering requests (Article 6(1)(f) GDPR) or, if you write to exercise your rights, the legal obligation to answer you (Article 6(1)(c) GDPR).</p>

    <h3 id="statistics">Visit statistics</h3>
    <p>To understand how the site is used we collect anonymous statistics, computed by our own server, without cookies and without outside services. Your IP address is never stored. To count each day’s visitors we use a non-reversible code derived from the IP address, the browser and a secret value that changes every day: the code cannot be turned back into the address, and the next day the same visitor gets a different code. Page views by the same visitor without long breaks are grouped into one visit.</p>
    <p>For each page view we record:</p>
    <ul>
        <li>the page, date and time, the referring site and page, and any campaign parameters in the link (<code>utm_source</code>, <code>utm_medium</code>, <code>utm_campaign</code>);</li>
        <li>browser, operating system and their versions, device type and, if the browser reports them, device brand and model, plus whether the page was opened inside an app such as Instagram or Facebook;</li>
        <li>browser language, the language of the site you viewed, and country. The country comes from the hosting provider or the content delivery network when they report it; otherwise it is inferred from the time zone or the browser language. We don’t look up IP addresses in geolocation databases.</li>
        <li>what you do in the editor during the visit, such as copying or downloading the SQL code, exporting an image, saving, sharing or importing a project, and whether an account was created (not who created it); if you are signed in, your account number, used only to count how many registered users use the site: in the list of visits the administrator only sees that the visit was made by a registered user.</li>
    </ul>
    <p>After the page loads, the browser also sends screen resolution, window width, pixel density, time zone, light or dark theme, whether there is a touch screen, connection type and loading time; when you leave the page it sends how long you used it and how far you scrolled. If your browser sends a “Do Not Track” or “Global Privacy Control” signal, this extra information is neither read nor sent.</p>
    <p>To know whether a visitor has been here before, your browser keeps in its local storage (<code>ertosql_seen</code>) the dates of your first and latest visit, how many different days you have visited and which site you came from the first time. It contains no identifying code. With each page the browser only tells us whether you have been here before, after how many days, how many times and where you first came from, so our server cannot link visits made on different days. <?= e($legal['seenMonths']) ?> months after your first visit the browser starts again from scratch, and you can delete this information at any time from your browser settings. With “Do Not Track” or “Global Privacy Control” it is neither saved nor sent.</p>
    <p>Visits from search engines and other automated programs are counted separately: we only record how many requests each program makes per day.</p>
    <p>Detailed visit records are kept for <?= e($legal['rawDays']) ?> days; after that only daily totals remain (how many visits, from which countries, with which browsers…), with no visitor codes, and they are deleted after <?= e($legal['statsYears']) ?> years. The statistics are not shared with anyone. You can exclude your visits at any time from the <a href="<?= e(url('/cookies')) ?>#statistics">cookie policy</a>.</p>
    <p><em>Legal basis:</em> legitimate interest in understanding how the site is used in order to improve it (Article 6(1)(f) GDPR). You can object at any time.</p>

    <h3>Error log</h3>
    <p>The application’s error log may contain, for example, the email address a message could not be sent to. We use it only to fix technical problems, and it is deleted after <?= e($legal['logDays']) ?> days.</p>
    <p><em>Legal basis:</em> legitimate interest in keeping the service working (Article 6(1)(f) GDPR).</p>

    <h2>Do you have to provide your data?</h2>
    <p>No. You can use the editor without an account. First name, last name, nationality, email and password are needed only to create an account: without them we can’t create one.</p>

    <h2>Who receives the data</h2>
    <p>Your data is not sold or passed on to anyone for commercial purposes. The only ones who may access it are:</p>
    <ul>
        <li><?= $host ?> the site, the database and the email service, acting as data processor (Article 28 GDPR);</li>
        <li>public authorities, when the law requires it.</li>
    </ul>
    <p>Pages, fonts and scripts are served by our own server: we don’t use advertising networks, social media buttons or third-party analytics.</p>

    <h2>Where the data is stored</h2>
    <?php if ($legal['region'] === 'eea'): ?>
        <p>The servers are <?= $legal['country'] !== '' ? 'in ' . e($legal['country']) . ', ' : '' ?>within the European Economic Area (EEA): the data is not transferred outside the EEA.</p>
    <?php elseif ($legal['region'] === 'outside'): ?>
        <p>The servers are <?= $legal['country'] !== '' ? 'in ' . e($legal['country']) . ', ' : '' ?>outside the European Economic Area. The transfer relies on the safeguards in Articles 44–49 GDPR: an adequacy decision of the European Commission or the standard contractual clauses approved by the Commission.</p>
    <?php else: ?>
        <p>The data is stored on the hosting provider’s servers<?= $legal['country'] !== '' ? ', in ' . e($legal['country']) : '' ?>.</p>
    <?php endif; ?>

    <h2>How long we keep it</h2>
    <ul>
        <li>Account and projects: until you delete your account.</li>
        <li>Projects created without an account: <?= e($legal['guestDays']) ?> days.</li>
        <li>Codes used to limit repeated attempts: 24 hours at most.</li>
        <li>Password reset links: 1 hour.</li>
        <li>Remembered sign-in (“Keep me signed in on this device”): <?= e($legal['rememberDays']) ?> days.</li>
        <li>Detailed visit records: <?= e($legal['rawDays']) ?> days; anonymous daily totals: <?= e($legal['statsYears']) ?> years; dates of your visits in your browser: <?= e($legal['seenMonths']) ?> months from the first visit.</li>
        <li>Error log: <?= e($legal['logDays']) ?> days.</li>
        <li>The hosting provider’s backups are overwritten periodically, on its own schedule.</li>
    </ul>

    <h2>How we protect it</h2>
    <p>The site uses encrypted connections (HTTPS); passwords are stored only as hashes made with a dedicated algorithm; cookies can be read only by our server; access to the admin area is restricted.</p>

    <h2>Your rights</h2>
    <p>At any time you can ask for access to your data, rectification, erasure, restriction of processing and data portability, and you can object to processing based on legitimate interest (Articles 15–21 GDPR).</p>
    <p>You can do much of this yourself: change your details or delete your account on the <a href="<?= e(url('/account')) ?>">Account</a> page, download your projects as JSON from the editor, and exclude your visits from the statistics in the <a href="<?= e(url('/cookies')) ?>#statistics">cookie policy</a>. For anything else, write to the controller’s email address shown above: we reply within one month (Article 12 GDPR).</p>
    <p>If you believe the processing of your data breaks the law, you can lodge a complaint with the Italian data protection authority, the Garante per la protezione dei dati personali (<a href="https://www.garanteprivacy.it" rel="noopener">www.garanteprivacy.it</a>), or with the supervisory authority of the EU country where you live or work.</p>

    <h2>Children</h2>
    <p>You must be at least <?= e($legal['minAge']) ?> years old to create an account. Younger users may sign up only with the permission of a parent or legal guardian.</p>

    <h2>Automated decisions</h2>
    <p>We don’t make decisions based solely on automated processing and we don’t do profiling (Article 22 GDPR).</p>

    <h2>Changes to this notice</h2>
    <p>If this notice changes we update the date at the top; if the changes are significant we also announce them on the site.</p>
</article>
