<?php
$guestDays = (string) config('guest_retention_days', 15);
$statsDays = (string) config('stats.retention_days', 1825);
$rawDays = (string) config('stats.raw_days', 7);
?>
<header class="page-head wrap">
    <h1>Privacy policy</h1>
    <p>What data ERtoSQL.com collects, and why.</p>
</header>
<article class="wrap prose">
    <p class="notice">This text is a template: fill in the details of the data controller (name or company name, address, contact email) before publishing it.</p>

    <h2>Data controller</h2>
    <p>[Name or company name], [address], email: [email address].</p>

    <h2>Account data</h2>
    <p>If you sign up we keep your name, email address and password (stored only as a one-way hash). We need them to let you sign in and to keep your projects. You can change them or delete your account at any time from the Account page; deleting the account also deletes all your projects.</p>

    <h2>Projects</h2>
    <p>The diagrams you save are stored on the server. Projects created without an account are tied to your browser by a technical cookie and are deleted automatically after <?= e($guestDays) ?> days. Anyone who has the share link of a project can view it.</p>

    <h2>Visitor statistics</h2>
    <p>To understand how the site is used, we record anonymous statistics. We do not use cookies for this and we never store your IP address. Each visitor is recognized only for the current day, through a one-way code computed from the IP address, the browser and a secret that changes every day; the code cannot be turned back into the IP address.</p>
    <p>For each page view we record:</p>
    <ul>
        <li>the page, the date and time, and the site and page you came from, plus any campaign parameters in the link (<code>utm_source</code>, <code>utm_medium</code>, <code>utm_campaign</code>);</li>
        <li>browser, operating system and their versions, device type and, when the browser shares it, the device brand and model, and whether the page was opened inside an app such as Instagram or Facebook;</li>
        <li>browser language, the site language you viewed, and the country. The country comes from the hosting provider or CDN when it supplies one, otherwise from your browser’s time zone or language. We do not look up IP addresses in geolocation databases.</li>
    </ul>
    <p>After the page loads, the browser also sends screen resolution, window width, pixel density, time zone, light or dark theme, whether the screen is touch-enabled, the connection type and how long the page took to load. When you leave the page it sends how long it was in use and how far you scrolled. If your browser sends a “Do Not Track” or “Global Privacy Control” signal, these extra details are not sent.</p>
    <p>Visits from search engines and other automated programs (bots) are counted separately: we only count how many requests each bot makes per day.</p>
    <p>Statistics are used only to improve the site. They are not shared with third parties. Detailed records are kept for <?= e($rawDays) ?> days; after that only daily totals remain (how many visits, from which countries, with which browsers…), with no visitor codes, and they are deleted after <?= e($statsDays) ?> days. The legal basis is our legitimate interest in knowing how the site is used.</p>

    <h2>Cookies</h2>
    <p>We only use technical cookies that the site needs to work:</p>
    <ul>
        <li><code>ertosql_sid</code>: browsing session, deleted when you close the browser;</li>
        <li><code>ertosql_remember</code>: keeps you signed in if you choose “Keep me signed in” (60 days);</li>
        <li><code>ertosql_guest</code>: links the projects you created without an account to your browser;</li>
        <li><code>ertosql_lang</code>: remembers the language you chose.</li>
    </ul>
    <p>Editor preferences (SQL options, panel sizes, an unsaved draft) are kept only in your browser.</p>

    <h2>Your rights</h2>
    <p>You can ask the data controller for access to your data, to correct or delete it, to restrict its processing or to object to it. You also have the right to lodge a complaint with your data protection authority.</p>
</article>
