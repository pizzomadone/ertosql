<?php
declare(strict_types=1);

namespace App\Controllers;

use App\ArticleRenderer;
use App\Articles;
use App\Auth;
use App\Csrf;
use App\I18n;
use App\Media;
use App\Projects;
use App\Slug;

/** Pannello: articoli, categorie e immagini */
final class AdminArticlesController
{
    // ------------------------------------------------------------------
    // Elenco degli articoli
    // ------------------------------------------------------------------
    public function index(): void
    {
        Auth::requireAdmin();
        $categories = Articles::categories();
        $texts = [];
        foreach (db()->all('SELECT article_id, lang, slug, title, status, updated_at FROM article_texts') as $t) {
            $texts[(int) $t['article_id']][(string) $t['lang']] = $t;
        }
        $uiLang = I18n::lang();
        $articles = [];
        foreach (db()->all('SELECT * FROM articles ORDER BY position, id DESC') as $a) {
            $tr = $texts[(int) $a['id']] ?? [];
            $main = $tr[$uiLang] ?? (reset($tr) ?: null);
            $updated = $a['updated_at'];
            foreach ($tr as $t) {
                $updated = max($updated, $t['updated_at']);
            }
            $articles[] = [
                'id' => (int) $a['id'],
                'title' => $main ? (string) $main['title'] : '#' . $a['id'],
                'mainLang' => $main ? (string) $main['lang'] : $uiLang,
                'mainSlug' => $main ? (string) $main['slug'] : '',
                'category' => isset($categories[(int) $a['category_id']]) ? Articles::categoryText($categories[(int) $a['category_id']], $uiLang)['name'] : null,
                'position' => (int) $a['position'],
                'texts' => $tr,
                'updated' => (string) $updated,
            ];
        }
        page('admin/articles', [
            'title' => t('article_admin.title'),
            'noindex' => true,
            'articles' => $articles,
            'hasCategories' => (bool) $categories,
        ]);
    }

    // ------------------------------------------------------------------
    // Editor
    // ------------------------------------------------------------------
    public function create(): void
    {
        Auth::requireAdmin();
        $lang = $this->lang((string) ($_GET['lang'] ?? I18n::lang()));
        $this->editor([
            'article' => ['id' => 0, 'category_id' => (int) ($_GET['category'] ?? 0), 'position' => 0],
            'text' => ['id' => 0, 'lang' => $lang, 'slug' => '', 'title' => '', 'description' => '', 'seo_title' => '', 'seo_description' => '', 'status' => 'draft', 'blocks' => []],
            'copiedFrom' => null,
        ]);
    }

    public function edit(string $id, string $lang): void
    {
        Auth::requireAdmin();
        $article = db()->one('SELECT * FROM articles WHERE id = ?', [(int) $id]);
        if (!$article || !isset(I18n::available()[$lang])) {
            abort(404);
        }
        $translations = Articles::translations((int) $id);
        $copiedFrom = null;
        if (isset($translations[$lang])) {
            $row = db()->one('SELECT * FROM article_texts WHERE id = ?', [(int) $translations[$lang]['id']]);
            $text = [
                'id' => (int) $row['id'], 'lang' => $lang, 'slug' => (string) $row['slug'], 'title' => (string) $row['title'],
                'description' => (string) $row['description'], 'status' => (string) $row['status'],
                'seo_title' => (string) ($row['seo_title'] ?? ''), 'seo_description' => (string) ($row['seo_description'] ?? ''),
                'blocks' => ArticleRenderer::normalize((string) $row['blocks']),
            ];
        } else {
            // nuova traduzione: si parte dalla copia di una versione esistente (testo e immagini)
            $from = (string) ($_GET['from'] ?? '');
            if (!isset($translations[$from])) {
                $from = isset($translations[(string) config('default_lang', 'en')]) ? (string) config('default_lang', 'en') : (string) array_key_first($translations);
            }
            $blocks = [];
            $title = '';
            $description = '';
            $seoTitle = '';
            $seoDescription = '';
            if ($from !== '' && isset($translations[$from])) {
                $src = db()->one('SELECT * FROM article_texts WHERE id = ?', [(int) $translations[$from]['id']]);
                $blocks = ArticleRenderer::normalize((string) $src['blocks']);
                $title = (string) $src['title'];
                $description = (string) $src['description'];
                $seoTitle = (string) ($src['seo_title'] ?? '');
                $seoDescription = (string) ($src['seo_description'] ?? '');
                $copiedFrom = $from;
            }
            $text = [
                'id' => 0, 'lang' => $lang, 'slug' => '', 'title' => $title, 'description' => $description,
                'seo_title' => $seoTitle, 'seo_description' => $seoDescription, 'status' => 'draft', 'blocks' => $blocks,
            ];
        }
        $this->editor([
            'article' => ['id' => (int) $article['id'], 'category_id' => (int) $article['category_id'], 'position' => (int) $article['position']],
            'text' => $text,
            'copiedFrom' => $copiedFrom,
        ]);
    }

