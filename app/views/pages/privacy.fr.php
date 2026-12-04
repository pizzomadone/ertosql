<?php
/** @var array $legal valeurs de legal_vars() */
$host = $legal['hosting'] !== '' ? '<strong>' . e($legal['hosting']) . '</strong>, l’hébergeur qui héberge' : 'l’hébergeur qui héberge';
?>
<header class="page-head wrap">
    <h1>Politique de confidentialité</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Cette politique explique quelles données personnelles ERtoSQL.com traite, pourquoi, pendant combien de temps et comment exercer vos droits, conformément aux articles 13 et 14 du Règlement (UE) 2016/679 (« RGPD ») et au Code italien de la protection des données personnelles (décret législatif 196/2003). Les cookies et outils similaires sont décrits dans la <a href="<?= e(url('/cookies')) ?>">politique relative aux cookies</a>.</p>
    <p class="field-hint">Ceci est une traduction de l’original italien. En cas de différence, la <a href="<?= e(url('/privacy', [], 'it')) ?>">version italienne</a> prévaut.</p>

    <h2>Responsable du traitement</h2>
    <p>Le responsable du traitement est la personne qui gère ERtoSQL.com. Aucun délégué à la protection des données (DPO) n’a été désigné, car la loi ne l’exige pas pour ce site.</p>
    <?php include __DIR__ . '/_legal_contact.php'; ?>

    <h2>Quelles données nous traitons et pourquoi</h2>

    <h3>Navigation et sécurité</h3>
    <p>Quand vous ouvrez une page, votre navigateur envoie au serveur quelques informations techniques : adresse IP, date et heure, page demandée, site de provenance, type et version du navigateur et du système d’exploitation. Elles servent à vous afficher les pages et à protéger le site contre les abus.</p>
    <ul>
        <li>Le logiciel du site ne conserve pas l’adresse IP. Il ne l’utilise qu’un instant pour limiter les tentatives répétées (par exemple de connexion, d’inscription ou de réinitialisation du mot de passe) : dans ce cas il enregistre un code non réversible tiré de l’adresse, effacé dans les 24 heures.</li>
        <li>L’hébergeur peut enregistrer les requêtes dans les journaux du serveur pour des raisons de sécurité et les conserve pendant une durée limitée, selon ses propres règles.</li>
    </ul>
    <p><em>Base juridique :</em> intérêt légitime à faire fonctionner le site et à le protéger (article 6, paragraphe 1, point f) du RGPD).</p>

    <h3>Compte</h3>
    <p>Si vous vous inscrivez, nous traitons votre prénom, votre nom, votre nationalité, votre adresse e-mail, votre mot de passe (conservé uniquement sous forme d’empreinte chiffrée, jamais en clair), votre langue préférée, la date d’inscription et la date de dernière connexion. Ils servent à vous connecter et à conserver vos projets. À l’inscription, nous vous envoyons un e-mail pour confirmer l’adresse : si vous ne la confirmez pas sous 7 jours, le compte et ses données sont supprimés. Nous n’utilisons la nationalité que dans des décomptes globaux, pour savoir de quels pays viennent les inscrits et améliorer le site pour eux, par exemple en ajoutant des langues. Vous pouvez les modifier ou supprimer le compte à tout moment depuis la page <a href="<?= e(url('/account')) ?>">Compte</a> : la suppression efface aussi immédiatement tous vos projets.</p>
    <p><em>Base juridique :</em> exécution du service que vous avez demandé (article 6, paragraphe 1, point b) du RGPD).</p>

    <h3>Projets</h3>
    <p>Les diagrammes que vous enregistrez sont conservés sur le serveur. Ceux créés sans compte sont liés à votre navigateur par un cookie technique et sont effacés automatiquement au bout de <?= e($legal['guestDays']) ?> jours. Si vous activez le lien de partage, toute personne disposant du lien peut voir le projet jusqu’à ce que vous désactiviez le lien ou supprimiez le projet. Merci de ne pas mettre dans vos diagrammes des données personnelles d’autres personnes.</p>
    <p><em>Base juridique :</em> exécution du service que vous avez demandé (article 6, paragraphe 1, point b) du RGPD).</p>

    <h3>E-mails de service</h3>
    <p>Nous ne vous écrivons que lorsque le compte l’exige, par exemple pour réinitialiser le mot de passe. Nous n’envoyons ni lettre d’information ni publicité.</p>
    <p><em>Base juridique :</em> exécution du service (article 6, paragraphe 1, point b) du RGPD).</p>

    <h3>Si vous nous écrivez</h3>
    <p>Si vous contactez le responsable par e-mail, votre adresse et votre message ne servent qu’à vous répondre et sont conservés le temps nécessaire pour traiter la demande.</p>
    <p><em>Base juridique :</em> intérêt légitime à répondre aux demandes (article 6, paragraphe 1, point f) du RGPD) ou, si vous écrivez pour exercer vos droits, l’obligation légale de vous répondre (article 6, paragraphe 1, point c) du RGPD).</p>

    <h3 id="statistics">Statistiques de visite</h3>
    <p>Pour comprendre comment le site est utilisé, nous recueillons des statistiques anonymes, calculées par notre propre serveur, sans cookies et sans service extérieur. L’adresse IP n’est jamais enregistrée. Pour compter les visiteurs de la journée, nous utilisons un code non réversible tiré de l’adresse IP, du navigateur et d’une valeur secrète qui change chaque jour : le code ne permet pas de retrouver l’adresse, et le lendemain le même visiteur a un code différent. Les pages vues par le même visiteur sans longue pause sont regroupées en une visite.</p>
    <p>Pour chaque page vue, nous enregistrons :</p>
    <ul>
        <li>la page, la date et l’heure, le site et la page de provenance et les éventuels paramètres de campagne du lien (<code>utm_source</code>, <code>utm_medium</code>, <code>utm_campaign</code>) ;</li>
        <li>le navigateur, le système d’exploitation et leurs versions, le type d’appareil et, si le navigateur les communique, la marque et le modèle de l’appareil, ainsi que le fait que la page ait été ouverte dans une application comme Instagram ou Facebook ;</li>
        <li>la langue du navigateur, la langue du site consultée et le pays. Le pays est fourni par l’hébergeur ou le réseau de diffusion de contenu lorsqu’ils l’indiquent ; sinon, il est déduit du fuseau horaire ou de la langue du navigateur. Nous ne recherchons pas les adresses IP dans des bases de géolocalisation.</li>
        <li>ce que vous faites dans l’éditeur pendant la visite, par exemple copier ou télécharger le code SQL, exporter une image, enregistrer, partager ou importer un projet, et si un compte a été créé (pas par qui) ; si vous êtes connecté, le numéro de votre compte, utilisé seulement pour compter combien d’utilisateurs inscrits utilisent le site : dans la liste des visites, l’administrateur voit seulement que la visite vient d’un utilisateur inscrit.</li>
    </ul>
    <p>Après le chargement de la page, le navigateur envoie aussi la résolution de l’écran, la largeur de la fenêtre, la densité de pixels, le fuseau horaire, le thème clair ou sombre, la présence d’un écran tactile, le type de connexion et le temps de chargement ; quand vous quittez la page, il envoie combien de temps vous l’avez utilisée et jusqu’où vous l’avez fait défiler. Si votre navigateur envoie le signal « Do Not Track » ou « Global Privacy Control », ces informations supplémentaires ne sont ni lues ni envoyées.</p>
    <p>Pour savoir si un visiteur est déjà venu, votre navigateur conserve dans son stockage local (<code>ertosql_seen</code>) les dates de la première et de la dernière visite, le nombre de jours différents où vous êtes venu et le site d’où vous êtes arrivé la première fois. Il ne contient aucun code d’identification. À chaque page, le navigateur nous indique seulement si vous êtes déjà venu, au bout de combien de jours, combien de fois et d’où vous êtes arrivé la première fois : notre serveur ne peut donc pas relier des visites faites des jours différents. <?= e($legal['seenMonths']) ?> mois après la première visite, le navigateur repart de zéro, et vous pouvez effacer ces informations à tout moment dans les réglages du navigateur. Avec « Do Not Track » ou « Global Privacy Control », elles ne sont ni enregistrées ni envoyées.</p>
    <p>Les visites des moteurs de recherche et autres programmes automatiques sont comptées à part : nous enregistrons seulement le nombre de requêtes de chaque programme par jour.</p>
    <p>Le détail des visites est conservé <?= e($legal['rawDays']) ?> jours ; il ne reste ensuite que des totaux quotidiens (combien de visites, de quels pays, avec quels navigateurs…), sans codes de visiteur, effacés au bout de <?= e($legal['statsYears']) ?> ans. Les statistiques ne sont partagées avec personne. Vous pouvez exclure vos visites à tout moment depuis la <a href="<?= e(url('/cookies')) ?>#statistics">politique relative aux cookies</a>.</p>
    <p><em>Base juridique :</em> intérêt légitime à comprendre comment le site est utilisé afin de l’améliorer (article 6, paragraphe 1, point f) du RGPD). Vous pouvez vous y opposer à tout moment.</p>

    <h3>Journal des erreurs</h3>
    <p>Le journal des erreurs de l’application peut contenir, par exemple, l’adresse e-mail à laquelle un message n’a pas pu être envoyé. Nous l’utilisons uniquement pour résoudre les problèmes techniques et il est effacé au bout de <?= e($legal['logDays']) ?> jours.</p>
    <p><em>Base juridique :</em> intérêt légitime au bon fonctionnement du service (article 6, paragraphe 1, point f) du RGPD).</p>

    <h2>Êtes-vous obligé de fournir vos données ?</h2>
    <p>Non. Vous pouvez utiliser l’éditeur sans compte. Le prénom, le nom, la nationalité, l’e-mail et le mot de passe ne sont nécessaires que pour créer un compte : sans eux, nous ne pouvons pas le créer.</p>

    <h2>Destinataires des données</h2>
    <p>Les données ne sont ni vendues ni cédées à des tiers à des fins commerciales. Seuls peuvent y accéder :</p>
    <ul>
        <li><?= $host ?> le site, la base de données et la messagerie, en qualité de sous-traitant (article 28 du RGPD) ;</li>
        <li>les autorités publiques, lorsque la loi l’impose.</li>
    </ul>
    <p>Les pages, les polices et les scripts sont servis par notre propre serveur : nous n’utilisons ni régie publicitaire, ni boutons de réseaux sociaux, ni outils d’analyse tiers.</p>

    <h2>Où sont conservées les données</h2>
    <?php if ($legal['region'] === 'eea'): ?>
        <p>Les serveurs se trouvent dans l’Espace économique européen (EEE)<?= $legal['country'] !== '' ? ', pays : ' . e($legal['country']) : '' ?>. Les données ne sont pas transférées hors de l’EEE.</p>
    <?php elseif ($legal['region'] === 'outside'): ?>
        <p>Les serveurs se trouvent hors de l’Espace économique européen<?= $legal['country'] !== '' ? ', pays : ' . e($legal['country']) : '' ?>. Le transfert repose sur les garanties prévues aux articles 44 à 49 du RGPD : une décision d’adéquation de la Commission européenne ou les clauses contractuelles types approuvées par la Commission.</p>
    <?php else: ?>
        <p>Les données sont conservées sur les serveurs de l’hébergeur<?= $legal['country'] !== '' ? ' (pays : ' . e($legal['country']) . ')' : '' ?>.</p>
    <?php endif; ?>

    <h2>Durées de conservation</h2>
    <ul>
        <li>Compte et projets : jusqu’à la suppression du compte.</li>
        <li>Projets créés sans compte : <?= e($legal['guestDays']) ?> jours.</li>
        <li>Codes servant à limiter les tentatives répétées : 24 heures au maximum.</li>
        <li>Liens de réinitialisation du mot de passe : 1 heure.</li>
        <li>Connexion mémorisée (« Rester connecté sur cet appareil ») : <?= e($legal['rememberDays']) ?> jours.</li>
        <li>Détail des visites : <?= e($legal['rawDays']) ?> jours ; totaux quotidiens anonymes : <?= e($legal['statsYears']) ?> ans ; dates de vos visites dans votre navigateur : <?= e($legal['seenMonths']) ?> mois après la première visite.</li>
        <li>Journal des erreurs : <?= e($legal['logDays']) ?> jours.</li>
        <li>Les sauvegardes de l’hébergeur sont écrasées périodiquement, selon son propre calendrier.</li>
    </ul>

    <h2>Comment nous protégeons les données</h2>
    <p>Le site utilise des connexions chiffrées (HTTPS) ; les mots de passe ne sont conservés que sous forme d’empreinte calculée par un algorithme dédié ; les cookies ne peuvent être lus que par notre serveur ; l’accès à l’espace d’administration est restreint.</p>

    <h2>Vos droits</h2>
    <p>Vous pouvez à tout moment demander l’accès à vos données, leur rectification, leur effacement, la limitation du traitement et la portabilité, et vous opposer au traitement fondé sur l’intérêt légitime (articles 15 à 21 du RGPD).</p>
    <p>Vous pouvez faire beaucoup de choses vous-même : modifier vos données ou supprimer le compte depuis la page <a href="<?= e(url('/account')) ?>">Compte</a>, télécharger vos projets au format JSON depuis l’éditeur et exclure vos visites des statistiques dans la <a href="<?= e(url('/cookies')) ?>#statistics">politique relative aux cookies</a>. Pour tout le reste, écrivez à l’adresse e-mail du responsable indiquée plus haut : nous répondons dans un délai d’un mois (article 12 du RGPD).</p>
    <p>Si vous estimez que le traitement de vos données enfreint la réglementation, vous pouvez introduire une réclamation auprès de l’autorité italienne de protection des données, le Garante per la protezione dei dati personali (<a href="https://www.garanteprivacy.it" rel="noopener">www.garanteprivacy.it</a>), ou auprès de l’autorité de contrôle du pays de l’UE où vous vivez ou travaillez.</p>

    <h2>Mineurs</h2>
    <p>Il faut avoir au moins <?= e($legal['minAge']) ?> ans pour créer un compte. Les plus jeunes ne peuvent s’inscrire qu’avec l’autorisation d’un parent ou du titulaire de l’autorité parentale.</p>

    <h2>Décisions automatisées</h2>
    <p>Nous ne prenons aucune décision fondée exclusivement sur un traitement automatisé et ne faisons pas de profilage (article 22 du RGPD).</p>

    <h2>Modifications de cette politique</h2>
    <p>Si cette politique change, nous mettons à jour la date en haut de la page ; si les changements sont importants, nous les annonçons aussi sur le site.</p>
</article>
