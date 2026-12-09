<?php
define('QY_APP', true);
require __DIR__ . '/inc/bootstrap.php';

$site = qy_settings();
$categories = qy_categories();
$categoryMap = array();
foreach ($categories as $category) {
    $categoryMap[$category['slug']] = $category;
}

$articleSelect = "SELECT a.*, c.name AS category_name, c.slug AS category_slug, c.color AS category_color
                  FROM qy_articles a
                  INNER JOIN qy_categories c ON c.id = a.category_id";
$publicWhere = qy_public_article_sql();

$search = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
if (qy_strlen($search) > 80) {
    $search = qy_truncate($search, 80);
}
$categorySlug = isset($_GET['category']) ? trim((string) $_GET['category']) : '';
$view = isset($_GET['view']) ? trim((string) $_GET['view']) : '';
$pageNumber = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;
$activeCategory = $categorySlug !== '' && isset($categoryMap[$categorySlug]) ? $categoryMap[$categorySlug] : null;
$isArchive = ($view === 'stories') || $search !== '' || $categorySlug !== '';

$navActive = 'home';
$bodyClass = 'page-home';

if (!$isArchive) {
    /* ---------------------------------------------------------------
     * 首页
     * ------------------------------------------------------------ */
    $featuredRows = qy_db()->query("$articleSelect WHERE $publicWhere AND a.is_featured = 1 ORDER BY a.published_at DESC, a.id DESC LIMIT 3")->fetchAll();
    $recentRows = qy_db()->query("$articleSelect WHERE $publicWhere ORDER BY a.published_at DESC, a.id DESC LIMIT 12")->fetchAll();

    foreach ($featuredRows as &$featuredRow) {
        $featuredRow['reading_time'] = qy_reading_time($featuredRow['content']);
    }
    unset($featuredRow);
    foreach ($recentRows as &$recentRow) {
        $recentRow['reading_time'] = qy_reading_time($recentRow['content']);
    }
    unset($recentRow);

    $heroArticle = $featuredRows[0] ?? ($recentRows[0] ?? null);
    $usedIds = array();
    if ($heroArticle) {
        $usedIds[] = (int) $heroArticle['id'];
    }

    $picks = array();
    foreach (array_slice($featuredRows, 1) as $featuredRow) {
        if (!in_array((int) $featuredRow['id'], $usedIds, true)) {
            $picks[] = $featuredRow;
            $usedIds[] = (int) $featuredRow['id'];
        }
        if (count($picks) >= 2) {
            break;
        }
    }
    if (count($picks) < 2) {
        foreach ($recentRows as $recentRow) {
            if (!in_array((int) $recentRow['id'], $usedIds, true)) {
                $picks[] = $recentRow;
                $usedIds[] = (int) $recentRow['id'];
            }
            if (count($picks) >= 2) {
                break;
            }
        }
    }

    $latestStories = array();
    foreach ($recentRows as $recentRow) {
        if (!in_array((int) $recentRow['id'], $usedIds, true)) {
            $latestStories[] = $recentRow;
        }
    }
    $latestStories = array_slice($latestStories, 0, 6);

    $popularStories = qy_db()->query("$articleSelect WHERE $publicWhere ORDER BY a.views DESC, a.published_at DESC LIMIT 4")->fetchAll();
    foreach ($popularStories as &$popularStory) {
        $popularStory['reading_time'] = qy_reading_time($popularStory['content']);
    }
    unset($popularStory);

    $totalPublished = (int) qy_db()->query("SELECT COUNT(*) FROM qy_articles a WHERE $publicWhere")->fetchColumn();
    $totalViews = (int) qy_db()->query("SELECT COALESCE(SUM(views), 0) FROM qy_articles a WHERE $publicWhere")->fetchColumn();
    $visibleCategoryCount = count(array_filter($categories, function ($category) {
        return (int) $category['article_count'] > 0;
    }));

    $documentTitle = '';
    $metaDescription = $site['site_description'];
    $preloadImage = $heroArticle ? qy_cover_url($heroArticle['cover']) : qy_asset('img/story-garden.jpg');
    $metaImage = $preloadImage;
} else {
    /* ---------------------------------------------------------------
     * 栏目 / 搜索 / 全部故事
     * ------------------------------------------------------------ */
    $navActive = $activeCategory ? $activeCategory['slug'] : 'stories';
    $bodyClass = 'page-archive' . ($search !== '' ? ' page-search' : '') . ($activeCategory ? ' page-category' : '');

    if ($categorySlug !== '' && !$activeCategory) {
        http_response_code(404);
        $documentTitle = '没有找到这个栏目';
        $metaDescription = '这个栏目也许已经搬去了别处。';
        $bodyClass = 'page-archive page-404';
        $archiveTitle = '404 / 岛屿迷路了';
        $archiveDescription = '这个栏目似乎已经搬走。回到首页，继续寻找你的绿色频道。';
        $archiveEyebrow = 'NOT FOUND';
        $stories = array();
        $totalStories = 0;
        $perPage = 9;
        $totalPages = 1;
        $filterParams = array('view' => 'stories');
        $makePageUrl = function ($number) {
            return qy_url('index.php?view=stories');
        };
        $isMissingArchive = true;
    } else {
        $isMissingArchive = false;
        $whereParts = array($publicWhere);
        $queryParams = array();
        if ($activeCategory) {
            $whereParts[] = 'a.category_id = ?';
            $queryParams[] = (int) $activeCategory['id'];
            $archiveTitle = $activeCategory['name'];
            $archiveDescription = $activeCategory['description'];
            $archiveEyebrow = 'BROWSE BY FEELING';
        } elseif ($search !== '') {
            $archiveTitle = '关于「' . $search . '」';
            $archiveDescription = '我们在岛上的文字里走了一圈，找到这些与你的好奇心有关的片段。';
            $archiveEyebrow = 'SEARCH RESULTS';
        } else {
            $archiveTitle = '全部故事';
            $archiveDescription = '从最新发布到旧日手记。别急，好的阅读值得慢慢来。';
            $archiveEyebrow = 'THE WHOLE ISLAND';
        }

        $whereSql = implode(' AND ', $whereParts);
        if ($search !== '') {
            $keyword = '%' . $search . '%';
            $whereSql .= ' AND (a.title LIKE ? OR a.excerpt LIKE ? OR a.content LIKE ?)';
            $queryParams[] = $keyword;
            $queryParams[] = $keyword;
            $queryParams[] = $keyword;
        }

        $countStmt = qy_db()->prepare("SELECT COUNT(*) FROM qy_articles a INNER JOIN qy_categories c ON c.id = a.category_id WHERE $whereSql");
        $countStmt->execute($queryParams);
        $totalStories = (int) $countStmt->fetchColumn();

        $perPage = 9;
        $totalPages = max(1, (int) ceil($totalStories / $perPage));
        if ($pageNumber > $totalPages) {
            $pageNumber = $totalPages;
        }
        $offset = ($pageNumber - 1) * $perPage;

        $storyStmt = qy_db()->prepare("$articleSelect WHERE $whereSql ORDER BY a.published_at DESC, a.id DESC LIMIT $perPage OFFSET $offset");
        $storyStmt->execute($queryParams);
        $stories = $storyStmt->fetchAll();
        foreach ($stories as &$story) {
            $story['reading_time'] = qy_reading_time($story['content']);
        }
        unset($story);

        $filterParams = array('view' => 'stories');
        if ($activeCategory) {
            $filterParams['category'] = $activeCategory['slug'];
        }
        if ($search !== '') {
            $filterParams['q'] = $search;
        }
        $makePageUrl = function ($number) use ($filterParams) {
            $params = $filterParams;
            if ((int) $number > 1) {
                $params['page'] = (int) $number;
            }
            return qy_url('index.php?' . http_build_query($params));
        };
    }

    $documentTitle = $archiveTitle;
    $metaDescription = qy_truncate($archiveDescription, 120);
    $preloadImage = '';
    $metaImage = qy_asset('img/story-mountain.jpg');
}

