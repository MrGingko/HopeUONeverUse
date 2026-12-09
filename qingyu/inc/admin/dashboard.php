<?php
if (!defined('QY_APP')) {
    http_response_code(404);
    exit('Not found');
}

$totalArticles = (int) qy_db()->query('SELECT COUNT(*) FROM qy_articles')->fetchColumn();
$publicArticles = (int) qy_db()->query("SELECT COUNT(*) FROM qy_articles WHERE status = 'published' AND published_at IS NOT NULL AND published_at <= NOW()")->fetchColumn();
$draftArticles = (int) qy_db()->query("SELECT COUNT(*) FROM qy_articles WHERE status = 'draft'")->fetchColumn();
$scheduledArticles = (int) qy_db()->query("SELECT COUNT(*) FROM qy_articles WHERE status = 'published' AND (published_at IS NULL OR published_at > NOW())")->fetchColumn();
$totalViews = (int) qy_db()->query('SELECT COALESCE(SUM(views), 0) FROM qy_articles')->fetchColumn();
$totalCategories = (int) qy_db()->query('SELECT COUNT(*) FROM qy_categories')->fetchColumn();
$newThisWeek = (int) qy_db()->query('SELECT COUNT(*) FROM qy_articles WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)')->fetchColumn();
$lastLogin = qy_db()->query("SELECT last_login_at FROM qy_users WHERE id = " . (int) $_SESSION['qy_admin_id'] . ' LIMIT 1')->fetchColumn();

$hour = (int) date('G');
if ($hour < 5) {
    $greeting = '夜深了';
} elseif ($hour < 11) {
    $greeting = '早上好';
} elseif ($hour < 14) {
    $greeting = '中午好';
} elseif ($hour < 18) {
    $greeting = '下午好';
} else {
    $greeting = '晚上好';
}

$trendDays = array();
$trendCounts = array();
$trendStart = date('Y-m-d 00:00:00', strtotime('-6 days'));
$trendStmt = qy_db()->prepare("SELECT DATE(published_at) AS publish_date, COUNT(*) AS amount FROM qy_articles WHERE status = 'published' AND published_at >= ? GROUP BY DATE(published_at)");
$trendStmt->execute(array($trendStart));
foreach ($trendStmt->fetchAll() as $trendRow) {
    $trendCounts[$trendRow['publish_date']] = (int) $trendRow['amount'];
}
$trendMax = 1;
$weekdayShort = array('日', '一', '二', '三', '四', '五', '六');
for ($i = 6; $i >= 0; $i--) {
    $timestamp = strtotime('-' . $i . ' days');
    $dateKey = date('Y-m-d', $timestamp);
    $count = isset($trendCounts[$dateKey]) ? $trendCounts[$dateKey] : 0;
    $trendMax = max($trendMax, $count);
    $trendDays[] = array(
        'label' => $i === 0 ? '今天' : '周' . $weekdayShort[(int) date('w', $timestamp)],
        'date' => date('m.d', $timestamp),
        'count' => $count,
    );
}
$trendWeekTotal = array_sum(array_column($trendDays, 'count'));

$categoryDist = qy_db()->query('SELECT c.name, c.color, (SELECT COUNT(*) FROM qy_articles a WHERE a.category_id = c.id) AS amount FROM qy_categories c ORDER BY c.sort_order ASC, c.id ASC')->fetchAll();
$distTotal = 0;
foreach ($categoryDist as $distRow) {
    $distTotal += (int) $distRow['amount'];
}
$gradientParts = array();
$offset = 0.0;
foreach ($categoryDist as $distRow) {
    $amount = (int) $distRow['amount'];
    if ($amount <= 0 || $distTotal <= 0) {
        continue;
    }
    $end = $offset + ($amount / $distTotal) * 100;
    $gradientParts[] = $distRow['color'] . ' ' . $offset . '% ' . $end . '%';
    $offset = $end;
}
$donutStyle = $distTotal > 0 && !empty($gradientParts)
    ? 'background: conic-gradient(' . implode(', ', $gradientParts) . ');'
    : 'background: #e7efe8;';

