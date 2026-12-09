<?php
define('QY_APP', true);
require __DIR__ . '/inc/bootstrap.php';

$slug = isset($_GET['slug']) ? trim((string) $_GET['slug']) : '';
$articleSelect = "SELECT a.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color, c.description AS category_description
                  FROM qy_articles a
                  INNER JOIN qy_categories c ON c.id = a.category_id";
$publicWhere = qy_public_article_sql();

$stmt = qy_db()->prepare("$articleSelect WHERE $publicWhere AND a.slug = ? LIMIT 1");
$stmt->execute(array($slug));
$article = $stmt->fetch();

if (!$article) {
    http_response_code(404);
    $documentTitle = '故事走丢了';
    $metaDescription = '这篇故事可能已经搬去了别处，或者还没有被写下来。';
    $bodyClass = 'page-404';
    $navActive = '';
    include __DIR__ . '/inc/header.php';
    ?>
    <section class="not-found">
        <div class="not-found__inner">
            <p class="eyebrow"><span>404</span> STORY NOT FOUND</p>
            <h1>这篇故事<br>去别处生长了<span>。</span></h1>
            <p>可能链接写错了，也可能它还在后台等一个更好的开头。不如回到岛上，从另一篇开始。</p>
            <div class="empty-state__actions">
                <a class="button button--primary" href="<?= e(qy_url('index.php?view=stories')) ?>">去读全部故事 <?= qy_icon('arrow-right') ?></a>
                <a class="button button--ghost" href="<?= e(qy_url('index.php')) ?>">回到首页</a>
            </div>
            <div class="not-found__art" aria-hidden="true">
                <span class="not-found__ring"></span>
                <span class="not-found__leaf"><?= qy_icon('leaf') ?></span>
                <span class="not-found__word">LOST IN THE GREENS</span>
            </div>
        </div>
    </section>
    <?php
    include __DIR__ . '/inc/footer.php';
    exit;
}

qy_increment_view($article['id']);
list($articleContent, $toc) = qy_enhance_content($article['content']);
$readMinutes = qy_reading_time($article['content']);

$olderStmt = qy_db()->prepare("$articleSelect WHERE $publicWhere AND (a.published_at < ? OR (a.published_at = ? AND a.id < ?)) ORDER BY a.published_at DESC, a.id DESC LIMIT 1");
$olderStmt->execute(array($article['published_at'], $article['published_at'], (int) $article['id']));
$olderArticle = $olderStmt->fetch();

$newerStmt = qy_db()->prepare("$articleSelect WHERE $publicWhere AND (a.published_at > ? OR (a.published_at = ? AND a.id > ?)) ORDER BY a.published_at ASC, a.id ASC LIMIT 1");
$newerStmt->execute(array($article['published_at'], $article['published_at'], (int) $article['id']));
$newerArticle = $newerStmt->fetch();

$relatedStmt = qy_db()->prepare("$articleSelect WHERE $publicWhere AND a.category_id = ? AND a.id <> ? ORDER BY a.published_at DESC LIMIT 3");
$relatedStmt->execute(array((int) $article['category_id'], (int) $article['id']));
$relatedStories = $relatedStmt->fetchAll();
$relatedIds = array((int) $article['id']);
foreach ($relatedStories as $relatedStory) {
    $relatedIds[] = (int) $relatedStory['id'];
}
if (count($relatedStories) < 3) {
    $placeholders = implode(',', array_fill(0, count($relatedIds), '?'));
    $fillStmt = qy_db()->prepare("$articleSelect WHERE $publicWhere AND a.id NOT IN ($placeholders) ORDER BY a.published_at DESC LIMIT ?");
    $paramIndex = 1;
    foreach ($relatedIds as $relatedId) {
        $fillStmt->bindValue($paramIndex++, $relatedId, PDO::PARAM_INT);
    }
    $fillStmt->bindValue($paramIndex, 3 - count($relatedStories), PDO::PARAM_INT);
    $fillStmt->execute();
    foreach ($fillStmt->fetchAll() as $filledStory) {
        $relatedStories[] = $filledStory;
    }
}
foreach ($relatedStories as &$relatedStory) {
    $relatedStory['reading_time'] = qy_reading_time($relatedStory['content']);
}
unset($relatedStory);
$relatedStories = array_slice($relatedStories, 0, 3);

