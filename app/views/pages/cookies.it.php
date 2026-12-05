<?php /** @var array $legal valori da legal_vars() */ ?>
<header class="page-head wrap">
    <h1>Cookie policy</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>I cookie sono piccoli file di testo che un sito salva nel browser. Strumenti simili sono la memoria locale del browser (<code>localStorage</code>) e la lettura di informazioni sul dispositivo. Questa pagina elenca tutto quello che usa ERtoSQL.com, come previsto dall'articolo 122 del Codice privacy (d.lgs. 196/2003) e dalle Linee guida del Garante per la protezione dei dati personali su cookie e altri strumenti di tracciamento del 10 giugno 2021.</p>

    <h2>In breve</h2>
    <ul>
        <li>Usiamo solo cookie tecnici, necessari a far funzionare il sito.</li>
        <li>Non usiamo cookie di profilazione, pubblicitari o dei social network, né cookie di terze parti.</li>
        <li>Le statistiche delle visite non usano cookie e non coinvolgono servizi esterni.</li>
    </ul>
    <p>Per gli strumenti tecnici la legge non richiede il consenso: per questo il sito non mostra un banner per i cookie.</p>

    <h2>Cookie tecnici</h2>
    <p>Sono tutti cookie di prima parte (li imposta e li legge solo ERtoSQL.com), non sono accessibili agli script delle pagine e, quando il sito usa HTTPS, viaggiano solo su connessioni cifrate.</p>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Nome</th><th>A cosa serve</th><th>Durata</th></tr></thead>
            <tbody>
                <tr><td><code>ertosql_sid</code></td><td>Mantiene la sessione di navigazione e protegge i moduli da invii fraudolenti.</td><td>Fino alla chiusura del browser</td></tr>
                <tr><td><code>ertosql_remember</code></td><td>Mantiene l'accesso all'account se scegli «Ricordami su questo dispositivo».</td><td><?= e($legal['rememberDays']) ?> giorni</td></tr>
                <tr><td><code>ertosql_guest</code></td><td>Collega al tuo browser i progetti creati senza account.</td><td><?= e($legal['guestCookieDays']) ?> giorni</td></tr>
                <tr><td><code>ertosql_lang</code></td><td>Ricorda la lingua che hai scelto dal menu.</td><td>1 anno</td></tr>
                <tr><td><code>ertosql_nostats</code></td><td>Ricorda che hai chiesto di non contare le tue visite nelle statistiche. Viene creato solo se lo chiedi.</td><td>1 anno</td></tr>
            </tbody>
        </table>
    </div>

    <h2>Memoria locale del browser</h2>
    <p>Alcune preferenze dell'editor restano solo nel tuo browser e non vengono mai inviate al server:</p>
    <ul>
        <li><code>ertosql_draft</code>: la bozza del diagramma non ancora salvato, per non perderla se chiudi la pagina;</li>
        <li><code>ertosql_sql_options</code>: le opzioni scelte per il codice SQL;</li>
        <li><code>ertosql_snap</code>: l'aggancio alla griglia;</li>
        <li><code>ertosql_export_format</code>: se nel pannello dei risultati hai scelto Mermaid o DBML;</li>
        <li><code>ertosql_import</code> (memoria di sessione, <code>sessionStorage</code>): l'SQL che incolli nella pagina «Da SQL a diagramma E/R», passato all'editor e cancellato appena l'editor lo legge;</li>
        <li><code>ertosql_panel_hidden</code>: se al computer hai chiuso il pannello delle proprietà;</li>
        <li><code>ertosql_sheet_h</code>: altezza del pannello che sale dal basso sul telefono;</li>
        <li><code>ertosql_output_h</code> e <code>ertosql_output_collapsed</code>: altezza e apertura del pannello dei risultati.</li>
    </ul>
    <p>Restano finché non li cancelli dal browser; la bozza viene cancellata anche quando salvi il progetto o svuoti il foglio.</p>

    <h2 id="statistics">Statistiche delle visite</h2>
    <p>Le statistiche sono calcolate dal nostro server, senza cookie e senza servizi di terze parti. Per contare i visitatori della giornata il server ricava un codice non reversibile da indirizzo IP, browser e un valore segreto che cambia ogni giorno; l'indirizzo IP non viene salvato. Dopo il caricamento della pagina, uno script del sito legge alcune informazioni sul dispositivo (dimensioni dello schermo e della finestra, densità dei pixel, fuso orario, tema chiaro o scuro, schermo touch, tipo di connessione e tempo di caricamento, e, se il browser le fornisce, versione del sistema operativo e modello del dispositivo) e, quando lasci la pagina, il tempo di utilizzo e lo scorrimento.</p>
    <p>Per riconoscere le visite di ritorno, lo stesso script conserva nella memoria locale del browser (<code>ertosql_seen</code>) solo le date della prima e dell'ultima visita, in quanti giorni hai visitato il sito e il sito da cui eri arrivato la prima volta, e con ogni pagina invia se sei già venuto, dopo quanti giorni e quante volte. Non contiene codici identificativi e dura <?= e($legal['seenMonths']) ?> mesi dalla prima visita.</p>
    <p>Questi strumenti rispettano le condizioni con cui le Linee guida del Garante li equiparano a quelli tecnici: li usiamo solo noi, servono solo a produrre statistiche aggregate su questo sito, non conservano l'indirizzo IP e non vengono incrociati con altre informazioni né condivisi con terzi. Se il browser invia il segnale «Do Not Track» o «Global Privacy Control», le informazioni sul dispositivo non vengono lette.</p>
    <p>Puoi comunque escludere le tue visite da questo browser:</p>
    <?php include __DIR__ . '/_stats_optout.php'; ?>

    <h2>Come gestire i cookie</h2>
    <p>Puoi vedere e cancellare cookie e memoria locale dalle impostazioni del browser, di solito nella sezione dedicata alla privacy o ai dati dei siti. Se blocchi i cookie tecnici di ERtoSQL.com, l'accesso all'account e il salvataggio dei progetti senza account non funzionano.</p>

    <h2>Altre informazioni</h2>
    <p>Chi è il titolare del trattamento, come trattiamo i dati personali e quali sono i tuoi diritti è spiegato nell'<a href="<?= e(url('/privacy')) ?>">informativa sulla privacy</a>.</p>
</article>