$navCategories = $categories;
include __DIR__ . '/inc/header.php';
?>

<?php if (!$isArchive): ?>
    <!-- ============================= HERO ============================= -->
    <section class="hero" aria-labelledby="hero-title">
        <div class="hero__grid">
            <div class="hero__copy">
                <div class="hero__badge reveal">
                    <span class="live-dot"></span>
                    <?= e($site['site_badge']) ?>
                </div>
                <h1 class="hero__title" id="hero-title">
                    <span class="hero__line reveal">让灵感</span>
                    <span class="hero__line hero__line--accent reveal">
                        自由生长
                        <svg class="hero__underline" viewBox="0 0 300 28" fill="none" aria-hidden="true">
                            <path d="M3 19C63 5 125 5 192 13C230 17 263 16 297 7" stroke="url(#heroUnderline)" stroke-width="5" stroke-linecap="round"/>
                            <defs>
                                <linearGradient id="heroUnderline" x1="0" y1="0" x2="300" y2="0" gradientUnits="userSpaceOnUse">
                                    <stop stop-color="#13c58f"/>
                                    <stop offset="0.55" stop-color="#39a6ff"/>
                                    <stop offset="1" stop-color="#b8ed53"/>
                                </linearGradient>
                            </defs>
                        </svg>
                    </span>
                </h1>
                <p class="hero__intro reveal"><?= e($site['site_intro']) ?></p>
                <div class="hero__actions reveal">
                    <a class="button button--primary" href="#featured">
                        开始阅读 <span class="button__icon"><?= qy_icon('arrow-down') ?></span>
                    </a>
                    <a class="button button--ghost" href="#categories">浏览栏目</a>
                </div>
                <div class="hero__meta reveal">
                    <div class="hero__stat">
                        <strong><?= qy_number($totalPublished) ?></strong>
                        <span>篇故事</span>
                    </div>
                    <span class="hero__meta-line"></span>
                    <div class="hero__stat">
                        <strong><?= str_pad((string) $visibleCategoryCount, 2, '0', STR_PAD_LEFT) ?></strong>
                        <span>个栏目</span>
                    </div>
                    <span class="hero__meta-line"></span>
                    <p>慢慢写，慢慢读。<br>这里是青屿。</p>
                </div>
            </div>

            <div class="hero__visual reveal">
                <span class="hero__ghost-word" aria-hidden="true">GROW</span>
                <div class="hero__orbit" aria-hidden="true">
                    <span></span><span></span>
                </div>
                <?php if ($heroArticle): ?>
                    <div class="hero__art-frame" aria-hidden="true"></div>
                    <a class="hero-cover" href="<?= e(qy_article_url($heroArticle['slug'])) ?>" aria-label="阅读本期封面《<?= e($heroArticle['title']) ?>》">
                        <img src="<?= e(qy_cover_url($heroArticle['cover'])) ?>" alt="<?= e($heroArticle['title']) ?>" fetchpriority="high">
                        <div class="hero-cover__veil" aria-hidden="true"></div>
                        <div class="hero-cover__top">
                            <span class="hero-cover__issue">ISSUE 01 · <?= e(qy_date($heroArticle['published_at'], 'Y')) ?></span>
                            <span class="hero-cover__arrow"><?= qy_icon('arrow-up-right') ?></span>
                        </div>
                        <div class="hero-cover__caption">
                            <span class="hero-cover__category"><?= e($heroArticle['category_name']) ?> / 本期封面</span>
                            <h2><?= e($heroArticle['title']) ?></h2>
                            <span class="hero-cover__read"><?= (int) $heroArticle['reading_time'] ?> 分钟阅读 <i></i></span>
                        </div>
                    </a>
                    <div class="hero-note hero-note--top">
                        <span class="hero-note__icon"><?= qy_icon('sparkles') ?></span>
                        <div>
                            <small>今日份灵感</small>
                            <strong>去成为你<br>正在寻找的光</strong>
                        </div>
                    </div>
                    <div class="hero-note hero-note--bottom">
                        <img src="<?= e($preloadImage) ?>" alt="" aria-hidden="true">
                        <div>
                            <small>正在阅读</small>
                            <span><?= e($heroArticle['author']) ?> 写于 <?= e(qy_date($heroArticle['published_at'], 'm.d')) ?></span>
                        </div>
                        <span class="hero-note__dot"></span>
                    </div>
                    <div class="hero-seal" aria-hidden="true">
                        <svg viewBox="0 0 120 120">
                            <defs><path id="heroSealPath" d="M60,60 m-43,0 a43,43 0 1,1 86,0 a43,43 0 1,1 -86,0"/></defs>
                            <text><textPath href="#heroSealPath">STAY CURIOUS · GROW SLOWLY · READ DEEPLY · </textPath></text>
                        </svg>
                        <?= qy_icon('leaf') ?>
                    </div>
                <?php else: ?>
                    <div class="hero-cover hero-cover--empty">
                        <div class="hero-cover__caption">
                            <span class="hero-cover__category">A FRESH START</span>
                            <h2>第一颗种子，<br>等你来种下。</h2>
                            <a class="hero-cover__read" href="<?= e(qy_url('admin.php')) ?>">去后台写第一篇文章 <i></i></a>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="hero__scroll-cue" aria-hidden="true">
                    <span>SCROLL TO WANDER</span>
                    <i></i>
                </div>
            </div>
        </div>
    </section>

    <!-- ============================= TICKER ============================= -->
    <div class="ticker-wrap" aria-hidden="true">
        <div class="ticker">
            <span>灵感 Inspiration</span><i>✳</i>
            <span>设计 Design</span><i>✳</i>
            <span>科技 Future</span><i>✳</i>
            <span>生活 Living</span><i>✳</i>
            <span>旅行 Travel</span><i>✳</i>
            <span>保持好奇 Stay Curious</span><i>✳</i>
            <span>灵感 Inspiration</span><i>✳</i>
            <span>设计 Design</span><i>✳</i>
            <span>科技 Future</span><i>✳</i>
            <span>生活 Living</span><i>✳</i>
            <span>旅行 Travel</span><i>✳</i>
            <span>保持好奇 Stay Curious</span><i>✳</i>
        </div>
    </div>

    <div class="page-shell">
        <!-- ============================= FEATURED ============================= -->
        <section class="section featured" id="featured" aria-labelledby="featured-title">
            <div class="section-head reveal">
                <div>
                    <p class="eyebrow"><span>01</span> EDITOR'S PICKS</p>
                    <h2 id="featured-title">本期精选<span class="title-dot">.</span></h2>
                </div>
                <p class="section-head__aside">几篇我们反复读过，<br>仍然想推荐给你的故事。</p>
            </div>

            <?php if (!empty($picks)): ?>
                <div class="featured-grid">
                    <a class="feature-large reveal" href="<?= e(qy_article_url($picks[0]['slug'])) ?>" style="<?= e(qy_category_style($picks[0]['category_color'])) ?>">
                        <img src="<?= e(qy_cover_url($picks[0]['cover'])) ?>" alt="<?= e($picks[0]['title']) ?>" loading="lazy" decoding="async">
                        <div class="feature-large__shade" aria-hidden="true"></div>
                        <div class="feature-large__top">
                            <span class="pill pill--glass"><?= e($picks[0]['category_name']) ?></span>
                            <span class="feature-large__no">NO. <?= str_pad((string) $picks[0]['id'], 2, '0', STR_PAD_LEFT) ?></span>
                        </div>
                        <div class="feature-large__body">
                            <div class="feature-large__meta"><?= e(qy_date($picks[0]['published_at'])) ?> · <?= (int) $picks[0]['reading_time'] ?> MIN READ</div>
                            <h3><?= e($picks[0]['title']) ?></h3>
                            <p><?= e(qy_truncate($picks[0]['excerpt'], 96)) ?></p>
                            <span class="feature-large__cta">阅读故事 <i><?= qy_icon('arrow-up-right') ?></i></span>
                        </div>
                    </a>

                    <div class="featured-side">
                        <?php if (!empty($picks[1])): ?>
                            <a class="feature-small reveal" href="<?= e(qy_article_url($picks[1]['slug'])) ?>" style="<?= e(qy_category_style($picks[1]['category_color'])) ?>">
                                <div class="feature-small__media">
                                    <img src="<?= e(qy_cover_url($picks[1]['cover'])) ?>" alt="<?= e($picks[1]['title']) ?>" loading="lazy" decoding="async">
                                    <span class="feature-small__cat"><?= e($picks[1]['category_name']) ?></span>
                                </div>
                                <div class="feature-small__body">
                                    <span class="feature-small__meta"><?= e(qy_date($picks[1]['published_at'])) ?> / <?= (int) $picks[1]['reading_time'] ?> MIN</span>
                                    <h3><?= e($picks[1]['title']) ?></h3>
                                    <p><?= e(qy_truncate($picks[1]['excerpt'], 52)) ?></p>
                                    <span class="feature-small__arrow"><?= qy_icon('arrow-up-right') ?></span>
                                </div>
                            </a>
                        <?php endif; ?>

                        <div class="editor-note reveal">
                            <span class="editor-note__mark"><?= qy_icon('quote') ?></span>
                            <p>我们不追逐所有热点，<br>只记录那些<br><em>会留下来的感受。</em></p>
                            <div class="editor-note__foot">
                                <span>— 青屿编辑部</span>
                                <a href="<?= e(qy_url('index.php?view=stories')) ?>" aria-label="查看全部故事"><?= qy_icon('arrow-right') ?></a>
                            </div>
                            <div class="editor-note__orb" aria-hidden="true"></div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="empty-state empty-state--wide">
                    <span class="empty-state__icon"><?= qy_icon('sparkles') ?></span>
                    <h3>岛上还很安静</h3>
                    <p>去后台写下第一篇文章，这里就会长出故事。</p>
                    <a class="button button--primary" href="<?= e(qy_url('admin.php')) ?>">进入后台</a>
                </div>
            <?php endif; ?>
        </section>

        <!-- ============================= CATEGORIES ============================= -->
        <section class="section categories-section" id="categories" aria-labelledby="categories-title">
            <div class="section-head reveal">
                <div>
                    <p class="eyebrow"><span>02</span> FIND YOUR GREEN</p>
                    <h2 id="categories-title">找到你的<br>绿色频道<span class="title-dot">.</span></h2>
                </div>
                <p class="section-head__aside">五个频道，五种看世界的方式。<br>从你此刻的心情出发。</p>
            </div>

            <div class="category-grid">
                <?php foreach ($categories as $categoryIndex => $category): ?>
                    <a class="category-card reveal<?= $categoryIndex === 0 ? ' category-card--feature' : '' ?>"
                       href="<?= e(qy_category_url($category['slug'])) ?>"
                       style="<?= e(qy_category_style($category['color'])) ?>">
                        <div class="category-card__top">
                            <span class="category-card__index"><?= str_pad((string) ($categoryIndex + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <span class="category-card__arrow"><?= qy_icon('arrow-up-right') ?></span>
                        </div>
                        <div class="category-card__body">
                            <span class="category-card__en">
                                <?php
                                $enLabels = array('inspiration' => 'INSPIRATION', 'design' => 'DESIGN', 'future' => 'FUTURE', 'living' => 'LIVING', 'travel' => 'TRAVEL');
                                echo e(isset($enLabels[$category['slug']]) ? $enLabels[$category['slug']] : 'STORIES');
                                ?>
                            </span>
                            <h3><?= e($category['name']) ?></h3>
                            <p><?= e($category['description']) ?></p>
                            <span class="category-card__count"><?= qy_number($category['article_count']) ?> 篇故事</span>
                        </div>
                        <span class="category-card__ring" aria-hidden="true"></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- ============================= LATEST ============================= -->
        <section class="section latest" id="latest" aria-labelledby="latest-title">
            <div class="section-head reveal">
                <div>
                    <p class="eyebrow"><span>03</span> LATEST STORIES</p>
                    <h2 id="latest-title">最近在写<span class="title-dot">.</span></h2>
                </div>
                <a class="text-link" href="<?= e(qy_url('index.php?view=stories')) ?>">查看全部故事 <?= qy_icon('arrow-up-right') ?></a>
            </div>
            <div class="story-grid">
                <?php foreach ($latestStories as $cardIndex => $article): ?>
                    <?php $cardDelay = ($cardIndex % 3) * 90; include __DIR__ . '/inc/article-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?php if (empty($latestStories)): ?>
                <div class="empty-state">
                    <span class="empty-state__icon"><?= qy_icon('leaf') ?></span>
                    <h3>新的故事正在发芽</h3>
                    <p>过几天再来看看，或者先去栏目里逛逛。</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- ============================= READING ROOM ============================= -->
        <section class="reading-room reveal" aria-labelledby="reading-room-title">
            <div class="reading-room__left">
                <p class="eyebrow eyebrow--light"><span>04</span> THE READING ROOM</p>
                <h2 id="reading-room-title">有些文字，<br>适合在安静时<br>再读一遍<span>。</span></h2>
                <p class="reading-room__intro">被阅读最多的故事，往往也最接近我们正在经历的生活。</p>
                <div class="reading-room__totals">
                    <strong><?= qy_number($totalViews) ?></strong>
                    <span>次目光<br>停留在这里</span>
                </div>
                <span class="reading-room__orb" aria-hidden="true"></span>
            </div>
            <div class="reading-room__right">
                <div class="reading-room__head">
                    <span>热门阅读</span>
                    <span>VIEWS</span>
                </div>
                <ol class="ranking-list">
                    <?php foreach ($popularStories as $rankIndex => $popularStory): ?>
                        <li>
                            <a href="<?= e(qy_article_url($popularStory['slug'])) ?>">
                                <span class="ranking-list__num"><?= str_pad((string) ($rankIndex + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                <span class="ranking-list__body">
                                    <small><?= e($popularStory['category_name']) ?></small>
                                    <strong><?= e($popularStory['title']) ?></strong>
                                </span>
                                <span class="ranking-list__views"><?= qy_number($popularStory['views']) ?></span>
                                <span class="ranking-list__arrow"><?= qy_icon('arrow-up-right') ?></span>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ol>
                <a class="reading-room__link" href="<?= e(qy_url('index.php?view=stories')) ?>">在全部故事里散步 <?= qy_icon('arrow-right') ?></a>
            </div>
        </section>
    </div>

<?php else: ?>
    <!-- ============================= ARCHIVE / SEARCH ============================= -->
    <section class="archive-hero">
        <div class="archive-hero__inner">
            <nav class="breadcrumbs" aria-label="面包屑">
                <a href="<?= e(qy_url('index.php')) ?>">首页</a>
                <span>/</span>
                <span><?= $activeCategory ? e($activeCategory['name']) : ($search !== '' ? '搜索' : '全部故事') ?></span>
            </nav>
            <div class="archive-hero__grid">
                <div>
                    <p class="eyebrow reveal"><span>Q</span> <?= e($archiveEyebrow ?? 'EXPLORE') ?></p>
                    <h1 class="reveal"><?= e($archiveTitle) ?></h1>
                    <p class="archive-hero__desc reveal"><?= e($archiveDescription) ?></p>
                </div>
                <div class="archive-hero__side reveal">
                    <?php if ($activeCategory): ?>
                        <span class="archive-hero__number" style="color:<?= e($activeCategory['color']) ?>"><?= qy_number($activeCategory['article_count']) ?></span>
                        <span>篇故事在<br>这个栏目生长</span>
                    <?php elseif ($search !== ''): ?>
                        <span class="archive-hero__number"><?= qy_number($totalStories) ?></span>
                        <span>篇故事与<br>这次搜索相遇</span>
                    <?php else: ?>
                        <span class="archive-hero__number"><?= qy_number($totalStories) ?></span>
                        <span>篇故事，<br>等你慢慢读</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="archive-hero__shape" aria-hidden="true" style="<?= $activeCategory ? e(qy_category_style($activeCategory['color'])) : '' ?>">
                <span></span><span></span><span></span>
            </div>
        </div>
    </section>

    <div class="page-shell">
        <section class="archive-content">
            <div class="archive-toolbar reveal">
                <div class="filter-pills" aria-label="按栏目筛选">
                    <?php
                    $allParams = array('view' => 'stories');
                    if ($search !== '') {
                        $allParams['q'] = $search;
                    }
                    ?>
                    <a class="filter-pill<?= !$activeCategory ? ' is-active' : '' ?>" href="<?= e(qy_url('index.php?' . http_build_query($allParams))) ?>">全部</a>
                    <?php foreach ($categories as $filterCategory): ?>
                        <?php
                        $filterCategoryParams = array('view' => 'stories', 'category' => $filterCategory['slug']);
                        if ($search !== '') {
                            $filterCategoryParams['q'] = $search;
                        }
                        ?>
                        <a class="filter-pill<?= $activeCategory && $activeCategory['slug'] === $filterCategory['slug'] ? ' is-active' : '' ?>"
                           href="<?= e(qy_url('index.php?' . http_build_query($filterCategoryParams))) ?>">
                            <span class="filter-dot" style="background:<?= e($filterCategory['color']) ?>"></span>
                            <?= e($filterCategory['name']) ?>
                            <small><?= (int) $filterCategory['article_count'] ?></small>
                        </a>
                    <?php endforeach; ?>
                </div>
                <?php if ($search !== ''): ?>
                    <a class="clear-search" href="<?= e(qy_url('index.php?view=stories')) ?>">清除搜索 <?= qy_icon('close') ?></a>
                <?php else: ?>
                    <span class="archive-toolbar__count">共 <?= qy_number($totalStories) ?> 篇</span>
                <?php endif; ?>
            </div>

            <?php if (!empty($stories)): ?>
                <div class="story-grid story-grid--archive">
                    <?php foreach ($stories as $cardIndex => $article): ?>
                        <?php $cardDelay = ($cardIndex % 3) * 80; include __DIR__ . '/inc/article-card.php'; ?>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <nav class="pagination" aria-label="分页">
                        <?php if ($pageNumber > 1): ?>
                            <a class="pagination__arrow" href="<?= e($makePageUrl($pageNumber - 1)) ?>" aria-label="上一页"><?= qy_icon('arrow-left') ?></a>
                        <?php else: ?>
                            <span class="pagination__arrow is-disabled"><?= qy_icon('arrow-left') ?></span>
                        <?php endif; ?>
                        <div class="pagination__pages">
                            <?php for ($pageLink = 1; $pageLink <= $totalPages; $pageLink++): ?>
                                <a class="<?= $pageLink === $pageNumber ? 'is-active' : '' ?>" href="<?= e($makePageUrl($pageLink)) ?>"><?= str_pad((string) $pageLink, 2, '0', STR_PAD_LEFT) ?></a>
                            <?php endfor; ?>
                        </div>
                        <?php if ($pageNumber < $totalPages): ?>
                            <a class="pagination__arrow" href="<?= e($makePageUrl($pageNumber + 1)) ?>" aria-label="下一页"><?= qy_icon('arrow-right') ?></a>
                        <?php else: ?>
                            <span class="pagination__arrow is-disabled"><?= qy_icon('arrow-right') ?></span>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php else: ?>
                <div class="empty-state empty-state--large reveal">
                    <span class="empty-state__icon"><?= qy_icon('sparkles') ?></span>
                    <p class="eyebrow">NOTHING HERE YET</p>
                    <h2><?= $isMissingArchive ? '这个栏目去散步了' : '这里暂时没有故事' ?></h2>
                    <p><?= $isMissingArchive ? '换一个频道，或者回到首页看看岛上的新鲜事。' : ($search !== '' ? '换个关键词试试，或者去全部故事里逛逛。' : '新的内容正在生长，过几天再来看看。') ?></p>
                    <div class="empty-state__actions">
                        <a class="button button--primary" href="<?= e(qy_url('index.php?view=stories')) ?>">全部故事</a>
                        <a class="button button--ghost" href="<?= e(qy_url('index.php')) ?>">回到首页</a>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/inc/footer.php'; ?>
