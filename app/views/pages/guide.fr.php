<?php
include __DIR__ . '/_guide_figures.php';
$names = [
    'city' => 'Ville', 'city_key' => 'IdVille', 'city_name' => 'Nom',
    'museum' => 'Musée', 'museum_key' => 'IdMusée', 'museum_name' => 'Dénomination', 'rel' => 'Accueillir',
];
$hnames = ['person' => 'Personne', 'person_key' => 'IdPersonne', 'name' => 'Nom', 'student' => 'Étudiant', 'student_no' => 'NumeroEtudiant', 'professor' => 'Enseignant', 'office' => 'Bureau'];
$days = (string) config('guest_retention_days', 15);
?>
<header class="page-head wrap">
    <h1>Du MCD au modèle relationnel et au code SQL</h1>
    <p>Comment dessiner un modèle E/A avec l’éditeur, et quelles règles la conversion utilise pour obtenir le modèle relationnel et le code SQL.</p>
</header>

<div class="wrap guide-layout">
    <nav class="toc" aria-label="Sommaire du guide">
        <ol>
            <li><a href="#notations">Les trois notations</a></li>
            <li><a href="#dessiner">Dessiner</a></li>
            <li><a href="#cardinalites">Cardinalités</a></li>
            <li><a href="#attributs">Attributs</a></li>
            <li><a href="#attributs-association">Attributs des associations</a></li>
            <li><a href="#reflexives">Associations réflexives</a></li>
            <li><a href="#faibles">Identifiant externe</a></li>
            <li><a href="#hierarchies">Hiérarchies</a></li>
            <li><a href="#conversion">Règles de conversion</a></li>
            <li><a href="#enregistrer">Enregistrer et partager</a></li>
        </ol>
    </nav>

    <article class="prose">
        <h2 id="notations">Les trois notations</h2>
        <p>Au début d’un projet, vous choisissez comment dessiner le diagramme. Vous pouvez changer de notation à tout moment depuis la barre du haut : le modèle reste le même, seul le dessin change.</p>

        <h3>Notation en cadres</h3>
        <p>C’est celle de nombreux manuels du secondaire. Chaque entité est un cadre avec son nom en haut et la liste de ses attributs en dessous ; l’identifiant est marqué <code>{PK}</code>.</p>
        <?= $fig($cityMuseum('box', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1']), 'Ville et Musée en notation en cadres.') ?>
        <ul>
            <li>Un <strong>trait plein</strong> près d’une entité indique une participation obligatoire (« chaque musée <em>doit</em>… »).</li>
            <li>Un <strong>trait pointillé</strong> indique une participation facultative (« chaque ville <em>peut</em>… »).</li>
            <li><strong>1</strong> et <strong>N</strong> près des entités, avec la <strong>patte de corbeau</strong> côté N, donnent le type d’association.</li>
            <li>Le petit <strong>triangle</strong> à côté du nom indique le sens de lecture : « Ville accueille Musée ».</li>
        </ul>

        <h3>Notation de Chen avec losanges</h3>
        <p>C’est la notation des cours universitaires : les entités sont des rectangles, les associations des losanges, les attributs des ellipses. L’identifiant est souligné. À côté de chaque entité figure le couple <strong>(min,max)</strong> : combien de fois chaque occurrence de cette entité participe à l’association.</p>
        <?= $fig($cityMuseum('chen', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1']), 'Le même modèle avec losanges et ellipses : (0,N) pour Ville, (1,1) pour Musée.') ?>
        <p>Dans les réglages du projet, vous pouvez afficher les cardinalités sous la forme simple 1 et N.</p>

        <h3>Tables en patte de corbeau</h3>
        <p>C’est l’allure des outils de conception comme Visual Paradigm ou MySQL Workbench. Chaque entité est dessinée comme une table : un en-tête coloré, puis une ligne par colonne avec son type de données. Vous dessinez toujours le modèle conceptuel, mais vous voyez déjà les tables qui en découlent.</p>
        <?= $fig($cityMuseum('crow', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1'], ['showTypes' => true]), 'Ville et Musée sous forme de tables : la clé étrangère IdVille apparaît toute seule dans Musée.') ?>
        <ul>
            <li>L’icône de <strong>clé</strong> marque la clé primaire ; l’icône avec une <strong>flèche</strong> et l’italique marquent une clé étrangère.</li>
            <li>Le <strong>N</strong> à droite indique que la colonne accepte la valeur NULL.</li>
            <li>Au bout des liens, la <strong>barre</strong> veut dire « un », la <strong>patte de corbeau</strong> « plusieurs » et le <strong>cercle</strong> que le lien est facultatif.</li>
            <li>Les liens sont en <strong>pointillés</strong> pour les associations ordinaires et en <strong>trait plein</strong> pour celles qui servent d’<a href="#faibles">identifiant externe</a>.</li>
        </ul>
        <p>Les clés étrangères ne s’ajoutent pas à la main : elles viennent des associations que vous dessinez. Une association plusieurs à plusieurs affiche toute seule sa table de liaison, avec une clé pour chaque côté.</p>
        <?= $fig($categoryFilm(['category' => 'Catégorie', 'category_key' => 'IdCatégorie', 'category_name' => 'Nom', 'film' => 'Film', 'film_key' => 'IdFilm', 'title' => 'Titre', 'year' => 'AnnéeSortie', 'rel' => 'Classer']), 'Association N:N entre Catégorie et Film : la table de liaison Classer est dessinée en gris.') ?>
        <p>En sélectionnant une entité, vous pouvez changer la couleur de son en-tête. L’option « Afficher le nom des associations sur les liens » les masque ou les affiche : ces outils ne les montrent généralement pas.</p>

        <h2 id="dessiner">Dessiner</h2>
        <table>
            <thead><tr><th>Outil</th><th>Touche</th><th>Utilisation</th></tr></thead>
            <tbody>
                <tr><td>Sélection</td><td><kbd>V</kbd></td><td>Clic pour sélectionner, glisser pour déplacer. Maj + glisser sur la feuille sélectionne plusieurs éléments.</td></tr>
                <tr><td>Entité</td><td><kbd>E</kbd></td><td>Clic sur la feuille. Un double-clic dans un espace vide crée aussi une entité.</td></tr>
                <tr><td>Association</td><td><kbd>A</kbd></td><td>Clic sur la première entité, puis sur la seconde. Deux clics sur la même entité créent une association réflexive.</td></tr>
                <tr><td>Attribut</td><td><kbd>T</kbd></td><td>Clic sur une entité ou une association. Le premier attribut d’une entité devient sa clé.</td></tr>
                <tr><td>Commentaire</td><td><kbd>C</kbd></td><td>Clic sur un élément pour y rattacher le commentaire, ou sur la feuille pour un commentaire libre.</td></tr>
            </tbody>
        </table>
        <p>Double-cliquez sur un élément (ou appuyez sur <kbd>Entrée</kbd> après l’avoir sélectionné) pour le renommer directement sur la feuille. Pendant la saisie du nom d’un attribut, <kbd>Tab</kbd> passe au suivant et en ajoute un nouveau en fin de liste.</p>
        <p>Pour vous déplacer, faites glisser un espace vide ou utilisez la molette ; <kbd>Ctrl</kbd> + molette règle le zoom. <kbd>F</kbd> ajuste la vue au diagramme et <kbd>Ctrl</kbd>+<kbd>Z</kbd> annule.</p>
        <p>Faire glisser le nom d’une association courbe son lien : pratique quand deux entités ne sont pas alignées ou quand plusieurs associations relient les mêmes entités. Dans le panneau de l’association, « Ramener au centre » le redresse.</p>

        <h2 id="cardinalites">Cardinalités et lecture du modèle</h2>
        <p>Dans le panneau d’une association, les cardinalités se règlent avec deux phrases, une par côté :</p>
        <p class="notice">Chaque <strong>Ville</strong> <em>peut</em> être associée à <em>un ou plusieurs</em> <strong>Musées</strong>.<br>Chaque <strong>Musée</strong> <em>doit</em> être associé à <em>une seule</em> <strong>Ville</strong>.</p>
        <p>« Peut » et « doit » correspondent à la participation (minimum 0 ou 1) ; « un seul » et « un ou plusieurs » à la cardinalité maximale. Les boutons 1:1, 1:N, N:1 et N:N ne changent que les maximums.</p>
        <p>L’onglet <strong>Lecture du modèle</strong> relit tout le diagramme sous forme de phrases. Pour des phrases plus naturelles, écrivez aussi la lecture inverse de l’association : pour « Accueillir », la lecture inverse est « se trouver dans ».</p>

        <h2 id="attributs">Attributs</h2>
        <ul>
            <li><strong>PK</strong> : fait partie de l’identifiant (clé primaire). Plusieurs attributs PK forment une clé composée.</li>
            <li><strong>Obligatoire</strong> : la colonne sera <code>NOT NULL</code>.</li>
            <li><strong>Unique</strong> : ajoute la contrainte <code>UNIQUE</code>.</li>
            <li><strong>Multivalué</strong> : une entité peut avoir plusieurs valeurs, par exemple plusieurs numéros de téléphone. Il devient une table à part.</li>
            <li><strong>Auto</strong> : clé numérique à numérotation automatique (<code>AUTO_INCREMENT</code>, <code>SERIAL</code>, <code>IDENTITY</code>).</li>
        </ul>
        <p>Le type de données est proposé d’après le nom : <code>DateNaissance</code> devient <code>DATE</code>, <code>Prix</code> <code>DECIMAL(10,2)</code>, <code>Courriel</code> <code>VARCHAR(100)</code> et <code>CodePostal</code> <code>CHAR(5)</code>. Vous pouvez toujours en saisir un autre.</p>
        <p>Dans le modèle E/A, on ne dessine pas les clés étrangères : la conversion les ajoute. Si vous saisissez vous-même un attribut comme <code>IdVille</code> dans Musée, l’onglet Avertissements vous le signale.</p>

        <h2 id="attributs-association">Attributs des associations</h2>
        <p>Certaines informations appartiennent au lien entre deux entités et non à l’une d’elles : la date d’entrée à l’hôpital, la note d’un examen. En sélectionnant une association, vous pouvez lui ajouter ses propres attributs. En notation en cadres, ils apparaissent dans un cadre relié au lien, que vous placez où vous voulez.</p>
        <p>À la conversion, ils vont dans la table qui reçoit la clé étrangère (associations 1:1 et 1:N) ou dans la table de l’association (N:N). Dans une association N:N, un attribut marqué PK entre dans la clé : c’est utile, par exemple, si un élève peut passer le même examen à des dates différentes.</p>

        <h2 id="reflexives">Associations réflexives et rôles</h2>
        <p>Une association peut relier une entité à elle-même : un cours est prérequis d’un autre cours, un employé encadre d’autres employés. Dans ce cas, indiquez le <strong>rôle</strong> de chaque côté : les rôles donnent leur nom aux clés étrangères (<code>IdCoursPrerequis</code>, <code>IdCoursSuivant</code>) ; sans eux, impossible de distinguer les deux colonnes.</p>

        <h2 id="faibles">Identifiant externe</h2>
        <p>Une entité faible ne s’identifie pas seule : le numéro d’une salle n’est unique qu’à l’intérieur de son bâtiment. Du côté de l’association avec une participation (1,1), activez « identifiant externe » : la clé de l’autre entité entre dans la clé primaire. En notation de Chen, l’entité et l’association sont dessinées avec un double contour ; en notation en tables, le lien devient un trait plein.</p>

        <h2 id="hierarchies">Hiérarchies (généralisations)</h2>
        <p>Parfois, une entité est un type plus spécifique d’une autre : chaque étudiant et chaque enseignant est aussi une personne. Utilisez l’outil <strong>Hiérarchie</strong> (touche G) : cliquez sur l’entité générique, puis sur les sous-types l’un après l’autre, et appuyez sur Échap quand vous avez terminé. Les sous-types héritent de l’identifiant et des attributs de l’entité générique : ne leur donnez que ce qui leur est propre.</p>
        <?= $fig($hierarchy('box', $hnames), 'Personne est l’entité générique d’Étudiant et d’Enseignant : (t,e) signifie totale et exclusive.') ?>
        <p>Deux propriétés décrivent une hiérarchie. Elle est <strong>totale</strong> si chaque personne est étudiant ou enseignant, et <strong>partielle</strong> si certaines personnes ne sont ni l’un ni l’autre. Elle est <strong>exclusive</strong> si une personne ne peut avoir qu’un seul type, et <strong>avec recouvrement</strong> si quelqu’un peut être étudiant et enseignant à la fois. La flèche est pleine quand la hiérarchie est totale, et les lettres à côté reprennent les deux choix. En notation de Chen, le cercle porte un <em>e</em> ou un <em>r</em>, et un double trait indique une hiérarchie totale.</p>
        <p>Les bases de données relationnelles ne connaissent pas les hiérarchies : il faut donc les supprimer avant la conversion. Dans le panneau de la hiérarchie, vous choisissez l’une de ces trois méthodes :</p>
        <ul>
            <li><strong>Une table par entité</strong> : l’entité générique et chaque sous-type ont leur propre table. La clé du sous-type est celle de l’entité générique, et c’est aussi une clé étrangère. Cela marche toujours et c’est le choix par défaut.</li>
            <li><strong>Une seule table pour toute la hiérarchie</strong> : les attributs des sous-types deviennent des colonnes facultatives de la table générique, avec une colonne <code>Type</code> (ou une colonne vrai/faux par sous-type quand il y a recouvrement). Moins de tables et pas de jointures, au prix de nombreuses valeurs vides.</li>
            <li><strong>Seulement les tables des sous-types</strong> : l’entité générique disparaît et chaque sous-type reçoit ses attributs et ses associations. Ce n’est possible que pour une hiérarchie totale, sinon les personnes qui ne sont ni étudiants ni enseignants n’auraient aucune table où aller.</li>
        </ul>
        <p>Quelle que soit la méthode, les règles que les tables ne peuvent pas garantir seules, comme « une personne ne peut pas être à la fois étudiant et enseignant », figurent parmi les contraintes du modèle relationnel et dans les commentaires du code SQL.</p>

        <h2 id="conversion">Règles de conversion</h2>
        <table>
            <thead><tr><th>Dans le modèle E/A</th><th>Dans le modèle relationnel</th></tr></thead>
            <tbody>
                <tr><td>Entité</td><td>Une table avec ses attributs ; les attributs PK forment la clé primaire. S’il manque un identifiant, une clé <code>Id…</code> est ajoutée et un avertissement apparaît.</td></tr>
                <tr><td>Association 1:N</td><td>Une clé étrangère dans la table du côté N, c’est-à-dire l’entité liée à une seule occurrence de l’autre. Elle est <code>NOT NULL</code> si la participation de ce côté est obligatoire.</td></tr>
                <tr><td>Association 1:1</td><td>Une clé étrangère avec contrainte <code>UNIQUE</code> du côté où la participation est obligatoire. Vous pouvez choisir le côté dans le panneau de l’association.</td></tr>
                <tr><td>Association N:N</td><td>Une nouvelle table au nom de l’association, avec les clés des deux entités (ensemble, elles forment la clé primaire) et les attributs de l’association.</td></tr>
                <tr><td>Attribut multivalué</td><td>Une table avec la clé de l’entité et la valeur.</td></tr>
                <tr><td>Identifiant externe</td><td>La clé étrangère entre dans la clé primaire de l’entité faible.</td></tr>
                <tr><td>Hiérarchie (généralisation)</td><td>Dépend de la méthode choisie dans le panneau de la hiérarchie : une table par entité (la clé du sous-type est aussi une clé étrangère vers l’entité générique), une seule table avec une colonne de type, ou seulement les tables des sous-types.</td></tr>
            </tbody>
        </table>
        <p>Une clé étrangère prend le nom de la clé qu’elle référence (<code>IdVille</code>). Si ce nom est générique, comme <code>Id</code> ou <code>Numero</code>, on y ajoute le nom de l’entité : <code>IdChirurgien</code>, <code>NumeroChambre</code>.</p>
        <p>Certaines contraintes du modèle E/A ne s’expriment pas avec les seules clés étrangères, par exemple « chaque ville doit accueillir au moins un musée ». Le modèle relationnel les liste à part : dans une vraie base de données, on les vérifie dans l’application ou avec un trigger.</p>
        <p>Le code SQL est disponible pour MySQL/MariaDB, PostgreSQL, SQLite et SQL Server. Les options permettent d’ajouter <code>DROP TABLE</code> et la création de la base, de choisir les actions <code>ON DELETE</code>/<code>ON UPDATE</code> et de retirer les accents des noms.</p>

        <h2 id="enregistrer">Enregistrer et partager</h2>
        <p>Sans compte, vous pouvez enregistrer et partager vos projets : ils restent disponibles <?= e($days) ?> jours après leur création, puis ils sont supprimés. Si vous vous inscrivez depuis le même navigateur, les projets créés en invité passent dans votre compte et n’expirent plus.</p>
        <p>« Partager » crée un lien en lecture seule : la personne qui l’ouvre voit le diagramme, le modèle relationnel et le SQL, et peut ouvrir une copie dans l’éditeur. Avec un compte, vous pouvez désactiver le lien ou en créer un nouveau.</p>
        <p>Depuis le menu Fichier, vous pouvez exporter le diagramme en image PNG ou SVG, télécharger le SQL et enregistrer le projet dans un fichier JSON à rouvrir plus tard.</p>
    </article>
</div>
