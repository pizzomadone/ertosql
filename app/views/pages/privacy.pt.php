<?php
/** @var array $legal valores de legal_vars() */
$host = $legal['hosting'] !== '' ? '<strong>' . e($legal['hosting']) . '</strong>, o provedor de hospedagem que hospeda' : 'o provedor de hospedagem que hospeda';
?>
<header class="page-head wrap">
    <h1>Política de privacidade</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Esta política explica quais dados pessoais o ERtoSQL.com trata, para quê, por quanto tempo e como você pode exercer os seus direitos, conforme os artigos 13 e 14 do Regulamento (UE) 2016/679 (“RGPD”) e o Código italiano de proteção de dados pessoais (Decreto Legislativo 196/2003). Os cookies e ferramentas parecidas são descritos na <a href="<?= e(url('/cookies')) ?>">política de cookies</a>.</p>
    <p class="field-hint">Esta é uma tradução do original italiano. Se as duas versões forem diferentes, vale a <a href="<?= e(url('/privacy', [], 'it')) ?>">versão italiana</a>.</p>

    <h2>Responsável pelo tratamento</h2>
    <p>O responsável pelo tratamento é a pessoa que administra o ERtoSQL.com. Não foi nomeado um encarregado da proteção de dados (DPO), porque a lei não exige um para este site.</p>
    <?php include __DIR__ . '/_legal_contact.php'; ?>

    <h2>Quais dados tratamos e para quê</h2>

    <h3>Navegação e segurança</h3>
    <p>Quando você abre uma página, o navegador envia ao servidor algumas informações técnicas: endereço IP, data e hora, página pedida, site de origem, tipo e versão do navegador e do sistema operacional. Elas servem para mostrar as páginas e proteger o site contra abusos.</p>
    <ul>
        <li>O software do site não guarda o endereço IP. Ele o usa só por um instante para limitar tentativas repetidas (por exemplo de login, cadastro ou redefinição de senha): nesses casos salva um código não reversível derivado do endereço, apagado em até 24 horas.</li>
        <li>O provedor de hospedagem pode registrar as solicitações nos logs do servidor por motivos de segurança e os guarda por um período limitado, segundo as suas próprias regras.</li>
    </ul>
    <p><em>Base legal:</em> interesse legítimo em fazer o site funcionar e protegê-lo (art. 6.º, n.º 1, alínea f, do RGPD).</p>

    <h3>Conta</h3>
    <p>Se você se cadastrar, tratamos nome, sobrenome, nacionalidade, e-mail, senha (guardada só como hash criptografado, nunca em texto aberto), idioma preferido, data de cadastro e data do último acesso. Eles servem para você entrar e para guardar os seus projetos. Quando você se cadastra, enviamos um e-mail para confirmar o endereço: se você não o confirmar em 7 dias, a conta e seus dados são apagados. A nacionalidade só é usada em contagens gerais, para saber de quais países vêm os usuários e melhorar o site para eles, por exemplo adicionando idiomas. Você pode alterá-los ou excluir a conta quando quiser na página <a href="<?= e(url('/account')) ?>">Conta</a>: a exclusão apaga na hora também todos os seus projetos.</p>
    <p><em>Base legal:</em> execução do serviço que você pediu (art. 6.º, n.º 1, alínea b, do RGPD).</p>

    <h3>Projetos</h3>
    <p>Os diagramas que você salva ficam no servidor. Os criados sem conta são ligados ao seu navegador por um cookie técnico e apagados automaticamente depois de <?= e($legal['guestDays']) ?> dias. Se você ativar o link de compartilhamento, quem tiver o link pode ver o projeto até você desativar o link ou excluir o projeto. Pedimos que não coloque nos diagramas dados pessoais de outras pessoas.</p>
    <p><em>Base legal:</em> execução do serviço que você pediu (art. 6.º, n.º 1, alínea b, do RGPD).</p>

    <h3>E-mails do serviço</h3>
    <p>Só escrevemos quando a conta precisa, por exemplo para redefinir a senha. Não enviamos newsletters nem publicidade.</p>
    <p><em>Base legal:</em> execução do serviço (art. 6.º, n.º 1, alínea b, do RGPD).</p>

    <h3>Se você nos escrever</h3>
    <p>Se você entrar em contato com o responsável por e-mail, o seu endereço e a sua mensagem são usados só para responder e guardados pelo tempo necessário para tratar o pedido.</p>
    <p><em>Base legal:</em> interesse legítimo em responder aos pedidos (art. 6.º, n.º 1, alínea f, do RGPD) ou, se você escrever para exercer os seus direitos, a obrigação legal de responder (art. 6.º, n.º 1, alínea c, do RGPD).</p>

    <h3 id="statistics">Estatísticas de visitas</h3>
    <p>Para entender como o site é usado, coletamos estatísticas anônimas, calculadas pelo nosso próprio servidor, sem cookies e sem serviços externos. O endereço IP nunca é salvo. Para contar os visitantes do dia usamos um código não reversível derivado do endereço IP, do navegador e de um valor secreto que muda todo dia: o código não permite voltar ao endereço, e no dia seguinte o mesmo visitante tem outro código. As páginas vistas pelo mesmo visitante sem pausas longas são agrupadas em uma visita.</p>
    <p>Para cada página vista registramos:</p>
    <ul>
        <li>a página, a data e a hora, o site e a página de origem e eventuais parâmetros de campanha do link (<code>utm_source</code>, <code>utm_medium</code>, <code>utm_campaign</code>);</li>
        <li>navegador, sistema operacional e suas versões, tipo de dispositivo e, se o navegador informar, marca e modelo do dispositivo, além de se a página foi aberta dentro de um app como Instagram ou Facebook;</li>
        <li>idioma do navegador, idioma do site visitado e país. O país vem do provedor de hospedagem ou da rede de distribuição de conteúdo quando eles o informam; senão, é deduzido do fuso horário ou do idioma do navegador. Não consultamos endereços IP em bases de geolocalização.</li>
        <li>o que você faz no editor durante a visita, como copiar ou baixar o código SQL, exportar uma imagem, salvar, compartilhar ou importar um projeto, e se uma conta foi criada (não por quem); se você estiver conectado, o número da sua conta, usado só para contar quantos usuários cadastrados usam o site: na lista de visitas o administrador vê apenas que a visita é de um usuário cadastrado.</li>
    </ul>
    <p>Depois que a página carrega, o navegador também envia resolução da tela, largura da janela, densidade de pixels, fuso horário, tema claro ou escuro, presença de tela sensível ao toque, tipo de conexão e tempo de carregamento; quando você sai da página, envia quanto tempo a usou e até onde rolou. Se o navegador enviar o sinal “Do Not Track” ou “Global Privacy Control”, essas informações extras não são lidas nem enviadas.</p>
    <p>Para saber se um visitante já veio antes, o seu navegador guarda no armazenamento local (<code>ertosql_seen</code>) as datas da primeira e da última visita, em quantos dias diferentes você visitou o site e de qual site você chegou na primeira vez. Não há nenhum código de identificação. Com cada página o navegador nos informa apenas se você já veio, depois de quantos dias, quantas vezes e de onde chegou na primeira vez: o nosso servidor não consegue ligar visitas feitas em dias diferentes. <?= e($legal['seenMonths']) ?> meses depois da primeira visita o navegador recomeça do zero, e você pode apagar essas informações quando quiser nas configurações do navegador. Com “Do Not Track” ou “Global Privacy Control” elas não são salvas nem enviadas.</p>
    <p>As visitas de buscadores e outros programas automáticos são contadas à parte: registramos só quantas solicitações cada programa faz por dia.</p>
    <p>O detalhe das visitas fica guardado por <?= e($legal['rawDays']) ?> dias; depois restam só os totais diários (quantas visitas, de quais países, com quais navegadores…), sem códigos de visitante, apagados depois de <?= e($legal['statsYears']) ?> anos. As estatísticas não são compartilhadas com ninguém. Você pode excluir as suas visitas a qualquer momento na <a href="<?= e(url('/cookies')) ?>#statistics">política de cookies</a>.</p>
    <p><em>Base legal:</em> interesse legítimo em entender como o site é usado para melhorá-lo (art. 6.º, n.º 1, alínea f, do RGPD). Você pode se opor a qualquer momento.</p>

    <h3>Registro de erros</h3>
    <p>O registro de erros da aplicação pode conter, por exemplo, o e-mail para o qual não foi possível enviar uma mensagem. Ele é usado só para resolver problemas técnicos e é apagado depois de <?= e($legal['logDays']) ?> dias.</p>
    <p><em>Base legal:</em> interesse legítimo no bom funcionamento do serviço (art. 6.º, n.º 1, alínea f, do RGPD).</p>

    <h2>Você é obrigado a fornecer os dados?</h2>
    <p>Não. Você pode usar o editor sem conta. Nome, sobrenome, nacionalidade, e-mail e senha só são necessários para criar uma conta: sem eles não é possível criá-la.</p>

    <h2>Com quem os dados são compartilhados</h2>
    <p>Os dados não são vendidos nem cedidos a terceiros para fins comerciais. Só podem acessá-los:</p>
    <ul>
        <li><?= $host ?> o site, o banco de dados e o serviço de e-mail, como subcontratante (art. 28.º do RGPD);</li>
        <li>as autoridades públicas, quando a lei exigir.</li>
    </ul>
    <p>Páginas, fontes e scripts são servidos pelo nosso próprio servidor: não usamos redes de publicidade, botões de redes sociais nem ferramentas de análise de terceiros.</p>

    <h2>Onde os dados ficam guardados</h2>
    <?php if ($legal['region'] === 'eea'): ?>
        <p>Os servidores ficam no Espaço Econômico Europeu (EEE)<?= $legal['country'] !== '' ? ', país: ' . e($legal['country']) : '' ?>. Os dados não são transferidos para fora do EEE.</p>
    <?php elseif ($legal['region'] === 'outside'): ?>
        <p>Os servidores ficam fora do Espaço Econômico Europeu<?= $legal['country'] !== '' ? ', país: ' . e($legal['country']) : '' ?>. A transferência se apoia nas garantias dos artigos 44.º a 49.º do RGPD: uma decisão de adequação da Comissão Europeia ou as cláusulas contratuais-tipo aprovadas pela Comissão.</p>
    <?php else: ?>
        <p>Os dados ficam nos servidores do provedor de hospedagem<?= $legal['country'] !== '' ? ' (país: ' . e($legal['country']) . ')' : '' ?>.</p>
    <?php endif; ?>

    <h2>Por quanto tempo</h2>
    <ul>
        <li>Conta e projetos: até você excluir a conta.</li>
        <li>Projetos criados sem conta: <?= e($legal['guestDays']) ?> dias.</li>
        <li>Códigos para limitar tentativas repetidas: no máximo 24 horas.</li>
        <li>Links para redefinir a senha: 1 hora.</li>
        <li>Acesso lembrado (“Manter conectado neste dispositivo”): <?= e($legal['rememberDays']) ?> dias.</li>
        <li>Detalhe das visitas: <?= e($legal['rawDays']) ?> dias; totais diários anônimos: <?= e($legal['statsYears']) ?> anos; datas das suas visitas no seu navegador: <?= e($legal['seenMonths']) ?> meses a partir da primeira visita.</li>
        <li>Registro de erros: <?= e($legal['logDays']) ?> dias.</li>
        <li>As cópias de segurança do provedor de hospedagem são sobrescritas periodicamente, nos prazos dele.</li>
    </ul>

    <h2>Como protegemos os dados</h2>
    <p>O site usa conexões criptografadas (HTTPS); as senhas são guardadas só como hash gerado por um algoritmo próprio para isso; os cookies só podem ser lidos pelo nosso servidor; o acesso à área de administração é restrito.</p>

    <h2>Os seus direitos</h2>
    <p>A qualquer momento você pode pedir acesso aos seus dados, correção, exclusão, limitação do tratamento e portabilidade, e pode se opor ao tratamento baseado no interesse legítimo (artigos 15.º a 21.º do RGPD).</p>
    <p>Muita coisa você mesmo pode fazer: alterar os dados ou excluir a conta na página <a href="<?= e(url('/account')) ?>">Conta</a>, baixar os projetos em JSON pelo editor e excluir as suas visitas das estatísticas na <a href="<?= e(url('/cookies')) ?>#statistics">política de cookies</a>. Para o resto, escreva para o e-mail do responsável indicado acima: respondemos em até um mês (art. 12.º do RGPD).</p>
    <p>Se você achar que o tratamento dos seus dados viola a lei, pode apresentar uma reclamação à autoridade italiana de proteção de dados, o Garante per la protezione dei dati personali (<a href="https://www.garanteprivacy.it" rel="noopener">www.garanteprivacy.it</a>), ou à autoridade de controle do país da UE onde você mora ou trabalha.</p>

    <h2>Menores</h2>
    <p>Para criar uma conta é preciso ter pelo menos <?= e($legal['minAge']) ?> anos. Quem for mais novo só pode se cadastrar com a autorização de um dos pais ou do responsável legal.</p>

    <h2>Decisões automatizadas</h2>
    <p>Não tomamos decisões baseadas só em tratamento automatizado e não fazemos criação de perfis (art. 22.º do RGPD).</p>

    <h2>Mudanças nesta política</h2>
    <p>Se esta política mudar, atualizamos a data no topo; se as mudanças forem importantes, também avisamos no site.</p>
</article>