$recentArticles = qy_db()->query("SELECT a.*, c.name AS category_name, c.color AS category_color
    FROM qy_articles a INNER JOIN qy_categories c ON c.id = a.category_id
    ORDER BY a.updated_at DESC, a.id DESC LIMIT 5")->fetchAll();
$popularArticles = qy_db()->query("SELECT a.*, c.name AS category_name, c.color AS category_color
    FROM qy_articles a INNER JOIN qy_categories c ON c.id = a.category_id
    WHERE a.status = 'published' AND a.published_at <= NOW()
    ORDER BY a.views DESC LIMIT 4")->fetchAll();
?>
<div class="admin-page-head dashboard-hero">
    <div>
        <p class="admin-kicker">OVERVIEW · <?= date('Y.m.d') ?> · 周<?= array('日', '一', '二', '三', '四', '五', '六')[(int) date('w')] ?></p>
        <h1><?= $greeting ?>，<span><?= e($adminUser['name']) ?></span>。</h1>
        <p>岛上的故事一切正常。今天要不要写点什么，或者只是看看它们？</p>
    </div>
    <div class="admin-page-head__actions">
        <a class="btn btn-ghost" href="<?= e(admin_url('categories')) ?>"><?= qy_icon('folder') ?> 管理栏目</a>
        <a class="btn btn-primary" href="<?= e(admin_url('article-edit')) ?>"><?= qy_icon('plus') ?> 写新文章</a>
    </div>
</div>

<section class="stats-grid" aria-label="内容数据概览">
    <a class="stat-card stat-card--green" href="<?= e(admin_url('articles')) ?>">
        <div class="stat-card__top">
            <span class="stat-card__icon"><?= qy_icon('file') ?></span>
            <span class="stat-card__badge">本周 +<?= (int) $newThisWeek ?></span>
        </div>
        <strong class="stat-card__number"><?= qy_number($totalArticles) ?></strong>
        <span class="stat-card__label">全部文章</span>
        <div class="stat-card__foot">
            <span><?= (int) $totalCategories ?> 个栏目</span>
            <span class="stat-card__arrow"><?= qy_icon('arrow-up-right') ?></span>
        </div>
    </a>

    <a class="stat-card stat-card--blue" href="<?= e(admin_url('articles', array('status' => 'published'))) ?>">
        <div class="stat-card__top">
            <span class="stat-card__icon"><?= qy_icon('eye') ?></span>
            <span class="stat-card__badge"><?= $scheduledArticles > 0 ? $scheduledArticles . ' 篇定时' : '正在发生' ?></span>
        </div>
        <strong class="stat-card__number"><?= qy_number($publicArticles) ?></strong>
        <span class="stat-card__label">已发布故事</span>
        <div class="stat-card__foot">
            <span>在前台可以被读到</span>
            <span class="stat-card__arrow"><?= qy_icon('arrow-up-right') ?></span>
        </div>
    </a>

    <a class="stat-card stat-card--lime" href="<?= e(admin_url('articles', array('status' => 'draft'))) ?>">
        <div class="stat-card__top">
            <span class="stat-card__icon"><?= qy_icon('edit') ?></span>
            <span class="stat-card__badge"><?= $draftArticles > 0 ? '等你继续' : '清空了' ?></span>
        </div>
        <strong class="stat-card__number"><?= qy_number($draftArticles) ?></strong>
        <span class="stat-card__label">草稿箱</span>
        <div class="stat-card__foot">
            <span>未完成的故事种子</span>
            <span class="stat-card__arrow"><?= qy_icon('arrow-up-right') ?></span>
        </div>
    </a>

    <div class="stat-card stat-card--ink">
        <div class="stat-card__top">
            <span class="stat-card__icon"><?= qy_icon('trend') ?></span>
            <span class="stat-card__badge">ALL TIME</span>
        </div>
        <strong class="stat-card__number"><?= qy_number($totalViews) ?></strong>
        <span class="stat-card__label">阅读次数</span>
        <div class="stat-card__foot">
            <span>每一道目光都算数</span>
            <span class="stat-card__arrow"><?= qy_icon('sparkles') ?></span>
        </div>
    </div>
</section>

<div class="dashboard-grid">
    <section class="admin-card chart-card">
        <div class="card-head">
            <div>
                <p class="admin-kicker">PUBLISHING RHYTHM</p>
                <h2>近 7 天发布节奏</h2>
            </div>
            <span class="card-head__metric"><strong><?= (int) $trendWeekTotal ?></strong> 篇</span>
        </div>
        <div class="trend-chart">
            <div class="trend-chart__grid" aria-hidden="true"><span></span><span></span><span></span><span></span></div>
            <?php foreach ($trendDays as $trendDay): ?>
                <?php $barHeight = $trendDay['count'] > 0 ? max(9, round(($trendDay['count'] / $trendMax) * 100)) : 4; ?>
                <div class="trend-bar">
                    <span class="trend-bar__value"><?= $trendDay['count'] > 0 ? (int) $trendDay['count'] : '·' ?></span>
                    <div class="trend-bar__track">
                        <span class="trend-bar__fill<?= $trendDay['count'] > 0 ? ' has-value' : '' ?>" style="height:<?= $barHeight ?>%"></span>
                    </div>
                    <span class="trend-bar__label"><?= e($trendDay['label']) ?></span>
                    <small><?= e($trendDay['date']) ?></small>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="card-foot">
            <span><i class="legend-dot"></i> 已发布文章</span>
            <span>稳定地写，比偶尔爆发更重要。</span>
        </div>
    </section>

    <section class="admin-card donut-card">
        <div class="card-head">
            <div>
                <p class="admin-kicker">CONTENT MIX</p>
                <h2>内容构成</h2>
            </div>
            <a class="card-link" href="<?= e(admin_url('categories')) ?>">管理 <?= qy_icon('arrow-up-right') ?></a>
        </div>
        <div class="donut-layout">
            <div class="donut">
                <div class="donut__ring" style="<?= e($donutStyle) ?>"></div>
                <div class="donut__hole">
                    <strong><?= qy_number($distTotal) ?></strong>
                    <small>篇文章</small>
                </div>
            </div>
            <div class="donut-legend">
                <?php foreach ($categoryDist as $distRow): ?>
                    <?php $percentage = $distTotal > 0 ? round(((int) $distRow['amount'] / $distTotal) * 100) : 0; ?>
                    <div class="donut-legend__item">
                        <span class="donut-legend__dot" style="background:<?= e($distRow['color']) ?>"></span>
                        <span class="donut-legend__name"><?= e($distRow['name']) ?></span>
                        <span class="donut-legend__value"><?= (int) $distRow['amount'] ?><small><?= (int) $percentage ?>%</small></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card-foot">
            <span>每个栏目都在均衡生长。</span>
            <a class="card-link" href="<?= e(admin_url('article-edit')) ?>">去种一篇 <?= qy_icon('arrow-right') ?></a>
        </div>
    </section>
</div>

<div class="dashboard-grid dashboard-grid--content">
    <section class="admin-card recent-card">
        <div class="card-head">
            <div>
                <p class="admin-kicker">RECENTLY TOUCHED</p>
                <h2>最近编辑</h2>
            </div>
            <a class="card-link" href="<?= e(admin_url('articles')) ?>">全部文章 <?= qy_icon('arrow-up-right') ?></a>
        </div>

        <?php if (!empty($recentArticles)): ?>
            <div class="recent-list">
                <?php foreach ($recentArticles as $recent): ?>
                    <?php $statusInfo = admin_status_info($recent); ?>
                    <a class="recent-item" href="<?= e(admin_url('article-edit', array('id' => $recent['id']))) ?>">
                        <img src="<?= e(qy_cover_url($recent['cover'])) ?>" alt="" class="recent-item__cover">
                        <div class="recent-item__main">
                            <div class="recent-item__meta">
                                <span style="color:<?= e($recent['category_color']) ?>"><?= e($recent['category_name']) ?></span>
                                <i></i>
                                <span><?= e(qy_date($recent['updated_at'], 'm.d H:i')) ?> 更新</span>
                            </div>
                            <h3><?= e($recent['title']) ?></h3>
                        </div>
                        <span class="status-pill <?= e($statusInfo['class']) ?>"><?= e($statusInfo['label']) ?></span>
                        <span class="recent-item__arrow"><?= qy_icon('arrow-up-right') ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="admin-empty">
                <span><?= qy_icon('file') ?></span>
                <h3>还没有文章</h3>
                <p>从一个小标题开始，种下第一篇故事。</p>
                <a class="btn btn-primary" href="<?= e(admin_url('article-edit')) ?>">开始写作</a>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-card popular-card">
        <div class="card-head">
            <div>
                <p class="admin-kicker">MOST READ</p>
                <h2>读者正在看</h2>
            </div>
            <span class="card-head__icon"><?= qy_icon('heart') ?></span>
        </div>
        <?php if (!empty($popularArticles)): ?>
            <ol class="admin-ranking">
                <?php foreach ($popularArticles as $index => $popular): ?>
                    <li>
                        <a href="<?= e(admin_url('article-edit', array('id' => $popular['id']))) ?>">
                            <span class="admin-ranking__num"><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                            <span class="admin-ranking__info">
                                <small><?= e($popular['category_name']) ?> · <?= (int) qy_reading_time($popular['content']) ?> MIN</small>
                                <strong><?= e($popular['title']) ?></strong>
                            </span>
                            <span class="admin-ranking__views"><?= qy_number($popular['views']) ?><small>views</small></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php else: ?>
            <div class="admin-empty admin-empty--small">
                <p>发布文章后，这里会出现读者的足迹。</p>
            </div>
        <?php endif; ?>
        <div class="popular-foot">
            <p>上次登录：<strong><?= e($lastLogin ? qy_time_ago($lastLogin) : '第一次见面') ?></strong></p>
            <a href="<?= e(qy_url('index.php')) ?>" target="_blank" rel="noopener">浏览前台 <?= qy_icon('arrow-up-right') ?></a>
        </div>
    </section>
</div>
