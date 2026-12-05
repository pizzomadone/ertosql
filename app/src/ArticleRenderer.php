<?php
declare(strict_types=1);

namespace App;

/**
 * Blocchi di un articolo → HTML della pagina.
 *
 * I blocchi arrivano dall'editor del pannello come JSON. Qui vengono ripuliti
 * (normalize) e trasformati in HTML (render). L'HTML si prepara una volta sola,
 * quando l'articolo viene salvato: chi legge la pagina non fa alcun calcolo.
 *
 * Tipi di blocco:
 *   p        testo con grassetto, corsivo, link, codice e tasti
 *   h        titolo di sezione (livello 2 o 3); i titoli di livello 2 formano l'indice.
 *            Facoltativi: l'ancora (#notazioni) e un nome più corto per l'indice
 *   list     elenco puntato o numerato
 *   image    immagine dell'archivio con testo alternativo e didascalia
 *   table    tabella (la prima riga può essere l'intestazione)
 *   code     codice (SQL o testo)
 *   note     riquadro di nota o di attenzione, oppure frase evidenziata (come la lettura del modello)
 *   html     codice HTML incollato così com'è
 *   diagram  diagramma E/R preso da un progetto
 */
final class ArticleRenderer
{
    /** Da aumentare quando cambia l'HTML prodotto: gli articoli si rigenerano alla prima visita */
    public const VERSION = 2;
    public const TYPES = ['p', 'h', 'list', 'image', 'table', 'code', 'note', 'html', 'diagram'];
    private const MAX_BLOCKS = 600;
    private const MAX_TEXT = 20000;

    // ------------------------------------------------------------------
    // Pulizia dei blocchi inviati dall'editor
    // ------------------------------------------------------------------

    /** @return array<int,array<string,mixed>> */
    public static function normalize($blocks): array
    {
        if (is_string($blocks)) {
            $blocks = json_decode($blocks, true);
        }
        if (!is_array($blocks)) {
            return [];
        }
        $out = [];
        foreach (array_slice(array_values($blocks), 0, self::MAX_BLOCKS) as $b) {
            if (!is_array($b) || !in_array($b['type'] ?? '', self::TYPES, true)) {
                continue;
            }
            $clean = self::normalizeBlock($b);
            if ($clean !== null) {
                $out[] = $clean;
            }
        }
        return $out;
    }

    private static function normalizeBlock(array $b): ?array
    {
        $str = function ($v, int $max = self::MAX_TEXT): string {
            return mb_substr(is_scalar($v) ? (string) $v : '', 0, $max);
        };
        switch ($b['type']) {
            case 'p':
                return ['type' => 'p', 'html' => self::inline($str($b['html'] ?? ''))];
            case 'note':
                return ['type' => 'note', 'tone' => in_array($b['tone'] ?? '', ['warn', 'mark'], true) ? $b['tone'] : 'info', 'html' => self::inline($str($b['html'] ?? ''))];
            case 'h':
                $anchor = strtolower(trim($str($b['anchor'] ?? '', 60)));
                return [
                    'type' => 'h',
                    'level' => (int) ($b['level'] ?? 2) === 3 ? 3 : 2,
                    'text' => trim(preg_replace('/\s+/u', ' ', $str($b['text'] ?? '', 200)) ?? ''),
                    'anchor' => Slug::valid($anchor) ? $anchor : Slug::make($anchor, 60),
                    'toc' => trim(preg_replace('/\s+/u', ' ', $str($b['toc'] ?? '', 120)) ?? ''),
                ];
            case 'list':
                $items = [];
                foreach (array_slice((array) ($b['items'] ?? []), 0, 300) as $item) {
                    $items[] = self::inline($str($item, 4000));
                }
                return ['type' => 'list', 'ordered' => !empty($b['ordered']), 'items' => $items];
            case 'image':
                return [
                    'type' => 'image',
                    'media' => max(0, (int) ($b['media'] ?? 0)),
                    'alt' => trim($str($b['alt'] ?? '', 300)),
                    'caption' => self::inline($str($b['caption'] ?? '', 2000)),
                ];
            case 'table':
                $rows = [];
                $cols = 0;
                foreach (array_slice((array) ($b['rows'] ?? []), 0, 300) as $row) {
                    $cells = [];
                    foreach (array_slice((array) $row, 0, 20) as $cell) {
                        $cells[] = self::inline($str($cell, 2000));
                    }
                    $cols = max($cols, count($cells));
                    $rows[] = $cells;
                }
                foreach ($rows as &$r) {
                    $r = array_pad($r, $cols, '');
                }
                unset($r);
                return ['type' => 'table', 'header' => !empty($b['header']), 'rows' => $rows];
            case 'code':
                $lang = in_array($b['lang'] ?? '', ['sql', 'text'], true) ? $b['lang'] : 'sql';
                return ['type' => 'code', 'lang' => $lang, 'text' => rtrim(str_replace(["\r\n", "\r"], "\n", $str($b['text'] ?? '', 100000)))];
            case 'html':
                return ['type' => 'html', 'html' => trim($str($b['html'] ?? '', 100000))];
            case 'diagram':
                $model = $b['model'] ?? null;
                if (is_string($model)) {
                    $model = json_decode($model, true);
                }
                if (!is_array($model) || !isset($model['entities']) || !is_array($model['entities'])) {
                    $model = null;
                }
                if ($model !== null && strlen((string) json_encode($model)) > 400000) {
                    $model = null;
                }
                return [
                    'type' => 'diagram',
                    'project' => max(0, (int) ($b['project'] ?? 0)),
                    'title' => trim($str($b['title'] ?? '', 150)),
                    'token' => preg_match('/^[A-Za-z0-9]{6,64}$/', (string) ($b['token'] ?? '')) ? (string) $b['token'] : '',
                    'link' => !empty($b['link']),
                    'caption' => self::inline($str($b['caption'] ?? '', 2000)),
                    'model' => $model,
                ];
        }
        return null;
    }

