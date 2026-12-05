<?php /** @var array $legal valores de legal_vars() */ ?>
<header class="page-head wrap">
    <h1>Política de cookies</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Las cookies son pequeños archivos de texto que un sitio guarda en el navegador. Herramientas similares son el almacenamiento local del navegador (<code>localStorage</code>) y la lectura de información del dispositivo. Esta página enumera todo lo que usa ERtoSQL.com, según el artículo 122 del Código italiano en materia de protección de datos personales (Decreto Legislativo 196/2003) y las directrices de la autoridad italiana de protección de datos sobre cookies y otras herramientas de seguimiento del 10 de junio de 2021.</p>
    <p class="field-hint">Esta es una traducción del original italiano. Si las dos versiones no coinciden, prevalece la <a href="<?= e(url('/cookies', [], 'it')) ?>">versión italiana</a>.</p>

    <h2>En resumen</h2>
    <ul>
        <li>Solo usamos cookies técnicas, las que el sitio necesita para funcionar.</li>
        <li>No usamos cookies de perfilado, publicitarias ni de redes sociales, ni cookies de terceros.</li>
        <li>Las estadísticas de visitas no usan cookies ni servicios externos.</li>
    </ul>
    <p>La ley no exige consentimiento para las herramientas técnicas; por eso el sitio no muestra un aviso de cookies.</p>

    <h2>Cookies técnicas</h2>
    <p>Todas son cookies propias (solo ERtoSQL.com las crea y las lee), los scripts de las páginas no pueden acceder a ellas y, cuando el sitio usa HTTPS, solo viajan por conexiones cifradas.</p>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Nombre</th><th>Para qué sirve</th><th>Duración</th></tr></thead>
            <tbody>
                <tr><td><code>ertosql_sid</code></td><td>Mantiene la sesión de navegación y protege los formularios frente a envíos fraudulentos.</td><td>Hasta que cierras el navegador</td></tr>
                <tr><td><code>ertosql_remember</code></td><td>Mantiene la sesión iniciada si eliges «Recordarme en este dispositivo».</td><td><?= e($legal['rememberDays']) ?> días</td></tr>
                <tr><td><code>ertosql_guest</code></td><td>Vincula a tu navegador los proyectos creados sin cuenta.</td><td><?= e($legal['guestCookieDays']) ?> días</td></tr>
                <tr><td><code>ertosql_lang</code></td><td>Recuerda el idioma que elegiste en el menú.</td><td>1 año</td></tr>
                <tr><td><code>ertosql_nostats</code></td><td>Recuerda que pediste no contar tus visitas en las estadísticas. Solo se crea si lo pides.</td><td>1 año</td></tr>
            </tbody>
        </table>
    </div>

    <h2>Almacenamiento local del navegador</h2>
    <p>Algunas preferencias del editor se quedan solo en tu navegador y nunca se envían al servidor:</p>
    <ul>
        <li><code>ertosql_draft</code>: el borrador del diagrama que aún no has guardado, para no perderlo si cierras la página;</li>
        <li><code>ertosql_sql_options</code>: las opciones elegidas para el código SQL;</li>
        <li><code>ertosql_snap</code>: el ajuste a la cuadrícula;</li>
        <li><code>ertosql_export_format</code>: si en el panel de resultados elegiste Mermaid o DBML;</li>
        <li><code>ertosql_import</code> (almacenamiento de sesión, <code>sessionStorage</code>): el SQL que pegas en la página «De SQL a diagrama E/R», que se pasa al editor y se borra en cuanto el editor lo lee;</li>
        <li><code>ertosql_panel_hidden</code>: si has cerrado el panel de propiedades en el ordenador;</li>
        <li><code>ertosql_sheet_h</code>: altura del panel que sube desde abajo en el móvil;</li>
        <li><code>ertosql_output_h</code> y <code>ertosql_output_collapsed</code>: altura y estado del panel de resultados.</li>
    </ul>
    <p>Permanecen hasta que los borras del navegador; el borrador también se elimina al guardar el proyecto o vaciar la hoja.</p>

    <h2 id="statistics">Estadísticas de visitas</h2>
    <p>Las estadísticas las calcula nuestro propio servidor, sin cookies y sin servicios de terceros. Para contar los visitantes de cada día, el servidor obtiene un código no reversible a partir de la dirección IP, el navegador y un valor secreto que cambia cada día; la dirección IP no se guarda. Tras cargar la página, un script del sitio lee algunos datos del dispositivo (tamaño de la pantalla y de la ventana, densidad de píxeles, zona horaria, tema claro u oscuro, pantalla táctil, tipo de conexión y tiempo de carga y, si el navegador los facilita, versión del sistema operativo y modelo del dispositivo) y, al salir de la página, el tiempo de uso y el desplazamiento.</p>
    <p>Para reconocer las visitas de quien vuelve, el mismo script guarda en el almacenamiento local del navegador (<code>ertosql_seen</code>) solo las fechas de la primera y la última visita, en cuántos días has visitado el sitio y el sitio desde el que llegaste la primera vez, y con cada página envía si ya habías venido, tras cuántos días y cuántas veces. No contiene ningún código identificativo y dura <?= e($legal['seenMonths']) ?> meses desde la primera visita.</p>
    <p>Estas herramientas cumplen las condiciones con las que las directrices de la autoridad italiana las equiparan a las técnicas: solo las usamos nosotros, sirven únicamente para obtener estadísticas agregadas de este sitio, no guardan la dirección IP y no se cruzan con otros datos ni se comparten con nadie. Si el navegador envía la señal «Do Not Track» o «Global Privacy Control», los datos del dispositivo no se leen.</p>
    <p>Aun así, puedes excluir tus visitas desde este navegador:</p>
    <?php include __DIR__ . '/_stats_optout.php'; ?>

    <h2>Cómo gestionar las cookies</h2>
    <p>Puedes ver y borrar las cookies y el almacenamiento local en la configuración del navegador, normalmente en la sección de privacidad o de datos de los sitios. Si bloqueas las cookies técnicas de ERtoSQL.com, no funcionarán el inicio de sesión ni el guardado de proyectos sin cuenta.</p>

    <h2>Más información</h2>
    <p>Quién es el responsable del tratamiento, cómo tratamos los datos personales y cuáles son tus derechos se explica en la <a href="<?= e(url('/privacy')) ?>">política de privacidad</a>.</p>
</article>
