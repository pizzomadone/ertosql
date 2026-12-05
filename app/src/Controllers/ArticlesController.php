<?php
declare(strict_types=1);

namespace App\Controllers;

use App\App;
use App\ArticleRenderer;
use App\Articles;
use App\I18n;
use App\Media;
use App\Slug;
use App\Stats;

/** Pagine pubbliche degli articoli: elenco, categoria, articolo, pagina a sé */
final class ArticlesController
{
    public function index(): void
    {
        $lang = I18n::lang();
        $groups = $this->groups($lang);
        $langs = Articles::publishedLangs();
        $alts = [];
        foreach (array_unique(array_merge($langs, [$lang])) as $code) {
            $alts[$code] = '/articles';
        }
        App::get()->alternates = $alts;
        App::get()->alternatesFallback = '/articles';
        page('articles/index', [
            'otherLangs' => array_values(array_diff($langs, [$lang])),
            'title' => t('articles.index_title'),
            'description' => t('articles.index_description'),
            'bodyClass' => 'page-articles',
            'noindex' => !$groups,
            'groups' => $groups,
            'covers' => $this->covers($groups),
            'schema' => [
                [
                    '@type' => 'CollectionPage',
                    'name' => t('articles.index_title'),
                    'description' => t('articles.index_description'),
                    'inLanguage' => $lang,
                    'url' => absolute_url('/articles'),
                ],
                schema_breadcrumb([[t('nav.home'), '/'], [t('nav.articles'), '/articles']]),
            ],
        ]);
    }

    /**
     * L'indirizzo /qualcosa arriva qui per ultimo: può essere una categoria o una pagina a sé
     * (prima quelle di questa lingua, poi quelle di un'altra lingua, che portano alla traduzione).
     */
    public function category(string $slug): void
    {
        $lang = I18n::lang();
        if (!Slug::valid($slug) || Articles::reservedCategorySlug($slug)) {
            abort(404);
        }
        $cat = Articles::categoryBySlug($slug, $lang, true);
        if ($cat === null) {
            $page = Articles::findPage($lang, $slug);
            if ($page !== null) {
                $this->page($page);
                return;
            }
            $cat = Articles::categoryBySlug($slug, $lang);
        }
        if ($cat === null) {
            $this->otherLanguagePage($slug, $lang);
            abort(404);
        }
        $text = Articles::categoryText($cat, $lang);
        if ($text['slug'] !== $slug) {
            // indirizzo di un'altra lingua: si va a quello di questa lingua
            redirect(Articles::categoryPath($cat, $lang), 301);
        }
        Stats::recordVisit('article_category', App::get()->path);
        $articles = Articles::published($lang, $cat['id']);
        // lingue in cui la categoria ha articoli: lì porta il menu delle lingue (e Google);
        // nelle altre si va all'elenco degli articoli
        $alts = [$lang => Articles::categoryPath($cat, $lang)];
        foreach (Articles::categoryLangs($cat['id']) as $code) {
            $alts[$code] = Articles::categoryPath($cat, $code);
        }
        App::get()->alternates = $alts;
        App::get()->alternatesFallback = '/articles';
        page('articles/category', [
            'title' => $text['name'],
            'description' => $text['description'] !== '' ? $text['description'] : t('articles.category_description', ['name' => $text['name']]),
            'bodyClass' => 'page-articles',
            'noindex' => !$articles,
            'category' => $cat,
            'text' => $text,
            'articles' => $articles,
            'covers' => $this->covers([['articles' => $articles]]),
            'schema' => [
                [
                    '@type' => 'CollectionPage',
                    'name' => $text['name'],
                    'inLanguage' => $lang,
                    'url' => absolute_url(Articles::categoryPath($cat, $lang)),
                ],
                schema_breadcrumb([[t('nav.home'), '/'], [t('nav.articles'), '/articles'], [$text['name'], Articles::categoryPath($cat, $lang)]]),
            ],
        ]);
    }

