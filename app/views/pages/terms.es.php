<?php /** @var array $legal valores de legal_vars() */ ?>
<header class="page-head wrap">
    <h1>Condiciones de uso</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Estas condiciones regulan el uso de ERtoSQL.com (el «servicio»). Al usar el servicio las aceptas; si creas una cuenta, las aceptas expresamente al registrarte.</p>
    <p class="field-hint">Esta es una traducción del original italiano. Si las dos versiones no coinciden, prevalece la <a href="<?= e(url('/terms', [], 'it')) ?>">versión italiana</a>.</p>

    <h2>1. Quién presta el servicio</h2>
    <p>El servicio lo gestiona el responsable indicado en la <a href="<?= e(url('/privacy')) ?>#controller">política de privacidad</a>, donde también encontrarás cómo contactar con él.</p>

    <h2>2. El servicio</h2>
    <p>ERtoSQL.com permite dibujar diagramas entidad-relación y obtener el modelo relacional y el código SQL correspondientes. El servicio es gratuito. Podemos modificarlo, añadir o quitar funciones y suspenderlo por mantenimiento. Si decidimos cerrarlo, lo anunciaremos en el sitio con una antelación razonable para que puedas descargar tus proyectos.</p>

    <h2>3. Cuentas</h2>
    <ul>
        <li>Puedes usar el editor sin cuenta; la cuenta sirve para conservar los proyectos sin fecha de caducidad.</li>
        <li>Para registrarte debes tener al menos <?= e($legal['minAge']) ?> años, o la autorización de uno de tus padres o de tu tutor legal.</li>
        <li>Debes indicar una dirección de correo válida y proteger tu contraseña: eres responsable de lo que ocurra con tu cuenta.</li>
        <li>Puedes eliminar la cuenta en cualquier momento desde la página <a href="<?= e(url('/account')) ?>">Cuenta</a>.</li>
    </ul>

    <h2>4. Tus contenidos</h2>
    <ul>
        <li>Los diagramas que creas siguen siendo tuyos. Solo nos autorizas a guardarlos y mostrarlos en la medida necesaria para prestar el servicio, incluida su visualización mediante el enlace para compartir cuando lo activas.</li>
        <li>Eres responsable de lo que introduces. No se permiten contenidos ilícitos u ofensivos, contenidos que vulneren derechos de otras personas ni datos personales de terceros sin una base jurídica.</li>
        <li>Los proyectos creados sin cuenta se borran a los <?= e($legal['guestDays']) ?> días. Guarda una copia de los proyectos importantes en tu ordenador (menú Archivo, guardar en un archivo).</li>
    </ul>

    <h2>5. Uso correcto</h2>
    <p>No está permitido usar el servicio para actividades ilícitas, intentar acceder a cuentas o datos de otras personas, sobrecargar el servicio o eludir sus límites (también con programas automáticos) ni subir código malicioso. Si se incumplen estas condiciones, podemos retirar los contenidos y suspender o cerrar la cuenta, avisándote cuando sea posible.</p>

    <h2>6. Resultados y responsabilidad</h2>
    <p>El modelo relacional y el código SQL se generan automáticamente a partir de tu diagrama: son una herramienta de estudio y de trabajo y debes revisarlos antes de usarlos en una base de datos real. El servicio se ofrece tal cual, sin garantía de que esté siempre disponible o libre de errores. En la medida en que lo permita la ley, no respondemos de los daños derivados del uso del servicio o de sus resultados, salvo en casos de dolo o culpa grave. Quedan a salvo los derechos que la ley reconoce a los consumidores.</p>

    <h2>7. Cambios en las condiciones</h2>
    <p>Podemos actualizar estas condiciones; la fecha de arriba indica la última versión. Si los cambios son importantes, los anunciaremos en el sitio. Si no los aceptas, puedes dejar de usar el servicio y eliminar tu cuenta.</p>

    <h2>8. Ley aplicable y jurisdicción</h2>
    <p>Estas condiciones se rigen por la ley italiana. Si eres consumidor, las controversias corresponden al juez del lugar donde resides o tienes tu domicilio, si se encuentra en Italia, y siguen siendo aplicables las normas imperativas de protección de los consumidores del país en el que vives.</p>

    <h2>9. Contacto</h2>
    <p>Para preguntas sobre el servicio, escribe a la dirección de correo indicada en la <a href="<?= e(url('/privacy')) ?>#controller">política de privacidad</a>.</p>
</article>
