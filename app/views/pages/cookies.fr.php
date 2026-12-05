<?php /** @var array $legal valeurs de legal_vars() */ ?>
<header class="page-head wrap">
    <h1>Politique relative aux cookies</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Les cookies sont de petits fichiers texte qu’un site enregistre dans le navigateur. Des outils similaires sont le stockage local du navigateur (<code>localStorage</code>) et la lecture d’informations sur l’appareil. Cette page indique tout ce qu’utilise ERtoSQL.com, conformément à l’article 122 du Code italien de la protection des données personnelles (décret législatif 196/2003) et aux lignes directrices de l’autorité italienne de protection des données sur les cookies et autres traceurs du 10 juin 2021.</p>
    <p class="field-hint">Ceci est une traduction de l’original italien. En cas de différence, la <a href="<?= e(url('/cookies', [], 'it')) ?>">version italienne</a> prévaut.</p>

    <h2>En bref</h2>
    <ul>
        <li>Nous n’utilisons que des cookies techniques, nécessaires au fonctionnement du site.</li>
        <li>Nous n’utilisons ni cookies de profilage, ni cookies publicitaires ou de réseaux sociaux, ni cookies tiers.</li>
        <li>Les statistiques de visite n’utilisent pas de cookies et ne font appel à aucun service extérieur.</li>
    </ul>
    <p>La loi n’exige pas de consentement pour les outils techniques : c’est pourquoi le site n’affiche pas de bandeau cookies.</p>

    <h2>Cookies techniques</h2>
    <p>Ce sont tous des cookies internes (déposés et lus uniquement par ERtoSQL.com), inaccessibles aux scripts des pages et, lorsque le site utilise HTTPS, transmis uniquement sur des connexions chiffrées.</p>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Nom</th><th>À quoi il sert</th><th>Durée</th></tr></thead>
            <tbody>
                <tr><td><code>ertosql_sid</code></td><td>Maintient la session de navigation et protège les formulaires contre les envois frauduleux.</td><td>Jusqu’à la fermeture du navigateur</td></tr>
                <tr><td><code>ertosql_remember</code></td><td>Garde votre compte connecté si vous choisissez « Rester connecté sur cet appareil ».</td><td><?= e($legal['rememberDays']) ?> jours</td></tr>
                <tr><td><code>ertosql_guest</code></td><td>Relie à votre navigateur les projets créés sans compte.</td><td><?= e($legal['guestCookieDays']) ?> jours</td></tr>
                <tr><td><code>ertosql_lang</code></td><td>Mémorise la langue choisie dans le menu.</td><td>1 an</td></tr>
                <tr><td><code>ertosql_nostats</code></td><td>Mémorise que vous avez demandé à ne pas être compté dans les statistiques. Créé uniquement si vous le demandez.</td><td>1 an</td></tr>
            </tbody>
        </table>
    </div>

    <h2>Stockage local du navigateur</h2>
    <p>Certaines préférences de l’éditeur restent uniquement dans votre navigateur et ne sont jamais envoyées au serveur :</p>
    <ul>
        <li><code>ertosql_draft</code> : le brouillon du diagramme pas encore enregistré, pour ne pas le perdre si vous fermez la page ;</li>
        <li><code>ertosql_sql_options</code> : les options choisies pour le code SQL ;</li>
        <li><code>ertosql_snap</code> : l’alignement sur la grille ;</li>
        <li><code>ertosql_export_format</code> : votre choix entre Mermaid et DBML dans le panneau des résultats ;</li>
        <li><code>ertosql_import</code> (stockage de session, <code>sessionStorage</code>) : le SQL collé sur la page « Du SQL au diagramme E/A », transmis à l’éditeur et effacé dès que l’éditeur l’a lu ;</li>
        <li><code>ertosql_panel_hidden</code> : si tu as fermé le panneau des propriétés sur ordinateur ;</li>
        <li><code>ertosql_sheet_h</code> : hauteur du panneau qui monte depuis le bas sur téléphone ;</li>
        <li><code>ertosql_output_h</code> et <code>ertosql_output_collapsed</code> : hauteur et état du panneau des résultats.</li>
    </ul>
    <p>Ils restent jusqu’à ce que vous les effaciez dans le navigateur ; le brouillon est aussi supprimé quand vous enregistrez le projet ou videz la feuille.</p>

    <h2 id="statistics">Statistiques de visite</h2>
    <p>Les statistiques sont calculées par notre propre serveur, sans cookies et sans service tiers. Pour compter les visiteurs de la journée, le serveur tire un code non réversible de l’adresse IP, du navigateur et d’une valeur secrète qui change chaque jour ; l’adresse IP n’est pas enregistrée. Après le chargement de la page, un script du site lit quelques informations sur l’appareil (taille de l’écran et de la fenêtre, densité de pixels, fuseau horaire, thème clair ou sombre, écran tactile, type de connexion et temps de chargement et, si le navigateur les fournit, version du système d’exploitation et modèle de l’appareil) puis, quand vous quittez la page, la durée d’utilisation et le défilement.</p>
    <p>Pour reconnaître les visites de retour, le même script conserve dans le stockage local du navigateur (<code>ertosql_seen</code>) uniquement les dates de la première et de la dernière visite, le nombre de jours où vous êtes venu et le site d’où vous êtes arrivé la première fois, et envoie avec chaque page si vous êtes déjà venu, au bout de combien de jours et combien de fois. Il ne contient aucun code d’identification et dure <?= e($legal['seenMonths']) ?> mois à partir de la première visite.</p>
    <p>Ces outils respectent les conditions dans lesquelles les lignes directrices de l’autorité italienne les assimilent aux outils techniques : nous sommes les seuls à les utiliser, ils servent uniquement à produire des statistiques agrégées sur ce site, ils ne conservent pas l’adresse IP et ne sont ni croisés avec d’autres informations ni partagés avec des tiers. Si votre navigateur envoie le signal « Do Not Track » ou « Global Privacy Control », les informations sur l’appareil ne sont pas lues.</p>
    <p>Vous pouvez tout de même exclure vos visites depuis ce navigateur :</p>
    <?php include __DIR__ . '/_stats_optout.php'; ?>

    <h2>Gérer les cookies</h2>
    <p>Vous pouvez consulter et supprimer les cookies et le stockage local dans les paramètres du navigateur, généralement dans la section consacrée à la confidentialité ou aux données des sites. Si vous bloquez les cookies techniques d’ERtoSQL.com, la connexion au compte et l’enregistrement des projets sans compte ne fonctionnent pas.</p>

    <h2>Plus d’informations</h2>
    <p>Qui est le responsable du traitement, comment nous traitons les données personnelles et quels sont vos droits : tout est expliqué dans la <a href="<?= e(url('/privacy')) ?>">politique de confidentialité</a>.</p>
</article>
