<?php
// Prove della pulizia e dell'HTML degli articoli (app/src/ArticleRenderer.php).
// Uso: php tests/article-render.test.php   (serve config/config.php, come per l'app)
declare(strict_types=1);

define('ERTOSQL_CLI', true);
require __DIR__ . '/../app/bootstrap.php';

use App\ArticleRenderer as R;

$pass = 0;
$fail = 0;
function check(string $name, $got, $want): void
{
    global $pass, $fail;
    if ($got === $want) {
        $pass++;
        return;
    }
    $fail++;
    echo "NO  $name\n    atteso:  " . var_export($want, true) . "\n    ottenuto: " . var_export($got, true) . "\n";
}

// Testo con formattazione
check('grassetto e corsivo', R::inline('<b>uno</b> e <i>due</i>'), '<strong>uno</strong> e <em>due</em>');
check('script tolto', R::inline('ciao<script>alert(1)</script>'), 'ciao');
check('attributi tolti', R::inline('<strong onclick="x()" style="color:red">a</strong>'), '<strong>a</strong>');
check('link sicuro', R::inline('<a href="https://ertosql.com/it/guide" target="_blank">guida</a>'), '<a href="https://ertosql.com/it/guide">guida</a>');
check('link javascript tolto', R::inline('<a href="javascript:alert(1)">x</a>'), 'x');
check('link data tolto', R::inline('<a href="data:text/html,hi">x</a>'), 'x');
check('link senza protocollo', R::inline('<a href="example.com/page">x</a>'), '<a href="https://example.com/page">x</a>');
check('link interno', R::inline('<a href="/it/guide#gerarchie">x</a>'), '<a href="/it/guide#gerarchie">x</a>');
check('codice', R::inline('usa <code>&lt;PK&gt;</code>'), 'usa <code>&lt;PK&gt;</code>');
check('div di Chrome diventano a capo', R::inline('riga 1<div>riga 2</div>'), 'riga 1<br>riga 2');
check('a capo in fondo tolti', R::inline('testo<br><br>'), 'testo');
check('testo escapato', R::inline('a < b & c'), 'a &lt; b &amp; c');
check('span e font tolti', R::inline('<span style="x"><font color="red">rosso</font></span>'), 'rosso');
check('grassetto vuoto tolto', R::inline('a<b> </b>x'), 'a x');
check('img tolta', R::inline('a<img src=x onerror=alert(1)>b'), 'ab');
check('spazio unificatore', R::inline("a\u{00A0}b"), 'a b');

// Blocchi
$blocks = R::normalize([
    ['type' => 'h', 'level' => 2, 'text' => 'Chiave primaria'],
    ['type' => 'p', 'html' => 'Testo <b>importante</b>'],
    ['type' => 'h', 'level' => 3, 'text' => 'Dettaglio'],
    ['type' => 'h', 'level' => 2, 'text' => 'Chiave primaria'],
    ['type' => 'list', 'ordered' => true, 'items' => ['uno', '', '<i>due</i>']],
    ['type' => 'code', 'lang' => 'sql', 'text' => "SELECT * FROM t WHERE a < 1;\n\n"],
    ['type' => 'note', 'tone' => 'warn', 'html' => 'Attenzione'],
    ['type' => 'table', 'header' => true, 'rows' => [['A', 'B'], ['1']]],
    ['type' => 'html', 'html' => '<div class="x"><iframe src="/embed/abcdef123456"></iframe>'],
    ['type' => 'diagram', 'project' => 3, 'title' => 'Scuola', 'token' => 'abcDEF123456', 'link' => true, 'caption' => 'Il modello', 'model' => ['notation' => 'box', 'entities' => []]],
    ['type' => 'sconosciuto', 'html' => 'x'],
    ['type' => 'image', 'media' => 0, 'alt' => 'x'],
]);
check('tipo sconosciuto scartato', count($blocks), 11);
check('tabella riempita', $blocks[7]['rows'][1], ['1', '']);
$r = R::render($blocks);
check('indice: solo i titoli di livello 2', array_column($r['toc'], 'text'), ['Chiave primaria', 'Chiave primaria']);
check('ancore uniche', array_column($r['toc'], 'id'), ['chiave-primaria', 'chiave-primaria-2']);
check('elenco senza voci vuote', strpos($r['html'], '<ol><li>uno</li><li><em>due</em></li></ol>') !== false, true);
check('codice escapato', strpos($r['html'], 'WHERE a &lt; 1;</code></pre>') !== false, true);
check('nota di attenzione', strpos($r['html'], '<aside class="article-note article-note-warn"><p>Attenzione</p></aside>') !== false, true);
check('intestazione tabella', strpos($r['html'], '<thead><tr><th scope="col">A</th><th scope="col">B</th></tr></thead>') !== false, true);
check('HTML chiuso', strpos($r['html'], '<div class="article-html"><div class="x"><iframe src="/embed/abcdef123456"></iframe></div></div>') !== false, true);
check('diagramma presente', $r['diagrams'], true);
check('link al diagramma', strpos($r['html'], '/p/abcDEF123456"><!--t:open_diagram--></a>') !== false, true);
check('immagine senza file ignorata', strpos($r['html'], '<img') === false, true);
check('diagramma senza modello ignorato', R::render(R::normalize([['type' => 'diagram', 'model' => 'x']]))['html'], '');

// Riassunto per la descrizione
check('riassunto corto', R::excerpt('La <strong>biblioteca</strong> presta libri.'), 'La biblioteca presta libri.');
$long = R::excerpt(str_repeat('parola ', 60));
check('riassunto tagliato a parola intera', mb_strlen($long) <= 160 && substr($long, -3) === '…' && strpos($long, 'parola…') !== false, true);
check('riassunto senza entità', R::excerpt('a &lt; b &amp; c'), 'a < b & c');
$r2 = R::render(R::normalize([['type' => 'h', 'text' => 'Titolo'], ['type' => 'p', 'html' => ''], ['type' => 'p', 'html' => 'Primo paragrafo vero.'], ['type' => 'p', 'html' => 'Secondo.']]));
check('riassunto dal primo paragrafo non vuoto', $r2['excerpt'], 'Primo paragrafo vero.');

// Indirizzi
check('slug', App\Slug::make('Chiave primaria e chiave esterna: perché?'), 'chiave-primaria-e-chiave-esterna-perche');
check('slug tedesco', App\Slug::make('Schlüssel und Größe'), 'schluessel-und-groesse');
check('slug valido', App\Slug::valid('a-b-1'), true);
check('slug non valido', App\Slug::valid('a--b'), false);

echo "$pass test superati" . ($fail ? ", $fail falliti" : '') . "\n";
exit($fail ? 1 : 0);
