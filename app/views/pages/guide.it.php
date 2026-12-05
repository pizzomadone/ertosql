<?php
include __DIR__ . '/_guide_figures.php';
$names = [
    'city' => 'Città', 'city_key' => 'CodiceCittà', 'city_name' => 'Nome',
    'museum' => 'Museo', 'museum_key' => 'CodiceMuseo', 'museum_name' => 'Denominazione', 'rel' => 'Ospitare',
];
$hnames = ['person' => 'Persona', 'person_key' => 'CodicePersona', 'name' => 'Nome', 'student' => 'Studente', 'student_no' => 'Matricola', 'professor' => 'Docente', 'office' => 'Studio'];
?>
<header class="page-head wrap">
    <h1>Dal modello E/R al modello relazionale e al codice SQL</h1>
    <p>Come si disegna un modello E/R con l'editor e quali regole usa la conversione in modello logico e codice SQL.</p>
</header>

<div class="wrap guide-layout">
    <nav class="toc" aria-label="Indice della guida">
        <ol>
            <li><a href="#notazioni">Le tre notazioni</a></li>
            <li><a href="#disegnare">Disegnare</a></li>
            <li><a href="#cardinalita">Cardinalità e lettura</a></li>
            <li><a href="#attributi">Attributi</a></li>
            <li><a href="#associazioni">Attributi delle associazioni</a></li>
            <li><a href="#ricorsive">Associazioni ricorsive</a></li>
            <li><a href="#deboli">Identificatore esterno</a></li>
            <li><a href="#gerarchie">Gerarchie</a></li>
            <li><a href="#conversione">Regole di conversione</a></li>
            <li><a href="#salvare">Salvare e condividere</a></li>
        </ol>
    </nav>

    <article class="prose">
        <h2 id="notazioni">Le tre notazioni</h2>
        <p>All'inizio di un nuovo progetto scegli come disegnare il diagramma. Puoi cambiare notazione in qualsiasi momento dalla barra in alto: il modello resta lo stesso, cambia solo il disegno.</p>

        <h3>Notazione a riquadri</h3>
        <p>È quella usata in molti libri di testo delle scuole superiori. Ogni entità è un riquadro con il nome in alto e l'elenco degli attributi; l'identificatore è segnato con <code>{PK}</code>.</p>
        <?= $fig($cityMuseum('box', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1']), 'Città e Museo nella notazione a riquadri.') ?>
        <ul>
            <li><strong>Linea continua</strong> vicino a un'entità: la partecipazione è obbligatoria («ogni museo <em>deve</em>…»).</li>
            <li><strong>Linea tratteggiata</strong>: la partecipazione è facoltativa («ogni città <em>può</em>…»).</li>
            <li><strong>1</strong> e <strong>N</strong> accanto alle entità e la <strong>zampa di gallina</strong> dal lato N indicano il tipo di associazione.</li>
            <li>Il <strong>triangolino</strong> accanto al nome indica il verso di lettura: «Città ospita Museo».</li>
        </ul>

        <h3>Notazione classica con i rombi</h3>
        <p>È la notazione di Chen, usata nei corsi universitari: entità come rettangoli, associazioni come rombi, attributi come ellissi. L'identificatore è sottolineato. Accanto a ogni entità compare la coppia <strong>(min,max)</strong>: quante volte ogni istanza di quell'entità partecipa all'associazione.</p>
        <?= $fig($cityMuseum('chen', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1']), 'Lo stesso modello con rombi ed ellissi: (0,N) per Città, (1,1) per Museo.') ?>
        <p>Nelle impostazioni del progetto puoi mostrare le cardinalità anche nella forma semplice 1 e N.</p>

        <h3>Tabelle con zampa di gallina</h3>
        <p>È l'aspetto dei programmi di progettazione come Visual Paradigm o MySQL Workbench. Ogni entità è disegnata come una tabella: un'intestazione colorata e una riga per ogni colonna, con il tipo di dato. Disegni comunque il modello concettuale, ma mentre lavori vedi già le tabelle che ne derivano.</p>
        <?= $fig($cityMuseum('crow', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1'], ['showTypes' => true]), 'Città e Museo come tabelle: la chiave esterna CodiceCittà compare da sola in Museo.') ?>
        <ul>
            <li>L'icona della <strong>chiave</strong> segna la chiave primaria; l'icona con la <strong>freccia</strong> e il corsivo segnano una chiave esterna.</li>
            <li>La <strong>N</strong> a destra indica che la colonna accetta valori nulli.</li>
            <li>Alle estremità delle linee la <strong>barretta</strong> vuol dire «uno», la <strong>zampa di gallina</strong> «molti», il <strong>cerchietto</strong> che il legame è facoltativo.</li>
            <li>Le linee sono <strong>tratteggiate</strong> per le associazioni normali e <strong>continue</strong> per quelle che fanno da identificatore esterno.</li>
        </ul>
        <p>Le chiavi esterne non si aggiungono a mano: nascono dalle associazioni che disegni. Un'associazione molti a molti mostra da sola la tabella di collegamento, con una chiave per ciascun lato.</p>
        <?= $fig($categoryFilm(['category' => 'Categoria', 'category_key' => 'CodiceCategoria', 'category_name' => 'Nome', 'film' => 'Film', 'film_key' => 'CodiceFilm', 'title' => 'Titolo', 'year' => 'AnnoUscita', 'rel' => 'Classificare']), 'Associazione N:N tra Categoria e Film: la tabella di collegamento Classificare è disegnata in grigio.') ?>
        <p>Selezionando un'entità puoi cambiare il colore dell'intestazione. L'opzione «Mostra i nomi delle associazioni sulle linee» li nasconde o li mostra: in questi programmi di solito non compaiono.</p>

        <h2 id="disegnare">Disegnare</h2>
        <table>
            <thead><tr><th>Strumento</th><th>Tasto</th><th>Come si usa</th></tr></thead>
            <tbody>
                <tr><td>Seleziona</td><td><kbd>V</kbd></td><td>Clic per selezionare, trascina per spostare. Maiusc + trascinamento sul foglio seleziona più elementi.</td></tr>
                <tr><td>Entità</td><td><kbd>E</kbd></td><td>Clic sul foglio. Anche il doppio clic su uno spazio vuoto crea un'entità.</td></tr>
                <tr><td>Associazione</td><td><kbd>A</kbd></td><td>Clic sulla prima entità, poi sulla seconda. Clic due volte sulla stessa entità per un'associazione ricorsiva.</td></tr>
                <tr><td>Attributo</td><td><kbd>T</kbd></td><td>Clic su un'entità o su un'associazione. Il primo attributo di un'entità diventa la chiave.</td></tr>
                <tr><td>Commento</td><td><kbd>C</kbd></td><td>Clic su un elemento per collegare il commento, oppure sul foglio per un commento libero.</td></tr>
            </tbody>
        </table>
        <p>Doppio clic su un elemento (o <kbd>Invio</kbd> dopo averlo selezionato) per rinominarlo direttamente sul foglio. Mentre scrivi il nome di un attributo, <kbd>Tab</kbd> passa al successivo e ne crea uno nuovo alla fine della lista.</p>
        <p>Per spostarti nel foglio trascina uno spazio vuoto oppure usa la rotella del mouse; con <kbd>Ctrl</kbd> + rotella cambi lo zoom. <kbd>F</kbd> adatta la vista al diagramma, <kbd>Ctrl</kbd>+<kbd>Z</kbd> annulla.</p>
        <p>Trascinando il nome di un'associazione la linea si piega: utile quando due entità non sono allineate o ci sono più associazioni tra le stesse entità. Nel pannello dell'associazione, «Riporta al centro» la raddrizza.</p>

        <h2 id="cardinalita">Cardinalità e lettura del modello</h2>
        <p>Nel pannello di un'associazione le cardinalità si impostano con due frasi, una per lato:</p>
        <p class="notice">Ogni <strong>Città</strong> <em>può</em> essere associata a <em>uno o più</em> <strong>Musei</strong>.<br>Ogni <strong>Museo</strong> <em>deve</em> essere associato a <em>una sola</em> <strong>Città</strong>.</p>
        <p>«Può» e «deve» sono la partecipazione (minimo 0 o 1), «un solo» e «uno o più» la cardinalità massima. I pulsanti 1:1, 1:N, N:1 e N:N cambiano solo i massimi.</p>
        <p>La scheda <strong>Lettura del modello</strong> rilegge tutto il diagramma con frasi in italiano. Per frasi più naturali scrivi anche la lettura inversa dell'associazione: per «Ospitare» la lettura inversa è «essere ospitato in».</p>

        <h2 id="attributi">Attributi</h2>
        <ul>
            <li><strong>PK</strong>: fa parte dell'identificatore (chiave primaria). Più attributi PK formano una chiave composta.</li>
            <li><strong>Obbligatorio</strong>: la colonna sarà <code>NOT NULL</code>.</li>
            <li><strong>Unico</strong>: aggiunge il vincolo <code>UNIQUE</code>.</li>
            <li><strong>Multivalore</strong>: un'entità può avere più valori (per esempio più numeri di telefono). Diventa una tabella separata.</li>
            <li><strong>Auto</strong>: chiave numerica a incremento automatico (<code>AUTO_INCREMENT</code>, <code>SERIAL</code>, <code>IDENTITY</code>).</li>
        </ul>
        <p>Il tipo di dato viene proposto in base al nome: <code>DataNascita</code> diventa <code>DATE</code>, <code>Prezzo</code> diventa <code>DECIMAL(10,2)</code>, <code>CodiceFiscale</code> diventa <code>CHAR(16)</code>. Puoi sempre scriverne un altro.</p>
        <p>Nel modello E/R le chiavi esterne non si disegnano: le aggiunge la conversione. Se inserisci a mano un attributo come <code>CodiceCittà</code> dentro Museo, la scheda Avvisi te lo segnala.</p>

        <h2 id="associazioni">Attributi delle associazioni</h2>
        <p>Alcune informazioni appartengono al legame tra due entità, non a una delle due: la data di inizio di un ricovero, il voto di un esame. Selezionando un'associazione puoi aggiungere attributi propri. Nella notazione a riquadri compaiono in un riquadro collegato alla linea, che puoi spostare liberamente.</p>
        <p>Nella conversione finiscono nella tabella che riceve la chiave esterna (associazioni 1:1 e 1:N) oppure nella tabella dell'associazione (N:N). In un'associazione N:N un attributo segnato come PK entra nella chiave: serve, per esempio, se uno studente può sostenere lo stesso esame in date diverse.</p>

        <h2 id="ricorsive">Associazioni ricorsive e ruoli</h2>
        <p>Un'associazione può collegare un'entità a se stessa: un corso è propedeutico a un altro corso, un dipendente è responsabile di altri dipendenti. In questi casi indica il <strong>ruolo</strong> di ciascun lato: i ruoli danno il nome alle chiavi esterne (<code>CodiceCorsoPropedeutico</code>, <code>CodiceCorsoSuccessivo</code>).</p>

        <h2 id="deboli">Identificatore esterno</h2>
        <p>Un'entità debole non si identifica da sola: il numero di un'aula è unico solo all'interno dell'edificio. Nel lato dell'associazione con partecipazione (1,1) attiva «identificatore esterno»: la chiave dell'altra entità entra nella chiave primaria. Nella notazione di Chen l'entità e l'associazione vengono disegnate con il bordo doppio, in quella a tabelle la linea diventa continua.</p>

        <h2 id="gerarchie">Gerarchie (generalizzazioni)</h2>
        <p>A volte un'entità è un tipo più specifico di un'altra: ogni studente e ogni docente è anche una persona. Usa lo strumento <strong>Gerarchia</strong> (tasto G): fai clic sull'entità generale (il padre), poi su quelle specifiche (le figlie) una dopo l'altra, e premi Esc quando hai finito. Le figlie ereditano l'identificatore e gli attributi del padre, quindi dai loro solo gli attributi che appartengono soltanto a loro.</p>
        <?= $fig($hierarchy('box', $hnames), 'Persona è il padre di Studente e Docente: (t,e) vuol dire totale ed esclusiva.') ?>
        <p>Due proprietà descrivono una gerarchia. È <strong>totale</strong> se ogni persona è uno studente o un docente, <strong>parziale</strong> se qualcuno non è né l'uno né l'altro. È <strong>esclusiva</strong> se una persona può essere di un solo tipo, <strong>sovrapposta</strong> se qualcuno può essere studente e docente nello stesso momento. La freccia è piena quando la gerarchia è totale e le lettere accanto riportano entrambe le scelte. Nella notazione di Chen il cerchio contiene una <em>e</em> o una <em>s</em>, e una doppia linea indica una gerarchia totale.</p>
        <p>Nei database relazionali le gerarchie non esistono, quindi prima della traduzione vanno eliminate. Nel pannello della gerarchia scegli uno dei tre metodi:</p>
        <ul>
            <li><strong>Una tabella per ogni entità</strong> (sostituzione della gerarchia con associazioni): il padre e ogni figlia hanno la loro tabella. La chave della figlia è quella del padre ed è anche chiave esterna. Funziona sempre ed è la scelta predefinita.</li>
            <li><strong>Una sola tabella per tutta la gerarchia</strong> (accorpamento delle figlie nel padre): gli attributi delle figlie diventano colonne facoltative della tabella del padre, più una colonna <code>Tipo</code> (oppure una colonna vero/falso per ogni figlia se la gerarchia è sovrapposta). Meno tabelle e nessun join, ma molti valori vuoti.</li>
            <li><strong>Solo le tabelle delle figlie</strong> (accorpamento del padre nelle figlie): il padre sparisce e ogni figlia riceve i suoi attributi e le sue associazioni. Si può fare solo con gerarchie totali, altrimenti le persone che non sono né studenti né docenti non avrebbero dove stare.</li>
        </ul>
        <p>Qualunque metodo tu scelga, le regole che le tabelle da sole non riescono a garantire, come «una persona non può essere sia studente sia docente», compaiono tra i vincoli del modello relazionale e nei commenti del codice SQL.</p>

        <h2 id="conversione">Regole di conversione</h2>
        <table>
            <thead><tr><th>Nel modello E/R</th><th>Nel modello relazionale</th></tr></thead>
            <tbody>
                <tr><td>Entità</td><td>Una tabella con i suoi attributi; gli attributi PK formano la chiave primaria. Se manca un identificatore viene aggiunta una chiave <code>Id…</code> e compare un avviso.</td></tr>
                <tr><td>Associazione 1:N</td><td>Chiave esterna nella tabella dal lato N, cioè l'entità associata a una sola istanza dell'altra. È <code>NOT NULL</code> se la partecipazione di quel lato è obbligatoria.</td></tr>
                <tr><td>Associazione 1:1</td><td>Chiave esterna con vincolo <code>UNIQUE</code> nel lato con partecipazione obbligatoria. Puoi scegliere il lato nel pannello dell'associazione.</td></tr>
                <tr><td>Associazione N:N</td><td>Una nuova tabella con il nome dell'associazione, le chiavi delle due entità (insieme formano la chiave primaria) e gli attributi dell'associazione.</td></tr>
                <tr><td>Attributo multivalore</td><td>Una tabella con la chiave dell'entità e il valore.</td></tr>
                <tr><td>Identificatore esterno</td><td>La chiave esterna entra nella chiave primaria dell'entità debole.</td></tr>
                <tr><td>Gerarchia (generalizzazione)</td><td>Dipende dal metodo scelto nel pannello della gerarchia: una tabella per ogni entità (la chiave della figlia è anche chiave esterna verso il padre), una sola tabella con la colonna del tipo, oppure solo le tabelle delle figlie.</td></tr>
            </tbody>
        </table>
        <p>La chiave esterna prende il nome della chiave a cui si riferisce (<code>CodiceCittà</code>). Se quel nome è generico, come <code>Codice</code> o <code>Numero</code>, viene aggiunto il nome dell'entità: <code>CodiceVeterinario</code>, <code>NumeroBox</code>.</p>
        <p>Alcuni vincoli del modello E/R non si possono esprimere con le sole chiavi esterne, per esempio «ogni città deve ospitare almeno un museo». Il modello logico li elenca a parte: nella realtà si controllano nell'applicazione o con un trigger.</p>
        <p>Il codice SQL è disponibile per MySQL/MariaDB, PostgreSQL, SQLite e SQL Server. Nelle opzioni puoi aggiungere <code>DROP TABLE</code>, la creazione del database, le azioni <code>ON DELETE</code>/<code>ON UPDATE</code> e scegliere se togliere gli accenti dai nomi.</p>

        <h2 id="salvare">Salvare e condividere</h2>
        <p>Senza account puoi salvare e condividere i progetti: restano disponibili per <?= e((string) config('guest_retention_days', 15)) ?> giorni dalla creazione, poi vengono eliminati. Se ti registri dallo stesso browser, i progetti creati come ospite passano nel tuo account e non scadono più.</p>
        <p>«Condividi» crea un link in sola lettura: chi lo apre vede il diagramma, il modello logico e l'SQL, e può aprirne una copia nell'editor. Con un account puoi disattivare il link o crearne uno nuovo.</p>
        <p>Dal menu File puoi esportare il diagramma come immagine PNG o SVG, scaricare l'SQL e salvare il progetto in un file JSON da reimportare in seguito.</p>
    </article>
</div>
