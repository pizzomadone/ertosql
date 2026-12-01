<?php
$guestDays = (string) config('guest_retention_days', 15);
$statsDays = (string) config('stats.retention_days', 1825);
$rawDays = (string) config('stats.raw_days', 7);
?>
<header class="page-head wrap">
    <h1>Politique de confidentialité</h1>
    <p>Quelles données ERtoSQL.com collecte, et pourquoi.</p>
</header>
<article class="wrap prose">
    <p class="notice">Ce texte est un modèle : complétez les coordonnées du responsable du traitement (nom ou raison sociale, adresse, e-mail de contact) avant de le publier.</p>

    <h2>Responsable du traitement</h2>
    <p>[Nom ou raison sociale], [adresse], e-mail : [adresse e-mail].</p>

    <h2>Données du compte</h2>
    <p>Si vous vous inscrivez, nous conservons votre nom, votre adresse e-mail et votre mot de passe (stocké uniquement sous forme de hachage irréversible). Ils servent à vous connecter et à conserver vos projets. Vous pouvez les modifier ou supprimer votre compte à tout moment depuis la page Compte ; la suppression efface aussi tous vos projets.</p>

    <h2>Projets</h2>
    <p>Les diagrammes que vous enregistrez sont conservés sur le serveur. Les projets créés sans compte sont liés à votre navigateur par un cookie technique et supprimés automatiquement au bout de <?= e($guestDays) ?> jours. Toute personne disposant du lien de partage d’un projet peut le consulter.</p>

    <h2>Statistiques de visite</h2>
    <p>Pour comprendre comment le site est utilisé, nous collectons des statistiques anonymes. Nous n’utilisons pas de cookies pour cela et nous ne conservons jamais votre adresse IP. Chaque visiteur n’est reconnu que pour la journée en cours, grâce à un code irréversible calculé à partir de l’adresse IP, du navigateur et d’une valeur secrète qui change chaque jour : ce code ne permet pas de retrouver l’adresse IP.</p>
    <p>Pour chaque page vue, nous enregistrons :</p>
    <ul>
        <li>la page, la date et l’heure, le site et la page de provenance, ainsi que les éventuels paramètres de campagne du lien (<code>utm_source</code>, <code>utm_medium</code>, <code>utm_campaign</code>) ;</li>
        <li>le navigateur, le système d’exploitation et leurs versions, le type d’appareil et, si le navigateur la communique, la marque et le modèle de l’appareil, ainsi que l’ouverture éventuelle de la page dans une appli comme Instagram ou Facebook ;</li>
        <li>la langue du navigateur, la langue du site consultée et le pays. Le pays est fourni par l’hébergeur ou le CDN quand ils le transmettent ; sinon il est déduit du fuseau horaire ou de la langue du navigateur. Nous ne recherchons pas les adresses IP dans des bases de géolocalisation.</li>
    </ul>
    <p>Une fois la page chargée, le navigateur envoie aussi la résolution d’écran, la largeur de la fenêtre, la densité de pixels, le fuseau horaire, le thème clair ou sombre, la présence d’un écran tactile, le type de connexion et le temps de chargement. Quand vous quittez la page, il envoie la durée d’utilisation et jusqu’où vous avez fait défiler. Si votre navigateur envoie le signal « Do Not Track » ou « Global Privacy Control », ces données supplémentaires ne sont pas envoyées.</p>
    <p>Les visites des moteurs de recherche et autres programmes automatiques (robots) sont comptées à part : nous comptons seulement le nombre de requêtes de chaque robot par jour.</p>
    <p>Les statistiques servent uniquement à améliorer le site. Elles ne sont pas partagées avec des tiers. Le détail des visites est conservé <?= e($rawDays) ?> jours ; ensuite il ne reste que des totaux quotidiens (combien de visites, de quels pays, avec quels navigateurs…), sans code de visiteur, supprimés au bout de <?= e($statsDays) ?> jours. La base légale est notre intérêt légitime à savoir comment le site est utilisé.</p>

    <h2>Cookies</h2>
    <p>Nous utilisons uniquement des cookies techniques, nécessaires au fonctionnement du site :</p>
    <ul>
        <li><code>ertosql_sid</code> : session de navigation, supprimé à la fermeture du navigateur ;</li>
        <li><code>ertosql_remember</code> : vous garde connecté si vous choisissez « Rester connecté » (60 jours) ;</li>
        <li><code>ertosql_guest</code> : relie à votre navigateur les projets créés sans compte ;</li>
        <li><code>ertosql_lang</code> : mémorise la langue choisie.</li>
    </ul>
    <p>Les préférences de l’éditeur (options SQL, taille des panneaux, brouillon non enregistré) sont conservées uniquement dans votre navigateur.</p>

    <h2>Vos droits</h2>
    <p>Vous pouvez demander au responsable du traitement l’accès à vos données, leur rectification ou leur effacement, la limitation du traitement, ou vous y opposer. Vous pouvez aussi introduire une réclamation auprès de la CNIL ou de l’autorité de protection des données de votre pays.</p>
</article>