    public function save(): void
    {
        Auth::requireAdmin();
        Csrf::check();
        $in = $this->input();
        $errors = $this->validate($in);
        if ($errors) {
            flash('error', t('article_admin.save_failed'));
            $this->editor($this->stateFromInput($in), $errors);
            return;
        }
        $db = db();
        $now = now();
        $cols = Articles::renderColumns($in['blocks']);
        $articleId = $db->transaction(function () use ($in, $now, $cols): int {
            $db = db();
            $articleId = $in['article_id'];
            // categoria 0: pagina a sé (nessuna categoria)
            $categoryId = $in['category_id'] > 0 ? $in['category_id'] : null;
            if ($articleId === 0) {
                $articleId = $db->insert('articles', [
                    'category_id' => $categoryId, 'position' => $in['position'],
                    'created_by' => Auth::id(), 'created_at' => $now, 'updated_at' => $now,
                ]);
            } else {
                $db->update('articles', ['category_id' => $categoryId, 'position' => $in['position'], 'updated_at' => $now], 'id = :id', ['id' => $articleId]);
            }
            $existing = $db->one('SELECT id, published_at FROM article_texts WHERE article_id = ? AND lang = ?', [$articleId, $in['lang']]);
            $row = array_merge($cols, [
                'slug' => $in['slug'],
                'title' => $in['title'],
                'description' => $in['description'],
                'seo_title' => $in['seo_title'],
                'seo_description' => $in['seo_description'],
                'status' => $in['status'],
                'updated_at' => $now,
            ]);
            if ($in['status'] === 'published' && (!$existing || empty($existing['published_at']))) {
                $row['published_at'] = $now;
            }
            if ($existing) {
                $db->update('article_texts', $row, 'id = :id', ['id' => (int) $existing['id']]);
            } else {
                $db->insert('article_texts', array_merge($row, ['article_id' => $articleId, 'lang' => $in['lang'], 'created_at' => $now]));
            }
            return $articleId;
        });
        Articles::refreshPublishedLangs();
        flash('success', t($in['status'] === 'published' ? 'article_admin.saved_published' : 'article_admin.saved_draft'));
        redirect('/admin/articles/' . $articleId . '/edit/' . $in['lang']);
    }

    /** Anteprima con le modifiche non ancora salvate, nella lingua dell'articolo */
    public function preview(): void
    {
        Auth::requireAdmin();
        Csrf::check();
        $in = $this->input();
        I18n::setLang($in['lang']);
        $cols = Articles::renderColumns($in['blocks']);
        $row = array_merge($cols, [
            'article_id' => $in['article_id'],
            'lang' => $in['lang'],
            'slug' => $in['slug'] !== '' ? $in['slug'] : 'preview',
            'title' => $in['title'] !== '' ? $in['title'] : t('article_admin.untitled'),
            'description' => $in['description'],
            'seo_title' => $in['seo_title'],
            'seo_description' => $in['seo_description'],
            'category_id' => $in['category_id'],
            'status' => $in['status'],
            'published_at' => null,
            'updated_at' => now(),
        ]);
        header('X-Robots-Tag: noindex');
        (new ArticlesController())->render($row, true, true);
    }

