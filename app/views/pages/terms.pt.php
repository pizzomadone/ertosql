<?php /** @var array $legal valores de legal_vars() */ ?>
<header class="page-head wrap">
    <h1>Termos de uso</h1>
    <p class="legal-meta"><?= e(t('legal.updated', ['date' => $legal['updated']])) ?></p>
</header>
<article class="wrap prose">
    <p>Estes termos regulam o uso do ERtoSQL.com (o “serviço”). Ao usar o serviço você os aceita; se criar uma conta, você os aceita expressamente no cadastro.</p>
    <p class="field-hint">Esta é uma tradução do original italiano. Se as duas versões forem diferentes, vale a <a href="<?= e(url('/terms', [], 'it')) ?>">versão italiana</a>.</p>

    <h2>1. Quem fornece o serviço</h2>
    <p>O serviço é administrado pelo responsável indicado na <a href="<?= e(url('/privacy')) ?>#controller">política de privacidade</a>, onde você também encontra como entrar em contato.</p>

    <h2>2. O serviço</h2>
    <p>O ERtoSQL.com permite desenhar diagramas entidade-relacionamento e obter o modelo relacional e o código SQL correspondentes. O serviço é gratuito. Podemos alterá-lo, incluir ou remover funções e suspendê-lo para manutenção. Se decidirmos encerrá-lo, vamos avisar no site com antecedência razoável, para você poder baixar os seus projetos.</p>

    <h2>3. Contas</h2>
    <ul>
        <li>Você pode usar o editor sem conta; a conta serve para guardar os projetos sem prazo de validade.</li>
        <li>Para se cadastrar você precisa ter pelo menos <?= e($legal['minAge']) ?> anos, ou a autorização de um dos pais ou do responsável legal.</li>
        <li>Você precisa informar um e-mail válido e guardar a sua senha: você é responsável pelo que acontece com a sua conta.</li>
        <li>Você pode excluir a conta a qualquer momento na página <a href="<?= e(url('/account')) ?>">Conta</a>.</li>
    </ul>

    <h2>4. Os seus conteúdos</h2>
    <ul>
        <li>Os diagramas que você cria continuam sendo seus. Você só nos autoriza a guardá-los e mostrá-los na medida necessária para prestar o serviço, inclusive pelo link de compartilhamento quando você o ativa.</li>
        <li>Você é responsável pelo que inclui. Não são permitidos conteúdos ilícitos ou ofensivos, conteúdos que violem direitos de outras pessoas nem dados pessoais de terceiros sem base legal.</li>
        <li>Os projetos criados sem conta são apagados depois de <?= e($legal['guestDays']) ?> dias. Guarde uma cópia dos projetos importantes no seu computador (menu Arquivo, salvar em arquivo).</li>
    </ul>

    <h2>5. Uso correto</h2>
    <p>Não é permitido usar o serviço para atividades ilícitas, tentar acessar contas ou dados de outras pessoas, sobrecarregar o serviço ou contornar os seus limites (inclusive com programas automáticos) nem enviar código malicioso. Em caso de violação, podemos remover os conteúdos e suspender ou encerrar a conta, avisando você quando for possível.</p>

    <h2>6. Resultados e responsabilidade</h2>
    <p>O modelo relacional e o código SQL são gerados automaticamente a partir do seu diagrama: são uma ferramenta de estudo e de trabalho e precisam ser conferidos antes do uso em um banco de dados real. O serviço é oferecido como está, sem garantia de que esteja sempre disponível ou livre de erros. Nos limites permitidos pela lei, não respondemos por danos decorrentes do uso do serviço ou dos seus resultados, salvo nos casos de dolo ou culpa grave. Os direitos que a lei garante aos consumidores não são afetados.</p>

    <h2>7. Mudanças nos termos</h2>
    <p>Podemos atualizar estes termos; a data no topo indica a última versão. Se as mudanças forem importantes, avisaremos no site. Se você não as aceitar, pode deixar de usar o serviço e excluir a sua conta.</p>

    <h2>8. Lei aplicável e foro</h2>
    <p>Estes termos são regidos pela lei italiana. Se você for consumidor, as disputas cabem ao juiz do lugar onde você mora ou tem domicílio, se for na Itália, e continuam valendo as normas obrigatórias de proteção ao consumidor do país onde você vive.</p>

    <h2>9. Contato</h2>
    <p>Para dúvidas sobre o serviço, escreva para o e-mail indicado na <a href="<?= e(url('/privacy')) ?>#controller">política de privacidade</a>.</p>
</article>
