<?php /** @var array $legal valori da legal_vars() */ ?>
<header class="page-head wrap">
    <h1>Termini d'uso</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Questi termini regolano l'uso di ERtoSQL.com (il «servizio»). Usando il servizio li accetti; se crei un account li accetti espressamente al momento della registrazione.</p>

    <h2>1. Chi fornisce il servizio</h2>
    <p>Il servizio è gestito dal titolare indicato nell'<a href="<?= e(url('/privacy')) ?>#controller">informativa sulla privacy</a>, dove trovi anche come contattarlo.</p>

    <h2>2. Il servizio</h2>
    <p>ERtoSQL.com permette di disegnare diagrammi entità-relazione e di ottenere il modello relazionale e il codice SQL corrispondenti. Il servizio è gratuito. Possiamo modificarlo, aggiungere o togliere funzioni e sospenderlo per manutenzione. Se decidiamo di chiuderlo lo annunciamo sul sito con un preavviso ragionevole, così puoi scaricare i tuoi progetti.</p>

    <h2>3. Account</h2>
    <ul>
        <li>Puoi usare l'editor senza account; l'account serve per conservare i progetti senza scadenza.</li>
        <li>Per registrarti devi avere almeno <?= e($legal['minAge']) ?> anni, oppure l'autorizzazione di un genitore o di chi esercita la responsabilità genitoriale.</li>
        <li>Devi indicare un indirizzo email valido e custodire la password: sei responsabile di quello che avviene con il tuo account.</li>
        <li>Puoi eliminare l'account in qualsiasi momento dalla pagina <a href="<?= e(url('/account')) ?>">Account</a>.</li>
    </ul>

    <h2>4. I tuoi contenuti</h2>
    <ul>
        <li>I diagrammi che crei restano tuoi. Ci autorizzi soltanto a conservarli e a mostrarli nella misura necessaria a fornire il servizio, compresa la visualizzazione tramite il link di condivisione quando lo attivi.</li>
        <li>Sei responsabile di quello che inserisci. Non sono ammessi contenuti illeciti, offensivi o che violano i diritti di altre persone, né dati personali di terzi senza una base giuridica.</li>
        <li>I progetti creati senza account vengono cancellati dopo <?= e($legal['guestDays']) ?> giorni. Per i progetti importanti conserva una copia sul tuo computer (menu File, salvataggio su file).</li>
    </ul>

    <h2>5. Uso corretto</h2>
    <p>Non è consentito usare il servizio per attività illecite, tentare di accedere ad account o dati di altri, sovraccaricare il servizio o aggirarne i limiti (anche con programmi automatici) e caricare codice dannoso. In caso di violazione possiamo rimuovere i contenuti e sospendere o chiudere l'account, avvisandoti quando è possibile.</p>

    <h2>6. Risultati e responsabilità</h2>
    <p>Il modello relazionale e il codice SQL sono generati automaticamente dal tuo diagramma: sono uno strumento di studio e di lavoro e vanno controllati prima di usarli in un database reale. Il servizio è fornito così com'è, senza garanzia che sia sempre disponibile o privo di errori. Nei limiti consentiti dalla legge non rispondiamo dei danni derivanti dall'uso del servizio o dei risultati, salvo i casi di dolo o colpa grave. Restano fermi i diritti che la legge riconosce ai consumatori.</p>

    <h2>7. Modifiche ai termini</h2>
    <p>Possiamo aggiornare questi termini; la data in alto indica l'ultima versione. Se le modifiche sono importanti le segnaliamo sul sito. Se non le accetti puoi smettere di usare il servizio ed eliminare l'account.</p>

    <h2>8. Legge applicabile e foro competente</h2>
    <p>Questi termini sono regolati dalla legge italiana. Se sei un consumatore, per le controversie è competente il giudice del luogo in cui risiedi o hai il domicilio, se si trova in Italia, e restano applicabili le norme a tutela dei consumatori del Paese in cui vivi che non possono essere derogate.</p>

    <h2>9. Contatti</h2>
    <p>Per domande sul servizio scrivi all'indirizzo email indicato nell'<a href="<?= e(url('/privacy')) ?>#controller">informativa sulla privacy</a>.</p>
</article>
