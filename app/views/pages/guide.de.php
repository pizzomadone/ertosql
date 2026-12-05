<?php
include __DIR__ . '/_guide_figures.php';
$names = [
    'city' => 'Stadt', 'city_key' => 'StadtID', 'city_name' => 'Name',
    'museum' => 'Museum', 'museum_key' => 'MuseumID', 'museum_name' => 'Bezeichnung', 'rel' => 'beherbergen',
];
$hnames = ['person' => 'Person', 'person_key' => 'PersonID', 'name' => 'Name', 'student' => 'Student', 'student_no' => 'Matrikelnummer', 'professor' => 'Dozent', 'office' => 'Buero'];
$days = (string) config('guest_retention_days', 15);
?>
<header class="page-head wrap">
    <h1>Vom ER-Modell zum Relationenmodell und zu SQL</h1>
    <p>Wie du im Editor ein ER-Modell zeichnest und nach welchen Regeln daraus das relationale Modell und der SQL-Code entstehen.</p>
</header>

<div class="wrap guide-layout">
    <nav class="toc" aria-label="Inhalt der Anleitung">
        <ol>
            <li><a href="#notationen">Die drei Notationen</a></li>
            <li><a href="#zeichnen">Zeichnen</a></li>
            <li><a href="#kardinalitaet">Kardinalitäten</a></li>
            <li><a href="#attribute">Attribute</a></li>
            <li><a href="#beziehungsattribute">Attribute von Beziehungen</a></li>
            <li><a href="#rekursiv">Rekursive Beziehungen</a></li>
            <li><a href="#schwach">Externe Identifikatoren</a></li>
            <li><a href="#hierarchien">Hierarchien</a></li>
            <li><a href="#umwandlung">Umwandlungsregeln</a></li>
            <li><a href="#speichern">Speichern und teilen</a></li>
        </ol>
    </nav>

    <article class="prose">
        <h2 id="notationen">Die drei Notationen</h2>
        <p>Zu Beginn eines Projekts wählst du, wie das Diagramm gezeichnet wird. Über die obere Leiste kannst du jederzeit wechseln: Das Modell bleibt gleich, nur die Darstellung ändert sich.</p>

        <h3>Kästchen-Notation</h3>
        <p>So sieht es in vielen Schulbüchern aus. Jede Entität ist ein Kästchen mit dem Namen oben und der Liste ihrer Attribute darunter; der Identifikator ist mit <code>{PK}</code> markiert.</p>
        <?= $fig($cityMuseum('box', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1']), 'Stadt und Museum in Kästchen-Notation.') ?>
        <ul>
            <li>Eine <strong>durchgezogene Linie</strong> an einer Entität bedeutet Pflichtteilnahme („jedes Museum <em>muss</em> …“).</li>
            <li>Eine <strong>gestrichelte Linie</strong> bedeutet optionale Teilnahme („jede Stadt <em>kann</em> …“).</li>
            <li><strong>1</strong> und <strong>N</strong> an den Entitäten und der <strong>Krähenfuß</strong> auf der N-Seite zeigen die Art der Beziehung.</li>
            <li>Das kleine <strong>Dreieck</strong> neben dem Namen gibt die Leserichtung an: „Stadt beherbergt Museum“.</li>
        </ul>

        <h3>Chen-Notation mit Rauten</h3>
        <p>Die Notation aus den meisten Hochschulkursen: Entitäten als Rechtecke, Beziehungen als Rauten, Attribute als Ellipsen. Der Identifikator ist unterstrichen. Neben jeder Entität steht das Paar <strong>(min,max)</strong>: wie oft jede Instanz dieser Entität an der Beziehung teilnimmt.</p>
        <?= $fig($cityMuseum('chen', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1']), 'Dasselbe Modell mit Rauten und Ellipsen: (0,N) für Stadt, (1,1) für Museum.') ?>
        <p>In den Projekteinstellungen kannst du die Kardinalitäten auch einfach als 1 und N anzeigen.</p>

        <h3>Krähenfuß mit Tabellen</h3>
        <p>So sehen Entwurfswerkzeuge wie Visual Paradigm oder MySQL Workbench aus. Jede Entität wird als Tabelle gezeichnet: eine farbige Kopfzeile und darunter eine Zeile pro Spalte mit Datentyp. Du zeichnest weiterhin das konzeptuelle Modell, siehst beim Arbeiten aber schon die Tabellen, die daraus entstehen.</p>
        <?= $fig($cityMuseum('crow', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1'], ['showTypes' => true]), 'Stadt und Museum als Tabellen: Der Fremdschlüssel StadtID erscheint von selbst in Museum.') ?>
        <ul>
            <li>Das <strong>Schlüsselsymbol</strong> markiert den Primärschlüssel; das Symbol mit <strong>Pfeil</strong> und kursive Schrift markieren einen Fremdschlüssel.</li>
            <li>Das <strong>N</strong> rechts heißt, dass die Spalte NULL-Werte erlaubt.</li>
            <li>An den Linienenden bedeutet ein <strong>Strich</strong> „eins“, ein <strong>Krähenfuß</strong> „viele“ und ein <strong>Kreis</strong>, dass die Verbindung optional ist.</li>
            <li>Linien sind <strong>gestrichelt</strong> bei normalen Beziehungen und <strong>durchgezogen</strong> bei identifizierenden (siehe <a href="#schwach">externe Identifikatoren</a>).</li>
        </ul>
        <p>Fremdschlüssel trägst du nie selbst ein: Sie entstehen aus den Beziehungen, die du zeichnest. Eine N:M-Beziehung zeigt automatisch ihre Zwischentabelle mit einem Schlüssel für jede Seite.</p>
        <?= $fig($categoryFilm(['category' => 'Kategorie', 'category_key' => 'KategorieID', 'category_name' => 'Name', 'film' => 'Film', 'film_key' => 'FilmID', 'title' => 'Titel', 'year' => 'Erscheinungsjahr', 'rel' => 'Einordnen']), 'N:M-Beziehung zwischen Kategorie und Film: Die Zwischentabelle Einordnen ist grau gezeichnet.') ?>
        <p>Wenn du eine Entität auswählst, kannst du die Farbe ihrer Kopfzeile ändern. Die Option „Namen der Beziehungen an den Linien anzeigen“ blendet die Namen ein oder aus; diese Werkzeuge zeigen sie meist nicht.</p>

        <h2 id="zeichnen">Zeichnen</h2>
        <table>
            <thead><tr><th>Werkzeug</th><th>Taste</th><th>So geht’s</th></tr></thead>
            <tbody>
                <tr><td>Auswahl</td><td><kbd>V</kbd></td><td>Klicken zum Auswählen, ziehen zum Verschieben. Umschalt + Ziehen auf dem Blatt wählt mehrere Elemente aus.</td></tr>
                <tr><td>Entität</td><td><kbd>E</kbd></td><td>Auf das Blatt klicken. Auch ein Doppelklick auf eine freie Stelle legt eine Entität an.</td></tr>
                <tr><td>Beziehung</td><td><kbd>A</kbd></td><td>Erst auf die erste, dann auf die zweite Entität klicken. Zweimal auf dieselbe Entität ergibt eine rekursive Beziehung.</td></tr>
                <tr><td>Attribut</td><td><kbd>T</kbd></td><td>Auf eine Entität oder Beziehung klicken. Das erste Attribut einer Entität wird ihr Schlüssel.</td></tr>
                <tr><td>Kommentar</td><td><kbd>C</kbd></td><td>Auf ein Element klicken, um den Kommentar daran zu hängen, oder auf das Blatt für einen freien Kommentar.</td></tr>
            </tbody>
        </table>
        <p>Doppelklick auf ein Element (oder <kbd>Enter</kbd>, wenn es ausgewählt ist) benennt es direkt auf dem Blatt um. Beim Eintippen eines Attributnamens springt <kbd>Tab</kbd> zum nächsten und hängt am Ende ein neues an.</p>
        <p>Zum Bewegen ziehst du eine freie Stelle oder benutzt das Mausrad; <kbd>Strg</kbd> + Mausrad zoomt. <kbd>F</kbd> passt die Ansicht an das Diagramm an, <kbd>Strg</kbd>+<kbd>Z</kbd> macht rückgängig.</p>
        <p>Wenn du den Namen einer Beziehung ziehst, knickt die Linie ab. Das hilft, wenn zwei Entitäten nicht auf einer Höhe liegen oder mehrere Beziehungen dieselben Entitäten verbinden. „Zurück in die Mitte“ im Bereich der Beziehung macht sie wieder gerade.</p>

        <h2 id="kardinalitaet">Kardinalitäten und das Modell in Worten</h2>
        <p>Im Bereich einer Beziehung stellst du die Kardinalitäten mit zwei Sätzen ein, einem pro Seite:</p>
        <p class="notice">Jede Instanz von <strong>Stadt</strong> <em>kann</em> mit <em>einer oder mehreren</em> Instanzen von <strong>Museum</strong> verbunden sein.<br>Jede Instanz von <strong>Museum</strong> <em>muss</em> mit <em>genau einer</em> Instanz von <strong>Stadt</strong> verbunden sein.</p>
        <p>„Kann“ und „muss“ sind die Teilnahme (Minimum 0 oder 1), „genau eine“ und „eine oder mehrere“ die maximale Kardinalität. Die Schaltflächen 1:1, 1:N, N:1 und N:N ändern nur die Maxima.</p>
        <p>Der Reiter <strong>Modell in Worten</strong> liest das ganze Diagramm als Sätze vor. Gib jeder Beziehung ein Verb im Infinitiv, denn es steht am Satzende: Aus „beherbergen“ wird „Jede Instanz von Stadt kann eine oder mehrere Instanzen von Museum beherbergen“.</p>

        <h2 id="attribute">Attribute</h2>
        <ul>
            <li><strong>PK</strong>: Teil des Identifikators (Primärschlüssel). Mehrere PK-Attribute ergeben einen zusammengesetzten Schlüssel.</li>
            <li><strong>Pflicht</strong>: Die Spalte wird <code>NOT NULL</code>.</li>
            <li><strong>Eindeutig</strong>: fügt die Bedingung <code>UNIQUE</code> hinzu.</li>
            <li><strong>Mehrwertig</strong>: Eine Entität kann mehrere Werte haben, etwa mehrere Telefonnummern. Daraus wird eine eigene Tabelle.</li>
            <li><strong>Auto</strong>: numerischer Schlüssel mit automatischer Nummerierung (<code>AUTO_INCREMENT</code>, <code>SERIAL</code>, <code>IDENTITY</code>).</li>
        </ul>
        <p>Der Datentyp wird aus dem Namen abgeleitet: <code>Geburtsdatum</code> wird <code>DATE</code>, <code>Preis</code> wird <code>DECIMAL(10,2)</code>, <code>EMail</code> wird <code>VARCHAR(100)</code>, <code>PLZ</code> wird <code>CHAR(5)</code>. Du kannst jederzeit einen anderen eintragen.</p>
        <p>Fremdschlüssel gehören nicht ins ER-Modell: Die Umwandlung fügt sie hinzu. Wenn du ein Attribut wie <code>StadtID</code> selbst in Museum einträgst, weist dich der Reiter Hinweise darauf hin.</p>

        <h2 id="beziehungsattribute">Attribute von Beziehungen</h2>
        <p>Manche Informationen gehören zur Verbindung zweier Entitäten und nicht zu einer von beiden: das Aufnahmedatum eines Krankenhausaufenthalts, die Note einer Prüfung. Wähle eine Beziehung aus, um ihr eigene Attribute zu geben. In der Kästchen-Notation erscheinen sie in einem Kästchen an der Linie, das du frei verschieben kannst.</p>
        <p>Bei der Umwandlung landen sie in der Tabelle, die den Fremdschlüssel bekommt (1:1- und 1:N-Beziehungen), oder in der Tabelle der Beziehung (N:M). In einer N:M-Beziehung wird ein als PK markiertes Attribut Teil des Schlüssels; das brauchst du zum Beispiel, wenn jemand dieselbe Prüfung an verschiedenen Tagen ablegen kann.</p>

        <h2 id="rekursiv">Rekursive Beziehungen und Rollen</h2>
        <p>Eine Beziehung kann eine Entität mit sich selbst verbinden: Ein Kurs ist Voraussetzung für einen anderen Kurs, eine Mitarbeiterin leitet andere Mitarbeitende. Gib dann jeder Seite eine <strong>Rolle</strong>. Die Rollen benennen die Fremdschlüssel (<code>VoraussetzungKursID</code>, <code>FolgeKursID</code>), sonst ließen sich die beiden Spalten nicht unterscheiden.</p>

        <h2 id="schwach">Externe Identifikatoren</h2>
        <p>Eine schwache Entität lässt sich nicht allein identifizieren: Eine Raumnummer ist nur innerhalb ihres Gebäudes eindeutig. Aktiviere auf der Seite der Beziehung mit (1,1)-Teilnahme „Externer Identifikator“: Der Schlüssel der anderen Entität wird Teil des Primärschlüssels. In der Chen-Notation erhalten Entität und Beziehung einen doppelten Rand, in der Tabellen-Notation wird die Linie durchgezogen.</p>

        <h2 id="hierarchien">Hierarchien (Generalisierung)</h2>
        <p>Manchmal ist eine Entität eine speziellere Art einer anderen: Jeder Student und jeder Dozent ist auch eine Person. Nimm das Werkzeug <strong>Hierarchie</strong> (Taste G): Klicke auf die allgemeine Entität (den Obertyp), dann nacheinander auf die speziellen (die Untertypen), und drücke Esc, wenn du fertig bist. Untertypen erben den Identifikator und die Attribute des Obertyps. Gib ihnen also nur das, was allein zu ihnen gehört.</p>
        <?= $fig($hierarchy('box', $hnames), 'Person ist der Obertyp von Student und Dozent: (t,d) bedeutet total und disjunkt.') ?>
        <p>Zwei Eigenschaften beschreiben eine Hierarchie. Sie ist <strong>total</strong>, wenn jede Person Student oder Dozent ist, und <strong>partiell</strong>, wenn manche Personen weder das eine noch das andere sind. Sie ist <strong>disjunkt</strong>, wenn eine Person nur einen Typ haben kann, und <strong>überlappend</strong>, wenn jemand gleichzeitig Student und Dozent sein kann. Der Pfeil ist ausgefüllt, wenn die Hierarchie total ist, und die Buchstaben daneben wiederholen beide Angaben. In der Chen-Notation steht im Kreis ein <em>d</em> oder ein <em>ü</em>, und eine Doppellinie kennzeichnet eine totale Hierarchie.</p>
        <p>Relationale Datenbanken kennen keine Hierarchien, deshalb muss jede Hierarchie vor der Umwandlung aufgelöst werden. Im Bereich der Hierarchie wählst du eine von drei Methoden:</p>
        <ul>
            <li><strong>Eine Tabelle pro Entität</strong>: Der Obertyp und jeder Untertyp bekommen eine eigene Tabelle. Der Schlüssel des Untertyps ist der des Obertyps und zugleich Fremdschlüssel. Das klappt immer und ist die Voreinstellung.</li>
            <li><strong>Eine Tabelle für die ganze Hierarchie</strong>: Die Attribute der Untertypen werden optionale Spalten in der Tabelle des Obertyps, dazu kommt eine Spalte <code>Typ</code> (oder je Untertyp eine Wahr/Falsch-Spalte, wenn die Hierarchie überlappend ist). Weniger Tabellen und keine Joins, dafür viele leere Werte.</li>
            <li><strong>Nur die Tabellen der Untertypen</strong>: Der Obertyp verschwindet, und jeder Untertyp erhält dessen Attribute und Beziehungen. Das geht nur bei totalen Hierarchien, sonst hätten Personen, die weder Studenten noch Dozenten sind, keinen Platz.</li>
        </ul>
        <p>Egal, welche Methode du wählst: Regeln, die die Tabellen allein nicht durchsetzen können, etwa „eine Person kann nicht gleichzeitig Student und Dozent sein“, stehen zusammen mit den anderen Bedingungen des relationalen Modells und in den Kommentaren des SQL-Codes.</p>

        <h2 id="umwandlung">Umwandlungsregeln</h2>
        <table>
            <thead><tr><th>Im ER-Modell</th><th>Im relationalen Modell</th></tr></thead>
            <tbody>
                <tr><td>Entität</td><td>Eine Tabelle mit ihren Attributen; die PK-Attribute bilden den Primärschlüssel. Fehlt ein Identifikator, wird ein Schlüssel <code>…ID</code> ergänzt und ein Hinweis angezeigt.</td></tr>
                <tr><td>1:N-Beziehung</td><td>Ein Fremdschlüssel in der Tabelle auf der N-Seite, also bei der Entität, die mit genau einer Instanz der anderen verbunden ist. Er ist <code>NOT NULL</code>, wenn die Teilnahme dieser Seite Pflicht ist.</td></tr>
                <tr><td>1:1-Beziehung</td><td>Ein Fremdschlüssel mit <code>UNIQUE</code> auf der Seite mit Pflichtteilnahme. Die Seite kannst du im Bereich der Beziehung wählen.</td></tr>
                <tr><td>N:M-Beziehung</td><td>Eine neue Tabelle mit dem Namen der Beziehung, den Schlüsseln beider Entitäten (zusammen der Primärschlüssel) und den Attributen der Beziehung.</td></tr>
                <tr><td>Mehrwertiges Attribut</td><td>Eine Tabelle mit dem Schlüssel der Entität und dem Wert.</td></tr>
                <tr><td>Externer Identifikator</td><td>Der Fremdschlüssel wird Teil des Primärschlüssels der schwachen Entität.</td></tr>
                <tr><td>Hierarchie (Generalisierung)</td><td>Hängt von der Methode ab, die im Bereich der Hierarchie gewählt wurde: eine Tabelle pro Entität (der Schlüssel des Untertyps ist zugleich Fremdschlüssel auf den Obertyp), eine einzige Tabelle mit einer Typ-Spalte oder nur die Tabellen der Untertypen.</td></tr>
            </tbody>
        </table>
        <p>Ein Fremdschlüssel übernimmt den Namen des Schlüssels, auf den er verweist (<code>StadtID</code>). Ist der Name allgemein wie <code>ID</code> oder <code>Nummer</code>, wird der Name der Entität davorgesetzt: <code>TierarztID</code>, <code>ZwingerNummer</code>.</p>
        <p>Manche Bedingungen des ER-Modells lassen sich mit Fremdschlüsseln allein nicht ausdrücken, zum Beispiel „jede Stadt muss mindestens ein Museum beherbergen“. Das relationale Modell listet sie gesondert auf: In einer echten Datenbank prüft man sie in der Anwendung oder mit einem Trigger.</p>
        <p>SQL-Code gibt es für MySQL/MariaDB, PostgreSQL, SQLite und SQL Server. In den Optionen kannst du <code>DROP TABLE</code> und das Anlegen der Datenbank ergänzen, die Aktionen <code>ON DELETE</code>/<code>ON UPDATE</code> wählen und Umlaute aus den Namen entfernen.</p>

        <h2 id="speichern">Speichern und teilen</h2>
        <p>Auch ohne Konto kannst du Projekte speichern und teilen: Sie bleiben <?= e($days) ?> Tage nach dem Erstellen verfügbar und werden dann gelöscht. Registrierst du dich im selben Browser, wandern die als Gast erstellten Projekte in dein Konto und laufen nicht mehr ab.</p>
        <p>„Teilen“ erstellt einen Link nur zum Lesen: Wer ihn öffnet, sieht Diagramm, relationales Modell und SQL und kann eine Kopie im Editor öffnen. Mit Konto kannst du den Link ausschalten oder durch einen neuen ersetzen.</p>
        <p>Über das Menü Datei exportierst du das Diagramm als PNG- oder SVG-Bild, lädst das SQL herunter und speicherst das Projekt als JSON-Datei, um es später wieder zu öffnen.</p>
    </article>
</div>
