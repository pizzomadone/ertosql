<?php push_script('js/pages/home.js'); ?>
<section class="hero">
    <div class="wrap hero-grid">
        <div>
            <h1><?= e(t('home.title')) ?></h1>
            <p class="hero-lead"><?= e(t('home.lead')) ?></p>
            <div class="hero-actions">
                <a class="btn btn-primary btn-large" href="<?= e(url('/editor')) ?>"><?= e(t('home.cta_start')) ?></a>
                <a class="btn btn-ghost btn-large" href="<?= e(url('/examples')) ?>"><?= e(t('home.cta_examples')) ?></a>
            </div>
            <p class="hero-note"><?= e(t('home.no_account', ['days' => (string) config('guest_retention_days', 15)])) ?></p>
        </div>

        <figure class="demo" aria-label="<?= e(t('home.demo_label')) ?>">
            <div class="demo-canvas squared" id="demo-canvas"></div>
            <div class="demo-controls" id="demo-controls">
                <p><?= e(t('home.demo_try')) ?></p>
            </div>
            <pre class="demo-sql code" id="demo-sql"><code></code></pre>
        </figure>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2><?= e(t('home.notations_title')) ?></h2>
            <p><?= e(t('home.notations_lead')) ?></p>
        </div>
        <div class="notations">
            <article class="notation-card">
                <div class="preview squared" data-preview="box"></div>
                <div class="notation-card-body">
                    <h3><?= e(t('editor.notation_box')) ?></h3>
                    <p class="fit-for"><?= e(t('editor.notation_box_for')) ?></p>
                    <p><?= e(t('home.notation_box_text')) ?></p>
                    <a class="btn btn-ghost" href="<?= e(url('/editor', ['notation' => 'box'])) ?>"><?= e(t('home.start_with_box')) ?></a>
                </div>
            </article>
            <article class="notation-card">
                <div class="preview squared" data-preview="chen"></div>
                <div class="notation-card-body">
                    <h3><?= e(t('editor.notation_chen')) ?></h3>
                    <p class="fit-for"><?= e(t('editor.notation_chen_for')) ?></p>
                    <p><?= e(t('home.notation_chen_text')) ?></p>
                    <a class="btn btn-ghost" href="<?= e(url('/editor', ['notation' => 'chen'])) ?>"><?= e(t('home.start_with_chen')) ?></a>
                </div>
            </article>
            <article class="notation-card">
                <div class="preview squared" data-preview="crow"></div>
                <div class="notation-card-body">
                    <h3><?= e(t('editor.notation_crow')) ?></h3>
                    <p class="fit-for"><?= e(t('editor.notation_crow_for')) ?></p>
                    <p><?= e(t('home.notation_crow_text')) ?></p>
                    <a class="btn btn-ghost" href="<?= e(url('/editor', ['notation' => 'crow'])) ?>"><?= e(t('home.start_with_crow')) ?></a>
                </div>
            </article>
        </div>
    </div>
</section>

<section class="section">
    <div class="wrap import-band">
        <div>
            <h2><?= e(t('home.import_title')) ?></h2>
            <p><?= e(t('home.import_text')) ?></p>
            <a class="btn btn-primary" href="<?= e(url('/sql-to-er-diagram')) ?>"><?= e(t('home.import_cta')) ?></a>
        </div>
        <pre class="code import-snippet" aria-hidden="true"><code><span class="tok-kw">CREATE TABLE</span> orders (
  id <span class="tok-type">INT</span> <span class="tok-kw">PRIMARY KEY</span>,
  placed_at <span class="tok-type">DATE</span> <span class="tok-kw">NOT NULL</span>,
  customer_id <span class="tok-type">INT</span> <span class="tok-kw">NOT NULL</span>
    <span class="tok-kw">REFERENCES</span> customers(id)
);</code></pre>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2><?= e(t('home.steps_title')) ?></h2>
        </div>
        <ol class="steps">
            <li><h3><?= e(t('home.step1_title')) ?></h3><p><?= e(t('home.step1_text')) ?></p></li>
            <li><h3><?= e(t('home.step2_title')) ?></h3><p><?= e(t('home.step2_text')) ?></p></li>
            <li><h3><?= e(t('home.step3_title')) ?></h3><p><?= e(t('home.step3_text')) ?></p></li>
        </ol>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2><?= e(t('home.features_title')) ?></h2>
        </div>
        <ul class="features">
            <?php foreach (['comments', 'relattrs', 'weak', 'warnings', 'dialects', 'share', 'export', 'reading'] as $f): ?>
                <li><strong><?= e(t('home.feature_' . $f)) ?></strong><span><?= e(t('home.feature_' . $f . '_text')) ?></span></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<?php if (!empty($articles)): ?>
<section class="section" aria-labelledby="home-articles-title">
    <div class="wrap">
        <div class="section-head home-articles-head">
            <h2 id="home-articles-title"><?= e(t('home.articles_title')) ?></h2>
            <a href="<?= e(url('/articles')) ?>"><?= e(t('home.articles_all')) ?></a>
        </div>
        <ul class="home-articles">
            <?php foreach ($articles as $a): $cover = $articleCovers[(int) ($a['cover_media'] ?? 0)] ?? null;
                $summary = (string) $a['description'] !== '' ? (string) $a['description'] : (string) $a['excerpt']; ?>
                <li class="home-article">
                    <?php if ($cover): ?>
                        <img src="<?= e(\App\Media::url((string) ($cover['small'] ?: $cover['file']))) ?>" alt="" width="<?= (int) $cover['width'] ?>" height="<?= (int) $cover['height'] ?>" loading="lazy" decoding="async">
                    <?php endif; ?>
                    <h3><a href="<?= e(url(\App\Articles::path((string) $a['slug'], $a['category_id'], \App\I18n::lang()))) ?>"><?= e($a['title']) ?></a></h3>
                    <?php if ($summary !== ''): ?>
                        <p><?= e($summary) ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<section class="section">
    <div class="wrap teacher">
        <div>
            <h2><?= e(t('home.teacher_title')) ?></h2>
            <p><?= e(t('home.teacher_text')) ?> <a href="<?= e(url('/guide')) ?>"><?= e(t('home.teacher_link')) ?></a></p>
        </div>
        <aside class="callout">
            <strong><?= e(t('home.callout_title')) ?></strong>
            <?= e(t('home.callout_text')) ?>
        </aside>
    </div>
</section>