    public function delete(string $id): void
    {
        Auth::requireAdmin();
        Csrf::check();
        Articles::deleteArticle((int) $id);
        flash('success', t('article_admin.deleted'));
        redirect('/admin/articles');
    }

    public function deleteTranslation(string $id, string $lang): void
    {
        Auth::requireAdmin();
        Csrf::check();
        $translations = Articles::translations((int) $id);
        if (!isset($translations[$lang])) {
            redirect('/admin/articles');
        }
        if (count($translations) <= 1) {
            Articles::deleteArticle((int) $id);
        } else {
            db()->run('DELETE FROM article_texts WHERE id = ?', [(int) $translations[$lang]['id']]);
            Articles::refreshPublishedLangs();
        }
        flash('success', t('article_admin.translation_deleted', ['lang' => I18n::available()[$lang] ?? $lang]));
        redirect('/admin/articles');
    }

    // ------------------------------------------------------------------
    // Categorie
    // ------------------------------------------------------------------
    public function categories(): void
    {
        Auth::requireAdmin();
        $editId = (int) ($_GET['edit'] ?? 0);
        $cats = Articles::categories();
        $form = ['id' => 0, 'position' => count($cats) + 1, 'texts' => []];
        if ($editId && isset($cats[$editId])) {
            $form = $cats[$editId];
        }
        $this->categoriesPage($form, []);
    }

