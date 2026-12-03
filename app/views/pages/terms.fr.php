<?php /** @var array $legal valeurs de legal_vars() */ ?>
<header class="page-head wrap">
    <h1>Conditions d’utilisation</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Ces conditions régissent l’utilisation d’ERtoSQL.com (le « service »). En utilisant le service, vous les acceptez ; si vous créez un compte, vous les acceptez expressément lors de l’inscription.</p>
    <p class="field-hint">Ceci est une traduction de l’original italien. En cas de différence, la <a href="<?= e(url('/terms', [], 'it')) ?>">version italienne</a> prévaut.</p>

    <h2>1. Qui fournit le service</h2>
    <p>Le service est géré par le responsable indiqué dans la <a href="<?= e(url('/privacy')) ?>#controller">politique de confidentialité</a>, où vous trouverez aussi comment le contacter.</p>

    <h2>2. Le service</h2>
    <p>ERtoSQL.com permet de dessiner des diagrammes entité-association et d’obtenir le modèle relationnel et le code SQL correspondants. Le service est gratuit. Nous pouvons le modifier, ajouter ou retirer des fonctions et le suspendre pour maintenance. Si nous décidons de le fermer, nous l’annoncerons sur le site avec un préavis raisonnable afin que vous puissiez télécharger vos projets.</p>

    <h2>3. Comptes</h2>
    <ul>
        <li>Vous pouvez utiliser l’éditeur sans compte ; le compte permet de conserver les projets sans date d’expiration.</li>
        <li>Pour vous inscrire, vous devez avoir au moins <?= e($legal['minAge']) ?> ans, ou l’autorisation d’un parent ou du titulaire de l’autorité parentale.</li>
        <li>Vous devez indiquer une adresse e-mail valide et garder votre mot de passe secret : vous êtes responsable de ce qui se passe avec votre compte.</li>
        <li>Vous pouvez supprimer votre compte à tout moment depuis la page <a href="<?= e(url('/account')) ?>">Compte</a>.</li>
    </ul>

    <h2>4. Vos contenus</h2>
    <ul>
        <li>Les diagrammes que vous créez restent les vôtres. Vous nous autorisez seulement à les conserver et à les afficher dans la mesure nécessaire pour fournir le service, y compris par le lien de partage lorsque vous l’activez.</li>
        <li>Vous êtes responsable de ce que vous saisissez. Les contenus illicites ou offensants, ceux qui portent atteinte aux droits d’autrui et les données personnelles de tiers sans base juridique ne sont pas autorisés.</li>
        <li>Les projets créés sans compte sont effacés au bout de <?= e($legal['guestDays']) ?> jours. Gardez une copie des projets importants sur votre ordinateur (menu Fichier, enregistrement dans un fichier).</li>
    </ul>

    <h2>5. Usage correct</h2>
    <p>Il est interdit d’utiliser le service à des fins illicites, de tenter d’accéder aux comptes ou aux données d’autrui, de surcharger le service ou de contourner ses limites (y compris avec des programmes automatiques) et de télécharger du code malveillant. En cas de manquement, nous pouvons retirer les contenus et suspendre ou fermer le compte, en vous prévenant lorsque c’est possible.</p>

    <h2>6. Résultats et responsabilité</h2>
    <p>Le modèle relationnel et le code SQL sont générés automatiquement à partir de votre diagramme : ce sont des outils d’étude et de travail, à vérifier avant de les utiliser dans une vraie base de données. Le service est fourni en l’état, sans garantie qu’il soit toujours disponible ou exempt d’erreurs. Dans les limites autorisées par la loi, nous ne sommes pas responsables des dommages découlant de l’utilisation du service ou de ses résultats, sauf en cas de dol ou de faute lourde. Les droits que la loi reconnaît aux consommateurs ne sont pas affectés.</p>

    <h2>7. Modification des conditions</h2>
    <p>Nous pouvons mettre à jour ces conditions ; la date en haut de la page indique la dernière version. Si les modifications sont importantes, nous les annonçons sur le site. Si vous ne les acceptez pas, vous pouvez cesser d’utiliser le service et supprimer votre compte.</p>

    <h2>8. Droit applicable et juridiction</h2>
    <p>Ces conditions sont régies par le droit italien. Si vous êtes un consommateur, les litiges relèvent du juge du lieu de votre résidence ou de votre domicile, s’il se trouve en Italie, et les règles impératives de protection des consommateurs du pays où vous vivez restent applicables.</p>

    <h2>9. Contact</h2>
    <p>Pour toute question sur le service, écrivez à l’adresse e-mail indiquée dans la <a href="<?= e(url('/privacy')) ?>#controller">politique de confidentialité</a>.</p>
</article>
