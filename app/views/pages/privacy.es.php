<?php
/** @var array $legal valores de legal_vars() */
$host = $legal['hosting'] !== '' ? '<strong>' . e($legal['hosting']) . '</strong>, el proveedor de alojamiento que aloja' : 'el proveedor de alojamiento que aloja';
?>
<header class="page-head wrap">
    <h1>Política de privacidad</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Esta política explica qué datos personales trata ERtoSQL.com, para qué, durante cuánto tiempo y cómo puedes ejercer tus derechos, según los artículos 13 y 14 del Reglamento (UE) 2016/679 («RGPD») y el Código italiano en materia de protección de datos personales (Decreto Legislativo 196/2003). Las cookies y herramientas similares se describen en la <a href="<?= e(url('/cookies')) ?>">política de cookies</a>.</p>
    <p class="field-hint">Esta es una traducción del original italiano. Si las dos versiones no coinciden, prevalece la <a href="<?= e(url('/privacy', [], 'it')) ?>">versión italiana</a>.</p>

    <h2>Responsable del tratamiento</h2>
    <p>El responsable del tratamiento es la persona que gestiona ERtoSQL.com. No se ha designado un delegado de protección de datos (DPD), porque la ley no lo exige para este sitio.</p>
    <?php include __DIR__ . '/_legal_contact.php'; ?>

    <h2>Qué datos tratamos y para qué</h2>

    <h3>Navegación y seguridad</h3>
    <p>Cuando abres una página, el navegador envía al servidor algunos datos técnicos: dirección IP, fecha y hora, página solicitada, sitio de procedencia y tipo y versión del navegador y del sistema operativo. Los necesitamos para mostrarte las páginas y proteger el sitio frente a abusos.</p>
    <ul>
        <li>El software del sitio no guarda la dirección IP. Solo la usa un instante para limitar los intentos repetidos (por ejemplo al iniciar sesión, registrarse o restablecer la contraseña): en esos casos guarda un código no reversible obtenido de la dirección, que se borra en un plazo de 24 horas.</li>
        <li>El proveedor de alojamiento puede anotar las solicitudes en los registros del servidor por motivos de seguridad y los conserva durante un tiempo limitado, según sus propias normas.</li>
    </ul>
    <p><em>Base jurídica:</em> interés legítimo en hacer funcionar el sitio y protegerlo (art. 6, apartado 1, letra f, del RGPD).</p>

    <h3>Cuenta</h3>
    <p>Si te registras tratamos tu nombre, tus apellidos, tu nacionalidad, dirección de correo, contraseña (guardada solo como huella cifrada, nunca en claro), idioma preferido, fecha de registro y fecha del último acceso. Los necesitamos para que puedas iniciar sesión y para guardar tus proyectos. Cuando te registras te enviamos un correo para confirmar la dirección: si no la confirmas en 7 días, la cuenta y sus datos se borran. La nacionalidad solo la usamos en recuentos globales, para saber de qué países vienen los usuarios y mejorar el sitio para ellos, por ejemplo añadiendo idiomas. Puedes cambiarlos o eliminar la cuenta cuando quieras desde la página <a href="<?= e(url('/account')) ?>">Cuenta</a>: al eliminarla se borran también, de inmediato, todos tus proyectos.</p>
    <p><em>Base jurídica:</em> prestación del servicio que has solicitado (art. 6, apartado 1, letra b, del RGPD).</p>

    <h3>Proyectos</h3>
    <p>Los diagramas que guardas se conservan en el servidor. Los creados sin cuenta están vinculados a tu navegador mediante una cookie técnica y se borran automáticamente a los <?= e($legal['guestDays']) ?> días. Si activas el enlace para compartir, cualquiera que tenga el enlace puede ver el proyecto hasta que lo desactives o elimines el proyecto. Te pedimos que no incluyas en los diagramas datos personales de otras personas.</p>
    <p><em>Base jurídica:</em> prestación del servicio que has solicitado (art. 6, apartado 1, letra b, del RGPD).</p>

    <h3>Correos del servicio</h3>
    <p>Solo te escribimos cuando lo necesita la cuenta, por ejemplo para restablecer la contraseña. No enviamos boletines ni publicidad.</p>
    <p><em>Base jurídica:</em> prestación del servicio (art. 6, apartado 1, letra b, del RGPD).</p>

    <h3>Si nos escribes</h3>
    <p>Si contactas con el responsable por correo, tu dirección y tu mensaje se usan solo para responderte y se conservan el tiempo necesario para atender la solicitud.</p>
    <p><em>Base jurídica:</em> interés legítimo en responder a las solicitudes (art. 6, apartado 1, letra f, del RGPD) o, si escribes para ejercer tus derechos, la obligación legal de responderte (art. 6, apartado 1, letra c, del RGPD).</p>

    <h3 id="statistics">Estadísticas de visitas</h3>
    <p>Para entender cómo se usa el sitio recogemos estadísticas anónimas, calculadas por nuestro propio servidor, sin cookies y sin servicios externos. La dirección IP nunca se guarda. Para contar los visitantes de cada día usamos un código no reversible obtenido de la dirección IP, el navegador y un valor secreto que cambia cada día: el código no permite volver a la dirección, y al día siguiente el mismo visitante tiene un código distinto. Las páginas vistas por el mismo visitante sin pausas largas se agrupan en una visita.</p>
    <p>Por cada página vista registramos:</p>
    <ul>
        <li>la página, la fecha y la hora, el sitio y la página de procedencia y los posibles parámetros de campaña del enlace (<code>utm_source</code>, <code>utm_medium</code>, <code>utm_campaign</code>);</li>
        <li>navegador, sistema operativo y sus versiones, tipo de dispositivo y, si el navegador los comunica, marca y modelo del dispositivo, además de si la página se abrió dentro de una aplicación como Instagram o Facebook;</li>
        <li>idioma del navegador, idioma del sitio consultado y país. El país lo indica el proveedor de alojamiento o la red de distribución de contenidos cuando lo comunican; si no, se deduce de la zona horaria o del idioma del navegador. No buscamos las direcciones IP en bases de datos de geolocalización.</li>
        <li>lo que haces en el editor durante la visita, como copiar o descargar el código SQL, exportar una imagen, guardar, compartir o importar un proyecto, y si se ha creado una cuenta (no quién la ha creado); si has iniciado sesión, el número de tu cuenta, que solo sirve para contar cuántos usuarios registrados usan el sitio: en la lista de visitas el administrador solo ve que la visita es de un usuario registrado.</li>
    </ul>
    <p>Después de cargar la página, el navegador envía también la resolución de pantalla, el ancho de la ventana, la densidad de píxeles, la zona horaria, el tema claro u oscuro, si hay pantalla táctil, el tipo de conexión y el tiempo de carga; al salir de la página envía cuánto tiempo la has usado y hasta dónde te has desplazado. Si el navegador envía la señal «Do Not Track» o «Global Privacy Control», estos datos adicionales no se leen ni se envían.</p>
    <p>Para saber si un visitante ya ha venido, tu navegador guarda en su almacenamiento local (<code>ertosql_seen</code>) las fechas de la primera y la última visita, en cuántos días distintos has visitado el sitio y desde qué sitio llegaste la primera vez. No contiene ningún código identificativo. Con cada página el navegador solo nos indica si ya habías venido, tras cuántos días, cuántas veces y de dónde llegaste la primera vez, así que nuestro servidor no puede relacionar visitas hechas en días distintos. A los <?= e($legal['seenMonths']) ?> meses de la primera visita el navegador empieza de cero, y puedes borrar esta información cuando quieras desde la configuración del navegador. Con «Do Not Track» o «Global Privacy Control» no se guarda ni se envía.</p>
    <p>Las visitas de buscadores y otros programas automáticos se cuentan aparte: solo registramos cuántas solicitudes hace cada programa al día.</p>
    <p>El detalle de las visitas se conserva <?= e($legal['rawDays']) ?> días; después solo quedan los totales diarios (cuántas visitas, desde qué países, con qué navegadores…), sin códigos de visitante, que se borran a los <?= e($legal['statsYears']) ?> años. Las estadísticas no se comparten con nadie. Puedes excluir tus visitas en cualquier momento desde la <a href="<?= e(url('/cookies')) ?>#statistics">política de cookies</a>.</p>
    <p><em>Base jurídica:</em> interés legítimo en entender cómo se usa el sitio para mejorarlo (art. 6, apartado 1, letra f, del RGPD). Puedes oponerte en cualquier momento.</p>

    <h3>Registro de errores</h3>
    <p>El registro de errores de la aplicación puede contener, por ejemplo, la dirección de correo a la que no se pudo enviar un mensaje. Solo lo usamos para resolver problemas técnicos y se borra a los <?= e($legal['logDays']) ?> días.</p>
    <p><em>Base jurídica:</em> interés legítimo en el buen funcionamiento del servicio (art. 6, apartado 1, letra f, del RGPD).</p>

    <h2>¿Estás obligado a facilitar tus datos?</h2>
    <p>No. Puedes usar el editor sin cuenta. Nombre, apellidos, nacionalidad, correo y contraseña solo hacen falta para crear una cuenta: sin ellos no podemos crearla.</p>

    <h2>A quién se comunican los datos</h2>
    <p>Los datos no se venden ni se ceden a terceros con fines comerciales. Solo pueden acceder a ellos:</p>
    <ul>
        <li><?= $host ?> el sitio, la base de datos y el servicio de correo, como encargado del tratamiento (art. 28 del RGPD);</li>
        <li>las autoridades públicas, cuando la ley lo exige.</li>
    </ul>
    <p>Las páginas, las fuentes y los scripts se sirven desde nuestro servidor: no usamos redes publicitarias, botones de redes sociales ni herramientas de análisis de terceros.</p>

    <h2>Dónde se guardan los datos</h2>
    <?php if ($legal['region'] === 'eea'): ?>
        <p>Los servidores están <?= $legal['country'] !== '' ? 'en ' . e($legal['country']) . ', ' : '' ?>dentro del Espacio Económico Europeo (EEE): los datos no se transfieren fuera del EEE.</p>
    <?php elseif ($legal['region'] === 'outside'): ?>
        <p>Los servidores están <?= $legal['country'] !== '' ? 'en ' . e($legal['country']) . ', ' : '' ?>fuera del Espacio Económico Europeo. La transferencia se basa en las garantías de los artículos 44 a 49 del RGPD: una decisión de adecuación de la Comisión Europea o las cláusulas contractuales tipo aprobadas por la Comisión.</p>
    <?php else: ?>
        <p>Los datos se guardan en los servidores del proveedor de alojamiento<?= $legal['country'] !== '' ? ', en ' . e($legal['country']) : '' ?>.</p>
    <?php endif; ?>

    <h2>Durante cuánto tiempo</h2>
    <ul>
        <li>Cuenta y proyectos: hasta que elimines la cuenta.</li>
        <li>Proyectos creados sin cuenta: <?= e($legal['guestDays']) ?> días.</li>
        <li>Códigos para limitar los intentos repetidos: 24 horas como máximo.</li>
        <li>Enlaces para restablecer la contraseña: 1 hora.</li>
        <li>Sesión recordada («Recordarme en este dispositivo»): <?= e($legal['rememberDays']) ?> días.</li>
        <li>Detalle de las visitas: <?= e($legal['rawDays']) ?> días; totales diarios anónimos: <?= e($legal['statsYears']) ?> años; fechas de tus visitas en tu navegador: <?= e($legal['seenMonths']) ?> meses desde la primera visita.</li>
        <li>Registro de errores: <?= e($legal['logDays']) ?> días.</li>
        <li>Las copias de seguridad del proveedor de alojamiento se sobrescriben periódicamente, según sus propios plazos.</li>
    </ul>

    <h2>Cómo protegemos los datos</h2>
    <p>El sitio usa conexiones cifradas (HTTPS); las contraseñas se guardan solo como huella cifrada con un algoritmo específico; las cookies solo las puede leer nuestro servidor; el acceso al área de administración está restringido.</p>

    <h2>Tus derechos</h2>
    <p>En cualquier momento puedes solicitar el acceso a tus datos, su rectificación, supresión, la limitación del tratamiento y la portabilidad, y puedes oponerte al tratamiento basado en el interés legítimo (artículos 15 a 21 del RGPD).</p>
    <p>Muchas cosas puedes hacerlas tú mismo: cambiar tus datos o eliminar la cuenta en la página <a href="<?= e(url('/account')) ?>">Cuenta</a>, descargar tus proyectos en JSON desde el editor y excluir tus visitas de las estadísticas en la <a href="<?= e(url('/cookies')) ?>#statistics">política de cookies</a>. Para todo lo demás, escribe a la dirección de correo del responsable indicada arriba: respondemos en el plazo de un mes (art. 12 del RGPD).</p>
    <p>Si consideras que el tratamiento de tus datos infringe la normativa, puedes presentar una reclamación ante la autoridad italiana de protección de datos, el Garante per la protezione dei dati personali (<a href="https://www.garanteprivacy.it" rel="noopener">www.garanteprivacy.it</a>), o ante la autoridad de control del país de la UE en el que vives o trabajas.</p>

    <h2>Menores</h2>
    <p>Para crear una cuenta hay que tener al menos <?= e($legal['minAge']) ?> años. Quien sea más joven solo puede registrarse con la autorización de uno de sus padres o de su tutor legal.</p>

    <h2>Decisiones automatizadas</h2>
    <p>No tomamos decisiones basadas únicamente en tratamientos automatizados ni elaboramos perfiles (art. 22 del RGPD).</p>

    <h2>Cambios en esta política</h2>
    <p>Si esta política cambia, actualizamos la fecha de arriba; si los cambios son importantes, también los anunciamos en el sitio.</p>
</article>
