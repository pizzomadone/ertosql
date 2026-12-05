<?php /** @var array $legal valores de legal_vars() */ ?>
<header class="page-head wrap">
    <h1>Política de cookies</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Cookies são pequenos arquivos de texto que um site salva no navegador. Ferramentas parecidas são o armazenamento local do navegador (<code>localStorage</code>) e a leitura de informações do dispositivo. Esta página lista tudo o que o ERtoSQL.com usa, conforme o artigo 122 do Código italiano de proteção de dados pessoais (Decreto Legislativo 196/2003) e as diretrizes da autoridade italiana de proteção de dados sobre cookies e outras ferramentas de rastreamento de 10 de junho de 2021.</p>
    <p class="field-hint">Esta é uma tradução do original italiano. Se as duas versões forem diferentes, vale a <a href="<?= e(url('/cookies', [], 'it')) ?>">versão italiana</a>.</p>

    <h2>Em resumo</h2>
    <ul>
        <li>Usamos só cookies técnicos, necessários para o site funcionar.</li>
        <li>Não usamos cookies de criação de perfis, de publicidade ou de redes sociais, nem cookies de terceiros.</li>
        <li>As estatísticas de visitas não usam cookies nem serviços externos.</li>
    </ul>
    <p>A lei não exige consentimento para ferramentas técnicas: por isso o site não mostra um aviso de cookies.</p>

    <h2>Cookies técnicos</h2>
    <p>Todos são cookies próprios (só o ERtoSQL.com os cria e lê), os scripts das páginas não têm acesso a eles e, quando o site usa HTTPS, só trafegam por conexões criptografadas.</p>
    <div class="table-scroll">
        <table>
            <thead><tr><th>Nome</th><th>Para que serve</th><th>Duração</th></tr></thead>
            <tbody>
                <tr><td><code>ertosql_sid</code></td><td>Mantém a sessão de navegação e protege os formulários contra envios fraudulentos.</td><td>Até você fechar o navegador</td></tr>
                <tr><td><code>ertosql_remember</code></td><td>Mantém você conectado se escolher “Manter conectado neste dispositivo”.</td><td><?= e($legal['rememberDays']) ?> dias</td></tr>
                <tr><td><code>ertosql_guest</code></td><td>Liga ao seu navegador os projetos criados sem conta.</td><td><?= e($legal['guestCookieDays']) ?> dias</td></tr>
                <tr><td><code>ertosql_lang</code></td><td>Lembra o idioma escolhido no menu.</td><td>1 ano</td></tr>
                <tr><td><code>ertosql_nostats</code></td><td>Lembra que você pediu para não contar as suas visitas nas estatísticas. Só é criado se você pedir.</td><td>1 ano</td></tr>
            </tbody>
        </table>
    </div>

    <h2>Armazenamento local do navegador</h2>
    <p>Algumas preferências do editor ficam só no seu navegador e nunca são enviadas ao servidor:</p>
    <ul>
        <li><code>ertosql_draft</code>: o rascunho do diagrama ainda não salvo, para não perdê-lo se você fechar a página;</li>
        <li><code>ertosql_sql_options</code>: as opções escolhidas para o código SQL;</li>
        <li><code>ertosql_snap</code>: o encaixe na grade;</li>
        <li><code>ertosql_export_format</code>: se no painel de resultados você escolheu Mermaid ou DBML;</li>
        <li><code>ertosql_import</code> (armazenamento de sessão, <code>sessionStorage</code>): o SQL que você cola na página “De SQL para diagrama ER”, passado ao editor e apagado assim que o editor o lê;</li>
        <li><code>ertosql_panel_hidden</code>: se você fechou o painel de propriedades no computador;</li>
        <li><code>ertosql_sheet_h</code>: altura do painel que sobe da parte de baixo no celular;</li>
        <li><code>ertosql_output_h</code> e <code>ertosql_output_collapsed</code>: altura e estado do painel de resultados.</li>
    </ul>
    <p>Eles ficam até você apagá-los no navegador; o rascunho também é apagado quando você salva o projeto ou limpa a folha.</p>

    <h2 id="statistics">Estatísticas de visitas</h2>
    <p>As estatísticas são calculadas pelo nosso próprio servidor, sem cookies e sem serviços de terceiros. Para contar os visitantes do dia, o servidor gera um código não reversível a partir do endereço IP, do navegador e de um valor secreto que muda todo dia; o endereço IP não é salvo. Depois que a página carrega, um script do site lê algumas informações do dispositivo (tamanho da tela e da janela, densidade de pixels, fuso horário, tema claro ou escuro, tela sensível ao toque, tipo de conexão e tempo de carregamento e, se o navegador as fornecer, versão do sistema operacional e modelo do dispositivo) e, quando você sai da página, o tempo de uso e a rolagem.</p>
    <p>Para reconhecer as visitas de quem volta, o mesmo script guarda no armazenamento local do navegador (<code>ertosql_seen</code>) só as datas da primeira e da última visita, em quantos dias você visitou o site e o site de onde você chegou na primeira vez, e com cada página envia se você já veio, depois de quantos dias e quantas vezes. Não contém nenhum código de identificação e dura <?= e($legal['seenMonths']) ?> meses a partir da primeira visita.</p>
    <p>Essas ferramentas cumprem as condições com que as diretrizes da autoridade italiana as equiparam às técnicas: só nós as usamos, servem apenas para gerar estatísticas agregadas deste site, não guardam o endereço IP e não são cruzadas com outras informações nem compartilhadas com terceiros. Se o navegador enviar o sinal “Do Not Track” ou “Global Privacy Control”, as informações do dispositivo não são lidas.</p>
    <p>Mesmo assim, você pode excluir as suas visitas por este navegador:</p>
    <?php include __DIR__ . '/_stats_optout.php'; ?>

    <h2>Como gerenciar os cookies</h2>
    <p>Você pode ver e apagar cookies e armazenamento local nas configurações do navegador, normalmente na seção de privacidade ou de dados dos sites. Se você bloquear os cookies técnicos do ERtoSQL.com, o login e o salvamento de projetos sem conta não funcionam.</p>

    <h2>Mais informações</h2>
    <p>Quem é o responsável pelo tratamento, como tratamos os dados pessoais e quais são os seus direitos está explicado na <a href="<?= e(url('/privacy')) ?>">política de privacidade</a>.</p>
</article>
