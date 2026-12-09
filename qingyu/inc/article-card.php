<?php
if (!defined('QY_APP')) {
    http_response_code(404);
    exit('Not found');
}
if (empty($article)) {
    return;
}
$cardDelay = isset($cardDelay) ? (int) $cardDelay : 0;
?>
<article class="story-card reveal" style="<?= e(qy_category_style($article['category_color'])) ?>;transition-delay:<?= $cardDelay ?>ms">
    <a class="story-card__link" href="<?= e(qy_article_url($article['slug'])) ?>" aria-label="阅读《<?= e($article['title']) ?>》">
        <div class="story-card__media">
            <img src="<?= e(qy_cover_url($article['cover'])) ?>" alt="<?= e($article['title']) ?>" loading="lazy" decoding="async">
            <span class="story-card__category"><?= e($article['category_name']) ?></span>
            <span class="story-card__arrow"><?= qy_icon('arrow-up-right') ?></span>
        </div>
        <div class="story-card__body">
            <div class="story-card__meta">
                <span><?= e(qy_date($article['published_at'])) ?></span>
                <span class="meta-dot"></span>
                <span><?= (int) $article['reading_time'] ?> 分钟阅读</span>
            </div>
            <h3><?= e($article['title']) ?></h3>
            <p><?= e(qy_truncate($article['excerpt'], 66)) ?></p>
            <div class="story-card__foot">
                <span class="story-card__author">
                    <span class="mini-avatar"><?= e(qy_initials($article['author'])) ?></span>
                    <?= e($article['author']) ?>
                </span>
                <span class="story-card__read">阅读 <?= qy_icon('arrow-right') ?></span>
            </div>
        </div>
    </a>
</article>
