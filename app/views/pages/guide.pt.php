<?php
include __DIR__ . '/_guide_figures.php';
$names = [
    'city' => 'Cidade', 'city_key' => 'IdCidade', 'city_name' => 'Nome',
    'museum' => 'Museu', 'museum_key' => 'IdMuseu', 'museum_name' => 'Denominação', 'rel' => 'Abrigar',
];
$hnames = ['person' => 'Pessoa', 'person_key' => 'IdPessoa', 'name' => 'Nome', 'student' => 'Estudante', 'student_no' => 'Matricula', 'professor' => 'Professor', 'office' => 'Sala'];
$days = (string) config('guest_retention_days', 15);
?>
<header class="page-head wrap">
    <h1>Do modelo ER ao modelo relacional e ao SQL</h1>
    <p>Como desenhar um modelo ER no editor e quais regras a conversão usa para chegar ao modelo relacional e ao código SQL.</p>
</header>

<div class="wrap guide-layout">
    <nav class="toc" aria-label="Índice do guia">
        <ol>
            <li><a href="#notacoes">As três notações</a></li>
            <li><a href="#desenhar">Desenhar</a></li>
            <li><a href="#cardinalidade">Cardinalidades</a></li>
            <li><a href="#atributos">Atributos</a></li>
            <li><a href="#atributos-relacionamento">Atributos de relacionamento</a></li>
            <li><a href="#recursivos">Relacionamentos recursivos</a></li>
            <li><a href="#fracas">Identificador externo</a></li>
            <li><a href="#hierarquias">Hierarquias</a></li>
            <li><a href="#conversao">Regras de conversão</a></li>
            <li><a href="#salvar">Salvar e compartilhar</a></li>
        </ol>
    </nav>

    <article class="prose">
        <h2 id="notacoes">As três notações</h2>
        <p>Ao começar um projeto, você escolhe como o diagrama é desenhado. Dá para trocar a qualquer momento na barra de cima: o modelo continua o mesmo, só muda o desenho.</p>

        <h3>Notação de quadros</h3>
        <p>É a que aparece em muitos livros didáticos do ensino médio. Cada entidade é um quadro com o nome em cima e a lista de atributos embaixo; o identificador é marcado com <code>{PK}</code>.</p>
        <?= $fig($cityMuseum('box', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1']), 'Cidade e Museu na notação de quadros.') ?>
        <ul>
            <li>Uma <strong>linha contínua</strong> junto a uma entidade indica participação obrigatória (“cada museu <em>deve</em>…”).</li>
            <li>Uma <strong>linha tracejada</strong> indica participação opcional (“cada cidade <em>pode</em>…”).</li>
            <li><strong>1</strong> e <strong>N</strong> perto das entidades e o <strong>pé de galinha</strong> do lado N mostram o tipo de relacionamento.</li>
            <li>O pequeno <strong>triângulo</strong> ao lado do nome indica o sentido de leitura: “Cidade abriga Museu”.</li>
        </ul>

        <h3>Notação de Chen com losangos</h3>
        <p>É a notação usada nos cursos de graduação: entidades como retângulos, relacionamentos como losangos e atributos como elipses. O identificador fica sublinhado. Ao lado de cada entidade aparece o par <strong>(mín,máx)</strong>: quantas vezes cada instância dessa entidade participa do relacionamento.</p>
        <?= $fig($cityMuseum('chen', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1']), 'O mesmo modelo com losangos e elipses: (0,N) para Cidade, (1,1) para Museu.') ?>
        <p>Nas configurações do projeto você pode mostrar as cardinalidades na forma simples 1 e N.</p>

        <h3>Tabelas com pé de galinha</h3>
        <p>É o visual de ferramentas de modelagem como Visual Paradigm, MySQL Workbench ou brModelo. Cada entidade é desenhada como uma tabela: um cabeçalho colorido e uma linha por coluna, com o tipo de dado. Você continua desenhando o modelo conceitual, mas já enxerga as tabelas que saem dele enquanto trabalha.</p>
        <?= $fig($cityMuseum('crow', $names, ['min' => 0, 'max' => 'N'], ['min' => 1, 'max' => '1'], ['showTypes' => true]), 'Cidade e Museu como tabelas: a chave estrangeira IdCidade aparece sozinha em Museu.') ?>
        <ul>
            <li>O ícone de <strong>chave</strong> marca a chave primária; o ícone com <strong>seta</strong> e o itálico marcam uma chave estrangeira.</li>
            <li>O <strong>N</strong> à direita indica que a coluna aceita valores nulos.</li>
            <li>Nas pontas das linhas, o <strong>traço</strong> significa “um”, o <strong>pé de galinha</strong> “muitos” e o <strong>círculo</strong> que a ligação é opcional.</li>
            <li>As linhas são <strong>tracejadas</strong> nos relacionamentos comuns e <strong>contínuas</strong> nos que servem de <a href="#fracas">identificador externo</a>.</li>
        </ul>
        <p>Chaves estrangeiras não se adicionam à mão: elas nascem dos relacionamentos que você desenha. Um relacionamento muitos para muitos mostra sozinho a tabela associativa, com uma chave para cada lado.</p>
        <?= $fig($categoryFilm(['category' => 'Categoria', 'category_key' => 'IdCategoria', 'category_name' => 'Nome', 'film' => 'Filme', 'film_key' => 'IdFilme', 'title' => 'Título', 'year' => 'AnoLançamento', 'rel' => 'Classificar']), 'Relacionamento N:N entre Categoria e Filme: a tabela associativa Classificar aparece em cinza.') ?>
        <p>Ao selecionar uma entidade, você pode mudar a cor do cabeçalho. A opção “Mostrar os nomes dos relacionamentos nas linhas” esconde ou mostra os nomes, que essas ferramentas costumam omitir.</p>

        <h2 id="desenhar">Desenhar</h2>
        <table>
            <thead><tr><th>Ferramenta</th><th>Tecla</th><th>Como usar</th></tr></thead>
            <tbody>
                <tr><td>Selecionar</td><td><kbd>V</kbd></td><td>Clique para selecionar, arraste para mover. Shift + arrastar na folha seleciona vários elementos.</td></tr>
                <tr><td>Entidade</td><td><kbd>E</kbd></td><td>Clique na folha. Um clique duplo num espaço vazio também cria uma entidade.</td></tr>
                <tr><td>Relacionamento</td><td><kbd>A</kbd></td><td>Clique na primeira entidade e depois na segunda. Dois cliques na mesma entidade criam um relacionamento recursivo.</td></tr>
                <tr><td>Atributo</td><td><kbd>T</kbd></td><td>Clique numa entidade ou num relacionamento. O primeiro atributo de uma entidade vira a chave.</td></tr>
                <tr><td>Comentário</td><td><kbd>C</kbd></td><td>Clique num elemento para ligar o comentário a ele, ou na folha para um comentário livre.</td></tr>
            </tbody>
        </table>
        <p>Clique duas vezes num elemento (ou aperte <kbd>Enter</kbd> depois de selecioná-lo) para renomeá-lo direto na folha. Enquanto digita o nome de um atributo, <kbd>Tab</kbd> passa para o próximo e cria um novo no fim da lista.</p>
        <p>Para se mover pela folha, arraste um espaço vazio ou use a roda do mouse; com <kbd>Ctrl</kbd> + roda você muda o zoom. <kbd>F</kbd> ajusta a visão ao diagrama e <kbd>Ctrl</kbd>+<kbd>Z</kbd> desfaz.</p>
        <p>Arrastar o nome de um relacionamento dobra a linha: ajuda quando duas entidades não estão alinhadas ou quando há vários relacionamentos entre as mesmas entidades. No painel do relacionamento, “Voltar ao centro” deixa a linha reta de novo.</p>

        <h2 id="cardinalidade">Cardinalidades e leitura do modelo</h2>
        <p>No painel de um relacionamento, as cardinalidades são ajustadas com duas frases, uma para cada lado:</p>
        <p class="notice">Cada <strong>Cidade</strong> <em>pode</em> estar associada a <em>um ou mais</em> <strong>Museus</strong>.<br>Cada <strong>Museu</strong> <em>deve</em> estar associado a <em>uma única</em> <strong>Cidade</strong>.</p>
        <p>“Pode” e “deve” são a participação (mínimo 0 ou 1); “um único” e “um ou mais”, a cardinalidade máxima. Os botões 1:1, 1:N, N:1 e N:N mudam só os máximos.</p>
        <p>A aba <strong>Leitura do modelo</strong> relê o diagrama inteiro em frases. Para frases mais naturais, escreva também a leitura inversa do relacionamento: para “Abrigar”, a leitura inversa é “ficar em”.</p>

        <h2 id="atributos">Atributos</h2>
        <ul>
            <li><strong>PK</strong>: faz parte do identificador (chave primária). Vários atributos PK formam uma chave composta.</li>
            <li><strong>Obrigatório</strong>: a coluna será <code>NOT NULL</code>.</li>
            <li><strong>Único</strong>: adiciona a restrição <code>UNIQUE</code>.</li>
            <li><strong>Multivalorado</strong>: uma entidade pode ter vários valores, como vários telefones. Vira uma tabela separada.</li>
            <li><strong>Auto</strong>: chave numérica com numeração automática (<code>AUTO_INCREMENT</code>, <code>SERIAL</code>, <code>IDENTITY</code>).</li>
        </ul>
        <p>O tipo de dado é sugerido a partir do nome: <code>DataNascimento</code> vira <code>DATE</code>, <code>Preco</code> vira <code>DECIMAL(10,2)</code>, <code>Email</code> vira <code>VARCHAR(100)</code> e <code>CEP</code> vira <code>CHAR(8)</code>. Você sempre pode digitar outro.</p>
        <p>No modelo ER as chaves estrangeiras não são desenhadas: a conversão adiciona. Se você digitar à mão um atributo como <code>IdCidade</code> dentro de Museu, a aba Avisos aponta isso.</p>

        <h2 id="atributos-relacionamento">Atributos de relacionamento</h2>
        <p>Alguns dados pertencem à ligação entre duas entidades e não a uma delas: a data de internação num hospital, a nota de uma prova. Ao selecionar um relacionamento, você pode dar a ele atributos próprios. Na notação de quadros eles aparecem num quadro ligado à linha, que você pode mover à vontade.</p>
        <p>Na conversão, eles vão para a tabela que recebe a chave estrangeira (relacionamentos 1:1 e 1:N) ou para a tabela do relacionamento (N:N). Num relacionamento N:N, um atributo marcado como PK entra na chave: é o caso, por exemplo, de um aluno que pode fazer a mesma prova em datas diferentes.</p>

        <h2 id="recursivos">Relacionamentos recursivos e papéis</h2>
        <p>Um relacionamento pode ligar uma entidade a ela mesma: um curso é pré-requisito de outro curso, um funcionário chefia outros funcionários. Nesses casos, indique o <strong>papel</strong> de cada lado: os papéis dão nome às chaves estrangeiras (<code>IdCursoPreRequisito</code>, <code>IdCursoSeguinte</code>); sem eles não dá para distinguir as duas colunas.</p>

        <h2 id="fracas">Identificador externo</h2>
        <p>Uma entidade fraca não se identifica sozinha: o número de uma sala só é único dentro do seu prédio. No lado do relacionamento com participação (1,1), ative “identificador externo”: a chave da outra entidade entra na chave primária. Na notação de Chen a entidade e o relacionamento ganham borda dupla; na de tabelas, a linha fica contínua.</p>

        <h2 id="hierarquias">Hierarquias (generalizações)</h2>
        <p>Às vezes uma entidade é um tipo mais específico de outra: cada estudante e cada professor também é uma pessoa. Use a ferramenta <strong>Hierarquia</strong> (tecla G): clique na entidade geral (a entidade pai) e depois nas específicas (as filhas), uma de cada vez, e pressione Esc quando terminar. As filhas herdam o identificador e os atributos da entidade pai, então coloque nelas só o que é exclusivamente delas.</p>
        <?= $fig($hierarchy('box', $hnames), 'Pessoa é a entidade pai de Estudante e Professor: (t,e) quer dizer total e exclusiva.') ?>
        <p>Duas propriedades descrevem uma hierarquia. Ela é <strong>total</strong> se toda pessoa é estudante ou professor, e <strong>parcial</strong> se há pessoas que não são nem uma coisa nem outra. É <strong>exclusiva</strong> se uma pessoa só pode ser de um tipo, e <strong>sobreposta</strong> se alguém pode ser estudante e professor ao mesmo tempo. A seta fica preenchida quando a hierarquia é total, e as letras ao lado repetem as duas escolhas. Na notação de Chen o círculo traz um <em>e</em> ou um <em>s</em>, e uma linha dupla indica uma hierarquia total.</p>
        <p>Bancos de dados relacionais não têm hierarquias, por isso cada uma precisa ser eliminada antes da conversão. No painel da hierarquia você escolhe um de três métodos:</p>
        <ul>
            <li><strong>Uma tabela por entidade</strong>: a entidade pai e cada filha têm a sua própria tabela. A chave da filha é a da entidade pai e também é chave estrangeira. Funciona sempre e é a opção padrão.</li>
            <li><strong>Uma só tabela para toda a hierarquia</strong>: os atributos das filhas viram colunas opcionais da tabela da entidade pai, mais uma coluna <code>Tipo</code> (ou uma coluna verdadeiro/falso por filha, quando a hierarquia é sobreposta). Menos tabelas e nenhum join, em troca de muitos valores vazios.</li>
            <li><strong>Só as tabelas das filhas</strong>: a entidade pai desaparece e cada filha recebe os seus atributos e relacionamentos. Só é possível em hierarquias totais; caso contrário, as pessoas que não são nem estudantes nem professores ficariam sem lugar.</li>
        </ul>
        <p>Seja qual for o método, as regras que as tabelas não conseguem garantir sozinhas, como “uma pessoa não pode ser estudante e professor ao mesmo tempo”, aparecem junto com as outras restrições do modelo relacional e nos comentários do código SQL.</p>

        <h2 id="conversao">Regras de conversão</h2>
        <table>
            <thead><tr><th>No modelo ER</th><th>No modelo relacional</th></tr></thead>
            <tbody>
                <tr><td>Entidade</td><td>Uma tabela com seus atributos; os atributos PK formam a chave primária. Se faltar o identificador, uma chave <code>Id…</code> é adicionada e aparece um aviso.</td></tr>
                <tr><td>Relacionamento 1:N</td><td>Chave estrangeira na tabela do lado N, ou seja, a entidade ligada a uma única instância da outra. É <code>NOT NULL</code> se a participação desse lado for obrigatória.</td></tr>
                <tr><td>Relacionamento 1:1</td><td>Chave estrangeira com restrição <code>UNIQUE</code> no lado com participação obrigatória. Você pode escolher o lado no painel do relacionamento.</td></tr>
                <tr><td>Relacionamento N:N</td><td>Uma nova tabela com o nome do relacionamento, as chaves das duas entidades (juntas formam a chave primária) e os atributos do relacionamento.</td></tr>
                <tr><td>Atributo multivalorado</td><td>Uma tabela com a chave da entidade e o valor.</td></tr>
                <tr><td>Identificador externo</td><td>A chave estrangeira entra na chave primária da entidade fraca.</td></tr>
                <tr><td>Hierarquia (generalização)</td><td>Depende do método escolhido no painel da hierarquia: uma tabela por entidade (a chave da filha também é chave estrangeira para a entidade pai), uma só tabela com uma coluna de tipo, ou só as tabelas das filhas.</td></tr>
            </tbody>
        </table>
        <p>A chave estrangeira recebe o nome da chave a que se refere (<code>IdCidade</code>). Se esse nome for genérico, como <code>Id</code> ou <code>Numero</code>, o nome da entidade é acrescentado: <code>IdVeterinário</code>, <code>NumeroBaia</code>.</p>
        <p>Algumas restrições do modelo ER não podem ser expressas só com chaves estrangeiras, por exemplo “cada cidade deve abrigar pelo menos um museu”. O modelo relacional lista essas restrições à parte: num banco de dados real, elas são verificadas na aplicação ou com um trigger.</p>
        <p>O código SQL está disponível para MySQL/MariaDB, PostgreSQL, SQLite e SQL Server. Nas opções você pode incluir <code>DROP TABLE</code> e a criação do banco, escolher as ações <code>ON DELETE</code>/<code>ON UPDATE</code> e tirar os acentos dos nomes.</p>

        <h2 id="salvar">Salvar e compartilhar</h2>
        <p>Sem conta, você pode salvar e compartilhar projetos: eles ficam disponíveis por <?= e($days) ?> dias a partir da criação e depois são excluídos. Se você se cadastrar no mesmo navegador, os projetos criados como visitante passam para a sua conta e deixam de expirar.</p>
        <p>“Compartilhar” cria um link somente leitura: quem abre vê o diagrama, o modelo relacional e o SQL, e pode abrir uma cópia no editor. Com uma conta, você pode desativar o link ou criar um novo.</p>
        <p>Pelo menu Arquivo você exporta o diagrama como imagem PNG ou SVG, baixa o SQL e salva o projeto num arquivo JSON para abrir de novo depois.</p>
    </article>
</div>
