<?php
$guestDays = (string) config('guest_retention_days', 15);
$statsDays = (string) config('stats.retention_days', 1825);
$rawDays = (string) config('stats.raw_days', 7);
?>
<header class="page-head wrap">
    <h1>Datenschutzerklärung</h1>
    <p>Welche Daten ERtoSQL.com erhebt und wozu.</p>
</header>
<article class="wrap prose">
    <p class="notice">Dieser Text ist eine Vorlage: Ergänze vor der Veröffentlichung die Angaben zum Verantwortlichen (Name oder Firma, Anschrift, Kontakt-E-Mail).</p>

    <h2>Verantwortlicher</h2>
    <p>[Name oder Firma], [Anschrift], E-Mail: [E-Mail-Adresse].</p>

    <h2>Kontodaten</h2>
    <p>Wenn du dich registrierst, speichern wir Name, E-Mail-Adresse und Passwort (nur als nicht umkehrbarer Hash). Wir brauchen sie für die Anmeldung und um deine Projekte aufzubewahren. Du kannst sie jederzeit auf der Seite Konto ändern oder dein Konto löschen; dabei werden auch alle Projekte gelöscht.</p>

    <h2>Projekte</h2>
    <p>Gespeicherte Diagramme liegen auf dem Server. Projekte ohne Konto sind über ein technisches Cookie mit deinem Browser verknüpft und werden nach <?= e($guestDays) ?> Tagen automatisch gelöscht. Wer den Link zum Teilen eines Projekts hat, kann es ansehen.</p>

    <h2>Besucherstatistik</h2>
    <p>Um zu verstehen, wie die Website genutzt wird, erheben wir anonyme Statistiken. Dafür setzen wir keine Cookies ein und speichern nie deine IP-Adresse. Jeder Besucher wird nur für den laufenden Tag wiedererkannt, über einen nicht umkehrbaren Code aus IP-Adresse, Browser und einem täglich wechselnden Geheimwert; aus dem Code lässt sich die IP-Adresse nicht zurückgewinnen.</p>
    <p>Für jeden Seitenaufruf speichern wir:</p>
    <ul>
        <li>die Seite, Datum und Uhrzeit, die verweisende Website und Seite sowie Kampagnenparameter im Link (<code>utm_source</code>, <code>utm_medium</code>, <code>utm_campaign</code>);</li>
        <li>Browser, Betriebssystem und deren Versionen, Gerätetyp und, falls der Browser es mitteilt, Marke und Modell des Geräts, außerdem ob die Seite in einer App wie Instagram oder Facebook geöffnet wurde;</li>
        <li>Browsersprache, aufgerufene Sprache der Website und Land. Das Land liefert der Hosting-Anbieter oder das CDN, wenn verfügbar; sonst wird es aus Zeitzone oder Sprache des Browsers abgeleitet. Wir schlagen IP-Adressen nicht in Geolokalisierungsdatenbanken nach.</li>
    </ul>
    <p>Nach dem Laden der Seite sendet der Browser zusätzlich Bildschirmauflösung, Fensterbreite, Pixeldichte, Zeitzone, helles oder dunkles Design, ob ein Touchscreen vorhanden ist, den Verbindungstyp und die Ladezeit. Beim Verlassen der Seite sendet er, wie lange sie genutzt wurde und wie weit du gescrollt hast. Sendet dein Browser das Signal „Do Not Track“ oder „Global Privacy Control“, werden diese zusätzlichen Angaben nicht übertragen.</p>
    <p>Zugriffe von Suchmaschinen und anderen automatischen Programmen (Bots) werden getrennt gezählt: Wir zählen nur, wie viele Anfragen jeder Bot pro Tag stellt.</p>
    <p>Die Statistiken dienen ausschließlich der Verbesserung der Website, werden nicht an Dritte weitergegeben. Einzelbesuche bleiben <?= e($rawDays) ?> Tage gespeichert; danach bleiben nur Tagessummen (wie viele Besuche, aus welchen Ländern, mit welchen Browsern …) ohne Besuchercodes, die nach <?= e($statsDays) ?> Tagen gelöscht werden. Rechtsgrundlage ist unser berechtigtes Interesse (Art. 6 Abs. 1 lit. f DSGVO), zu wissen, wie die Website genutzt wird.</p>

    <h2>Cookies</h2>
    <p>Wir verwenden nur technisch notwendige Cookies:</p>
    <ul>
        <li><code>ertosql_sid</code>: Sitzung, wird beim Schließen des Browsers gelöscht;</li>
        <li><code>ertosql_remember</code>: hält dich angemeldet, wenn du „Angemeldet bleiben“ wählst (60 Tage);</li>
        <li><code>ertosql_guest</code>: verknüpft ohne Konto erstellte Projekte mit deinem Browser;</li>
        <li><code>ertosql_lang</code>: merkt sich die gewählte Sprache.</li>
    </ul>
    <p>Einstellungen des Editors (SQL-Optionen, Größe der Bereiche, ungespeicherter Entwurf) bleiben nur in deinem Browser.</p>

    <h2>Deine Rechte</h2>
    <p>Du kannst vom Verantwortlichen Auskunft über deine Daten, deren Berichtigung oder Löschung und die Einschränkung der Verarbeitung verlangen oder der Verarbeitung widersprechen. Außerdem kannst du dich bei einer Datenschutz-Aufsichtsbehörde beschweren.</p>
</article>
