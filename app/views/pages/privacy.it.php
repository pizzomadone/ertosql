<?php
$guestDays = (string) config('guest_retention_days', 15);
$statsDays = (string) config('stats.retention_days', 1825);
$rawDays = (string) config('stats.raw_days', 7);
?>
<header class="page-head wrap">
    <h1>Informativa sulla privacy</h1>
    <p>Quali dati raccoglie ERtoSQL.com e perché.</p>
</header>
<article class="wrap prose">
    <p class="notice">Questo testo è un modello da completare con i dati del titolare del trattamento (nome o ragione sociale, indirizzo, email di contatto) prima della pubblicazione.</p>

    <h2>Titolare del trattamento</h2>
    <p>[Nome o ragione sociale], [indirizzo], email: [indirizzo email].</p>

    <h2>Dati dell'account</h2>
    <p>Se ti registri conserviamo nome, indirizzo email e password (salvata solo in forma cifrata con un algoritmo di hashing). Servono per farti accedere e conservare i tuoi progetti. Puoi modificarli o eliminare l'account in qualsiasi momento dalla pagina Account: l'eliminazione cancella anche tutti i progetti.</p>

    <h2>Progetti</h2>
    <p>I diagrammi che salvi vengono conservati sul server. I progetti creati senza account sono legati al tuo browser tramite un cookie tecnico e vengono eliminati automaticamente dopo <?= e($guestDays) ?> giorni. Chiunque abbia il link di condivisione di un progetto può vederlo.</p>

    <h2>Statistiche delle visite</h2>
    <p>Per capire come viene usato il sito raccogliamo statistiche anonime. Non usiamo cookie per questo e non salviamo mai il tuo indirizzo IP. Ogni visitatore è riconosciuto solo per la giornata in corso, tramite un codice non reversibile calcolato da indirizzo IP, browser e un valore segreto che cambia ogni giorno: dal codice non si può risalire all'indirizzo IP.</p>
    <p>Per ogni pagina vista registriamo:</p>
    <ul>
        <li>la pagina, la data e l'ora, il sito e la pagina di provenienza ed eventuali parametri di campagna presenti nel link (<code>utm_source</code>, <code>utm_medium</code>, <code>utm_campaign</code>);</li>
        <li>browser, sistema operativo e relative versioni, tipo di dispositivo e, se il browser lo comunica, marca e modello del dispositivo, oltre al fatto che la pagina sia stata aperta dentro un'app come Instagram o Facebook;</li>
        <li>lingua del browser, lingua del sito consultata e paese. Il paese arriva dal fornitore di hosting o dalla CDN quando lo comunicano, altrimenti dal fuso orario o dalla lingua del browser. Non cerchiamo gli indirizzi IP in banche dati di geolocalizzazione.</li>
    </ul>
    <p>Dopo il caricamento della pagina il browser invia anche risoluzione dello schermo, larghezza della finestra, densità dei pixel, fuso orario, tema chiaro o scuro, presenza dello schermo touch, tipo di connessione e tempo di caricamento. Quando lasci la pagina invia per quanto tempo l'hai usata e fin dove l'hai fatta scorrere. Se il tuo browser invia il segnale «Do Not Track» o «Global Privacy Control» questi dati aggiuntivi non vengono inviati.</p>
    <p>Le visite di motori di ricerca e altri programmi automatici (bot) sono contate a parte: contiamo solo quante richieste fa ogni bot al giorno.</p>
    <p>Le statistiche servono solo a migliorare il sito, non vengono condivise con terze parti. Il dettaglio delle visite resta <?= e($rawDays) ?> giorni; dopo restano solo i totali giornalieri (quante visite, da quali paesi, con quali browser…), senza codici dei visitatori, cancellati dopo <?= e($statsDays) ?> giorni. La base giuridica è il nostro legittimo interesse a sapere come viene usato il sito.</p>

    <h2>Cookie</h2>
    <p>Usiamo solo cookie tecnici, necessari al funzionamento del sito:</p>
    <ul>
        <li><code>ertosql_sid</code>: sessione di navigazione, eliminato alla chiusura del browser;</li>
        <li><code>ertosql_remember</code>: mantiene l'accesso se scegli «Ricordami» (60 giorni);</li>
        <li><code>ertosql_guest</code>: collega al browser i progetti creati senza account;</li>
        <li><code>ertosql_lang</code>: ricorda la lingua scelta.</li>
    </ul>
    <p>Le preferenze dell'editor (opzioni SQL, dimensione dei pannelli, bozza non salvata) sono conservate solo nel tuo browser.</p>

    <h2>I tuoi diritti</h2>
    <p>Puoi chiedere al titolare l'accesso ai tuoi dati, la rettifica, la cancellazione, la limitazione del trattamento o opporti al trattamento. Hai anche il diritto di presentare reclamo al Garante per la protezione dei dati personali.</p>
</article>