$documentTitle = $article['title'];
$metaDescription = $article['excerpt'];
$metaImage = qy_cover_url($article['cover']);
$preloadImage = $metaImage;
$ogType = 'article';
$bodyClass = 'page-article';
$navActive = $article['category_slug'];
$paragraphCount = preg_match_all('/<p[\s>]/i', $article['content']);
$wordCount = qy_strlen(html_entity_decode(strip_tags($article['content']), ENT_QUOTES, 'UTF-8'));

include __DIR__ . '/inc/header.php';
?>
<div class="reading-progress" data-reading-progress><span></span></div>

<article class="article" itemscope itemtype="https://schema.org/Article" style="<?= e(qy_category_style($article['category_color'])) ?>">
    <header class="article-mast">
        <div class="article-mast__inner">
            <nav class="breadcrumbs reveal" aria-label="面包屑">
                <a href="<?= e(qy_url('index.php')) ?>">首页</a>
                <span>/</span>
                <a href="<?= e(qy_category_url($article['category_slug'])) ?>"><?= e($article['category_name']) ?></a>
                <span>/</span>
                <span>正文</span>
            </nav>

            <div class="article-mast__head reveal">
                <span class="article-category"><i></i><?= e($article['category_name']) ?> · FIELD NOTES</span>
                <h1 itemprop="headline"><?= e($article['title']) ?></h1>
                <p class="article-deck" itemprop="description"><?= e($article['excerpt']) ?></p>
            </div>

            <div class="article-byline reveal">
                <div class="article-author">
                    <span class="author-avatar"><?= e(qy_initials($article['author'])) ?></span>
                    <span>
                        <small>写作者</small>
                        <strong itemprop="author"><?= e($article['author']) ?></strong>
                    </span>
                </div>
                <span class="byline-divider"></span>
                <div class="article-fact">
                    <?= qy_icon('calendar') ?>
                    <span><?= e(qy_date($article['published_at'], 'Y年m月d日')) ?></span>
                </div>
                <div class="article-fact">
                    <?= qy_icon('clock') ?>
                    <span><?= (int) $readMinutes ?> 分钟阅读</span>
                </div>
                <div class="article-fact">
                    <?= qy_icon('eye') ?>
                    <span><?= qy_number($article['views']) ?> 次阅读</span>
                </div>
                <button class="copy-button" type="button" data-copy-link>
                    <?= qy_icon('copy') ?><span>复制链接</span>
                </button>
            </div>
        </div>
    </header>

    <figure class="article-hero-media reveal">
        <img src="<?= e(qy_cover_url($article['cover'])) ?>" alt="<?= e($article['title']) ?>" itemprop="image">
        <figcaption>
            <span>QINGYU / VISUAL JOURNAL</span>
            <span><?= e($article['category_name']) ?> · <?= e(qy_date($article['published_at'], 'Y')) ?></span>
        </figcaption>
        <span class="article-hero-media__index"><?= str_pad((string) $article['id'], 3, '0', STR_PAD_LEFT) ?></span>
    </figure>

    <div class="article-layout">
        <aside class="article-left" aria-label="文章目录与分享">
            <?php if (!empty($toc)): ?>
                <div class="article-toc">
                    <p class="side-label">IN THIS STORY</p>
                    <nav>
                        <?php foreach ($toc as $tocItem): ?>
                            <a class="toc-link<?= $tocItem['level'] === 3 ? ' toc-link--sub' : '' ?>" href="#<?= e($tocItem['id']) ?>" data-toc-link>
                                <span></span><?= e($tocItem['label']) ?>
                            </a>
                        <?php endforeach; ?>
                    </nav>
                </div>
            <?php endif; ?>
            <div class="article-share">
                <p class="side-label">SHARE</p>
                <button type="button" data-copy-link aria-label="复制文章链接"><?= qy_icon('link') ?></button>
                <button type="button" data-native-share aria-label="分享文章"><?= qy_icon('arrow-up-right') ?></button>
            </div>
        </aside>

        <div class="article-main">
            <?php if (!empty($toc)): ?>
                <details class="mobile-toc">
                    <summary>本文目录 <span><?= count($toc) ?> 个章节</span><?= qy_icon('chevron-down') ?></summary>
                    <nav>
                        <?php foreach ($toc as $tocItem): ?>
                            <a href="#<?= e($tocItem['id']) ?>"><?= e($tocItem['label']) ?></a>
                        <?php endforeach; ?>
                    </nav>
                </details>
            <?php endif; ?>

            <div class="article-content" data-article-content itemprop="articleBody">
                <?= $articleContent ?>
            </div>

            <div class="article-signoff">
                <div class="article-signoff__mark"><?= qy_icon('leaf') ?></div>
                <p>写于 <?= e(qy_date($article['published_at'], 'Y年m月d日')) ?> · 青屿</p>
                <span>如果你读到了这里，愿今天有一点新的东西正在生长。</span>
            </div>

            <div class="article-author-card">
                <div class="author-avatar author-avatar--large"><?= e(qy_initials($article['author'])) ?></div>
                <div>
                    <p class="side-label">WORDS BY</p>
                    <h2><?= e($article['author']) ?></h2>
                    <p>青屿的写作者与长期观察者。相信具体的感受、缓慢的记录，以及文字能让日常变得清晰一点。</p>
                </div>
                <a class="round-link" href="<?= e(qy_url('index.php?view=stories')) ?>" aria-label="读更多故事"><?= qy_icon('arrow-up-right') ?></a>
            </div>

            <div class="article-stats">
                <span><?= qy_number($wordCount) ?> 字</span>
                <span><?= (int) $paragraphCount ?> 段</span>
                <span><?= (int) $readMinutes ?> 分钟</span>
                <span>栏目 / <?= e($article['category_name']) ?></span>
            </div>
        </div>

        <aside class="article-right">
            <div class="article-side-card">
                <span class="article-side-card__mark"><?= qy_icon('leaf') ?></span>
                <p class="side-label">ABOUT QINGYU</p>
                <h2>一座慢慢生长的<br>内容小岛。</h2>
                <p><?= e(qy_truncate($site['site_intro'], 72)) ?></p>
                <a class="text-link" href="<?= e(qy_url('index.php?view=stories')) ?>">去逛逛 <?= qy_icon('arrow-right') ?></a>
            </div>
            <div class="article-side-issue">
                <p class="side-label">THIS ISSUE</p>
                <div><span>NO.</span><strong><?= str_pad((string) $article['id'], 2, '0', STR_PAD_LEFT) ?></strong></div>
                <p>灵感、设计、生活。<br>保持好奇，继续生长。</p>
                <span class="article-side-issue__stamp">QINGYU<br>2026</span>
            </div>
        </aside>
    </div>
