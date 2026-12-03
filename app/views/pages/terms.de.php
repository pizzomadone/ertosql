<?php /** @var array $legal Werte aus legal_vars() */ ?>
<header class="page-head wrap">
    <h1>Nutzungsbedingungen</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Diese Bedingungen regeln die Nutzung von ERtoSQL.com (der „Dienst“). Wer den Dienst nutzt, akzeptiert sie; wer ein Konto anlegt, akzeptiert sie ausdrücklich bei der Registrierung.</p>
    <p class="field-hint">Dies ist eine Übersetzung des italienischen Originals. Bei Abweichungen gilt die <a href="<?= e(url('/terms', [], 'it')) ?>">italienische Fassung</a>.</p>

    <h2>1. Wer den Dienst anbietet</h2>
    <p>Der Dienst wird von dem Verantwortlichen betrieben, der in der <a href="<?= e(url('/privacy')) ?>#controller">Datenschutzerklärung</a> genannt ist; dort steht auch, wie du ihn erreichst.</p>

    <h2>2. Der Dienst</h2>
    <p>Mit ERtoSQL.com zeichnest du Entity-Relationship-Diagramme und erhältst das passende relationale Modell und den SQL-Code. Der Dienst ist kostenlos. Wir können ihn ändern, Funktionen hinzufügen oder entfernen und ihn für Wartungsarbeiten unterbrechen. Falls wir ihn einstellen, kündigen wir das mit angemessener Frist auf der Website an, damit du deine Projekte herunterladen kannst.</p>

    <h2>3. Konten</h2>
    <ul>
        <li>Du kannst den Editor ohne Konto nutzen; mit einem Konto bleiben deine Projekte ohne Ablaufdatum gespeichert.</li>
        <li>Für die Registrierung musst du mindestens <?= e($legal['minAge']) ?> Jahre alt sein oder die Erlaubnis eines Elternteils bzw. Erziehungsberechtigten haben.</li>
        <li>Du musst eine gültige E-Mail-Adresse angeben und dein Passwort geheim halten: Du bist für alles verantwortlich, was mit deinem Konto geschieht.</li>
        <li>Du kannst dein Konto jederzeit auf der Seite <a href="<?= e(url('/account')) ?>">Konto</a> löschen.</li>
    </ul>

    <h2>4. Deine Inhalte</h2>
    <ul>
        <li>Die Diagramme, die du erstellst, gehören weiter dir. Du erlaubst uns nur, sie zu speichern und anzuzeigen, soweit es für den Dienst nötig ist, einschließlich der Anzeige über den Freigabelink, wenn du ihn aktivierst.</li>
        <li>Du bist für deine Eingaben verantwortlich. Rechtswidrige oder beleidigende Inhalte, Inhalte, die Rechte anderer verletzen, und personenbezogene Daten Dritter ohne Rechtsgrundlage sind nicht erlaubt.</li>
        <li>Ohne Konto erstellte Projekte werden nach <?= e($legal['guestDays']) ?> Tagen gelöscht. Bewahre von wichtigen Projekten eine Kopie auf deinem Computer auf (Menü Datei, in Datei speichern).</li>
    </ul>

    <h2>5. Zulässige Nutzung</h2>
    <p>Nicht erlaubt ist, den Dienst für rechtswidrige Zwecke zu nutzen, auf Konten oder Daten anderer zugreifen zu wollen, den Dienst zu überlasten oder seine Grenzen zu umgehen (auch mit automatischen Programmen) und schädlichen Code hochzuladen. Bei Verstößen können wir Inhalte entfernen und das Konto sperren oder schließen; wenn möglich, informieren wir dich vorher.</p>

    <h2>6. Ergebnisse und Haftung</h2>
    <p>Das relationale Modell und der SQL-Code werden automatisch aus deinem Diagramm erzeugt: Sie sind ein Hilfsmittel zum Lernen und Arbeiten und sollten vor dem Einsatz in einer echten Datenbank geprüft werden. Der Dienst wird so bereitgestellt, wie er ist, ohne Gewähr, dass er immer verfügbar oder fehlerfrei ist. Soweit gesetzlich zulässig, haften wir nicht für Schäden aus der Nutzung des Dienstes oder seiner Ergebnisse, außer bei Vorsatz oder grober Fahrlässigkeit. Gesetzliche Verbraucherrechte bleiben unberührt.</p>

    <h2>7. Änderungen der Bedingungen</h2>
    <p>Wir können diese Bedingungen aktualisieren; das Datum oben zeigt die aktuelle Fassung. Wichtige Änderungen kündigen wir auf der Website an. Wenn du sie nicht akzeptierst, kannst du den Dienst nicht mehr nutzen und dein Konto löschen.</p>

    <h2>8. Anwendbares Recht und Gerichtsstand</h2>
    <p>Diese Bedingungen unterliegen italienischem Recht. Bist du Verbraucher, ist für Streitigkeiten das Gericht deines Wohnsitzes oder gewöhnlichen Aufenthalts zuständig, sofern er in Italien liegt, und die zwingenden Verbraucherschutzvorschriften des Landes, in dem du lebst, gelten weiterhin.</p>

    <h2>9. Kontakt</h2>
    <p>Bei Fragen zum Dienst schreib an die E-Mail-Adresse, die in der <a href="<?= e(url('/privacy')) ?>#controller">Datenschutzerklärung</a> steht.</p>
</article>
