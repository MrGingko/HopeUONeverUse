<?php
/**
 * 青屿 QINGYU · 管理后台入口
 * 地址：admin.php   默认用户名：admin   默认密码：admin888
 */
define('QY_APP', true);
require __DIR__ . '/inc/bootstrap.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

function admin_url($page = 'dashboard', $params = array())
{
    $params = array_merge(array('page' => $page), $params);
    return qy_url('admin.php?' . http_build_query($params));
}

function admin_redirect_page($page = 'dashboard', $params = array())
{
    qy_redirect(admin_url($page, $params));
}

function admin_flash_redirect($type, $message, $page = 'dashboard', $params = array())
{
    qy_flash($type, $message);
    admin_redirect_page($page, $params);
}

function admin_status_info($article)
{
    if ($article['status'] !== 'published') {
        return array('label' => '草稿', 'class' => 'is-draft');
    }
    if (empty($article['published_at']) || strtotime($article['published_at']) > time()) {
        return array('label' => '定时发布', 'class' => 'is-scheduled');
    }
    return array('label' => '已发布', 'class' => 'is-published');
}

function admin_post_presence($key)
{
    return isset($_POST[$key]) && $_POST[$key] !== '';
}

$postAction = isset($_POST['admin_action']) ? (string) $_POST['admin_action'] : '';
$currentPage = isset($_GET['page']) ? (string) $_GET['page'] : 'dashboard';
$loginError = '';
$loginUsername = '';
$logoutNotice = isset($_GET['logout']);

/* -------------------------------------------------------------------------
 * 登录
 * ---------------------------------------------------------------------- */
if (!qy_is_logged_in()) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && $postAction === 'login') {
        qy_verify_csrf();
        $loginUsername = isset($_POST['username']) ? trim((string) $_POST['username']) : '';
        $loginPassword = isset($_POST['password']) ? (string) $_POST['password'] : '';

        if (qy_login_attempts_exceeded()) {
            $loginError = '尝试次数过多，请在 ' . qy_login_wait_seconds() . ' 秒后再试。';
        } elseif ($loginUsername === '' || $loginPassword === '') {
            $loginError = '请输入用户名和密码。';
        } elseif (qy_handle_login($loginUsername, $loginPassword)) {
            admin_redirect_page('dashboard');
        } else {
            $loginError = '账号或密码不正确，请再试一次。';
        }
    }

    if ($loginError === '' && qy_login_attempts_exceeded()) {
        $loginError = '尝试次数过多，请在 ' . qy_login_wait_seconds() . ' 秒后再试。';
    }

    include __DIR__ . '/inc/admin/login.php';
    exit;
}

$articleErrors = array();
$articleForm = null;
$articleCategories = array();
$presetCovers = array();
$categoryErrors = array();
$categoryForm = null;
$categoryRows = array();
$settingsErrors = array();
$securityErrors = array();
$settingsForm = null;

