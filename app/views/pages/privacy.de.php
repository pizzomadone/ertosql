<?php
/** @var array $legal Werte aus legal_vars() */
$host = $legal['hosting'] !== '' ? '<strong>' . e($legal['hosting']) . '</strong>, der Hosting-Anbieter, der' : 'der Hosting-Anbieter, der';
?>
<header class="page-head wrap">
    <h1>Datenschutzerklärung</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Diese Erklärung beschreibt, welche personenbezogenen Daten ERtoSQL.com verarbeitet, wozu, wie lange und wie du deine Rechte ausübst, gemäß Art. 13 und 14 der Verordnung (EU) 2016/679 („DSGVO“) und dem italienischen Datenschutzgesetzbuch (Gesetzesvertretendes Dekret 196/2003). Cookies und ähnliche Techniken werden in der <a href="<?= e(url('/cookies')) ?>">Cookie-Richtlinie</a> beschrieben.</p>
    <p class="field-hint">Dies ist eine Übersetzung des italienischen Originals. Bei Abweichungen gilt die <a href="<?= e(url('/privacy', [], 'it')) ?>">italienische Fassung</a>.</p>

    <h2>Verantwortlicher</h2>
    <p>Verantwortlicher ist die Person, die ERtoSQL.com betreibt. Ein Datenschutzbeauftragter wurde nicht benannt, weil das Gesetz für diese Website keinen verlangt.</p>
    <?php include __DIR__ . '/_legal_contact.php'; ?>

    <h2>Welche Daten wir verarbeiten und wozu</h2>

    <h3>Seitenaufrufe und Sicherheit</h3>
    <p>Wenn du eine Seite öffnest, sendet dein Browser einige technische Angaben an den Server: IP-Adresse, Datum und Uhrzeit, aufgerufene Seite, verweisende Website sowie Art und Version von Browser und Betriebssystem. Sie werden gebraucht, um dir die Seiten anzuzeigen und die Website vor Missbrauch zu schützen.</p>
    <ul>
        <li>Die Software der Website speichert die IP-Adresse nicht. Sie nutzt sie nur kurz, um wiederholte Versuche zu begrenzen (etwa bei Anmeldung, Registrierung oder Zurücksetzen des Passworts): Dann speichert sie einen nicht umkehrbaren Code, der aus der Adresse gebildet und innerhalb von 24 Stunden gelöscht wird.</li>
        <li>Der Hosting-Anbieter kann Anfragen aus Sicherheitsgründen in den Server-Protokollen erfassen und bewahrt sie nach seinen eigenen Regeln für begrenzte Zeit auf.</li>
    </ul>
    <p><em>Rechtsgrundlage:</em> berechtigtes Interesse am Betrieb und Schutz der Website (Art. 6 Abs. 1 lit. f DSGVO).</p>

    <h3>Konto</h3>
    <p>Wenn du dich registrierst, verarbeiten wir Vorname, Nachname, Staatsangehörigkeit, E-Mail-Adresse, Passwort (nur als verschlüsselter Hash gespeichert, nie im Klartext), bevorzugte Sprache, Registrierungsdatum und Datum der letzten Anmeldung. Sie werden gebraucht, damit du dich anmelden kannst und deine Projekte gespeichert bleiben. Bei der Registrierung schicken wir dir eine E-Mail, um die Adresse zu bestätigen: Bestätigst du sie nicht innerhalb von 7 Tagen, werden das Konto und seine Daten gelöscht. Die Staatsangehörigkeit nutzen wir nur in Gesamtzahlen, um zu sehen, aus welchen Ländern die Nutzer kommen, und die Website für sie zu verbessern, zum Beispiel mit weiteren Sprachen. Du kannst sie jederzeit auf der Seite <a href="<?= e(url('/account')) ?>">Konto</a> ändern oder das Konto löschen: Dabei werden auch alle deine Projekte sofort gelöscht.</p>
    <p><em>Rechtsgrundlage:</em> Erbringung des von dir gewünschten Dienstes (Art. 6 Abs. 1 lit. b DSGVO).</p>

    <h3>Projekte</h3>
    <p>Die Diagramme, die du speicherst, liegen auf dem Server. Ohne Konto erstellte Projekte sind über ein technisches Cookie mit deinem Browser verbunden und werden nach <?= e($legal['guestDays']) ?> Tagen automatisch gelöscht. Wenn du den Freigabelink aktivierst, kann jeder mit dem Link das Projekt sehen, bis du den Link deaktivierst oder das Projekt löschst. Bitte nimm keine personenbezogenen Daten anderer Personen in deine Diagramme auf.</p>
    <p><em>Rechtsgrundlage:</em> Erbringung des von dir gewünschten Dienstes (Art. 6 Abs. 1 lit. b DSGVO).</p>

    <h3>Service-E-Mails</h3>
    <p>Wir schreiben dir nur, wenn das Konto es erfordert, zum Beispiel zum Zurücksetzen des Passworts. Wir versenden keine Newsletter und keine Werbung.</p>
    <p><em>Rechtsgrundlage:</em> Erbringung des Dienstes (Art. 6 Abs. 1 lit. b DSGVO).</p>

    <h3>Wenn du uns schreibst</h3>
    <p>Wenn du den Verantwortlichen per E-Mail kontaktierst, werden deine Adresse und deine Nachricht nur zur Beantwortung verwendet und so lange aufbewahrt, wie die Bearbeitung der Anfrage es erfordert.</p>
    <p><em>Rechtsgrundlage:</em> berechtigtes Interesse an der Beantwortung von Anfragen (Art. 6 Abs. 1 lit. f DSGVO) oder, wenn du deine Rechte ausübst, die gesetzliche Pflicht zur Antwort (Art. 6 Abs. 1 lit. c DSGVO).</p>

    <h3 id="statistics">Besucherstatistik</h3>
    <p>Um zu verstehen, wie die Website genutzt wird, erheben wir anonyme Statistiken, die unser eigener Server berechnet, ohne Cookies und ohne externe Dienste. Die IP-Adresse wird nie gespeichert. Um die Besucher eines Tages zu zählen, verwenden wir einen nicht umkehrbaren Code aus IP-Adresse, Browser und einem geheimen Wert, der sich täglich ändert: Aus dem Code lässt sich die Adresse nicht zurückgewinnen, und am nächsten Tag hat derselbe Besucher einen anderen Code. Seiten, die derselbe Besucher ohne längere Pause aufruft, werden zu einem Besuch zusammengefasst.</p>
    <p>Für jeden Seitenaufruf erfassen wir:</p>
    <ul>
        <li>Seite, Datum und Uhrzeit, verweisende Website und Seite sowie eventuelle Kampagnenparameter im Link (<code>utm_source</code>, <code>utm_medium</code>, <code>utm_campaign</code>);</li>
        <li>Browser, Betriebssystem und deren Versionen, Geräteart und, falls der Browser sie mitteilt, Marke und Modell des Geräts sowie ob die Seite in einer App wie Instagram oder Facebook geöffnet wurde;</li>
        <li>Browsersprache, angezeigte Sprache der Website und Land. Das Land stammt vom Hosting-Anbieter oder vom Content-Delivery-Netzwerk, wenn sie es mitteilen; sonst wird es aus Zeitzone oder Browsersprache abgeleitet. Wir schlagen IP-Adressen nicht in Geolokalisierungsdatenbanken nach.</li>
        <li>was du während des Besuchs im Editor machst, etwa SQL-Code kopieren oder herunterladen, ein Bild exportieren, ein Projekt speichern, teilen oder importieren, und ob ein Konto erstellt wurde (nicht von wem); wenn du angemeldet bist, die Nummer deines Kontos, die nur dazu dient zu zählen, wie viele registrierte Nutzer die Website verwenden: In der Liste der Besuche sieht der Administrator nur, dass der Besuch von einem registrierten Nutzer stammt.</li>
    </ul>
    <p>Nach dem Laden der Seite sendet der Browser außerdem Bildschirmauflösung, Fensterbreite, Pixeldichte, Zeitzone, helles oder dunkles Design, ob ein Touchscreen vorhanden ist, Verbindungsart und Ladezeit; beim Verlassen der Seite sendet er, wie lange du sie genutzt und wie weit du gescrollt hast. Sendet dein Browser das Signal „Do Not Track“ oder „Global Privacy Control“, werden diese zusätzlichen Angaben weder gelesen noch gesendet.</p>
    <p>Damit wir wissen, ob jemand schon einmal da war, speichert dein Browser in seinem lokalen Speicher (<code>ertosql_seen</code>) das Datum deines ersten und deines letzten Besuchs, an wie vielen verschiedenen Tagen du die Website besucht hast und von welcher Website du beim ersten Mal gekommen bist. Ein Identifikationscode ist nicht dabei. Mit jeder Seite teilt uns der Browser nur mit, ob du schon da warst, nach wie vielen Tagen, wie oft und woher du beim ersten Mal kamst: Unser Server kann Besuche an verschiedenen Tagen also nicht miteinander verknüpfen. <?= e($legal['seenMonths']) ?> Monate nach dem ersten Besuch fängt der Browser wieder bei null an, und du kannst diese Angaben jederzeit in den Browsereinstellungen löschen. Bei „Do Not Track“ oder „Global Privacy Control“ werden sie weder gespeichert noch gesendet.</p>
    <p>Besuche von Suchmaschinen und anderen automatischen Programmen werden getrennt gezählt: Wir erfassen nur, wie viele Anfragen jedes Programm pro Tag stellt.</p>
    <p>Die einzelnen Besuche werden <?= e($legal['rawDays']) ?> Tage aufbewahrt; danach bleiben nur Tagessummen (wie viele Besuche, aus welchen Ländern, mit welchen Browsern …) ohne Besuchercodes, die nach <?= e($legal['statsYears']) ?> Jahren gelöscht werden. Die Statistiken werden mit niemandem geteilt. Du kannst deine Besuche jederzeit in der <a href="<?= e(url('/cookies')) ?>#statistics">Cookie-Richtlinie</a> ausschließen.</p>
    <p><em>Rechtsgrundlage:</em> berechtigtes Interesse daran, die Nutzung der Website zu verstehen und sie zu verbessern (Art. 6 Abs. 1 lit. f DSGVO). Du kannst jederzeit widersprechen.</p>

    <h3>Fehlerprotokoll</h3>
    <p>Das Fehlerprotokoll der Anwendung kann zum Beispiel die E-Mail-Adresse enthalten, an die eine Nachricht nicht zugestellt werden konnte. Wir nutzen es nur zur Behebung technischer Probleme, und es wird nach <?= e($legal['logDays']) ?> Tagen gelöscht.</p>
    <p><em>Rechtsgrundlage:</em> berechtigtes Interesse am störungsfreien Betrieb des Dienstes (Art. 6 Abs. 1 lit. f DSGVO).</p>

    <h2>Musst du Daten angeben?</h2>
    <p>Nein. Du kannst den Editor ohne Konto nutzen. Vorname, Nachname, Staatsangehörigkeit, E-Mail und Passwort werden nur für ein Konto gebraucht: Ohne sie können wir keins anlegen.</p>

    <h2>Empfänger der Daten</h2>
    <p>Die Daten werden nicht verkauft und nicht zu kommerziellen Zwecken an Dritte weitergegeben. Zugriff haben nur:</p>
    <ul>
        <li><?= $host ?> Website, Datenbank und E-Mail-Dienst betreibt, als Auftragsverarbeiter (Art. 28 DSGVO);</li>
        <li>Behörden, wenn das Gesetz es verlangt.</li>
    </ul>
    <p>Seiten, Schriften und Skripte kommen von unserem eigenen Server: Wir nutzen keine Werbenetzwerke, keine Social-Media-Schaltflächen und keine Analysedienste Dritter.</p>

    <h2>Wo die Daten gespeichert werden</h2>
    <?php if ($legal['region'] === 'eea'): ?>
        <p>Die Server stehen im Europäischen Wirtschaftsraum (EWR)<?= $legal['country'] !== '' ? ', Land: ' . e($legal['country']) : '' ?>. Die Daten werden nicht außerhalb des EWR übermittelt.</p>
    <?php elseif ($legal['region'] === 'outside'): ?>
        <p>Die Server stehen außerhalb des Europäischen Wirtschaftsraums<?= $legal['country'] !== '' ? ', Land: ' . e($legal['country']) : '' ?>. Die Übermittlung stützt sich auf die Garantien der Art. 44–49 DSGVO: einen Angemessenheitsbeschluss der Europäischen Kommission oder die von der Kommission genehmigten Standardvertragsklauseln.</p>
    <?php else: ?>
        <p>Die Daten werden auf den Servern des Hosting-Anbieters gespeichert<?= $legal['country'] !== '' ? ' (Land: ' . e($legal['country']) . ')' : '' ?>.</p>
    <?php endif; ?>

    <h2>Speicherdauer</h2>
    <ul>
        <li>Konto und Projekte: bis du das Konto löschst.</li>
        <li>Ohne Konto erstellte Projekte: <?= e($legal['guestDays']) ?> Tage.</li>
        <li>Codes zur Begrenzung wiederholter Versuche: höchstens 24 Stunden.</li>
        <li>Links zum Zurücksetzen des Passworts: 1 Stunde.</li>
        <li>Gespeicherte Anmeldung („Auf diesem Gerät angemeldet bleiben“): <?= e($legal['rememberDays']) ?> Tage.</li>
        <li>Einzelne Besuche: <?= e($legal['rawDays']) ?> Tage; anonyme Tagessummen: <?= e($legal['statsYears']) ?> Jahre; Daten deiner Besuche in deinem Browser: <?= e($legal['seenMonths']) ?> Monate ab dem ersten Besuch.</li>
        <li>Fehlerprotokoll: <?= e($legal['logDays']) ?> Tage.</li>
        <li>Die Sicherungskopien des Hosting-Anbieters werden regelmäßig nach dessen Zeitplan überschrieben.</li>
    </ul>

    <h2>Wie wir die Daten schützen</h2>
    <p>Die Website nutzt verschlüsselte Verbindungen (HTTPS); Passwörter werden nur als Hash mit einem dafür vorgesehenen Verfahren gespeichert; Cookies kann nur unser Server lesen; der Zugang zum Verwaltungsbereich ist beschränkt.</p>

    <h2>Deine Rechte</h2>
    <p>Du kannst jederzeit Auskunft über deine Daten, ihre Berichtigung, Löschung, die Einschränkung der Verarbeitung und die Datenübertragbarkeit verlangen und der Verarbeitung auf Grundlage des berechtigten Interesses widersprechen (Art. 15–21 DSGVO).</p>
    <p>Vieles kannst du selbst erledigen: Daten ändern oder das Konto löschen auf der Seite <a href="<?= e(url('/account')) ?>">Konto</a>, Projekte im Editor als JSON herunterladen und deine Besuche in der <a href="<?= e(url('/cookies')) ?>#statistics">Cookie-Richtlinie</a> von der Statistik ausschließen. Für alles andere schreib an die oben angegebene E-Mail-Adresse des Verantwortlichen: Wir antworten innerhalb eines Monats (Art. 12 DSGVO).</p>
    <p>Wenn du meinst, dass die Verarbeitung deiner Daten gegen das Gesetz verstößt, kannst du dich bei der italienischen Datenschutzbehörde beschweren, dem Garante per la protezione dei dati personali (<a href="https://www.garanteprivacy.it" rel="noopener">www.garanteprivacy.it</a>), oder bei der Aufsichtsbehörde des EU-Landes, in dem du lebst oder arbeitest.</p>

    <h2>Minderjährige</h2>
    <p>Für ein Konto musst du mindestens <?= e($legal['minAge']) ?> Jahre alt sein. Jüngere dürfen sich nur mit Erlaubnis eines Elternteils oder eines anderen Erziehungsberechtigten registrieren.</p>

    <h2>Automatisierte Entscheidungen</h2>
    <p>Wir treffen keine ausschließlich automatisierten Entscheidungen und betreiben kein Profiling (Art. 22 DSGVO).</p>

    <h2>Änderungen dieser Erklärung</h2>
    <p>Wenn sich diese Erklärung ändert, aktualisieren wir das Datum oben; wichtige Änderungen kündigen wir zusätzlich auf der Website an.</p>
</article>