    // ------------------------------------------------------------------
    // HTML della pagina
    // ------------------------------------------------------------------

    /**
     * @param array<int,array<string,mixed>> $blocks blocchi già ripuliti
     * @return array{html:string,toc:array<int,array{id:string,text:string}>,media:int[],cover:?int,coverAlt:string,excerpt:string,diagrams:bool}
     */
    public static function render(array $blocks): array
    {
        $mediaIds = [];
        foreach ($blocks as $b) {
            if ($b['type'] === 'image' && $b['media'] > 0) {
                $mediaIds[] = (int) $b['media'];
            }
        }
        $media = Media::findMany($mediaIds);
        $html = [];
        $toc = [];
        $ids = [];
        $cover = null;
        $coverAlt = '';
        $excerpt = '';
        $diagrams = false;
        $firstImage = true;
        foreach ($blocks as $b) {
            switch ($b['type']) {
                case 'p':
                    if ($b['html'] !== '') {
                        $html[] = '<p>' . $b['html'] . '</p>';
                        if ($excerpt === '') {
                            $excerpt = self::excerpt($b['html']);
                        }
                    }
                    break;
                case 'h':
                    if ($b['text'] === '') {
                        break;
                    }
                    $id = ($b['anchor'] ?? '') !== '' ? $b['anchor'] : (Slug::make($b['text'], 60) ?: 'section');
                    $base = $id;
                    for ($n = 2; isset($ids[$id]); $n++) {
                        $id = $base . '-' . $n;
                    }
                    $ids[$id] = true;
                    $tag = 'h' . $b['level'];
                    $html[] = '<' . $tag . ' id="' . e($id) . '">' . e($b['text']) . '</' . $tag . '>';
                    if ($b['level'] === 2) {
                        $toc[] = ['id' => $id, 'text' => ($b['toc'] ?? '') !== '' ? $b['toc'] : $b['text']];
                    }
                    break;
                case 'list':
                    $items = array_filter($b['items'], function (string $i): bool {
                        return $i !== '';
                    });
                    if ($items) {
                        $tag = $b['ordered'] ? 'ol' : 'ul';
                        $html[] = '<' . $tag . '>' . implode('', array_map(function (string $i): string {
                            return '<li>' . $i . '</li>';
                        }, $items)) . '</' . $tag . '>';
                    }
                    break;
                case 'image':
                    $m = $media[$b['media']] ?? null;
                    if (!$m) {
                        break;
                    }
                    if ($cover === null) {
                        $cover = (int) $m['id'];
                        $coverAlt = $b['alt'];
                    }
                    $src = Media::url((string) $m['file']);
                    $img = '<img src="' . e($src) . '" alt="' . e($b['alt']) . '" width="' . (int) $m['width'] . '" height="' . (int) $m['height'] . '"';
                    if (!empty($m['small'])) {
                        $img .= ' srcset="' . e(Media::url((string) $m['small'])) . ' ' . Media::SMALL_WIDTH . 'w, ' . e($src) . ' ' . (int) $m['width'] . 'w"'
                            . ' sizes="(max-width: 760px) 100vw, 720px"';
                    }
                    $img .= $firstImage ? ' decoding="async">' : ' loading="lazy" decoding="async">';
                    $firstImage = false;
                    $html[] = '<figure class="article-figure">' . $img
                        . ($b['caption'] !== '' ? '<figcaption>' . $b['caption'] . '</figcaption>' : '') . '</figure>';
                    break;
                case 'table':
                    if (!$b['rows']) {
                        break;
                    }
                    $rows = $b['rows'];
                    $t = '<div class="table-scroll"><table>';
                    if ($b['header']) {
                        $head = array_shift($rows);
                        $t .= '<thead><tr>' . implode('', array_map(function (string $c): string {
                            return '<th scope="col">' . $c . '</th>';
                        }, $head)) . '</tr></thead>';
                    }
                    $t .= '<tbody>';
                    foreach ($rows as $row) {
                        $t .= '<tr>' . implode('', array_map(function (string $c): string {
                            return '<td>' . $c . '</td>';
                        }, $row)) . '</tr>';
                    }
                    $html[] = $t . '</tbody></table></div>';
                    break;
                case 'code':
                    if ($b['text'] !== '') {
                        $html[] = '<pre class="article-code" data-lang="' . e($b['lang']) . '"><code>' . e($b['text']) . '</code></pre>';
                    }
                    break;
                case 'note':
                    if ($b['html'] === '') {
                        break;
                    }
                    // frase evidenziata: lo stesso riquadro della lettura del modello nella guida
                    $html[] = $b['tone'] === 'mark'
                        ? '<p class="notice">' . $b['html'] . '</p>'
                        : '<aside class="article-note article-note-' . e($b['tone']) . '"><p>' . $b['html'] . '</p></aside>';
                    break;
                case 'html':
                    if ($b['html'] !== '') {
                        $html[] = '<div class="article-html">' . self::balance($b['html']) . '</div>';
                    }
                    break;
                case 'diagram':
                    if ($b['model'] === null) {
                        break;
                    }
                    $diagrams = true;
                    $label = $b['caption'] !== '' ? strip_tags($b['caption']) : $b['title'];
                    $fig = '<figure class="article-diagram"><div class="squared" role="img" aria-label="' . e($label) . '" data-diagram="'
                        . e((string) json_encode($b['model'], JSON_UNESCAPED_UNICODE)) . '"></div>';
                    if ($b['caption'] !== '') {
                        $fig .= '<figcaption>' . $b['caption'] . '</figcaption>';
                    }
                    if ($b['link'] && $b['token'] !== '') {
                        // il testo del link si inserisce alla visualizzazione, nella lingua della pagina
                        $fig .= '<p class="article-diagram-open"><a href="' . e(url('/p/' . $b['token'], [], '')) . '"><!--t:open_diagram--></a></p>';
                    }
                    $html[] = $fig . '</figure>';
                    break;
            }
        }
        return [
            'html' => implode("\n", $html),
            'toc' => $toc,
            'media' => array_values(array_unique($mediaIds)),
            'cover' => $cover,
            'coverAlt' => $coverAlt,
            'excerpt' => $excerpt,
            'diagrams' => $diagrams,
        ];
    }

