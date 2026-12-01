<?php
$guestDays = (string) config('guest_retention_days', 15);
$statsDays = (string) config('stats.retention_days', 1825);
$rawDays = (string) config('stats.raw_days', 7);
?>
<header class="page-head wrap">
    <h1>Política de privacidad</h1>
    <p>Qué datos recoge ERtoSQL.com y para qué.</p>
</header>
<article class="wrap prose">
    <p class="notice">Este texto es una plantilla: completa los datos del responsable del tratamiento (nombre o razón social, dirección, correo de contacto) antes de publicarlo.</p>

    <h2>Responsable del tratamiento</h2>
    <p>[Nombre o razón social], [dirección], correo: [dirección de correo].</p>

    <h2>Datos de la cuenta</h2>
    <p>Si te registras guardamos tu nombre, tu correo y tu contraseña (almacenada solo como hash irreversible). Los necesitamos para que puedas iniciar sesión y conservar tus proyectos. Puedes cambiarlos o eliminar la cuenta cuando quieras desde la página Cuenta; al eliminarla se borran también todos tus proyectos.</p>

    <h2>Proyectos</h2>
    <p>Los diagramas que guardas se almacenan en el servidor. Los proyectos creados sin cuenta están ligados a tu navegador mediante una cookie técnica y se eliminan automáticamente después de <?= e($guestDays) ?> días. Cualquiera que tenga el enlace para compartir un proyecto puede verlo.</p>

    <h2>Estadísticas de visitas</h2>
    <p>Para entender cómo se usa el sitio recogemos estadísticas anónimas. No usamos cookies para ello y nunca guardamos tu dirección IP. Cada visitante se reconoce solo durante el día en curso, mediante un código irreversible calculado a partir de la dirección IP, el navegador y un valor secreto que cambia cada día: a partir del código no se puede obtener la dirección IP.</p>
    <p>De cada página vista registramos:</p>
    <ul>
        <li>la página, la fecha y la hora, el sitio y la página de procedencia y los parámetros de campaña que lleve el enlace (<code>utm_source</code>, <code>utm_medium</code>, <code>utm_campaign</code>);</li>
        <li>navegador, sistema operativo y sus versiones, tipo de dispositivo y, si el navegador lo indica, marca y modelo del dispositivo, además de si la página se abrió dentro de una app como Instagram o Facebook;</li>
        <li>idioma del navegador, idioma del sitio consultado y país. El país lo aporta el proveedor de alojamiento o la CDN cuando lo facilita; si no, se deduce de la zona horaria o del idioma del navegador. No buscamos direcciones IP en bases de datos de geolocalización.</li>
    </ul>
    <p>Cuando la página termina de cargar, el navegador envía además la resolución de pantalla, el ancho de la ventana, la densidad de píxeles, la zona horaria, el tema claro u oscuro, si la pantalla es táctil, el tipo de conexión y el tiempo de carga. Al salir de la página envía cuánto tiempo la has usado y hasta dónde te has desplazado. Si tu navegador envía la señal «Do Not Track» o «Global Privacy Control», estos datos adicionales no se envían.</p>
    <p>Las visitas de buscadores y otros programas automáticos (bots) se cuentan aparte: solo contamos cuántas peticiones hace cada bot al día.</p>
    <p>Las estadísticas solo sirven para mejorar el sitio, no se comparten con terceros. El detalle de las visitas se guarda <?= e($rawDays) ?> días; después solo quedan los totales diarios (cuántas visitas, de qué países, con qué navegadores…), sin códigos de visitante, que se eliminan después de <?= e($statsDays) ?> días. La base jurídica es nuestro interés legítimo en saber cómo se usa el sitio.</p>

    <h2>Cookies</h2>
    <p>Solo usamos cookies técnicas, necesarias para que el sitio funcione:</p>
    <ul>
        <li><code>ertosql_sid</code>: sesión de navegación, se elimina al cerrar el navegador;</li>
        <li><code>ertosql_remember</code>: mantiene la sesión abierta si eliges «Recordarme» (60 días);</li>
        <li><code>ertosql_guest</code>: vincula a tu navegador los proyectos creados sin cuenta;</li>
        <li><code>ertosql_lang</code>: recuerda el idioma elegido.</li>
    </ul>
    <p>Las preferencias del editor (opciones de SQL, tamaño de los paneles, borrador sin guardar) se guardan solo en tu navegador.</p>

    <h2>Tus derechos</h2>
    <p>Puedes pedir al responsable el acceso a tus datos, su rectificación o supresión, la limitación del tratamiento u oponerte a él. También tienes derecho a presentar una reclamación ante la autoridad de protección de datos.</p>
</article>
