<?php
/** @var array $legal valori da legal_vars() */
$host = $legal['hosting'] !== '' ? '<strong>' . e($legal['hosting']) . '</strong>, il fornitore di hosting che ospita' : 'il fornitore di hosting che ospita';
?>
<header class="page-head wrap">
    <h1>Informativa sulla privacy</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Questa informativa spiega quali dati personali tratta ERtoSQL.com, perché, per quanto tempo e come puoi esercitare i tuoi diritti, come previsto dagli articoli 13 e 14 del Regolamento (UE) 2016/679 («GDPR») e dal Codice in materia di protezione dei dati personali (d.lgs. 196/2003). I cookie e gli strumenti simili sono descritti nella <a href="<?= e(url('/cookies')) ?>">cookie policy</a>.</p>

    <h2>Titolare del trattamento</h2>
    <p>Il titolare del trattamento è la persona che gestisce ERtoSQL.com. Non è stato nominato un responsabile della protezione dei dati (DPO), perché per questo sito la legge non lo richiede.</p>
    <?php include __DIR__ . '/_legal_contact.php'; ?>

    <h2>Quali dati trattiamo e perché</h2>

    <h3>Navigazione e sicurezza</h3>
    <p>Quando apri una pagina, il browser invia al server alcune informazioni tecniche: indirizzo IP, data e ora, pagina richiesta, sito di provenienza, tipo e versione di browser e sistema operativo. Servono per mostrarti le pagine e per proteggere il sito dagli abusi.</p>
    <ul>
        <li>Il software del sito non conserva l'indirizzo IP. Lo usa solo per un attimo per limitare i tentativi ripetuti (per esempio di accesso, registrazione o recupero della password): in questi casi salva un codice non reversibile ricavato dall'indirizzo, che viene cancellato entro 24 ore.</li>
        <li>Il fornitore di hosting può registrare le richieste nei registri del server (log) per motivi di sicurezza e li conserva per un periodo limitato, secondo le proprie regole.</li>
    </ul>
    <p><em>Base giuridica:</em> legittimo interesse a far funzionare il sito e a proteggerlo (art. 6, par. 1, lett. f GDPR).</p>

    <h3>Account</h3>
    <p>Se ti registri trattiamo nome, cognome, nazionalità, indirizzo email, password (salvata solo come impronta cifrata, mai in chiaro), lingua preferita, data di registrazione e data dell'ultimo accesso. Servono per farti accedere e per conservare i tuoi progetti. Quando ti registri ti mandiamo un'email per confermare l'indirizzo: se non lo confermi entro 7 giorni, l'account e i suoi dati vengono cancellati. La nazionalità la usiamo solo nei conteggi complessivi, per sapere da quali Paesi arrivano gli iscritti e migliorare il sito per loro, per esempio aggiungendo lingue. Puoi modificarli o eliminare l'account quando vuoi dalla pagina <a href="<?= e(url('/account')) ?>">Account</a>: l'eliminazione cancella subito anche tutti i tuoi progetti.</p>
    <p><em>Base giuridica:</em> esecuzione del servizio che hai richiesto (art. 6, par. 1, lett. b GDPR).</p>

    <h3>Progetti</h3>
    <p>I diagrammi che salvi sono conservati sul server. Quelli creati senza account sono collegati al tuo browser da un cookie tecnico e vengono cancellati automaticamente dopo <?= e($legal['guestDays']) ?> giorni. Se attivi il link di condivisione, chiunque abbia il link può vedere il progetto finché non lo disattivi o non elimini il progetto. Ti chiediamo di non inserire nei diagrammi dati personali di altre persone.</p>
    <p><em>Base giuridica:</em> esecuzione del servizio che hai richiesto (art. 6, par. 1, lett. b GDPR).</p>

    <h3>Email di servizio</h3>
    <p>Ti scriviamo solo quando serve al funzionamento dell'account, per esempio per reimpostare la password. Non inviamo newsletter né pubblicità.</p>
    <p><em>Base giuridica:</em> esecuzione del servizio (art. 6, par. 1, lett. b GDPR).</p>

    <h3>Se ci scrivi</h3>
    <p>Se contatti il titolare via email, il tuo indirizzo e il contenuto del messaggio vengono usati solo per risponderti e conservati per il tempo necessario a gestire la richiesta.</p>
    <p><em>Base giuridica:</em> legittimo interesse a rispondere alle richieste (art. 6, par. 1, lett. f GDPR) oppure, se scrivi per esercitare i tuoi diritti, l'obbligo di legge di risponderti (art. 6, par. 1, lett. c GDPR).</p>

    <h3 id="statistics">Statistiche delle visite</h3>
    <p>Per capire come viene usato il sito raccogliamo statistiche anonime, calcolate dal nostro server, senza cookie e senza servizi esterni. L'indirizzo IP non viene mai salvato. Per contare i visitatori della giornata usiamo un codice non reversibile ricavato da indirizzo IP, browser e un valore segreto che cambia ogni giorno: dal codice non si può risalire all'indirizzo, e il giorno dopo lo stesso visitatore ha un codice diverso. Le pagine viste dallo stesso visitatore senza pause lunghe vengono raggruppate in una visita.</p>
    <p>Per ogni pagina vista registriamo:</p>
    <ul>
        <li>la pagina, la data e l'ora, il sito e la pagina di provenienza ed eventuali parametri di campagna presenti nel link (<code>utm_source</code>, <code>utm_medium</code>, <code>utm_campaign</code>);</li>
        <li>browser, sistema operativo e relative versioni, tipo di dispositivo e, se il browser li comunica, marca e modello del dispositivo, oltre al fatto che la pagina sia stata aperta dentro un'app come Instagram o Facebook;</li>
        <li>lingua del browser, lingua del sito consultata e paese. Il paese arriva dal fornitore di hosting o dalla rete di distribuzione quando lo comunicano, altrimenti è dedotto dal fuso orario o dalla lingua del browser. Non cerchiamo gli indirizzi IP in banche dati di geolocalizzazione.</li>
        <li>le azioni fatte nell'editor durante la visita, come copiare o scaricare il codice SQL, esportare un'immagine, salvare, condividere o importare un progetto, e se è stato creato un account (non chi l'ha creato); se hai fatto l'accesso, il numero del tuo account, usato solo per contare quanti utenti registrati usano il sito: nell'elenco delle visite l'amministratore vede solo che la visita è di un utente registrato.</li>
    </ul>
    <p>Dopo il caricamento della pagina il browser invia anche risoluzione dello schermo, larghezza della finestra, densità dei pixel, fuso orario, tema chiaro o scuro, presenza dello schermo touch, tipo di connessione e tempo di caricamento; quando lasci la pagina invia per quanto tempo l'hai usata e fin dove l'hai fatta scorrere. Se il browser invia il segnale «Do Not Track» o «Global Privacy Control», queste informazioni aggiuntive non vengono lette né inviate.</p>
    <p>Per sapere se un visitatore è già venuto, il tuo browser conserva nella sua memoria locale (<code>ertosql_seen</code>) le date della prima e dell'ultima visita, in quanti giorni diversi hai visitato il sito e da quale sito eri arrivato la prima volta. Non contiene codici identificativi. Con ogni pagina il browser ci comunica solo se sei già venuto, dopo quanti giorni, quante volte e da dove eri arrivato la prima volta: il nostro server non può collegare tra loro le visite fatte in giorni diversi. Dopo <?= e($legal['seenMonths']) ?> mesi dalla prima visita il browser riparte da zero, e puoi cancellare queste informazioni in qualsiasi momento dalle impostazioni del browser. Con «Do Not Track» o «Global Privacy Control» non vengono né salvate né inviate.</p>
    <p>Le visite di motori di ricerca e altri programmi automatici sono contate a parte: registriamo solo quante richieste fa ogni programma al giorno.</p>
    <p>Il dettaglio delle visite resta <?= e($legal['rawDays']) ?> giorni; poi restano solo i totali giornalieri (quante visite, da quali paesi, con quali browser…), senza codici dei visitatori, che vengono cancellati dopo <?= e($legal['statsYears']) ?> anni. Le statistiche non vengono condivise con nessuno. Puoi escludere le tue visite in qualsiasi momento dalla <a href="<?= e(url('/cookies')) ?>#statistics">cookie policy</a>.</p>
    <p><em>Base giuridica:</em> legittimo interesse a capire come viene usato il sito per migliorarlo (art. 6, par. 1, lett. f GDPR). Puoi opporti in qualsiasi momento.</p>

    <h3>Registro degli errori</h3>
    <p>Il registro degli errori dell'applicazione può contenere, per esempio, l'indirizzo email a cui non è stato possibile inviare un messaggio. Lo usiamo solo per risolvere i problemi tecnici e viene cancellato dopo <?= e($legal['logDays']) ?> giorni.</p>
    <p><em>Base giuridica:</em> legittimo interesse al buon funzionamento del servizio (art. 6, par. 1, lett. f GDPR).</p>

    <h2>Sei obbligato a fornire i dati?</h2>
    <p>No. Puoi usare l'editor senza account. Nome, cognome, nazionalità, email e password servono solo per creare un account: senza questi dati non è possibile crearlo.</p>

    <h2>A chi vengono comunicati i dati</h2>
    <p>I dati non vengono venduti né ceduti a terzi per fini commerciali. Possono accedervi soltanto:</p>
    <ul>
        <li><?= $host ?> il sito, il database e il servizio di posta, in qualità di responsabile del trattamento (art. 28 GDPR);</li>
        <li>le autorità pubbliche, quando la legge lo impone.</li>
    </ul>
    <p>Pagine, caratteri e script sono serviti dal nostro server: non usiamo reti pubblicitarie, pulsanti dei social network né strumenti di analisi di terze parti.</p>

    <h2>Dove sono conservati i dati</h2>
    <?php if ($legal['region'] === 'eea'): ?>
        <p>I server si trovano <?= $legal['country'] !== '' ? 'in ' . e($legal['country']) . ', ' : '' ?>nello Spazio economico europeo (SEE): i dati non vengono trasferiti fuori dallo SEE.</p>
    <?php elseif ($legal['region'] === 'outside'): ?>
        <p>I server si trovano <?= $legal['country'] !== '' ? 'in ' . e($legal['country']) . ', ' : '' ?>fuori dallo Spazio economico europeo. Il trasferimento avviene con le garanzie previste dagli articoli 44–49 del GDPR: una decisione di adeguatezza della Commissione europea oppure le clausole contrattuali tipo approvate dalla Commissione.</p>
    <?php else: ?>
        <p>I dati sono conservati sui server del fornitore di hosting<?= $legal['country'] !== '' ? ', in ' . e($legal['country']) : '' ?>.</p>
    <?php endif; ?>

    <h2>Per quanto tempo</h2>
    <ul>
        <li>Account e progetti: finché non elimini l'account.</li>
        <li>Progetti creati senza account: <?= e($legal['guestDays']) ?> giorni.</li>
        <li>Codici usati per limitare i tentativi ripetuti: al massimo 24 ore.</li>
        <li>Link per reimpostare la password: 1 ora.</li>
        <li>Accesso ricordato («Ricordami su questo dispositivo»): <?= e($legal['rememberDays']) ?> giorni.</li>
        <li>Dettaglio delle visite: <?= e($legal['rawDays']) ?> giorni; totali giornalieri anonimi: <?= e($legal['statsYears']) ?> anni; date delle visite nel tuo browser: <?= e($legal['seenMonths']) ?> mesi dalla prima visita.</li>
        <li>Registro degli errori: <?= e($legal['logDays']) ?> giorni.</li>
        <li>Le copie di sicurezza del fornitore di hosting vengono sovrascritte periodicamente, secondo i suoi tempi.</li>
    </ul>

    <h2>Come proteggiamo i dati</h2>
    <p>Il sito usa connessioni cifrate (HTTPS); le password sono salvate solo come impronta cifrata con un algoritmo apposito; i cookie sono leggibili solo dal nostro server; l'accesso all'area di amministrazione è riservato.</p>

    <h2>I tuoi diritti</h2>
    <p>In qualsiasi momento puoi chiedere l'accesso ai tuoi dati, la rettifica, la cancellazione, la limitazione del trattamento, la portabilità dei dati e puoi opporti al trattamento basato sul legittimo interesse (articoli 15–21 GDPR).</p>
    <p>Molte cose puoi farle da solo: modificare i dati o eliminare l'account dalla pagina <a href="<?= e(url('/account')) ?>">Account</a>, scaricare i progetti in formato JSON dall'editor, escludere le tue visite dalle statistiche nella <a href="<?= e(url('/cookies')) ?>#statistics">cookie policy</a>. Per tutto il resto scrivi all'indirizzo email del titolare indicato sopra: rispondiamo entro un mese (art. 12 GDPR).</p>
    <p>Se ritieni che il trattamento dei tuoi dati violi la normativa, puoi proporre reclamo al Garante per la protezione dei dati personali (<a href="https://www.garanteprivacy.it" rel="noopener">www.garanteprivacy.it</a>) o all'autorità di controllo del Paese dell'Unione europea in cui vivi o lavori.</p>

    <h2>Minori</h2>
    <p>Per creare un account bisogna avere almeno <?= e($legal['minAge']) ?> anni. Chi è più giovane può registrarsi solo con l'autorizzazione di un genitore o di chi esercita la responsabilità genitoriale.</p>

    <h2>Decisioni automatizzate</h2>
    <p>Non prendiamo decisioni basate unicamente su trattamenti automatizzati e non facciamo profilazione (art. 22 GDPR).</p>

    <h2>Modifiche a questa informativa</h2>
    <p>Se l'informativa cambia aggiorniamo la data in alto; se le modifiche sono importanti lo segnaliamo anche sul sito.</p>
</article>
