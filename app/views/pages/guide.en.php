<?php
include __DIR__ . '/_guide_figures.php';
$names = [
    'city' => 'City', 'city_key' => 'CityID', 'city_name' => 'Name',
    'museum' => 'Museum', 'museum_key' => 'MuseumID', 'museum_name' => 'Title', 'rel' => 'Host',
];
$hnames = ['person' => 'Person', 'person_key' => 'PersonID', 'name' => 'Name', 'student' => 'Student', 'student_no' => 'StudentNumber', 'professor' => 'Professor', 'office' => 'Office'];
$days = (string) config('guest_retention_days', 15);
?>
<header class="page-head wrap">
    <h1>From ER diagram to relational model and SQL</h1>
    <p>How to draw an E/R model in the editor, and the rules used to turn it into a relational model and SQL code.</p>
</header>

<div class="wrap guide-layout">
    <nav class="toc" aria-label="Guide contents">
        <ol>
            <li><a href="#notations">The three notations</a></li>
            <li><a href="#drawing">Drawing</a></li>
            <li><a href="#cardinality">Cardinalities</a></li>
            <li><a href="#attributes">Attributes</a></li>
            <li><a href="#relationship-attributes">Relationship attributes</a></li>
            <li><a href="#recursive">Recursive relationships</a></li>
            <li><a href="#weak">External identifiers</a></li>
            <li><a href="#hierarchies">Hierarchies</a></li>
            <li><a href="#conversion">Conversion rules</a></li>
            <li><a href="#saving">Saving and sharing</a></li>
        </ol>
    </nav>

    <article class="prose">
        <h2 id="notations">The three notations</h2>
        <p>When you start a new project you pick how the diagram is drawn. You can switch at any time from the bar at the top: the model stays exactly the same, only the drawing changes.</p>

        <h3>Box notation</h3>
        <p>This is the style found in many high school textbooks. Each entity is a box with its name at the top and its attributes listed below; the identifier is marked <code>{PK}</code>.</p>
        <?= $fig($cityMuseum('box', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1']), 'City and Museum in box notation.') ?>
        <ul>
            <li>A <strong>solid line</strong> next to an entity means participation is mandatory (“each museum <em>must</em>…”).</li>
            <li>A <strong>dashed line</strong> means it is optional (“each city <em>may</em>…”).</li>
            <li><strong>1</strong> and <strong>N</strong> next to the entities, plus the <strong>crow’s foot</strong> on the N side, show the kind of relationship.</li>
            <li>The small <strong>triangle</strong> next to the name gives the reading direction: “City hosts Museum”.</li>
        </ul>

        <h3>Chen notation with diamonds</h3>
        <p>The notation used in most university courses: entities are rectangles, relationships are diamonds, attributes are ovals, and the identifier is underlined. Next to each entity you see a <strong>(min,max)</strong> pair: how many times each instance of that entity takes part in the relationship.</p>
        <?= $fig($cityMuseum('chen', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1']), 'The same model with diamonds and ovals: (0,N) for City, (1,1) for Museum.') ?>
        <p>In the project settings you can show cardinalities in the simpler 1 and N form instead.</p>

        <h3>Crow’s foot with tables</h3>
        <p>This is the look of database design tools such as Visual Paradigm or MySQL Workbench. Each entity is drawn as a table: a colored header, then one row per column with its data type. You still draw a conceptual model, but you see the tables it turns into while you work.</p>
        <?= $fig($cityMuseum('crow', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1'], ['showTypes' => true]), 'City and Museum as tables: the foreign key CityID appears in Museum by itself.') ?>
        <ul>
            <li>The <strong>key icon</strong> marks the primary key; the <strong>arrow icon</strong> and italic text mark a foreign key.</li>
            <li>The <strong>N</strong> badge on the right means the column accepts NULL.</li>
            <li>At the end of each line, a <strong>bar</strong> means “one”, a <strong>crow’s foot</strong> means “many”, and a <strong>circle</strong> means the link is optional.</li>
            <li>Lines are <strong>dashed</strong> for ordinary relationships and <strong>solid</strong> for identifying ones (see <a href="#weak">external identifiers</a>).</li>
        </ul>
        <p>You never add foreign keys by hand: they come from the relationships you draw. A many-to-many relationship automatically shows its junction table, with a key for each side.</p>
        <?= $fig($categoryFilm(['category' => 'Category', 'category_key' => 'CategoryID', 'category_name' => 'Name', 'film' => 'Film', 'film_key' => 'FilmID', 'title' => 'Title', 'year' => 'ReleaseYear', 'rel' => 'Classify']), 'An N:N relationship between Category and Film: the junction table Classify is drawn in gray.') ?>
        <p>Select an entity to change its header color. The setting “Show relationship names on the lines” hides or shows the names, which these tools usually leave out.</p>

        <h2 id="drawing">Drawing</h2>
        <table>
            <thead><tr><th>Tool</th><th>Key</th><th>How to use it</th></tr></thead>
            <tbody>
                <tr><td>Select</td><td><kbd>V</kbd></td><td>Click to select, drag to move. Shift + drag on the sheet selects several items.</td></tr>
                <tr><td>Entity</td><td><kbd>E</kbd></td><td>Click on the sheet. Double-clicking an empty spot also creates an entity.</td></tr>
                <tr><td>Relationship</td><td><kbd>A</kbd></td><td>Click the first entity, then the second. Click the same entity twice for a recursive relationship.</td></tr>
                <tr><td>Attribute</td><td><kbd>T</kbd></td><td>Click an entity or a relationship. The first attribute of an entity becomes its key.</td></tr>
                <tr><td>Comment</td><td><kbd>C</kbd></td><td>Click an item to attach the comment to it, or the sheet for a free comment.</td></tr>
            </tbody>
        </table>
        <p>Double-click an item (or press <kbd>Enter</kbd> once it is selected) to rename it right on the sheet. While typing an attribute name, <kbd>Tab</kbd> moves to the next one and adds a new one at the end of the list.</p>
        <p>To move around, drag an empty part of the sheet or use the mouse wheel; <kbd>Ctrl</kbd> + wheel zooms. <kbd>F</kbd> fits the diagram to the window and <kbd>Ctrl</kbd>+<kbd>Z</kbd> undoes.</p>
        <p>Dragging the name of a relationship bends its line, which helps when two entities are not aligned or when there are several relationships between the same entities. “Move back to the middle” in the relationship panel straightens it again.</p>

        <h2 id="cardinality">Cardinalities and the model in words</h2>
        <p>In the panel of a relationship you set the cardinalities with two sentences, one for each side:</p>
        <p class="notice">Each <strong>City</strong> <em>may</em> be linked to <em>one or more</em> <strong>Museums</strong>.<br>Each <strong>Museum</strong> <em>must</em> be linked to <em>one and only one</em> <strong>City</strong>.</p>
        <p>“May” and “must” are the participation (minimum 0 or 1); “one and only one” and “one or more” are the maximum. The 1:1, 1:N, N:1 and N:N buttons change the maximums only.</p>
        <p>The <strong>Model in words</strong> tab reads the whole diagram back as sentences. Give each relationship a verb and, if you like, its inverse reading: for “Host” the inverse is “be hosted by”, so you get “Each museum must be hosted by one and only one city”.</p>

        <h2 id="attributes">Attributes</h2>
        <ul>
            <li><strong>PK</strong>: part of the identifier (primary key). Several PK attributes make a composite key.</li>
            <li><strong>Required</strong>: the column will be <code>NOT NULL</code>.</li>
            <li><strong>Unique</strong>: adds a <code>UNIQUE</code> constraint.</li>
            <li><strong>Multivalued</strong>: an entity can have several values, such as several phone numbers. It becomes a separate table.</li>
            <li><strong>Auto</strong>: numeric key with automatic numbering (<code>AUTO_INCREMENT</code>, <code>SERIAL</code>, <code>IDENTITY</code>).</li>
        </ul>
        <p>The data type is suggested from the name: <code>BirthDate</code> becomes <code>DATE</code>, <code>Price</code> becomes <code>DECIMAL(10,2)</code>, <code>Email</code> becomes <code>VARCHAR(100)</code>, <code>ZipCode</code> becomes <code>CHAR(5)</code>. You can always type a different one.</p>
        <p>Foreign keys are not part of an E/R model: the conversion adds them. If you type an attribute such as <code>CityID</code> inside Museum yourself, the Warnings tab points it out.</p>

        <h2 id="relationship-attributes">Relationship attributes</h2>
        <p>Some facts belong to the link between two entities rather than to either of them: the admission date of a hospital stay, the grade of an exam. Select a relationship to give it its own attributes. In box notation they appear in a small box attached to the line, which you can move wherever you like.</p>
        <p>When the model is converted they go into the table that receives the foreign key (1:1 and 1:N relationships) or into the relationship’s own table (N:N). In an N:N relationship an attribute marked PK becomes part of the key, which you need when, say, a student can take the same exam on different dates.</p>

        <h2 id="recursive">Recursive relationships and roles</h2>
        <p>A relationship can link an entity to itself: a course is a prerequisite of another course, an employee manages other employees. In these cases give each side a <strong>role</strong>. Roles name the foreign keys (<code>PrerequisiteCourseID</code>, <code>NextCourseID</code>), otherwise the two columns could not be told apart.</p>

        <h2 id="weak">External identifiers</h2>
        <p>A weak entity cannot be identified on its own: a room number is only unique inside its building. On the side of the relationship with (1,1) participation, turn on “External identifier”: the key of the other entity becomes part of the primary key. Chen notation draws the entity and the relationship with a double border; the table notation uses a solid line.</p>

        <h2 id="hierarchies">Hierarchies (generalizations)</h2>
        <p>Sometimes an entity is a more specific type of another one: every student and every professor is also a person. Use the <strong>Hierarchy</strong> tool (key G): click the general entity (the parent), then the specific ones (the children) one after another, and press Esc when you’re done. Children inherit the parent’s identifier and attributes, so give them only what belongs to them alone.</p>
        <?= $fig($hierarchy('box', $hnames), 'Person is the parent of Student and Professor: (t,d) means total and disjoint.') ?>
        <p>Two properties describe a hierarchy. It is <strong>total</strong> if every person is a student or a professor, and <strong>partial</strong> if some people are neither. It is <strong>disjoint</strong> if a person can be only one type, and <strong>overlapping</strong> if someone can be a student and a professor at the same time. The arrow is filled when the hierarchy is total, and the letters next to it repeat both choices. In Chen notation the circle holds a <em>d</em> or an <em>o</em>, and a double line marks a total hierarchy.</p>
        <p>Relational databases have no hierarchies, so each one has to be removed before the conversion. In the hierarchy panel you pick one of three methods:</p>
        <ul>
            <li><strong>One table per entity</strong>: the parent and every child get their own table. The child’s key is the parent’s key, and it is also a foreign key. This always works and is the default.</li>
            <li><strong>One table for the whole hierarchy</strong>: the children’s attributes become optional columns of the parent’s table, plus a <code>Type</code> column (or one TRUE/FALSE column per child when the hierarchy is overlapping). Fewer tables and no joins, at the cost of many empty values.</li>
            <li><strong>Only the children’s tables</strong>: the parent disappears and every child receives its attributes and relationships. This only works for total hierarchies; otherwise the people who are neither students nor professors would have nowhere to go.</li>
        </ul>
        <p>Whatever you choose, the rules that the tables can’t enforce on their own, like “a person cannot be both a student and a professor”, are listed with the other constraints of the relational model and in the SQL comments.</p>

        <h2 id="conversion">Conversion rules</h2>
        <table>
            <thead><tr><th>In the E/R model</th><th>In the relational model</th></tr></thead>
            <tbody>
                <tr><td>Entity</td><td>A table with its attributes; the PK attributes form the primary key. If there is no identifier, an <code>…ID</code> key is added and a warning is shown.</td></tr>
                <tr><td>1:N relationship</td><td>A foreign key in the table on the N side, that is the entity linked to only one instance of the other. It is <code>NOT NULL</code> when that side’s participation is mandatory.</td></tr>
                <tr><td>1:1 relationship</td><td>A foreign key with a <code>UNIQUE</code> constraint on the side with mandatory participation. You can choose the side in the relationship panel.</td></tr>
                <tr><td>N:N relationship</td><td>A new table named after the relationship, holding the keys of both entities (together they form the primary key) and the relationship’s attributes.</td></tr>
                <tr><td>Multivalued attribute</td><td>A table with the entity’s key and the value.</td></tr>
                <tr><td>External identifier</td><td>The foreign key becomes part of the weak entity’s primary key.</td></tr>
                <tr><td>Hierarchy (generalization)</td><td>Depends on the method chosen in the hierarchy panel: one table per entity (the child’s key is also a foreign key to the parent), a single table with a type column, or only the children’s tables.</td></tr>
            </tbody>
        </table>
        <p>A foreign key takes the name of the key it points to (<code>CityID</code>). If that name is generic, like <code>ID</code> or <code>Number</code>, the entity name is added: <code>VeterinarianID</code>, <code>KennelNumber</code>.</p>
        <p>Some E/R constraints cannot be expressed with foreign keys alone, for example “each city must host at least one museum”. The relational model lists them separately: in a real database you enforce them in the application or with a trigger.</p>
        <p>SQL code is available for MySQL/MariaDB, PostgreSQL, SQLite and SQL Server. The options let you add <code>DROP TABLE</code>, create the database, pick <code>ON DELETE</code>/<code>ON UPDATE</code> actions and strip accents from names.</p>

        <h2 id="saving">Saving and sharing</h2>
        <p>You can save and share projects without an account: they stay available for <?= e($days) ?> days after they were created, then they are deleted. If you sign up in the same browser, the projects you made as a guest move into your account and stop expiring.</p>
        <p>“Share” creates a read-only link. Whoever opens it sees the diagram, the relational model and the SQL, and can open a copy in the editor. With an account you can turn the link off or replace it with a new one.</p>
        <p>From the File menu you can export the diagram as a PNG or SVG image, download the SQL and save the project to a JSON file to open again later.</p>
    </article>
</div>
