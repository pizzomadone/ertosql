<?php /** @var array $legal Werte aus legal_vars() */ ?>
<header class="page-head wrap">
    <h1>Cookie-Richtlinie</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Cookies sind kleine Textdateien, die eine Website im Browser speichert. Ähnliche Techniken sind der lokale Speicher des Browsers (<code>localStorage</code>) und das Auslesen von Informationen über das Gerät. Diese Seite listet alles auf, was ERtoSQL.com verwendet, gemäß Art. 122 des italienischen Datenschutzgesetzbuchs (Gesetzesvertretendes Dekret 196/2003) und den Leitlinien der italienischen Datenschutzbehörde zu Cookies und anderen Tracking-Techniken vom 10. Juni 2021.</p>
    <p class="field-hint">Dies ist eine Übersetzung des italienischen Originals. Bei Abweichungen gilt die <a href="<?= e(url('/cookies', [], 'it')) ?>">italienische Fassung</a>.</p>

    <h2>Kurz gesagt</h2>
    <ul>
        <li>Wir verwenden nur technisch notwendige Cookies, die die Website zum Funktionieren braucht.</li>
        <li>Wir verwenden keine Profiling-, Werbe- oder Social-Media-Cookies und keine Cookies von Drittanbietern.</li>
        <li>Die Besucherstatistik kommt ohne Cookies und ohne externe Dienste aus.</li>
    </ul>
    <p>Für technisch notwendige Techniken verlangt das Gesetz keine Einwilligung: Deshalb zeigt die Website kein Cookie-Banner.</p>

    <h2>Technisch notwendige Cookies</h2>
    <p>Alle Cookies sind Erstanbieter-Cookies (nur ERtoSQL.com setzt und liest sie), Skripte der Seiten haben keinen Zugriff darauf, und wenn die Website HTTPS nutzt, werden sie nur über verschlüsselte Verbindungen übertragen.</p>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Name</th><th>Zweck</th><th>Dauer</th></tr></thead>
            <tbody>
                <tr><td><code>ertosql_sid</code></td><td>Hält die Sitzung aufrecht und schützt Formulare vor gefälschten Absendungen.</td><td>Bis zum Schließen des Browsers</td></tr>
                <tr><td><code>ertosql_remember</code></td><td>Hält dich angemeldet, wenn du „Auf diesem Gerät angemeldet bleiben“ wählst.</td><td><?= e($legal['rememberDays']) ?> Tage</td></tr>
                <tr><td><code>ertosql_guest</code></td><td>Verbindet ohne Konto erstellte Projekte mit deinem Browser.</td><td><?= e($legal['guestCookieDays']) ?> Tage</td></tr>
                <tr><td><code>ertosql_lang</code></td><td>Merkt sich die Sprache, die du im Menü gewählt hast.</td><td>1 Jahr</td></tr>
                <tr><td><code>ertosql_nostats</code></td><td>Merkt sich, dass deine Besuche nicht gezählt werden sollen. Wird nur auf deinen Wunsch gesetzt.</td><td>1 Jahr</td></tr>
            </tbody>
        </table>
    </div>

    <h2>Lokaler Speicher des Browsers</h2>
    <p>Einige Einstellungen des Editors bleiben nur in deinem Browser und werden nie an den Server gesendet:</p>
    <ul>
        <li><code>ertosql_draft</code>: der Entwurf eines noch nicht gespeicherten Diagramms, damit er beim Schließen der Seite nicht verloren geht;</li>
        <li><code>ertosql_sql_options</code>: die gewählten Optionen für den SQL-Code;</li>
        <li><code>ertosql_snap</code>: das Einrasten am Raster;</li>
        <li><code>ertosql_export_format</code>: ob du im Ergebnisbereich zuletzt Mermaid oder DBML gewählt hast;</li>
        <li><code>ertosql_import</code> (Sitzungsspeicher, <code>sessionStorage</code>): das SQL, das du auf der Seite „Von SQL zum ER-Diagramm“ einfügst; es wird an den Editor übergeben und gelöscht, sobald der Editor es gelesen hat;</li>
        <li><code>ertosql_panel_hidden</code>: ob du am Computer den Eigenschaftenbereich geschlossen hast;</li>
        <li><code>ertosql_sheet_h</code>: Höhe des Bereichs, der auf dem Smartphone von unten hochfährt;</li>
        <li><code>ertosql_output_h</code> und <code>ertosql_output_collapsed</code>: Höhe und Zustand des Ergebnisbereichs.</li>
    </ul>
    <p>Sie bleiben, bis du sie im Browser löschst; der Entwurf wird außerdem gelöscht, wenn du das Projekt speicherst oder das Blatt leerst.</p>

    <h2 id="statistics">Besucherstatistik</h2>
    <p>Die Statistik berechnet unser eigener Server, ohne Cookies und ohne Dienste Dritter. Um die Besucher eines Tages zu zählen, bildet der Server einen nicht umkehrbaren Code aus IP-Adresse, Browser und einem geheimen Wert, der sich täglich ändert; die IP-Adresse wird nicht gespeichert. Nach dem Laden der Seite liest ein Skript der Website einige Angaben zum Gerät (Größe von Bildschirm und Fenster, Pixeldichte, Zeitzone, helles oder dunkles Design, Touchscreen, Verbindungsart und Ladezeit sowie, wenn der Browser sie liefert, Version des Betriebssystems und Gerätemodell) und beim Verlassen der Seite die Nutzungsdauer und wie weit gescrollt wurde.</p>
    <p>Um wiederkehrende Besuche zu erkennen, speichert dasselbe Skript im lokalen Speicher des Browsers (<code>ertosql_seen</code>) nur das Datum des ersten und des letzten Besuchs, an wie vielen Tagen du da warst und von welcher Website du beim ersten Mal kamst, und sendet mit jeder Seite, ob du schon da warst, nach wie vielen Tagen und wie oft. Es enthält keinen Identifikationscode und bleibt <?= e($legal['seenMonths']) ?> Monate ab dem ersten Besuch bestehen.</p>
    <p>Diese Techniken erfüllen die Bedingungen, unter denen die Leitlinien der italienischen Behörde sie technisch notwendigen gleichstellen: Nur wir nutzen sie, sie dienen nur zu zusammengefassten Statistiken über diese Website, sie speichern keine IP-Adresse und werden weder mit anderen Daten verknüpft noch an Dritte weitergegeben. Sendet dein Browser das Signal „Do Not Track“ oder „Global Privacy Control“, werden die Geräteangaben nicht gelesen.</p>
    <p>Trotzdem kannst du deine Besuche mit diesem Browser ausschließen:</p>
    <?php include __DIR__ . '/_stats_optout.php'; ?>

    <h2>Cookies verwalten</h2>
    <p>Cookies und lokalen Speicher kannst du in den Einstellungen des Browsers ansehen und löschen, meist im Bereich Datenschutz oder Website-Daten. Wenn du die technisch notwendigen Cookies von ERtoSQL.com blockierst, funktionieren die Anmeldung und das Speichern von Projekten ohne Konto nicht.</p>

    <h2>Weitere Informationen</h2>
    <p>Wer der Verantwortliche ist, wie wir personenbezogene Daten verarbeiten und welche Rechte du hast, steht in der <a href="<?= e(url('/privacy')) ?>">Datenschutzerklärung</a>.</p>
</article>
