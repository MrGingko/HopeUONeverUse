<?php
if (!defined('QY_APP')) {
    http_response_code(404);
    exit('Not found');
}

$site = qy_settings();
$navCategories = qy_categories(false);
$brandParts = preg_split('/\s+/u', trim($site['site_title']), 2);
$brandMain = isset($brandParts[0]) && $brandParts[0] !== '' ? $brandParts[0] : '青屿';
$brandSub = isset($brandParts[1]) && $brandParts[1] !== '' ? $brandParts[1] : 'QINGYU';

$documentTitle = isset($documentTitle) && $documentTitle !== ''
    ? $documentTitle . ' · ' . $site['site_title']
    : $site['site_title'] . ' · ' . $site['site_tagline'];
$metaDescription = isset($metaDescription) && $metaDescription !== ''
    ? $metaDescription
    : $site['site_description'];
$bodyClass = isset($bodyClass) ? $bodyClass : '';
$navActive = isset($navActive) ? $navActive : '';
$metaImage = isset($metaImage) && $metaImage !== '' ? $metaImage : qy_asset('img/story-garden.jpg');
$ogType = isset($ogType) ? $ogType : 'website';
$preloadImage = isset($preloadImage) ? $preloadImage : '';
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#0a2927">
    <title><?= e($documentTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <meta name="author" content="<?= e($site['site_title']) ?>">
    <meta property="og:type" content="<?= e($ogType) ?>">
    <meta property="og:title" content="<?= e($documentTitle) ?>">
    <meta property="og:description" content="<?= e($metaDescription) ?>">
    <meta property="og:image" content="<?= e(qy_absolute_url($metaImage)) ?>">
    <meta property="og:url" content="<?= e(qy_current_url()) ?>">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="canonical" href="<?= e(qy_current_url()) ?>">
    <link rel="icon" type="image/svg+xml" href="<?= e(qy_asset('img/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(qy_asset('css/style.css')) ?>?v=<?= e(QY_VERSION) ?>">
    <?php if ($preloadImage !== ''): ?>
        <link rel="preload" as="image" href="<?= e($preloadImage) ?>">
    <?php endif; ?>
    <script>document.documentElement.classList.add('js');</script>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#main-content">跳到主要内容</a>
<div class="ambient ambient--one" aria-hidden="true"></div>
<div class="ambient ambient--two" aria-hidden="true"></div>

<header class="site-header" data-site-header>
    <div class="site-header__shell">
        <a class="brand" href="<?= e(qy_url('index.php')) ?>" aria-label="<?= e($site['site_title']) ?> 首页">
            <span class="brand__mark"><?= qy_icon('leaf') ?></span>
            <span class="brand__text">
                <strong><?= e($brandMain) ?></strong>
                <small><?= e($brandSub) ?></small>
            </span>
        </a>

        <nav class="desktop-nav" aria-label="主导航">
            <a class="nav-link<?= $navActive === 'home' ? ' is-active' : '' ?>" href="<?= e(qy_url('index.php')) ?>">发现</a>
            <?php foreach ($navCategories as $navCategory): ?>
                <a class="nav-link<?= $navActive === $navCategory['slug'] ? ' is-active' : '' ?>" href="<?= e(qy_category_url($navCategory['slug'])) ?>"><?= e($navCategory['name']) ?></a>
            <?php endforeach; ?>
            <a class="nav-link<?= $navActive === 'stories' ? ' is-active' : '' ?>" href="<?= e(qy_url('index.php?view=stories')) ?>">全部故事</a>
        </nav>

        <div class="header-actions">
            <button class="icon-button" type="button" data-search-open aria-label="打开搜索">
                <?= qy_icon('search') ?>
            </button>
            <a class="admin-entry" href="<?= e(qy_url('admin.php')) ?>">
                <span>写作者入口</span>
                <?= qy_icon('arrow-up-right') ?>
            </a>
            <button class="menu-button" type="button" data-menu-toggle aria-label="打开菜单" aria-expanded="false">
                <span></span><span></span>
            </button>
        </div>
    </div>
</header>

<div class="mobile-menu" data-mobile-menu aria-hidden="true">
    <div class="mobile-menu__inner">
        <p class="eyebrow">EXPLORE QINGYU</p>
        <nav aria-label="移动端导航">
            <a href="<?= e(qy_url('index.php')) ?>" class="<?= $navActive === 'home' ? 'is-active' : '' ?>">发现 <span>01</span></a>
            <?php foreach ($navCategories as $index => $navCategory): ?>
                <a href="<?= e(qy_category_url($navCategory['slug'])) ?>" class="<?= $navActive === $navCategory['slug'] ? 'is-active' : '' ?>">
                    <?= e($navCategory['name']) ?> <span><?= str_pad((string) ($index + 2), 2, '0', STR_PAD_LEFT) ?></span>
                </a>
            <?php endforeach; ?>
            <a href="<?= e(qy_url('index.php?view=stories')) ?>" class="<?= $navActive === 'stories' ? 'is-active' : '' ?>">全部故事 <span><?= str_pad((string) (count($navCategories) + 2), 2, '0', STR_PAD_LEFT) ?></span></a>
        </nav>
        <div class="mobile-menu__footer">
            <p><?= e($site['site_footer_note']) ?></p>
            <a href="<?= e(qy_url('admin.php')) ?>">写作者入口 <?= qy_icon('arrow-up-right') ?></a>
        </div>
    </div>
</div>

<div class="search-overlay" data-search-overlay aria-hidden="true">
    <button class="search-overlay__close" type="button" data-search-close aria-label="关闭搜索"><?= qy_icon('close') ?></button>
    <div class="search-overlay__inner">
        <p class="eyebrow">SEARCH THE STORIES</p>
        <h2>想找点什么？</h2>
        <form class="search-form" action="<?= e(qy_url('index.php')) ?>" method="get">
            <input type="hidden" name="view" value="stories">
            <?= qy_icon('search') ?>
            <input type="search" name="q" data-search-input placeholder="输入关键词，例如：设计、山、早晨" autocomplete="off" aria-label="搜索文章">
            <button type="submit">搜索 <?= qy_icon('arrow-right') ?></button>
        </form>
        <div class="search-suggestions">
            <span>从这些词开始</span>
            <?php foreach (array_slice($navCategories, 0, 4) as $suggestion): ?>
                <a href="<?= e(qy_category_url($suggestion['slug'])) ?>"><?= e($suggestion['name']) ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <span class="search-overlay__word" aria-hidden="true">find your green</span>
</div>

<main id="main-content" class="site-main">
