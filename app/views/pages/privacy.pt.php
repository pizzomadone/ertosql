<?php
$guestDays = (string) config('guest_retention_days', 15);
$statsDays = (string) config('stats.retention_days', 1825);
$rawDays = (string) config('stats.raw_days', 7);
?>
<header class="page-head wrap">
    <h1>Política de privacidade</h1>
    <p>Quais dados o ERtoSQL.com coleta e para quê.</p>
</header>
<article class="wrap prose">
    <p class="notice">Este texto é um modelo: preencha os dados do controlador (nome ou razão social, endereço, e-mail de contato) antes de publicar.</p>

    <h2>Controlador dos dados</h2>
    <p>[Nome ou razão social], [endereço], e-mail: [endereço de e-mail].</p>

    <h2>Dados da conta</h2>
    <p>Se você se cadastrar, guardamos nome, e-mail e senha (armazenada só como hash irreversível). Eles servem para você entrar na conta e manter seus projetos. Você pode alterá-los ou excluir a conta quando quiser na página Conta; a exclusão apaga também todos os projetos.</p>

    <h2>Projetos</h2>
    <p>Os diagramas que você salva ficam no servidor. Projetos criados sem conta são ligados ao seu navegador por um cookie técnico e excluídos automaticamente depois de <?= e($guestDays) ?> dias. Qualquer pessoa com o link de compartilhamento de um projeto pode vê-lo.</p>

    <h2>Estatísticas de visitas</h2>
    <p>Para entender como o site é usado, coletamos estatísticas anônimas. Não usamos cookies para isso e nunca guardamos seu endereço IP. Cada visitante é reconhecido só durante o dia, por um código irreversível calculado a partir do endereço IP, do navegador e de um valor secreto que muda todo dia: não é possível chegar ao endereço IP a partir desse código.</p>
    <p>Para cada página vista registramos:</p>
    <ul>
        <li>a página, a data e a hora, o site e a página de origem e os parâmetros de campanha que estiverem no link (<code>utm_source</code>, <code>utm_medium</code>, <code>utm_campaign</code>);</li>
        <li>navegador, sistema operacional e suas versões, tipo de dispositivo e, se o navegador informar, marca e modelo do aparelho, além de a página ter sido aberta dentro de um app como Instagram ou Facebook;</li>
        <li>idioma do navegador, idioma do site consultado e país. O país vem do provedor de hospedagem ou da CDN quando eles informam; senão, é deduzido do fuso horário ou do idioma do navegador. Não consultamos endereços IP em bases de geolocalização.</li>
    </ul>
    <p>Depois que a página carrega, o navegador envia também a resolução da tela, a largura da janela, a densidade de pixels, o fuso horário, o tema claro ou escuro, se a tela é sensível ao toque, o tipo de conexão e o tempo de carregamento. Quando você sai da página, ele envia por quanto tempo ela foi usada e até onde você rolou. Se o seu navegador enviar o sinal “Do Not Track” ou “Global Privacy Control”, esses dados extras não são enviados.</p>
    <p>Visitas de buscadores e outros programas automáticos (bots) são contadas à parte: contamos só quantas requisições cada bot faz por dia.</p>
    <p>As estatísticas servem apenas para melhorar o site, não são compartilhadas com terceiros. O detalhe das visitas fica guardado por <?= e($rawDays) ?> dias; depois restam só totais diários (quantas visitas, de quais países, com quais navegadores…), sem códigos de visitante, apagados depois de <?= e($statsDays) ?> dias. A base legal é o nosso legítimo interesse em saber como o site é usado.</p>

    <h2>Cookies</h2>
    <p>Usamos apenas cookies técnicos, necessários para o site funcionar:</p>
    <ul>
        <li><code>ertosql_sid</code>: sessão de navegação, apagado quando você fecha o navegador;</li>
        <li><code>ertosql_remember</code>: mantém você conectado se escolher “Manter conectado” (60 dias);</li>
        <li><code>ertosql_guest</code>: liga ao seu navegador os projetos criados sem conta;</li>
        <li><code>ertosql_lang</code>: lembra o idioma escolhido.</li>
    </ul>
    <p>As preferências do editor (opções de SQL, tamanho dos painéis, rascunho não salvo) ficam só no seu navegador.</p>

    <h2>Seus direitos</h2>
    <p>Você pode pedir ao controlador acesso aos seus dados, correção, exclusão, limitação do tratamento ou se opor a ele. Também pode apresentar reclamação à autoridade de proteção de dados (no Brasil, a ANPD).</p>
</article>