/* -------------------------------------------------------------------------
 * 已登录：处理所有写操作
 * ---------------------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    qy_verify_csrf();

    if ($postAction === 'logout') {
        qy_logout();
        header('Location: ' . qy_url('admin.php?logout=1'));
        exit;
    }

    if ($postAction === 'save_article') {
        $articleId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $existing = null;
        if ($articleId > 0) {
            $existingStmt = qy_db()->prepare('SELECT * FROM qy_articles WHERE id = ? LIMIT 1');
            $existingStmt->execute(array($articleId));
            $existing = $existingStmt->fetch();
            if (!$existing) {
                admin_flash_redirect('error', '这篇文章不存在，可能已经被删除。', 'articles');
            }
        }

        $title = isset($_POST['title']) ? trim((string) $_POST['title']) : '';
        $categoryId = isset($_POST['category_id']) ? (int) $_POST['category_id'] : 0;
        $slugInput = isset($_POST['slug']) ? trim((string) $_POST['slug']) : '';
        $excerpt = isset($_POST['excerpt']) ? trim((string) $_POST['excerpt']) : '';
        $content = isset($_POST['content']) ? trim((string) $_POST['content']) : '';
        $author = isset($_POST['author']) ? trim((string) $_POST['author']) : '';
        $status = isset($_POST['status']) && in_array($_POST['status'], array('published', 'draft'), true) ? $_POST['status'] : 'draft';
        $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
        $publishedRaw = isset($_POST['published_at']) ? trim((string) $_POST['published_at']) : '';
        $publishedAt = qy_parse_datetime($publishedRaw);
        $preset = isset($_POST['cover_preset']) ? trim((string) $_POST['cover_preset']) : '';

        if ($title === '') {
            $articleErrors[] = '请填写文章标题。';
        } elseif (qy_strlen($title) > 170) {
            $articleErrors[] = '标题建议控制在 170 个字符以内。';
        }
        if ($categoryId <= 0) {
            $articleErrors[] = '请选择文章栏目。';
        } else {
            $categoryCheck = qy_db()->prepare('SELECT id FROM qy_categories WHERE id = ? LIMIT 1');
            $categoryCheck->execute(array($categoryId));
            if (!$categoryCheck->fetchColumn()) {
                $articleErrors[] = '选择的栏目不存在。';
            }
        }
        if ($content === '') {
            $articleErrors[] = '正文不能为空，先写下一段话吧。';
        }
        if ($publishedRaw !== '' && $publishedAt === null) {
            $articleErrors[] = '发布时间格式不正确，请重新选择。';
        }
        if (qy_strlen($author) > 60) {
            $author = qy_truncate($author, 60);
        }
        if ($author === '') {
            $author = qy_admin_name();
        }
        if (qy_strlen($excerpt) > 300) {
            $excerpt = qy_truncate($excerpt, 300);
        }
        if ($excerpt === '') {
            $plain = html_entity_decode(strip_tags($content), ENT_QUOTES, 'UTF-8');
            $excerpt = qy_truncate($plain, 150);
        }
        $contentForStorage = qy_normalize_content($content);

        $cover = $existing ? $existing['cover'] : '';
        if ($preset !== '') {
            if (in_array($preset, qy_preset_covers(), true)) {
                $cover = $preset;
            } else {
                $articleErrors[] = '选择的预设封面无效。';
            }
        }
        if ($cover === '' && !$existing) {
            $availablePresets = qy_preset_covers();
            $cover = $availablePresets ? $availablePresets[0] : '';
        }

        if ($status === 'published' && $publishedAt === null && $publishedRaw === '') {
            $publishedAt = date('Y-m-d H:i:s');
        }

        $newUploadPath = null;
        if (empty($articleErrors)) {
            $upload = qy_handle_cover_upload('cover_file');
            if (!$upload['ok']) {
                $articleErrors[] = $upload['error'];
            } elseif (!empty($upload['path'])) {
                $newUploadPath = $upload['path'];
                $cover = $upload['path'];
            }
        }

        if (empty($articleErrors)) {
            $slug = $slugInput !== '' ? $slugInput : qy_slugify($title);
            $slug = qy_unique_article_slug($slug, $articleId);
            $now = date('Y-m-d H:i:s');

            try {
                if ($existing) {
                    $saveStmt = qy_db()->prepare('UPDATE qy_articles SET category_id = ?, title = ?, slug = ?, excerpt = ?, content = ?, cover = ?, author = ?, status = ?, is_featured = ?, published_at = ?, updated_at = ? WHERE id = ?');
                    $saveStmt->execute(array(
                        $categoryId,
                        $title,
                        $slug,
                        $excerpt,
                        $contentForStorage,
                        $cover,
                        $author,
                        $status,
                        $isFeatured,
                        $publishedAt,
                        $now,
                        $articleId,
                    ));
                    if ($existing['cover'] !== $cover) {
                        qy_delete_uploaded_cover($existing['cover']);
                    }
                    $savedId = $articleId;
                    qy_flash('success', '文章已更新。' . ($status === 'published' ? ' 现在可以在前台读到它了。' : ' 它会安静地留在草稿箱里。'));
                } else {
                    $saveStmt = qy_db()->prepare('INSERT INTO qy_articles (category_id, title, slug, excerpt, content, cover, author, status, is_featured, published_at, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
                    $saveStmt->execute(array(
                        $categoryId,
                        $title,
                        $slug,
                        $excerpt,
                        $contentForStorage,
                        $cover,
                        $author,
                        $status,
                        $isFeatured,
                        $publishedAt,
                        $now,
                        $now,
                    ));
                    $savedId = (int) qy_db()->lastInsertId();
                    qy_flash('success', '新文章已经种下。' . ($status === 'published' ? ' 去前台看看它的样子吧。' : ' 已保存为草稿。'));
                }
                admin_redirect_page('article-edit', array('id' => $savedId));
            } catch (Throwable $e) {
                if ($newUploadPath !== null) {
                    qy_delete_uploaded_cover($newUploadPath);
                }
                error_log('[QINGYU SAVE ARTICLE] ' . $e->getMessage());
                $articleErrors[] = '文章保存失败，请稍后重试。';
            }
        }

        $articleForm = array(
            'id' => $articleId,
            'title' => $title,
            'slug' => $slugInput,
            'category_id' => $categoryId,
            'excerpt' => $excerpt,
            'content' => $content,
            'cover' => $cover,
            'author' => $author,
            'status' => $status,
            'is_featured' => $isFeatured,
            'published_at' => $publishedRaw,
        );
        $currentPage = 'article-edit';
    } elseif ($postAction === 'delete_article') {
        $articleId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $findStmt = qy_db()->prepare('SELECT * FROM qy_articles WHERE id = ? LIMIT 1');
        $findStmt->execute(array($articleId));
        $article = $findStmt->fetch();
        if (!$article) {
            admin_flash_redirect('error', '没有找到要删除的文章。', 'articles');
        }
        qy_db()->prepare('DELETE FROM qy_articles WHERE id = ?')->execute(array($articleId));
        qy_delete_uploaded_cover($article['cover']);
        admin_flash_redirect('success', '文章《' . $article['title'] . '》已删除。', 'articles');
    } elseif ($postAction === 'save_category') {
        $categoryId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $existingCategory = null;
        if ($categoryId > 0) {
            $findStmt = qy_db()->prepare('SELECT * FROM qy_categories WHERE id = ? LIMIT 1');
            $findStmt->execute(array($categoryId));
            $existingCategory = $findStmt->fetch();
            if (!$existingCategory) {
                admin_flash_redirect('error', '这个栏目不存在。', 'categories');
            }
        }

        $name = isset($_POST['name']) ? trim((string) $_POST['name']) : '';
        $slugInput = isset($_POST['slug']) ? trim((string) $_POST['slug']) : '';
        $description = isset($_POST['description']) ? trim((string) $_POST['description']) : '';
        $color = isset($_POST['color']) ? strtolower(trim((string) $_POST['color'])) : '#12b886';
        $sortOrder = isset($_POST['sort_order']) ? (int) $_POST['sort_order'] : 0;

        if ($name === '') {
            $categoryErrors[] = '栏目名称不能为空。';
        } elseif (qy_strlen($name) > 50) {
            $categoryErrors[] = '栏目名称不能超过 50 个字符。';
        }
        if (!preg_match('/^#[0-9a-f]{6}$/', $color)) {
            $categoryErrors[] = '栏目颜色需要使用有效的十六进制色值。';
            $color = '#12b886';
        }
        if (qy_strlen($description) > 255) {
            $description = qy_truncate($description, 255);
        }

        if (empty($categoryErrors)) {
            $slug = $slugInput !== '' ? $slugInput : qy_slugify($name);
            $slug = qy_unique_category_slug($slug, $categoryId);
            $now = date('Y-m-d H:i:s');
            try {
                if ($existingCategory) {
                    qy_db()->prepare('UPDATE qy_categories SET name = ?, slug = ?, description = ?, color = ?, sort_order = ? WHERE id = ?')
                        ->execute(array($name, $slug, $description, $color, $sortOrder, $categoryId));
                    admin_flash_redirect('success', '栏目「' . $name . '」已更新。', 'categories');
                } else {
                    qy_db()->prepare('INSERT INTO qy_categories (name, slug, description, color, sort_order, created_at) VALUES (?, ?, ?, ?, ?, ?)')
                        ->execute(array($name, $slug, $description, $color, $sortOrder, $now));
                    admin_flash_redirect('success', '新栏目「' . $name . '」已创建。', 'categories');
                }
            } catch (Throwable $e) {
                error_log('[QINGYU SAVE CATEGORY] ' . $e->getMessage());
                $categoryErrors[] = '栏目保存失败，请稍后重试。';
            }
        }

        $categoryForm = array(
            'id' => $categoryId,
            'name' => $name,
            'slug' => $slugInput,
            'description' => $description,
            'color' => $color,
            'sort_order' => $sortOrder,
        );
        $currentPage = 'categories';
    } elseif ($postAction === 'delete_category') {
        $categoryId = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $findStmt = qy_db()->prepare('SELECT * FROM qy_categories WHERE id = ? LIMIT 1');
        $findStmt->execute(array($categoryId));
        $category = $findStmt->fetch();
        if (!$category) {
            admin_flash_redirect('error', '栏目不存在。', 'categories');
        }
        $countStmt = qy_db()->prepare('SELECT COUNT(*) FROM qy_articles WHERE category_id = ?');
        $countStmt->execute(array($categoryId));
        $articleCount = (int) $countStmt->fetchColumn();
        $totalCategories = (int) qy_db()->query('SELECT COUNT(*) FROM qy_categories')->fetchColumn();
        if ($articleCount > 0) {
            admin_flash_redirect('error', '「' . $category['name'] . '」下还有 ' . $articleCount . ' 篇文章，先把它们移到其他栏目再删除吧。', 'categories');
        }
        if ($totalCategories <= 1) {
            admin_flash_redirect('error', '至少要保留一个栏目。', 'categories');
        }
        qy_db()->prepare('DELETE FROM qy_categories WHERE id = ?')->execute(array($categoryId));
        admin_flash_redirect('success', '栏目「' . $category['name'] . '」已删除。', 'categories');
    } elseif ($postAction === 'save_settings') {
        $allowedSettings = array(
            'site_title' => 80,
            'site_tagline' => 100,
            'site_badge' => 100,
            'site_intro' => 400,
            'site_description' => 300,
            'site_footer_note' => 120,
            'site_copyright' => 160,
        );
        $postedSettings = array();
        foreach ($allowedSettings as $key => $maxLength) {
            $value = isset($_POST[$key]) ? trim((string) $_POST[$key]) : '';
            $postedSettings[$key] = $value;
            if ($key === 'site_title' && $value === '') {
                $settingsErrors[] = '站点名称不能为空。';
            } elseif (qy_strlen($value) > $maxLength) {
                $settingsErrors[] = '有一项设置内容过长，请精简后再保存。';
            }
        }

        if (empty($settingsErrors)) {
            try {
                $settingStmt = qy_db()->prepare('INSERT INTO qy_settings (setting_key, setting_value, updated_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = NOW()');
                foreach ($postedSettings as $key => $value) {
                    $settingStmt->execute(array($key, $value));
                }
                admin_flash_redirect('success', '站点信息已更新。', 'settings');
            } catch (Throwable $e) {
                error_log('[QINGYU SAVE SETTINGS] ' . $e->getMessage());
                $settingsErrors[] = '设置保存失败，请稍后重试。';
            }
        }
        $settingsForm = $postedSettings;
        $currentPage = 'settings';
    } elseif ($postAction === 'change_password') {
        $currentPassword = isset($_POST['current_password']) ? (string) $_POST['current_password'] : '';
        $newPassword = isset($_POST['new_password']) ? (string) $_POST['new_password'] : '';
        $confirmPassword = isset($_POST['confirm_password']) ? (string) $_POST['confirm_password'] : '';

        $userStmt = qy_db()->prepare('SELECT * FROM qy_users WHERE id = ? LIMIT 1');
        $userStmt->execute(array((int) $_SESSION['qy_admin_id']));
        $user = $userStmt->fetch();

        if (!$user || !password_verify($currentPassword, $user['password_hash'])) {
            $securityErrors[] = '当前密码不正确。';
        }
        if (qy_strlen($newPassword) < 6) {
            $securityErrors[] = '新密码至少需要 6 个字符。';
        }
        if ($newPassword !== $confirmPassword) {
            $securityErrors[] = '两次输入的新密码不一致。';
        }
        if (empty($securityErrors)) {
            qy_db()->prepare('UPDATE qy_users SET password_hash = ? WHERE id = ?')
                ->execute(array(password_hash($newPassword, PASSWORD_DEFAULT), (int) $user['id']));
            admin_flash_redirect('success', '后台密码已更新，请妥善保管新密码。', 'settings');
        }
        $currentPage = 'settings';
    } else {
        admin_flash_redirect('error', '无法识别的操作。', $currentPage);
    }
}

$allowedPages = array('dashboard', 'articles', 'article-edit', 'categories', 'settings');
if (!in_array($currentPage, $allowedPages, true)) {
    $currentPage = 'dashboard';
}

$pageTitles = array(
    'dashboard' => '概览',
    'articles' => '文章管理',
    'article-edit' => '文章编辑器',
    'categories' => '栏目管理',
    'settings' => '站点设置',
);
$pageTitle = $pageTitles[$currentPage];

/* -------------------------------------------------------------------------
 * 准备页面数据
 * ---------------------------------------------------------------------- */
