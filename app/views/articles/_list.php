<?php
/**
 * Elenco di articoli (titolo, descrizione, immagine piccola).
 * @var array<int,array<string,mixed>> $items @var array<int,array<string,mixed>> $covers
 * @var string|null $headingTag tag dei titoli (h2/h3)
 */
$tag = $headingTag ?? 'h3';
?>
<ul class="article-list">
    <?php foreach ($items as $a): $cover = $covers[(int) ($a['cover_media'] ?? 0)] ?? null; ?>
        <li class="article-item<?= $cover ? ' has-cover' : '' ?>">
            <?php if ($cover): ?>
                <img class="article-item-cover" src="<?= e(\App\Media::url((string) ($cover['small'] ?: $cover['file']))) ?>" alt="" width="<?= (int) $cover['width'] ?>" height="<?= (int) $cover['height'] ?>" loading="lazy" decoding="async">
            <?php endif; ?>
            <div class="article-item-text">
                <<?= $tag ?> class="article-item-title"><a href="<?= e(url(\App\Articles::path((string) $a['slug'], $a['category_id'], \App\I18n::lang()))) ?>"><?= e($a['title']) ?></a></<?= $tag ?>>
                <?php $summary = (string) $a['description'] !== '' ? (string) $a['description'] : (string) ($a['excerpt'] ?? ''); ?>
                <?php if ($summary !== ''): ?>
                    <p><?= e($summary) ?></p>
                <?php endif; ?>
            </div>
        </li>
    <?php endforeach; ?>
</ul>
