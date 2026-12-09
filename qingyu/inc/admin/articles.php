<?php
if (!defined('QY_APP')) {
    http_response_code(404);
    exit('Not found');
}

$statusFilter = isset($_GET['status']) ? (string) $_GET['status'] : 'all';
if (!in_array($statusFilter, array('all', 'published', 'draft'), true)) {
    $statusFilter = 'all';
}
$categoryFilter = isset($_GET['category']) ? (int) $_GET['category'] : 0;
$listSearch = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
if (qy_strlen($listSearch) > 80) {
    $listSearch = qy_truncate($listSearch, 80);
}
$listPage = isset($_GET['paged']) ? max(1, (int) $_GET['paged']) : 1;

$where = array();
$params = array();
if ($statusFilter !== 'all') {
    $where[] = 'a.status = ?';
    $params[] = $statusFilter;
}
if ($categoryFilter > 0) {
    $where[] = 'a.category_id = ?';
    $params[] = $categoryFilter;
}
if ($listSearch !== '') {
    $where[] = '(a.title LIKE ? OR a.slug LIKE ? OR a.excerpt LIKE ?)';
    $keyword = '%' . $listSearch . '%';
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$countStmt = qy_db()->prepare('SELECT COUNT(*) FROM qy_articles a' . $whereSql);
$countStmt->execute($params);
$filteredTotal = (int) $countStmt->fetchColumn();

$perPage = 8;
$totalPages = max(1, (int) ceil($filteredTotal / $perPage));
if ($listPage > $totalPages) {
    $listPage = $totalPages;
}
$offset = ($listPage - 1) * $perPage;

$listStmt = qy_db()->prepare("SELECT a.*, c.name AS category_name, c.color AS category_color
    FROM qy_articles a INNER JOIN qy_categories c ON c.id = a.category_id" . $whereSql . "
    ORDER BY a.updated_at DESC, a.id DESC LIMIT $perPage OFFSET $offset");
$listStmt->execute($params);
$articles = $listStmt->fetchAll();

$allCount = (int) qy_db()->query('SELECT COUNT(*) FROM qy_articles')->fetchColumn();
$publishedCount = (int) qy_db()->query("SELECT COUNT(*) FROM qy_articles WHERE status = 'published'")->fetchColumn();
$draftCount = (int) qy_db()->query("SELECT COUNT(*) FROM qy_articles WHERE status = 'draft'")->fetchColumn();
$filterCategories = qy_db()->query('SELECT id, name, color FROM qy_categories ORDER BY sort_order ASC, id ASC')->fetchAll();

$filterBase = array();
if ($categoryFilter > 0) {
    $filterBase['category'] = $categoryFilter;
}
if ($listSearch !== '') {
    $filterBase['q'] = $listSearch;
}
$pageUrl = function ($number) use ($statusFilter, $filterBase) {
    $params = $filterBase;
    if ($statusFilter !== 'all') {
        $params['status'] = $statusFilter;
    }
    if ((int) $number > 1) {
        $params['paged'] = (int) $number;
    }
    return admin_url('articles', $params);
};
$tabUrl = function ($status) use ($categoryFilter, $listSearch) {
    $params = array();
    if ($status !== 'all') {
        $params['status'] = $status;
    }
    if ($categoryFilter > 0) {
        $params['category'] = $categoryFilter;
    }
    if ($listSearch !== '') {
        $params['q'] = $listSearch;
    }
    return admin_url('articles', $params);
};
$hasFilters = $statusFilter !== 'all' || $categoryFilter > 0 || $listSearch !== '';
?>
<div class="admin-page-head">
    <div>
        <p class="admin-kicker">CONTENT LIBRARY</p>
        <h1>文章管理<span>。</span></h1>
        <p>所有写下的、正在写的，以及准备与世界见面的故事。</p>
    </div>
    <div class="admin-page-head__actions">
        <a class="btn btn-primary" href="<?= e(admin_url('article-edit')) ?>"><?= qy_icon('plus') ?> 写新文章</a>
    </div>
</div>

<section class="admin-card library-card">
    <div class="library-toolbar">
        <div class="library-tabs" aria-label="按状态筛选">
            <a class="<?= $statusFilter === 'all' ? 'is-active' : '' ?>" href="<?= e($tabUrl('all')) ?>">全部 <small><?= $allCount ?></small></a>
            <a class="<?= $statusFilter === 'published' ? 'is-active' : '' ?>" href="<?= e($tabUrl('published')) ?>">已发布 <small><?= $publishedCount ?></small></a>
            <a class="<?= $statusFilter === 'draft' ? 'is-active' : '' ?>" href="<?= e($tabUrl('draft')) ?>">草稿 <small><?= $draftCount ?></small></a>
        </div>

        <form class="library-filters" method="get" action="<?= e(qy_url('admin.php')) ?>">
            <input type="hidden" name="page" value="articles">
            <?php if ($statusFilter !== 'all'): ?>
                <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
            <?php endif; ?>
            <label class="admin-search">
                <?= qy_icon('search') ?>
                <input type="search" name="q" value="<?= e($listSearch) ?>" placeholder="搜索标题、摘要或 slug..." aria-label="搜索文章">
            </label>
            <div class="admin-select-wrap">
                <select name="category" aria-label="按栏目筛选">
                    <option value="0">全部栏目</option>
                    <?php foreach ($filterCategories as $filterCategory): ?>
                        <option value="<?= (int) $filterCategory['id'] ?>"<?= $categoryFilter === (int) $filterCategory['id'] ? ' selected' : '' ?>><?= e($filterCategory['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= qy_icon('chevron-down') ?>
            </div>
            <button class="btn btn-dark btn-sm" type="submit">筛选</button>
            <?php if ($hasFilters): ?>
                <a class="filter-reset" href="<?= e(admin_url('articles')) ?>" title="清除筛选"><?= qy_icon('close') ?></a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (!empty($articles)): ?>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>文章</th>
                        <th>栏目</th>
                        <th>状态</th>
                        <th>阅读</th>
                        <th>更新时间</th>
                        <th class="align-right">操作</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($articles as $article): ?>
                        <?php $statusInfo = admin_status_info($article); ?>
                        <tr>
                            <td>
                                <div class="table-article">
                                    <a class="table-article__cover" href="<?= e(admin_url('article-edit', array('id' => $article['id']))) ?>">
                                        <img src="<?= e(qy_cover_url($article['cover'])) ?>" alt="" loading="lazy">
                                    </a>
                                    <div class="table-article__info">
                                        <a href="<?= e(admin_url('article-edit', array('id' => $article['id']))) ?>"><?= e($article['title']) ?></a>
                                        <span>/article.php?slug=<?= e(qy_truncate($article['slug'], 42)) ?></span>
                                    </div>
                                </div>
                            </td>
                            <td><span class="category-tag" style="--tag-color:<?= e($article['category_color']) ?>"><i></i><?= e($article['category_name']) ?></span></td>
                            <td><span class="status-pill <?= e($statusInfo['class']) ?>"><?= e($statusInfo['label']) ?></span></td>
                            <td><span class="table-views"><?= qy_number($article['views']) ?></span></td>
                            <td><span class="table-date"><?= e(qy_date($article['updated_at'], 'Y.m.d')) ?><small><?= e(qy_date($article['updated_at'], 'H:i')) ?></small></span></td>
                            <td>
                                <div class="table-actions">
                                    <?php if ($statusInfo['class'] === 'is-published'): ?>
                                        <a class="icon-mini" href="<?= e(qy_article_url($article['slug'])) ?>" target="_blank" rel="noopener" title="在前台查看"><?= qy_icon('external') ?></a>
                                    <?php endif; ?>
                                    <a class="icon-mini" href="<?= e(admin_url('article-edit', array('id' => $article['id']))) ?>" title="编辑文章"><?= qy_icon('edit') ?></a>
                                    <form class="inline-form js-confirm-form" method="post" action="<?= e(qy_url('admin.php')) ?>"
                                          data-confirm-title="删除这篇文章？"
                                          data-confirm-message="《<?= e(qy_truncate($article['title'], 40)) ?>》将从岛上消失，这个操作无法撤销。">
                                        <?= qy_csrf_field() ?>
                                        <input type="hidden" name="admin_action" value="delete_article">
                                        <input type="hidden" name="id" value="<?= (int) $article['id'] ?>">
                                        <button class="icon-mini icon-mini--danger" type="submit" title="删除文章"><?= qy_icon('trash') ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="library-footer">
            <p>共 <strong><?= qy_number($filteredTotal) ?></strong> 篇<?= $hasFilters ? '符合筛选的' : '' ?>文章</p>
            <?php if ($totalPages > 1): ?>
                <nav class="admin-pagination" aria-label="文章分页">
                    <a class="admin-pagination__arrow<?= $listPage <= 1 ? ' is-disabled' : '' ?>" href="<?= $listPage > 1 ? e($pageUrl($listPage - 1)) : '#' ?>" aria-label="上一页"><?= qy_icon('chevron-left') ?></a>
                    <div>
                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a class="<?= $i === $listPage ? 'is-active' : '' ?>" href="<?= e($pageUrl($i)) ?>"><?= str_pad((string) $i, 2, '0', STR_PAD_LEFT) ?></a>
                        <?php endfor; ?>
                    </div>
                    <a class="admin-pagination__arrow<?= $listPage >= $totalPages ? ' is-disabled' : '' ?>" href="<?= $listPage < $totalPages ? e($pageUrl($listPage + 1)) : '#' ?>" aria-label="下一页"><?= qy_icon('chevron-right') ?></a>
                </nav>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="admin-empty admin-empty--large">
            <span><?= qy_icon('search') ?></span>
            <h3><?= $hasFilters ? '没有找到匹配的文章' : '这里还是一片空地' ?></h3>
            <p><?= $hasFilters ? '换一个关键词或筛选条件试试。' : '写第一篇故事，让岛上开始有风。' ?></p>
            <div class="admin-empty__actions">
                <?php if ($hasFilters): ?>
                    <a class="btn btn-ghost" href="<?= e(admin_url('articles')) ?>">清除筛选</a>
                <?php endif; ?>
                <a class="btn btn-primary" href="<?= e(admin_url('article-edit')) ?>"><?= qy_icon('plus') ?> 写新文章</a>
            </div>
        </div>
    <?php endif; ?>
</section>