    public function saveCategory(): void
    {
        Auth::requireAdmin();
        Csrf::check();
        $id = (int) ($_POST['id'] ?? 0);
        $position = (int) ($_POST['position'] ?? 0);
        $texts = [];
        $errors = [];
        foreach (array_keys(I18n::available()) as $lang) {
            $name = mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($_POST['name'][$lang] ?? '')) ?? ''), 0, 120);
            $slug = trim((string) ($_POST['slug'][$lang] ?? ''));
            $desc = mb_substr(trim((string) ($_POST['description'][$lang] ?? '')), 0, 300);
            if ($name === '') {
                continue;
            }
            $slug = $slug === '' ? Slug::make($name) : $slug;
            if (!Slug::valid($slug)) {
                $errors['slug_' . $lang] = t('article_admin.err_slug');
            } elseif (Articles::reservedCategorySlug($slug)) {
                $errors['slug_' . $lang] = t('article_admin.err_slug_reserved', ['slug' => $slug]);
            } elseif (db()->value('SELECT category_id FROM article_category_texts WHERE lang = ? AND slug = ? AND category_id <> ?', [$lang, $slug, $id])) {
                $errors['slug_' . $lang] = t('article_admin.err_slug_taken');
            } elseif (Articles::pageSlugTaken($lang, $slug)) {
                $errors['slug_' . $lang] = t('article_admin.err_slug_page', ['slug' => $slug]);
            }
            $texts[$lang] = ['name' => $name, 'slug' => $slug, 'description' => $desc];
        }
        if (!$texts) {
            $errors['name'] = t('article_admin.err_category_name');
        }
        if ($errors) {
            $this->categoriesPage(['id' => $id, 'position' => $position, 'texts' => $texts], $errors);
            return;
        }
        $now = now();
        db()->transaction(function () use (&$id, $position, $texts, $now): void {
            $db = db();
            if ($id > 0 && $db->value('SELECT id FROM article_categories WHERE id = ?', [$id])) {
                $db->update('article_categories', ['position' => $position, 'updated_at' => $now], 'id = :id', ['id' => $id]);
            } else {
                $id = $db->insert('article_categories', ['position' => $position, 'created_at' => $now, 'updated_at' => $now]);
            }
            $db->run('DELETE FROM article_category_texts WHERE category_id = ?', [$id]);
            foreach ($texts as $lang => $t) {
                $db->insert('article_category_texts', array_merge($t, ['category_id' => $id, 'lang' => $lang]));
            }
        });
        Articles::forgetCategories();
        flash('success', t('article_admin.category_saved'));
        redirect('/admin/articles/categories');
    }

    public function deleteCategory(string $id): void
    {
        Auth::requireAdmin();
        Csrf::check();
        $count = (int) db()->value('SELECT COUNT(*) FROM articles WHERE category_id = ?', [(int) $id]);
        if ($count > 0) {
            flash('error', t('article_admin.category_not_empty', ['count' => (string) $count]));
        } else {
            db()->run('DELETE FROM article_category_texts WHERE category_id = ?', [(int) $id]);
            db()->run('DELETE FROM article_categories WHERE id = ?', [(int) $id]);
            flash('success', t('article_admin.category_deleted'));
        }
        redirect('/admin/articles/categories');
    }

    // ------------------------------------------------------------------
    // Immagini
    // ------------------------------------------------------------------
    public function media(): void
    {
        Auth::requireAdmin();
        $items = Media::all();
        $usage = [];
        foreach (db()->all("SELECT media_ids FROM article_texts WHERE media_ids <> ''") as $r) {
            foreach (array_filter(explode(',', (string) $r['media_ids'])) as $mid) {
                $usage[(int) $mid] = ($usage[(int) $mid] ?? 0) + 1;
            }
        }
        page('admin/media', [
            'title' => t('article_admin.media_title'),
            'noindex' => true,
            'items' => $items,
            'usage' => $usage,
            'maxMb' => Media::maxMb(),
        ]);
    }

    public function upload(): void
    {
        Auth::requireAdmin();
        $json = strpos((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false;
        // un file troppo grande per il server svuota la richiesta, gettone di sicurezza compreso
        if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $msg = t('article_admin.media_err_size', ['mb' => (string) Media::maxMb()]);
            if ($json) {
                json_response(['ok' => false, 'error' => $msg], 413);
            }
            flash('error', $msg);
            redirect('/admin/media');
        }
        Csrf::check();
        $files = $this->files('files');
        if (isset($_FILES['file'])) {
            $files[] = $_FILES['file'];
        }
        $saved = [];
        $errors = [];
        foreach (array_slice($files, 0, 30) as $f) {
            $res = Media::upload($f);
            if (is_array($res)) {
                $saved[] = Media::toApi($res);
            } else {
                $errors[] = ((string) ($f['name'] ?? '')) . ': ' . $res;
            }
        }
        if ($json) {
            if (!$saved) {
                json_response(['ok' => false, 'error' => $errors[0] ?? t('article_admin.media_err_upload')], 422);
            }
            json_response(['ok' => true, 'media' => $saved[0], 'all' => $saved, 'errors' => $errors]);
        }
        if ($saved) {
            flash('success', t('article_admin.media_uploaded', ['count' => (string) count($saved)]));
        }
        foreach ($errors as $err) {
            flash('error', $err);
        }
        redirect('/admin/media');
    }

    public function deleteMedia(string $id): void
    {
        Auth::requireAdmin();
        Csrf::check();
        if (Media::delete((int) $id)) {
            flash('success', t('article_admin.media_deleted'));
        } elseif (Media::find((int) $id)) {
            flash('error', t('article_admin.media_in_use'));
        }
        redirect('/admin/media');
    }

    public function renameMedia(string $id): void
    {
        Auth::requireAdmin();
        Csrf::check();
        $error = Media::rename((int) $id, (string) ($_POST['file'] ?? ''));
        flash($error === null ? 'success' : 'error', $error ?? t('article_admin.media_renamed'));
        redirect('/admin/media');
    }

    public function mediaJson(): void
    {
        Auth::requireAdmin();
        json_response(['ok' => true, 'media' => array_map([Media::class, 'toApi'], Media::all())]);
    }

    // ------------------------------------------------------------------
    // Diagrammi dai progetti dell'amministratore
    // ------------------------------------------------------------------
    public function projectsJson(): void
    {
        Auth::requireAdmin();
        $out = [];
        foreach (Projects::listForUser((int) Auth::id()) as $p) {
            $out[] = ['id' => (int) $p['id'], 'title' => (string) $p['title'], 'notation' => (string) $p['notation'], 'updated' => format_date((string) $p['updated_at'], true)];
        }
        json_response(['ok' => true, 'projects' => $out]);
    }

    public function projectJson(string $id): void
    {
        Auth::requireAdmin();
        $p = Projects::find((int) $id);
        if (!$p || (int) $p['user_id'] !== (int) Auth::id()) {
            json_response(['ok' => false, 'error' => t('errors.http_404')], 404);
        }
        $model = json_decode((string) $p['data'], true);
        if (!is_array($model)) {
            json_response(['ok' => false, 'error' => t('errors.invalid_project')], 422);
        }
        $model['notation'] = (string) $p['notation'];
        json_response([
            'ok' => true,
            'project' => (int) $p['id'],
            'title' => (string) $p['title'],
            'token' => (int) $p['share_enabled'] === 1 ? (string) $p['share_token'] : '',
            'model' => $model,
        ]);
    }

    // ------------------------------------------------------------------
    private function lang(string $lang): string
    {
        return isset(I18n::available()[$lang]) ? $lang : (string) config('default_lang', 'en');
    }

    /** @return array<string,mixed> */
    private function input(): array
    {
        $one = function (string $key, int $max): string {
            return mb_substr(trim(preg_replace('/\s+/u', ' ', (string) ($_POST[$key] ?? '')) ?? ''), 0, $max);
        };
        $lang = $this->lang((string) ($_POST['lang'] ?? ''));
        $title = $one('title', 200);
        $slug = strtolower($one('slug', 160));
        $slugAuto = $slug === '';
        if ($slugAuto) {
            $slug = Slug::make($title);
        }
        return [
            'article_id' => max(0, (int) ($_POST['article_id'] ?? 0)),
            'lang' => $lang,
            'title' => $title,
            'slug' => $slug,
            'slug_auto' => $slugAuto,
            'description' => $one('description', 300),
            'seo_title' => $one('seo_title', 200),
            'seo_description' => $one('seo_description', 300),
            'category_id' => max(0, (int) ($_POST['category_id'] ?? 0)),
            'position' => (int) ($_POST['position'] ?? 0),
            'status' => ($_POST['status'] ?? '') === 'published' ? 'published' : 'draft',
            'blocks' => ArticleRenderer::normalize((string) ($_POST['blocks'] ?? '[]')),
        ];
    }

    /** @return array<string,string> */
    private function validate(array &$in): array
    {
        $errors = [];
        if ($in['article_id'] > 0 && !db()->value('SELECT id FROM articles WHERE id = ?', [$in['article_id']])) {
            abort(404);
        }
        $textId = $in['article_id'] > 0 ? (int) db()->value('SELECT id FROM article_texts WHERE article_id = ? AND lang = ?', [$in['article_id'], $in['lang']]) : 0;
        if ($in['title'] === '') {
            $errors['title'] = t('article_admin.err_title');
        }
        if ($in['slug_auto'] && $in['slug'] !== '') {
            $in['slug'] = Articles::freeSlug($in['lang'], $in['slug'], $textId);
        } elseif ($in['slug'] !== '' && !Slug::valid($in['slug'])) {
            $errors['slug'] = t('article_admin.err_slug');
        } elseif ($in['slug'] !== '' && Articles::slugTaken($in['lang'], $in['slug'], $textId)) {
            $errors['slug'] = t('article_admin.err_slug_taken');
        }
        if ($in['category_id'] > 0 && !db()->value('SELECT id FROM article_categories WHERE id = ?', [$in['category_id']])) {
            $errors['category_id'] = t('article_admin.err_category');
        }
        if ($in['category_id'] === 0 && !isset($errors['slug']) && $in['slug'] !== '') {
            // pagina a sé: l'indirizzo sta subito dopo la lingua, come le pagine fisse e le categorie
            $problem = Articles::pageSlugProblem($in['lang'], $in['slug']);
            if ($problem !== null) {
                $errors['slug'] = t($problem[0], $problem[1]);
            } elseif ($in['article_id'] > 0) {
                // la categoria vale per tutte le lingue: anche le altre traduzioni devono andare bene
                foreach (Articles::translations($in['article_id']) as $code => $tr) {
                    if ($code !== $in['lang'] && Articles::pageSlugProblem((string) $code, (string) $tr['slug']) !== null) {
                        $errors['category_id'] = t('article_admin.err_page_other_lang', [
                            'lang' => I18n::available()[$code] ?? $code, 'slug' => (string) $tr['slug'],
                        ]);
                        break;
                    }
                }
            }
        }
        if ($in['status'] === 'published') {
            foreach ($in['blocks'] as $b) {
                if ($b['type'] === 'image' && $b['media'] > 0 && $b['alt'] === '') {
                    $errors['blocks'] = t('article_admin.err_alt');
                    break;
                }
            }
        }
        return $errors;
    }

    private function stateFromInput(array $in): array
    {
        return [
            'article' => ['id' => $in['article_id'], 'category_id' => $in['category_id'], 'position' => $in['position']],
            'text' => [
                'id' => 0, 'lang' => $in['lang'], 'slug' => $in['slug_auto'] ? '' : $in['slug'], 'title' => $in['title'],
                'description' => $in['description'], 'seo_title' => $in['seo_title'], 'seo_description' => $in['seo_description'],
                'status' => $in['status'], 'blocks' => $in['blocks'],
            ],
            'copiedFrom' => null,
        ];
    }

    /** @param array<string,mixed> $state */
    private function editor(array $state, array $errors = []): void
    {
        $article = $state['article'];
        $text = $state['text'];
        $translations = $article['id'] ? Articles::translations((int) $article['id']) : [];
        $mediaIds = [];
        foreach ($text['blocks'] as $b) {
            if ($b['type'] === 'image' && $b['media'] > 0) {
                $mediaIds[] = $b['media'];
            }
        }
        $uiLang = I18n::lang();
        $cats = [];
        $catSlugs = [];
        foreach (Articles::categories() as $c) {
            $cats[] = ['id' => $c['id'], 'name' => Articles::categoryText($c, $uiLang)['name']];
            foreach (array_keys(I18n::available()) as $code) {
                $catSlugs[$c['id']][$code] = Articles::categoryText($c, $code)['slug'];
            }
        }
        push_script('js/pages/article-editor.js');
        page('admin/article_edit', [
            'title' => $text['title'] !== '' ? $text['title'] : t('article_admin.new_title'),
            'noindex' => true,
            'bodyClass' => 'page-admin page-article-edit',
            'article' => $article,
            'text' => $text,
            'translations' => $translations,
            'categories' => $cats,
            'catSlugs' => $catSlugs,
            'copiedFrom' => $state['copiedFrom'],
            'errors' => $errors,
            'config' => js_config([
                'article' => [
                    'blocks' => $text['blocks'],
                    'media' => array_map([Media::class, 'toApi'], array_values(Media::findMany($mediaIds))),
                    'lang' => $text['lang'],
                    'defaultLang' => (string) config('default_lang', 'en'),
                    'catSlugs' => (object) $catSlugs,
                    'isNew' => (int) $text['id'] === 0,
                    'maxMb' => Media::maxMb(),
                    'urls' => [
                        'upload' => url('/admin/media'),
                        'media' => url('/admin/media.json'),
                        'projects' => url('/admin/articles/projects.json'),
                        'project' => url('/admin/articles/project/'),
                    ],
                ],
            ], ['article_admin']),
        ]);
    }

    /** File di un campo multiplo (name="files[]") come elenco di singoli file */
    private function files(string $field): array
    {
        $f = $_FILES[$field] ?? null;
        if (!$f || !is_array($f['name'] ?? null)) {
            return [];
        }
        $out = [];
        foreach (array_keys($f['name']) as $i) {
            $out[] = ['name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
        }
        return $out;
    }

    private function categoriesPage(array $form, array $errors): void
    {
        $counts = [];
        foreach (db()->all('SELECT category_id, COUNT(*) AS n FROM articles WHERE category_id IS NOT NULL GROUP BY category_id') as $r) {
            $counts[(int) $r['category_id']] = (int) $r['n'];
        }
        page('admin/article_categories', [
            'title' => t('article_admin.categories_title'),
            'noindex' => true,
            'categories' => Articles::categories(),
            'counts' => $counts,
            'form' => $form,
            'errors' => $errors,
        ]);
    }
}
