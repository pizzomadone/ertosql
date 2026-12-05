<?php
include __DIR__ . '/_guide_figures.php';
$names = [
    'city' => 'Ciudad', 'city_key' => 'IdCiudad', 'city_name' => 'Nombre',
    'museum' => 'Museo', 'museum_key' => 'IdMuseo', 'museum_name' => 'Denominación', 'rel' => 'Albergar',
];
$hnames = ['person' => 'Persona', 'person_key' => 'IdPersona', 'name' => 'Nombre', 'student' => 'Estudiante', 'student_no' => 'Matricula', 'professor' => 'Profesor', 'office' => 'Despacho'];
$days = (string) config('guest_retention_days', 15);
?>
<header class="page-head wrap">
    <h1>Del modelo entidad-relación al modelo relacional y a SQL</h1>
    <p>Cómo se dibuja un modelo E/R con el editor y qué reglas usa la conversión al modelo relacional y al código SQL.</p>
</header>

<div class="wrap guide-layout">
    <nav class="toc" aria-label="Índice de la guía">
        <ol>
            <li><a href="#notaciones">Las tres notaciones</a></li>
            <li><a href="#dibujar">Dibujar</a></li>
            <li><a href="#cardinalidad">Cardinalidades</a></li>
            <li><a href="#atributos">Atributos</a></li>
            <li><a href="#atributos-relacion">Atributos de las relaciones</a></li>
            <li><a href="#recursivas">Relaciones recursivas</a></li>
            <li><a href="#debiles">Identificador externo</a></li>
            <li><a href="#jerarquias">Jerarquías</a></li>
            <li><a href="#conversion">Reglas de conversión</a></li>
            <li><a href="#guardar">Guardar y compartir</a></li>
        </ol>
    </nav>

    <article class="prose">
        <h2 id="notaciones">Las tres notaciones</h2>
        <p>Al empezar un proyecto eliges cómo se dibuja el diagrama. Puedes cambiar de notación cuando quieras desde la barra superior: el modelo sigue siendo el mismo, solo cambia el dibujo.</p>

        <h3>Notación de recuadros</h3>
        <p>Es la que aparece en muchos libros de texto de secundaria. Cada entidad es un recuadro con el nombre arriba y la lista de atributos debajo; el identificador se marca con <code>{PK}</code>.</p>
        <?= $fig($cityMuseum('box', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1']), 'Ciudad y Museo en la notación de recuadros.') ?>
        <ul>
            <li>Una <strong>línea continua</strong> junto a una entidad indica participación obligatoria («cada museo <em>debe</em>…»).</li>
            <li>Una <strong>línea discontinua</strong> indica participación opcional («cada ciudad <em>puede</em>…»).</li>
            <li><strong>1</strong> y <strong>N</strong> junto a las entidades y la <strong>pata de gallo</strong> en el lado N indican el tipo de relación.</li>
            <li>El <strong>triangulito</strong> junto al nombre marca el sentido de lectura: «Ciudad alberga Museo».</li>
        </ul>

        <h3>Notación de Chen con rombos</h3>
        <p>Es la notación de los cursos universitarios: entidades como rectángulos, relaciones como rombos y atributos como elipses. El identificador va subrayado. Junto a cada entidad aparece el par <strong>(mín,máx)</strong>: cuántas veces participa cada instancia de esa entidad en la relación.</p>
        <?= $fig($cityMuseum('chen', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1']), 'El mismo modelo con rombos y elipses: (0,N) para Ciudad, (1,1) para Museo.') ?>
        <p>En los ajustes del proyecto puedes mostrar las cardinalidades en la forma simple 1 y N.</p>

        <h3>Tablas con pata de gallo</h3>
        <p>Es el aspecto de las herramientas de diseño como Visual Paradigm o MySQL Workbench. Cada entidad se dibuja como una tabla: una cabecera de color y una fila por columna, con su tipo de dato. Sigues dibujando el modelo conceptual, pero mientras trabajas ya ves las tablas que salen de él.</p>
        <?= $fig($cityMuseum('crow', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1'], ['showTypes' => true]), 'Ciudad y Museo como tablas: la clave foránea IdCiudad aparece sola en Museo.') ?>
        <ul>
            <li>El icono de la <strong>llave</strong> marca la clave primaria; el icono con la <strong>flecha</strong> y la cursiva marcan una clave foránea.</li>
            <li>La <strong>N</strong> de la derecha indica que la columna admite valores nulos.</li>
            <li>En los extremos de las líneas, la <strong>barra</strong> significa «uno», la <strong>pata de gallo</strong> «muchos» y el <strong>círculo</strong> que el vínculo es opcional.</li>
            <li>Las líneas son <strong>discontinuas</strong> en las relaciones normales y <strong>continuas</strong> en las que actúan como <a href="#debiles">identificador externo</a>.</li>
        </ul>
        <p>Las claves foráneas no se añaden a mano: nacen de las relaciones que dibujas. Una relación de muchos a muchos muestra sola su tabla intermedia, con una clave por cada lado.</p>
        <?= $fig($categoryFilm(['category' => 'Categoría', 'category_key' => 'IdCategoría', 'category_name' => 'Nombre', 'film' => 'Película', 'film_key' => 'IdPelícula', 'title' => 'Título', 'year' => 'AñoEstreno', 'rel' => 'Clasificar']), 'Relación N:N entre Categoría y Película: la tabla intermedia Clasificar se dibuja en gris.') ?>
        <p>Al seleccionar una entidad puedes cambiar el color de la cabecera. La opción «Mostrar los nombres de las relaciones en las líneas» los oculta o los muestra: estas herramientas no suelen enseñarlos.</p>

        <h2 id="dibujar">Dibujar</h2>
        <table>
            <thead><tr><th>Herramienta</th><th>Tecla</th><th>Cómo se usa</th></tr></thead>
            <tbody>
                <tr><td>Seleccionar</td><td><kbd>V</kbd></td><td>Clic para seleccionar, arrastrar para mover. Mayús + arrastrar sobre la hoja selecciona varios elementos.</td></tr>
                <tr><td>Entidad</td><td><kbd>E</kbd></td><td>Clic en la hoja. También un doble clic en un espacio vacío crea una entidad.</td></tr>
                <tr><td>Relación</td><td><kbd>A</kbd></td><td>Clic en la primera entidad y luego en la segunda. Dos clics en la misma entidad crean una relación recursiva.</td></tr>
                <tr><td>Atributo</td><td><kbd>T</kbd></td><td>Clic en una entidad o en una relación. El primer atributo de una entidad se convierte en la clave.</td></tr>
                <tr><td>Comentario</td><td><kbd>C</kbd></td><td>Clic en un elemento para enlazar el comentario, o en la hoja para un comentario libre.</td></tr>
            </tbody>
        </table>
        <p>Doble clic en un elemento (o <kbd>Intro</kbd> después de seleccionarlo) para cambiarle el nombre directamente en la hoja. Mientras escribes el nombre de un atributo, <kbd>Tab</kbd> pasa al siguiente y crea uno nuevo al final de la lista.</p>
        <p>Para moverte por la hoja arrastra un espacio vacío o usa la rueda del ratón; con <kbd>Ctrl</kbd> + rueda cambias el zoom. <kbd>F</kbd> ajusta la vista al diagrama y <kbd>Ctrl</kbd>+<kbd>Z</kbd> deshace.</p>
        <p>Si arrastras el nombre de una relación, la línea se dobla: viene bien cuando dos entidades no están alineadas o hay varias relaciones entre las mismas entidades. En el panel de la relación, «Volver al centro» la endereza.</p>

        <h2 id="cardinalidad">Cardinalidades y lectura del modelo</h2>
        <p>En el panel de una relación las cardinalidades se ajustan con dos frases, una por lado:</p>
        <p class="notice">Cada <strong>Ciudad</strong> <em>puede</em> estar asociada a <em>uno o más</em> <strong>Museos</strong>.<br>Cada <strong>Museo</strong> <em>debe</em> estar asociado a <em>una sola</em> <strong>Ciudad</strong>.</p>
        <p>«Puede» y «debe» son la participación (mínimo 0 o 1); «un solo» y «uno o más», la cardinalidad máxima. Los botones 1:1, 1:N, N:1 y N:N solo cambian los máximos.</p>
        <p>La pestaña <strong>Lectura del modelo</strong> relee todo el diagrama con frases. Para que suenen más naturales, escribe también la lectura inversa de la relación: para «Albergar» la lectura inversa es «estar ubicado en».</p>

        <h2 id="atributos">Atributos</h2>
        <ul>
            <li><strong>PK</strong>: forma parte del identificador (clave primaria). Varios atributos PK forman una clave compuesta.</li>
            <li><strong>Obligatorio</strong>: la columna será <code>NOT NULL</code>.</li>
            <li><strong>Único</strong>: añade la restricción <code>UNIQUE</code>.</li>
            <li><strong>Multivalor</strong>: una entidad puede tener varios valores, por ejemplo varios teléfonos. Se convierte en una tabla aparte.</li>
            <li><strong>Auto</strong>: clave numérica con numeración automática (<code>AUTO_INCREMENT</code>, <code>SERIAL</code>, <code>IDENTITY</code>).</li>
        </ul>
        <p>El tipo de dato se propone a partir del nombre: <code>FechaNacimiento</code> pasa a ser <code>DATE</code>, <code>Precio</code> <code>DECIMAL(10,2)</code>, <code>Correo</code> <code>VARCHAR(100)</code> y <code>CodigoPostal</code> <code>CHAR(5)</code>. Siempre puedes escribir otro.</p>
        <p>En el modelo E/R las claves foráneas no se dibujan: las añade la conversión. Si escribes a mano un atributo como <code>IdCiudad</code> dentro de Museo, la pestaña Avisos te lo indica.</p>

        <h2 id="atributos-relacion">Atributos de las relaciones</h2>
        <p>Algunos datos pertenecen al vínculo entre dos entidades y no a una de ellas: la fecha de ingreso en un hospital, la nota de un examen. Al seleccionar una relación puedes añadirle atributos propios. En la notación de recuadros aparecen en un recuadro unido a la línea, que puedes colocar donde quieras.</p>
        <p>En la conversión van a la tabla que recibe la clave foránea (relaciones 1:1 y 1:N) o a la tabla de la relación (N:N). En una relación N:N, un atributo marcado como PK entra en la clave: hace falta, por ejemplo, si un alumno puede presentarse al mismo examen en fechas distintas.</p>

        <h2 id="recursivas">Relaciones recursivas y roles</h2>
        <p>Una relación puede unir una entidad consigo misma: un curso es requisito de otro curso, un empleado dirige a otros empleados. En estos casos indica el <strong>rol</strong> de cada lado: los roles dan nombre a las claves foráneas (<code>IdCursoPrevio</code>, <code>IdCursoSiguiente</code>); sin ellos no se podrían distinguir las dos columnas.</p>

        <h2 id="debiles">Identificador externo</h2>
        <p>Una entidad débil no se identifica por sí sola: el número de un aula solo es único dentro de su edificio. En el lado de la relación con participación (1,1) activa «identificador externo»: la clave de la otra entidad entra en la clave primaria. En la notación de Chen la entidad y la relación se dibujan con doble borde; en la de tablas, la línea pasa a ser continua.</p>

        <h2 id="jerarquias">Jerarquías (generalizaciones)</h2>
        <p>A veces una entidad es un tipo más específico de otra: cada estudiante y cada profesor es también una persona. Usa la herramienta <strong>Jerarquía</strong> (tecla G): haz clic en la entidad general (el padre) y luego en las específicas (las hijas), una tras otra, y pulsa Esc cuando termines. Las hijas heredan el identificador y los atributos del padre, así que ponles solo lo que es exclusivamente suyo.</p>
        <?= $fig($hierarchy('box', $hnames), 'Persona es el padre de Estudiante y Profesor: (t,e) significa total y exclusiva.') ?>
        <p>Dos propiedades describen una jerarquía. Es <strong>total</strong> si toda persona es estudiante o profesor, y <strong>parcial</strong> si hay personas que no son ni lo uno ni lo otro. Es <strong>exclusiva</strong> si una persona solo puede ser de un tipo, y <strong>solapada</strong> si alguien puede ser estudiante y profesor a la vez. La flecha está rellena cuando la jerarquía es total, y las letras de al lado repiten las dos elecciones. En la notación de Chen el círculo lleva una <em>e</em> o una <em>s</em>, y una línea doble indica una jerarquía total.</p>
        <p>Las bases de datos relacionales no tienen jerarquías, así que hay que eliminarlas antes de la conversión. En el panel de la jerarquía eliges uno de tres métodos:</p>
        <ul>
            <li><strong>Una tabla por entidad</strong>: el padre y cada hija tienen su propia tabla. La clave de la hija es la del padre y además es clave foránea. Funciona siempre y es la opción predeterminada.</li>
            <li><strong>Una sola tabla para toda la jerarquía</strong>: los atributos de las hijas pasan a ser columnas opcionales de la tabla del padre, más una columna <code>Tipo</code> (o una columna verdadero/falso por hija si la jerarquía es solapada). Menos tablas y ningún join, a cambio de muchos valores vacíos.</li>
            <li><strong>Solo las tablas de las hijas</strong>: el padre desaparece y cada hija recibe sus atributos y sus relaciones. Solo es posible con jerarquías totales; si no, las personas que no son ni estudiantes ni profesores no tendrían dónde guardarse.</li>
        </ul>
        <p>Elijas el método que elijas, las reglas que las tablas no pueden garantizar por sí solas, como «una persona no puede ser estudiante y profesor a la vez», aparecen junto a las demás restricciones del modelo relacional y en los comentarios del código SQL.</p>

        <h2 id="conversion">Reglas de conversión</h2>
        <table>
            <thead><tr><th>En el modelo E/R</th><th>En el modelo relacional</th></tr></thead>
            <tbody>
                <tr><td>Entidad</td><td>Una tabla con sus atributos; los atributos PK forman la clave primaria. Si falta el identificador se añade una clave <code>Id…</code> y aparece un aviso.</td></tr>
                <tr><td>Relación 1:N</td><td>Clave foránea en la tabla del lado N, es decir, la entidad asociada a una sola instancia de la otra. Es <code>NOT NULL</code> si la participación de ese lado es obligatoria.</td></tr>
                <tr><td>Relación 1:1</td><td>Clave foránea con restricción <code>UNIQUE</code> en el lado con participación obligatoria. Puedes elegir el lado en el panel de la relación.</td></tr>
                <tr><td>Relación N:N</td><td>Una tabla nueva con el nombre de la relación, las claves de las dos entidades (juntas forman la clave primaria) y los atributos de la relación.</td></tr>
                <tr><td>Atributo multivalor</td><td>Una tabla con la clave de la entidad y el valor.</td></tr>
                <tr><td>Identificador externo</td><td>La clave foránea entra en la clave primaria de la entidad débil.</td></tr>
                <tr><td>Jerarquía (generalización)</td><td>Depende del método elegido en el panel de la jerarquía: una tabla por entidad (la clave de la hija también es clave foránea hacia el padre), una sola tabla con una columna de tipo, o solo las tablas de las hijas.</td></tr>
            </tbody>
        </table>
        <p>La clave foránea toma el nombre de la clave a la que apunta (<code>IdCiudad</code>). Si ese nombre es genérico, como <code>Id</code> o <code>Numero</code>, se le añade el nombre de la entidad: <code>IdVeterinario</code>, <code>NumeroRecinto</code>.</p>
        <p>Algunas restricciones del modelo E/R no se pueden expresar solo con claves foráneas, por ejemplo «cada ciudad debe albergar al menos un museo». El modelo relacional las enumera aparte: en una base de datos real se controlan en la aplicación o con un trigger.</p>
        <p>El código SQL está disponible para MySQL/MariaDB, PostgreSQL, SQLite y SQL Server. En las opciones puedes añadir <code>DROP TABLE</code> y la creación de la base de datos, elegir las acciones <code>ON DELETE</code>/<code>ON UPDATE</code> y quitar los acentos de los nombres.</p>

        <h2 id="guardar">Guardar y compartir</h2>
        <p>Sin cuenta puedes guardar y compartir proyectos: se conservan durante <?= e($days) ?> días desde su creación y después se eliminan. Si te registras desde el mismo navegador, los proyectos que creaste como invitado pasan a tu cuenta y dejan de caducar.</p>
        <p>«Compartir» crea un enlace de solo lectura: quien lo abre ve el diagrama, el modelo relacional y el SQL, y puede abrir una copia en el editor. Con una cuenta puedes desactivar el enlace o crear uno nuevo.</p>
        <p>Desde el menú Archivo puedes exportar el diagrama como imagen PNG o SVG, descargar el SQL y guardar el proyecto en un archivo JSON para volver a abrirlo más tarde.</p>
    </article>
</div>