if ($currentPage === 'article-edit') {
    $articleCategories = qy_categories();
    $presetCovers = qy_preset_covers();

    if ($articleForm === null) {
        $editId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        if ($editId > 0) {
            $editStmt = qy_db()->prepare('SELECT * FROM qy_articles WHERE id = ? LIMIT 1');
            $editStmt->execute(array($editId));
            $editingArticle = $editStmt->fetch();
            if (!$editingArticle) {
                admin_flash_redirect('error', '找不到这篇文章，可能已经被删除。', 'articles');
            }
            $articleForm = array(
                'id' => (int) $editingArticle['id'],
                'title' => $editingArticle['title'],
                'slug' => $editingArticle['slug'],
                'category_id' => (int) $editingArticle['category_id'],
                'excerpt' => $editingArticle['excerpt'],
                'content' => $editingArticle['content'],
                'cover' => $editingArticle['cover'],
                'author' => $editingArticle['author'],
                'status' => $editingArticle['status'],
                'is_featured' => (int) $editingArticle['is_featured'],
                'published_at' => qy_datetime_local($editingArticle['published_at']),
            );
        } else {
            $firstCategoryId = !empty($articleCategories) ? (int) $articleCategories[0]['id'] : 0;
            $articleForm = array(
                'id' => 0,
                'title' => '',
                'slug' => '',
                'category_id' => $firstCategoryId,
                'excerpt' => '',
                'content' => '',
                'cover' => !empty($presetCovers) ? $presetCovers[0] : '',
                'author' => qy_admin_name(),
                'status' => 'draft',
                'is_featured' => 0,
                'published_at' => date('Y-m-d\TH:i'),
            );
        }
    }
    $pageTitle = !empty($articleForm['id']) ? '编辑文章' : '写一篇新文章';
} elseif ($currentPage === 'categories') {
    $categoryRows = qy_db()->query("SELECT c.*,
        (SELECT COUNT(*) FROM qy_articles a WHERE a.category_id = c.id) AS total_count,
        (SELECT COUNT(*) FROM qy_articles a WHERE a.category_id = c.id AND a.status = 'published' AND a.published_at <= NOW()) AS public_count
        FROM qy_categories c
        ORDER BY c.sort_order ASC, c.id ASC")->fetchAll();

    $maxSort = 0;
    foreach ($categoryRows as $row) {
        $maxSort = max($maxSort, (int) $row['sort_order']);
    }

    if ($categoryForm === null) {
        $editCategoryId = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
        if ($editCategoryId > 0) {
            $editCategoryStmt = qy_db()->prepare('SELECT * FROM qy_categories WHERE id = ? LIMIT 1');
            $editCategoryStmt->execute(array($editCategoryId));
            $editingCategory = $editCategoryStmt->fetch();
            if (!$editingCategory) {
                admin_flash_redirect('error', '找不到这个栏目。', 'categories');
            }
            $categoryForm = array(
                'id' => (int) $editingCategory['id'],
                'name' => $editingCategory['name'],
                'slug' => $editingCategory['slug'],
                'description' => $editingCategory['description'],
                'color' => $editingCategory['color'],
                'sort_order' => (int) $editingCategory['sort_order'],
            );
        } else {
            $categoryForm = array(
                'id' => 0,
                'name' => '',
                'slug' => '',
                'description' => '',
                'color' => '#12b886',
                'sort_order' => $maxSort + 1,
            );
        }
    }
    $pageTitle = !empty($categoryForm['id']) ? '编辑栏目' : '栏目管理';
}

$flashes = qy_take_flashes();
$adminUser = array(
    'name' => qy_admin_name(),
    'username' => isset($_SESSION['qy_admin_username']) ? $_SESSION['qy_admin_username'] : 'admin',
);
$sidebarDrafts = (int) qy_db()->query("SELECT COUNT(*) FROM qy_articles WHERE status = 'draft'")->fetchColumn();
$site = qy_settings();
$bodyClass = 'admin-body admin-page-' . $currentPage;
$documentTitle = $pageTitle . ' · 青屿工作台';
$weekdayLabels = array('日', '一', '二', '三', '四', '五', '六');
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#08251f">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($documentTitle) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(qy_asset('img/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(qy_asset('css/admin.css')) ?>?v=<?= e(QY_VERSION) ?>">
</head>
<body class="<?= e($bodyClass) ?>">
<div class="admin-app">
    <aside class="admin-sidebar" data-admin-sidebar>
        <div class="admin-sidebar__top">
            <a class="admin-brand" href="<?= e(admin_url('dashboard')) ?>">
                <span class="admin-brand__mark"><?= qy_icon('leaf') ?></span>
                <span>
                    <strong>青屿</strong>
                    <small>QINGYU STUDIO</small>
                </span>
            </a>
            <button class="admin-sidebar__close" type="button" data-sidebar-close aria-label="关闭菜单"><?= qy_icon('close') ?></button>
        </div>

        <a class="sidebar-create" href="<?= e(admin_url('article-edit')) ?>">
            <?= qy_icon('plus') ?>
            <span>写一篇新文章</span>
            <small>NEW</small>
        </a>

        <div class="sidebar-section">
            <p class="sidebar-label">工作台</p>
            <nav class="sidebar-nav" aria-label="后台导航">
                <a class="<?= $currentPage === 'dashboard' ? 'is-active' : '' ?>" href="<?= e(admin_url('dashboard')) ?>">
                    <span class="sidebar-nav__icon"><?= qy_icon('grid') ?></span>
                    <span>概览</span>
                </a>
                <a class="<?= in_array($currentPage, array('articles', 'article-edit'), true) ? 'is-active' : '' ?>" href="<?= e(admin_url('articles')) ?>">
                    <span class="sidebar-nav__icon"><?= qy_icon('file') ?></span>
                    <span>文章管理</span>
                    <?php if ($sidebarDrafts > 0): ?><small><?= (int) $sidebarDrafts ?></small><?php endif; ?>
                </a>
                <a class="<?= $currentPage === 'categories' ? 'is-active' : '' ?>" href="<?= e(admin_url('categories')) ?>">
                    <span class="sidebar-nav__icon"><?= qy_icon('folder') ?></span>
                    <span>栏目管理</span>
                </a>
                <a class="<?= $currentPage === 'settings' ? 'is-active' : '' ?>" href="<?= e(admin_url('settings')) ?>">
                    <span class="sidebar-nav__icon"><?= qy_icon('settings') ?></span>
                    <span>站点设置</span>
                </a>
            </nav>
        </div>

        <div class="sidebar-note">
            <span class="sidebar-note__spark"><?= qy_icon('sparkles') ?></span>
            <p>好的内容<br>自己会长出来。</p>
            <a href="<?= e(qy_url('index.php')) ?>" target="_blank" rel="noopener">去看看网站 <?= qy_icon('arrow-up-right') ?></a>
            <div class="sidebar-note__orb" aria-hidden="true"></div>
        </div>

        <div class="sidebar-user">
            <span class="admin-avatar"><?= e(qy_initials($adminUser['name'])) ?></span>
            <span class="sidebar-user__info">
                <strong><?= e($adminUser['name']) ?></strong>
                <small>@<?= e($adminUser['username']) ?></small>
            </span>
            <form method="post" action="<?= e(qy_url('admin.php')) ?>">
                <?= qy_csrf_field() ?>
                <input type="hidden" name="admin_action" value="logout">
                <button type="submit" class="icon-mini" aria-label="退出登录" title="退出登录"><?= qy_icon('logout') ?></button>
            </form>
        </div>
    </aside>

    <div class="admin-backdrop" data-admin-backdrop></div>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="admin-topbar__left">
                <button class="admin-menu-toggle" type="button" data-sidebar-open aria-label="打开后台菜单">
                    <?= qy_icon('menu') ?>
                </button>
                <div class="admin-breadcrumb">
                    <span>青屿工作台</span>
                    <i>/</i>
                    <strong><?= e($pageTitle) ?></strong>
                </div>
            </div>
            <div class="admin-topbar__right">
                <span class="admin-today">
                    <strong><?= date('m.d') ?></strong>
                    <small>周<?= $weekdayLabels[(int) date('w')] ?> · <?= date('Y') ?></small>
                </span>
                <a class="admin-site-link" href="<?= e(qy_url('index.php')) ?>" target="_blank" rel="noopener">
                    <?= qy_icon('external') ?><span>查看网站</span>
                </a>
                <span class="admin-avatar admin-avatar--top"><?= e(qy_initials($adminUser['name'])) ?></span>
            </div>
        </header>

        <main class="admin-content">
            <?php if (!empty($flashes)): ?>
                <div class="flash-stack" data-flash-stack>
                    <?php foreach ($flashes as $flash): ?>
                        <div class="admin-flash admin-flash--<?= e($flash['type']) ?>" data-flash role="status">
                            <span class="admin-flash__icon">
                                <?= qy_icon($flash['type'] === 'success' ? 'check' : ($flash['type'] === 'error' ? 'close' : 'sparkles')) ?>
                            </span>
                            <span><?= e($flash['message']) ?></span>
                            <button type="button" data-flash-close aria-label="关闭提示"><?= qy_icon('close') ?></button>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php
            $viewFiles = array(
                'dashboard' => __DIR__ . '/inc/admin/dashboard.php',
                'articles' => __DIR__ . '/inc/admin/articles.php',
                'article-edit' => __DIR__ . '/inc/admin/article-edit.php',
                'categories' => __DIR__ . '/inc/admin/categories.php',
                'settings' => __DIR__ . '/inc/admin/settings.php',
            );
            include $viewFiles[$currentPage];
            ?>

            <footer class="admin-footer">
                <span>青屿 QINGYU · Content Studio</span>
                <span>v<?= e(QY_VERSION) ?> / 保持好奇，继续生长。</span>
            </footer>
        </main>
    </div>
</div>

<div class="admin-modal" data-confirm-modal aria-hidden="true">
    <div class="admin-modal__backdrop" data-confirm-cancel></div>
    <div class="admin-modal__card" role="dialog" aria-modal="true" aria-labelledby="admin-modal-title">
        <span class="admin-modal__icon"><?= qy_icon('trash') ?></span>
        <h2 id="admin-modal-title" data-confirm-title>确认删除？</h2>
        <p data-confirm-message>这个操作无法撤销。</p>
        <div class="admin-modal__actions">
            <button class="btn btn-ghost" type="button" data-confirm-cancel>先不删</button>
            <button class="btn btn-danger" type="button" data-confirm-ok>确认删除</button>
        </div>
    </div>
</div>

<script src="<?= e(qy_asset('js/admin.js')) ?>?v=<?= e(QY_VERSION) ?>"></script>
</body>
</html>