    /**
     * Riassunto per la descrizione della pagina (meta description) quando
     * non è stata scritta: le prime righe del primo paragrafo, al massimo 160 caratteri.
     */
    public static function excerpt(string $html, int $max = 160): string
    {
        $text = html_entity_decode(strip_tags(str_replace('<br>', ' ', $html)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max - 1);
        $space = mb_strrpos($cut, ' ');
        if ($space !== false && $space > $max * 0.6) {
            $cut = mb_substr($cut, 0, $space);
        }
        return rtrim($cut, " ,.;:-–—") . '…';
    }

    /** Sostituisce i segnaposto delle frasi con il testo nella lingua della pagina */
    public static function localize(string $html): string
    {
        return str_replace('<!--t:open_diagram-->', e(t('articles.open_diagram')), $html);
    }

    // ------------------------------------------------------------------
    // Testo con formattazione: solo grassetto, corsivo, link, codice, tasti, a capo
    // ------------------------------------------------------------------

    public static function inline(string $html): string
    {
        $html = trim($html);
        if ($html === '') {
            return '';
        }
        if (!class_exists('DOMDocument')) {
            return nl2br(e(strip_tags($html)), false);
        }
        $root = self::parse($html);
        if ($root === null) {
            return e(strip_tags($html));
        }
        $out = self::walk($root);
        // niente a capo all'inizio o alla fine
        return (string) preg_replace('#^(?:\s|<br>)+|(?:\s|<br>)+$#', '', $out);
    }

    private static function parse(string $html): ?\DOMElement
    {
        $doc = new \DOMDocument();
        $prev = libxml_use_internal_errors(true);
        $ok = $doc->loadHTML('<!DOCTYPE html><html><head><meta charset="utf-8"></head><body><div id="erx-root">' . $html . '</div></body></html>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);
        if (!$ok) {
            return null;
        }
        $root = $doc->getElementById('erx-root');
        return $root instanceof \DOMElement ? $root : null;
    }

    private static function walk(\DOMNode $node): string
    {
        $out = '';
        foreach ($node->childNodes as $c) {
            if ($c instanceof \DOMText) {
                $out .= e(str_replace("\u{00A0}", ' ', $c->nodeValue ?? ''));
                continue;
            }
            if (!$c instanceof \DOMElement) {
                continue;
            }
            $tag = strtolower($c->nodeName);
            switch ($tag) {
                case 'script': case 'style': case 'iframe': case 'object': case 'embed': case 'template':
                case 'noscript': case 'svg': case 'math': case 'head': case 'title': case 'meta': case 'link':
                    break;
                case 'br':
                    $out .= '<br>';
                    break;
                case 'b': case 'strong':
                    $in = self::walk($c);
                    $out .= trim(strip_tags($in)) !== '' ? '<strong>' . $in . '</strong>' : $in;
                    break;
                case 'i': case 'em':
                    $in = self::walk($c);
                    $out .= trim(strip_tags($in)) !== '' ? '<em>' . $in . '</em>' : $in;
                    break;
                case 'code': case 'tt':
                    $text = (string) $c->textContent;
                    $out .= $text !== '' ? '<code>' . e($text) . '</code>' : '';
                    break;
                case 'kbd':
                    $text = (string) $c->textContent;
                    $out .= trim($text) !== '' ? '<kbd>' . e($text) . '</kbd>' : '';
                    break;
                case 'a':
                    $in = self::walk($c);
                    $href = self::href((string) $c->getAttribute('href'));
                    $out .= $href !== null && trim(strip_tags($in)) !== '' ? '<a href="' . e($href) . '">' . $in . '</a>' : $in;
                    break;
                case 'div': case 'p': case 'li': case 'tr': case 'h1': case 'h2': case 'h3': case 'h4': case 'h5': case 'h6':
                    // blocchi incollati dentro un testo: diventano righe
                    $in = self::walk($c);
                    if ($in !== '') {
                        $out .= ($out !== '' && substr($out, -4) !== '<br>' ? '<br>' : '') . $in;
                    }
                    break;
                default:
                    $out .= self::walk($c);
            }
        }
        return $out;
    }

    /** Indirizzi ammessi nei link: http(s), mailto, percorsi del sito e ancore */
    public static function href(string $href): ?string
    {
        $href = trim(str_replace(["\r", "\n", "\t", "\0"], '', $href));
        if ($href === '' || strlen($href) > 2000) {
            return null;
        }
        if (preg_match('#^(https?://|mailto:)#i', $href)) {
            return $href;
        }
        if (preg_match('#^(/(?!/)|\#|\?)#', $href)) {
            return $href;
        }
        // "esempio.com/pagina" senza protocollo
        if (preg_match('#^[a-z0-9-]+(\.[a-z0-9-]+)+(/|$)#i', $href)) {
            return 'https://' . $href;
        }
        return null;
    }

    /** Chiude i tag lasciati aperti nel blocco HTML, perché non rompano il resto della pagina */
    private static function balance(string $html): string
    {
        if (!class_exists('DOMDocument')) {
            return $html;
        }
        $root = self::parse($html);
        if ($root === null) {
            return $html;
        }
        $out = '';
        foreach ($root->childNodes as $c) {
            $out .= $root->ownerDocument->saveHTML($c);
        }
        return $out;
    }
}