    /** Pagina a sé (articolo senza categoria): /guide */
    private function page(array $row): void
    {
        $admin = is_admin();
        if ($row['status'] !== 'published' && !$admin) {
            abort(404);
        }
        // indirizzo senza lingua (inglese) e visitatore che ne preferisce un'altra: si va alla
        // traduzione, se esiste (come per le altre pagine del sito)
        $to = App::get()->autoLanguage();
        if ($to !== null) {
            $tr = Articles::translations((int) $row['article_id'])[$to] ?? null;
            if ($tr && $tr['status'] === 'published') {
                header('Vary: Accept-Language, Cookie');
                header('Location: ' . url('/' . $tr['slug'], $_GET, $to), true, 302);
                exit;
            }
        }
        Stats::recordVisit('page', App::get()->path);
        $row = Articles::ensureRendered($row);
        $this->render($row, $row['status'] !== 'published');
    }

    /** Indirizzo di una pagina a sé in un'altra lingua: se esiste la traduzione in questa, ci si va */
    private function otherLanguagePage(string $slug, string $lang): void
    {
        $other = db()->one(
            'SELECT t.article_id FROM article_texts t JOIN articles a ON a.id = t.article_id WHERE t.slug = ? AND a.category_id IS NULL ORDER BY t.lang LIMIT 1',
            [$slug]
        );
        if (!$other) {
            return;
        }
        $mine = Articles::translations((int) $other['article_id'])[$lang] ?? null;
        if ($mine && ($mine['status'] === 'published' || is_admin())) {
            redirect('/' . $mine['slug'], 301);
        }
    }

    public function show(string $category, string $slug): void
    {
        if (!Slug::valid($category) || !Slug::valid($slug)) {
            abort(404);
        }
        $lang = I18n::lang();
        $admin = is_admin();
        $row = Articles::findText($lang, $slug);
        if ($row === null) {
            // indirizzo di un'altra lingua: se l'articolo esiste anche in questa, ci si va
            $other = db()->one('SELECT t.article_id, a.category_id FROM article_texts t JOIN articles a ON a.id = t.article_id WHERE t.slug = ? LIMIT 1', [$slug]);
            if ($other) {
                $mine = Articles::translations((int) $other['article_id'])[$lang] ?? null;
                if ($mine && ($mine['status'] === 'published' || $admin)) {
                    redirect(Articles::path((string) $mine['slug'], $other['category_id'], $lang), 301);
                }
            }
            abort(404);
        }
        if ($row['status'] !== 'published' && !$admin) {
            abort(404);
        }
        // categoria cambiata o rinominata, articolo diventato pagina a sé (o vecchio indirizzo
        // /articles/...): si va a quello giusto
        $path = Articles::path((string) $row['slug'], $row['category_id'], $lang);
        if ($path !== '/' . $category . '/' . $slug) {
            redirect($path, 301);
        }
        Stats::recordVisit('article', App::get()->path);
        $row = Articles::ensureRendered($row);
        $this->render($row, $row['status'] !== 'published');
    }

