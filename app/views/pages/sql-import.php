<?php
push_script('js/pages/sql-import.js');
$notations = ['crow', 'box', 'chen'];
$rows = ['table', 'fk', 'junction', 'weak', 'isa', 'self'];
?>
<header class="page-head wrap sqlp-head">
    <h1><?= e(t('sqlpage.title')) ?></h1>
    <p class="sqlp-lead"><?= e(t('sqlpage.lead')) ?></p>
</header>

<section class="wrap sqlp-tool" aria-labelledby="sqlp-label"
         data-empty-error="<?= e(t('sqlpage.empty_error')) ?>"
         data-storage-error="<?= e(t('sqlpage.storage_error')) ?>">
    <div class="sqlp-grid">
        <div class="sqlp-input">
            <div class="sqlp-bar">
                <label id="sqlp-label" for="sqlp-text"><?= e(t('sqlpage.label')) ?></label>
                <span class="sqlp-bar-actions">
                    <button type="button" class="btn btn-ghost btn-small" id="sqlp-file-btn"><?= e(t('sqlimport.open_file')) ?></button>
                    <button type="button" class="linkish" id="sqlp-sample"><?= e(t('sqlimport.sample')) ?></button>
                </span>
                <input type="file" id="sqlp-file" accept=".sql,.ddl,.txt,text/plain,application/sql" hidden>
            </div>
            <textarea id="sqlp-text" class="sqlp-code" spellcheck="false" autocapitalize="off" autocomplete="off"
                      placeholder="CREATE TABLE customers (&#10;  id INT PRIMARY KEY,&#10;  name VARCHAR(100) NOT NULL&#10;);"></textarea>
        </div>
        <div class="sqlp-preview squared" id="sqlp-preview" role="region" aria-label="<?= e(t('sqlpage.preview_label')) ?>">
            <p class="sqlp-preview-empty"><?= e(t('sqlpage.preview_empty')) ?></p>
            <div class="sqlp-svg" id="sqlp-svg"></div>
            <p class="sqlp-count" id="sqlp-count" aria-live="polite"></p>
        </div>
    </div>
    <div class="sqlp-actions">
        <div class="sqlp-notation">
            <span id="sqlp-notation-label"><?= e(t('sqlimport.notation')) ?></span>
            <div class="seg" role="radiogroup" aria-labelledby="sqlp-notation-label">
                <?php foreach ($notations as $i => $n): ?>
                    <button type="button" class="seg-btn" role="radio" data-notation="<?= e($n) ?>" aria-checked="<?= $i === 0 ? 'true' : 'false' ?>"><?= e(t('editor.notation_short_' . $n)) ?></button>
                <?php endforeach; ?>
            </div>
        </div>
        <button type="button" class="btn btn-primary btn-large" id="sqlp-go"><?= e(t('sqlpage.submit')) ?></button>
    </div>
    <p class="field-error sqlp-error" id="sqlp-error" role="alert" hidden></p>
    <p class="sqlp-privacy"><?= e(t('sqlpage.privacy')) ?></p>
</section>

<section class="section">
    <div class="wrap sqlp-two">
        <div>
            <h2><?= e(t('sqlpage.dialects_title')) ?></h2>
            <p><?= e(t('sqlpage.dialects_text')) ?></p>
        </div>
        <div>
            <h2><?= e(t('sqlpage.then_title')) ?></h2>
            <p><?= e(t('sqlpage.then_edit')) ?></p>
            <p><?= e(t('sqlpage.then_export')) ?></p>
            <p><?= e(t('sqlpage.then_share')) ?></p>
        </div>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="section-head">
            <h2><?= e(t('sqlpage.mapping_title')) ?></h2>
        </div>
        <table class="sqlp-map">
            <thead>
                <tr><th scope="col"><?= e(t('sqlpage.map_head_sql')) ?></th><th scope="col"><?= e(t('sqlpage.map_head_er')) ?></th></tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r): ?>
                    <tr><th scope="row"><?= e(t('sqlpage.map_' . $r)) ?></th><td><?= e(t('sqlpage.map_' . $r . '_er')) ?></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="section sqlp-faq-section">
    <div class="wrap wrap-narrow sqlp-faq">
        <h2><?= e(t('sqlpage.faq_title')) ?></h2>
        <?php foreach ([1, 2, 3, 4, 5] as $i): ?>
            <details>
                <summary><?= e(t('sqlpage.q_' . $i)) ?></summary>
                <p><?= e(t('sqlpage.a_' . $i)) ?></p>
            </details>
        <?php endforeach; ?>
    </div>
</section>