</article>

<section class="next-reading">
    <div class="page-shell">
        <div class="section-head reveal">
            <div>
                <p class="eyebrow"><span>→</span> KEEP READING</p>
                <h2>继续阅读<span class="title-dot">.</span></h2>
            </div>
            <a class="text-link" href="<?= e(qy_url('index.php?view=stories')) ?>">全部故事 <?= qy_icon('arrow-up-right') ?></a>
        </div>
        <div class="story-grid">
            <?php foreach ($relatedStories as $cardIndex => $relatedStory): ?>
                <?php $article = $relatedStory; $cardDelay = $cardIndex * 80; include __DIR__ . '/inc/article-card.php'; ?>
            <?php endforeach; ?>
        </div>

        <nav class="article-pagination" aria-label="上一篇与下一篇">
            <?php if ($olderArticle): ?>
                <a href="<?= e(qy_article_url($olderArticle['slug'])) ?>" class="article-pagination__item">
                    <span class="article-pagination__label"><?= qy_icon('arrow-left') ?> 上一篇</span>
                    <strong><?= e($olderArticle['title']) ?></strong>
                </a>
            <?php else: ?>
                <span class="article-pagination__item is-empty">
                    <span class="article-pagination__label">已经是最早一篇</span>
                    <strong>回到故事的开头</strong>
                </span>
            <?php endif; ?>
            <?php if ($newerArticle): ?>
                <a href="<?= e(qy_article_url($newerArticle['slug'])) ?>" class="article-pagination__item article-pagination__item--next">
                    <span class="article-pagination__label">下一篇 <?= qy_icon('arrow-right') ?></span>
                    <strong><?= e($newerArticle['title']) ?></strong>
                </a>
            <?php else: ?>
                <span class="article-pagination__item article-pagination__item--next is-empty">
                    <span class="article-pagination__label">已经是最新一篇</span>
                    <strong>新故事正在生长</strong>
                </span>
            <?php endif; ?>
        </nav>
    </div>
</section>

<div class="copy-toast" data-copy-toast>链接已复制到剪贴板 <?= qy_icon('check') ?></div>
<?php include __DIR__ . '/inc/footer.php'; ?>