    /**
     * Mostra un articolo. Usato anche dall'anteprima del pannello ($row non salvato).
     * @param array<string,mixed> $row colonne di article_texts + category_id
     */
    public function render(array $row, bool $draft, bool $preview = false): void
    {
        $lang = (string) $row['lang'];
        $categories = Articles::categories();
        $cat = $categories[(int) ($row['category_id'] ?? 0)] ?? null;
        $catText = $cat ? Articles::categoryText($cat, $lang) : null;
        // pagina a sé: niente categoria, niente "Articoli ›", niente date in cima
        $isPage = empty($row['category_id']);
        $path = Articles::path((string) $row['slug'], $row['category_id'] ?? 0, $lang);

        // lingue in cui l'articolo esiste (pubblicato)
        $alts = [];
        if (!$preview && !empty($row['article_id'])) {
            foreach (Articles::translations((int) $row['article_id']) as $code => $tr) {
                if ($tr['status'] === 'published' || $code === $lang) {
                    $alts[$code] = Articles::path((string) $tr['slug'], $row['category_id'] ?? 0, $code);
                }
            }
        }
        App::get()->alternates = $alts ?: [$lang => $path];
        App::get()->alternatesFallback = $isPage ? '/' : '/articles';

        $toc = json_decode((string) $row['toc'], true) ?: [];
        $html = ArticleRenderer::localize((string) $row['html']);
        $hasDiagrams = strpos($html, 'data-diagram=') !== false;
        if ($hasDiagrams) {
            push_script('js/pages/diagrams.js');
        }
        $cover = !empty($row['cover_media']) ? Media::find((int) $row['cover_media']) : null;
        $others = ($cat && !$preview) ? Articles::published($lang, $cat['id'], 6, (int) ($row['article_id'] ?? 0)) : [];
        $published = (string) ($row['published_at'] ?: $row['updated_at'] ?? now());
        $modified = (string) ($row['updated_at'] ?? now());

        $crumbs = $isPage ? [[t('nav.home'), '/']] : [[t('nav.home'), '/'], [t('nav.articles'), '/articles']];
        if ($cat) {
            $crumbs[] = [$catText['name'], Articles::categoryPath($cat, $lang)];
        }
        $crumbs[] = [(string) $row['title'], $path];

        // titolo e descrizione per Google: quelli scritti apposta, altrimenti quelli della pagina
        // (per la descrizione, alla fine, le prime righe dell'articolo)
        $seoTitle = trim((string) ($row['seo_title'] ?? ''));
        $description = trim((string) ($row['seo_description'] ?? ''));
        if ($description === '') {
            $description = (string) $row['description'] !== '' ? (string) $row['description'] : (string) ($row['excerpt'] ?? '');
        }
        page('articles/show', [
            'title' => $seoTitle !== '' ? $seoTitle : (string) $row['title'],
            'description' => $description !== '' ? $description : null,
            'ogArticle' => $isPage ? null : [
                'published' => date('c', strtotime($published) ?: time()),
                'modified' => date('c', strtotime($modified) ?: time()),
                'section' => $catText['name'] ?? '',
            ],
            'bodyClass' => 'page-guide page-article',
            'ogType' => 'article',
            'noindex' => $draft || $preview,
            'ogImageCustom' => $cover ? [
                'url' => absolute_url('/media/' . $cover['file'], ''),
                'width' => (int) $cover['width'],
                'height' => (int) $cover['height'],
                'alt' => (string) ($row['cover_alt'] ?? ''),
            ] : null,
            'config' => $hasDiagrams ? js_config() : null,
            'row' => $row,
            'html' => $html,
            'toc' => $toc,
            'category' => $cat,
            'categoryText' => $catText,
            'isPage' => $isPage,
            'others' => $others,
            'draft' => $draft,
            'preview' => $preview,
            'published' => $published,
            'modified' => $modified,
            'schema' => [
                array_filter([
                    '@type' => 'Article',
                    'headline' => mb_substr($seoTitle !== '' ? $seoTitle : (string) $row['title'], 0, 110),
                    'description' => $description !== '' ? $description : null,
                    'inLanguage' => $lang,
                    'url' => absolute_url($path),
                    'mainEntityOfPage' => absolute_url($path),
                    'image' => $cover ? absolute_url('/media/' . $cover['file'], '') : og_image(),
                    'datePublished' => date('c', strtotime($published) ?: time()),
                    'dateModified' => date('c', strtotime($modified) ?: time()),
                    'articleSection' => $catText['name'] ?? null,
                    'author' => ['@id' => absolute_url('/', '') . '#organization'],
                    'publisher' => ['@id' => absolute_url('/', '') . '#organization'],
                    'isAccessibleForFree' => true,
                ]),
                schema_publisher(),
                schema_breadcrumb($crumbs),
            ],
        ]);
    }

    /**
     * Categorie con i loro articoli pubblicati nella lingua, nell'ordine scelto.
     * @return array<int,array{category:array,text:array,articles:array}>
     */
    private function groups(string $lang): array
    {
        $byCat = [];
        foreach (Articles::published($lang) as $a) {
            $byCat[(int) $a['category_id']][] = $a;
        }
        $out = [];
        foreach (Articles::categories() as $id => $cat) {
            if (!empty($byCat[$id])) {
                $out[] = ['category' => $cat, 'text' => Articles::categoryText($cat, $lang), 'articles' => $byCat[$id]];
            }
        }
        return $out;
    }

    /** Immagini di copertina degli articoli elencati: id → riga di media */
    private function covers(array $groups): array
    {
        $ids = [];
        foreach ($groups as $g) {
            foreach ($g['articles'] as $a) {
                if (!empty($a['cover_media'])) {
                    $ids[] = (int) $a['cover_media'];
                }
            }
        }
        return Media::findMany($ids);
    }
}
