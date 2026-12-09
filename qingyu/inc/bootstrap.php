<?php
/**
 * 青屿 QINGYU · 公共引导文件
 * 这个文件负责：数据库连接与自动安装、通用函数、登录鉴权、安全辅助。
 */

if (!defined('QY_APP')) {
    http_response_code(404);
    exit('Not found');
}

define('QY_VERSION', '1.0.0');
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'qingyu_cms');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('QY_DEBUG', getenv('QY_DEBUG') === '1');
define('QY_UPLOAD_MAX', 4 * 1024 * 1024);

date_default_timezone_set('Asia/Shanghai');

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-Frame-Options: SAMEORIGIN');
}

if (QY_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('qingyu_session');
    session_set_cookie_params(array(
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ));
    session_start();
}

/**
 * 数据库单例。首次运行会自动创建数据库、数据表与演示内容。
 */
function qy_db()
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!extension_loaded('pdo_mysql')) {
        qy_fatal('当前 PHP 未启用 PDO MySQL 扩展，无法连接数据库。', '请在 php.ini 中启用 extension=pdo_mysql 后重启 Web 服务。');
    }

    try {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_TIMEOUT => 4,
        ));
        $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo->exec('USE `' . DB_NAME . '`');
        qy_install($pdo);
        return $pdo;
    } catch (Throwable $e) {
        error_log('[QINGYU DB] ' . $e->getMessage());
        qy_fatal(
            '暂时无法连接数据库，请确认 MySQL 已在 127.0.0.1:3306 运行。',
            QY_DEBUG ? $e->getMessage() : '请打开 phpStudy，启动 MySQL 后刷新页面。'
        );
    }
}

/**
 * 自动建表与首次数据填充。
 */
function qy_install(PDO $pdo)
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS qy_categories (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        name VARCHAR(50) NOT NULL,
        slug VARCHAR(100) NOT NULL,
        description VARCHAR(255) NOT NULL DEFAULT '',
        color VARCHAR(7) NOT NULL DEFAULT '#12b886',
        sort_order INT NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_category_slug (slug),
        KEY idx_category_order (sort_order, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS qy_articles (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        category_id INT UNSIGNED NOT NULL,
        title VARCHAR(180) NOT NULL,
        slug VARCHAR(190) NOT NULL,
        excerpt VARCHAR(320) NOT NULL DEFAULT '',
        content MEDIUMTEXT NOT NULL,
        cover VARCHAR(255) NOT NULL DEFAULT '',
        author VARCHAR(60) NOT NULL DEFAULT '青屿编辑部',
        status VARCHAR(20) NOT NULL DEFAULT 'draft',
        is_featured TINYINT(1) NOT NULL DEFAULT 0,
        views INT UNSIGNED NOT NULL DEFAULT 0,
        published_at DATETIME NULL,
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_article_slug (slug),
        KEY idx_article_public (status, published_at),
        KEY idx_article_category (category_id),
        KEY idx_article_featured (is_featured, published_at),
        CONSTRAINT fk_article_category FOREIGN KEY (category_id) REFERENCES qy_categories (id) ON DELETE RESTRICT
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS qy_users (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        username VARCHAR(50) NOT NULL,
        password_hash VARCHAR(255) NOT NULL,
        display_name VARCHAR(80) NOT NULL DEFAULT '管理员',
        last_login_at DATETIME NULL,
        created_at DATETIME NOT NULL,
        PRIMARY KEY (id),
        UNIQUE KEY uniq_username (username)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS qy_settings (
        setting_key VARCHAR(80) NOT NULL,
        setting_value TEXT NOT NULL,
        updated_at DATETIME NOT NULL,
        PRIMARY KEY (setting_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $installed = $pdo->query("SELECT setting_value FROM qy_settings WHERE setting_key = 'installed_at' LIMIT 1")->fetchColumn();
    if ($installed) {
        return;
    }

    $seed = require __DIR__ . '/seed.php';
    $now = date('Y-m-d H:i:s');

    try {
        $pdo->beginTransaction();

        $categoryIds = array();
        $catStmt = $pdo->prepare('INSERT INTO qy_categories (name, slug, description, color, sort_order, created_at) VALUES (?, ?, ?, ?, ?, ?)');
        foreach ($seed['categories'] as $category) {
            $catStmt->execute(array(
                $category['name'],
                $category['slug'],
                $category['description'],
                $category['color'],
                $category['sort_order'],
                $now,
            ));
            $categoryIds[$category['slug']] = (int) $pdo->lastInsertId();
        }

        $userStmt = $pdo->prepare('INSERT INTO qy_users (username, password_hash, display_name, created_at) VALUES (?, ?, ?, ?)');
        $userStmt->execute(array(
            'admin',
            password_hash('admin888', PASSWORD_DEFAULT),
            '青屿管理员',
            $now,
        ));

        $articleStmt = $pdo->prepare('INSERT INTO qy_articles
            (category_id, title, slug, excerpt, content, cover, author, status, is_featured, views, published_at, created_at, updated_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($seed['articles'] as $article) {
            if (!isset($categoryIds[$article['category']])) {
                continue;
            }
            $publishedAt = date('Y-m-d H:i:s', strtotime('-' . (int) $article['days_ago'] . ' days ' . $article['time']));
            $articleStmt->execute(array(
                $categoryIds[$article['category']],
                $article['title'],
                $article['slug'],
                $article['excerpt'],
                $article['content'],
                $article['cover'],
                $article['author'],
                'published',
                !empty($article['featured']) ? 1 : 0,
                (int) $article['views'],
                $publishedAt,
                $publishedAt,
                $publishedAt,
            ));
        }

        $settingStmt = $pdo->prepare('INSERT INTO qy_settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?)');
        foreach ($seed['settings'] as $key => $value) {
            $settingStmt->execute(array($key, $value, $now));
        }
        $settingStmt->execute(array('installed_at', $now, $now));

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function qy_fatal($message, $detail = '')
{
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    $message = htmlspecialchars($message, ENT_QUOTES, 'UTF-8');
    $detail = htmlspecialchars($detail, ENT_QUOTES, 'UTF-8');
    echo '<!doctype html><html lang="zh-CN"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>青屿 · 需要一点帮助</title>';
    echo '<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f3faf4;color:#0b2b26;font-family:"Microsoft YaHei",sans-serif;padding:24px;box-sizing:border-box}.box{max-width:620px;background:#fff;border:1px solid #dcece1;border-radius:28px;padding:42px;box-shadow:0 30px 80px rgba(13,82,59,.12)}.dot{width:44px;height:44px;border-radius:14px;background:linear-gradient(135deg,#0fba81,#287cff);margin-bottom:24px}h1{font-size:26px;line-height:1.4;margin:0 0 12px}p{color:#56706a;line-height:1.8;margin:0 0 16px}.hint{background:#f2faf5;border-radius:14px;padding:14px 16px;font-size:13px;color:#316653;word-break:break-word}code{background:#e5f2e9;padding:2px 6px;border-radius:6px}</style></head><body><div class="box"><div class="dot"></div><h1>' . $message . '</h1><p>网站暂时没有完成启动。启动 MySQL 后刷新页面通常就可以恢复。</p><div class="hint">' . $detail . '</div></div></body></html>';
    exit;
}

/* -------------------------------------------------------------------------
 * 基础辅助函数
 * ---------------------------------------------------------------------- */

function qy_base_url()
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $script = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '/index.php';
    $dir = str_replace('\\', '/', dirname($script));
    $base = ($dir === '' || $dir === '.' || $dir === '/') ? '/' : rtrim($dir, '/') . '/';
    return $base;
}

function qy_url($path = '')
{
    return qy_base_url() . ltrim($path, '/');
}

function qy_asset($path)
{
    return qy_url('assets/' . ltrim($path, '/'));
}

function qy_absolute_url($path)
{
    if (preg_match('~^https?://~i', (string) $path)) {
        return (string) $path;
    }
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
    $scheme = $isHttps ? 'https' : 'http';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    $path = (string) $path;
    if ($path === '' || $path[0] !== '/') {
        $path = qy_url($path);
    }
    return $scheme . '://' . $host . $path;
}

function qy_current_url()
{
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
    $scheme = $isHttps ? 'https' : 'http';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    $uri = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : qy_base_url();
    return $scheme . '://' . $host . $uri;
}

function qy_article_url($slug)
{
    return qy_url('article.php?slug=' . rawurlencode($slug));
}

function qy_category_url($slug)
{
    return qy_url('index.php?category=' . rawurlencode($slug));
}

function qy_cover_url($cover)
{
    $fallback = qy_asset('img/story-garden.jpg');
    $cover = trim((string) $cover);
    if ($cover === '') {
        return $fallback;
    }
    if (preg_match('~^https?://~i', $cover)) {
        return $cover;
    }
    return qy_url(ltrim($cover, '/'));
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function qy_redirect($path)
{
    header('Location: ' . $path);
    exit;
}

function qy_flash($type, $message)
{
    if (!isset($_SESSION['qy_flashes'])) {
        $_SESSION['qy_flashes'] = array();
    }
    $_SESSION['qy_flashes'][] = array('type' => $type, 'message' => $message);
}

function qy_take_flashes()
{
    $flashes = isset($_SESSION['qy_flashes']) ? $_SESSION['qy_flashes'] : array();
    unset($_SESSION['qy_flashes']);
    return $flashes;
}

function qy_csrf()
{
    if (empty($_SESSION['qy_csrf'])) {
        $_SESSION['qy_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['qy_csrf'];
}

function qy_csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(qy_csrf()) . '">';
}

function qy_verify_csrf()
{
    $token = isset($_POST['csrf']) ? (string) $_POST['csrf'] : '';
    $sessionToken = isset($_SESSION['qy_csrf']) ? (string) $_SESSION['qy_csrf'] : '';
    if ($sessionToken === '' || $token === '' || !hash_equals($sessionToken, $token)) {
        http_response_code(419);
        exit('页面已过期，请返回上一页刷新后重试。');
    }
}

function qy_settings()
{
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    $defaults = array(
        'site_title' => '青屿 QINGYU',
        'site_tagline' => '在文字里，遇见生长的力量。',
        'site_badge' => '独立内容实验室 · EST. 2026',
        'site_intro' => '一个关于灵感、设计与生活方式的内容岛。我们把采访、观察和好故事种在这里，等它们慢慢长成一片绿色。',
        'site_description' => '青屿 QINGYU 是一个关于灵感、设计、科技、生活方式与旅行的独立内容站，记录那些值得被慢慢读完的故事。',
        'site_footer_note' => '保持好奇，继续生长。',
        'site_copyright' => '© 2026 青屿 QINGYU. All rights reserved.',
    );
    $rows = qy_db()->query('SELECT setting_key, setting_value FROM qy_settings')->fetchAll();
    foreach ($rows as $row) {
        $defaults[$row['setting_key']] = $row['setting_value'];
    }
    $settings = $defaults;
    return $settings;
}

function qy_setting($key, $fallback = '')
{
    $settings = qy_settings();
    return isset($settings[$key]) ? $settings[$key] : $fallback;
}

function qy_categories($includeEmpty = true)
{
    $sql = "SELECT c.*, (
                SELECT COUNT(*) FROM qy_articles a
                WHERE a.category_id = c.id AND a.status = 'published' AND a.published_at <= NOW()
            ) AS article_count
            FROM qy_categories c
            ORDER BY c.sort_order ASC, c.id ASC";
    $rows = qy_db()->query($sql)->fetchAll();
    if (!$includeEmpty) {
        $rows = array_values(array_filter($rows, function ($row) {
            return (int) $row['article_count'] > 0;
        }));
    }
    return $rows;
}

function qy_category($slug)
{
    $stmt = qy_db()->prepare('SELECT * FROM qy_categories WHERE slug = ? LIMIT 1');
    $stmt->execute(array($slug));
    $row = $stmt->fetch();
    return $row ?: null;
}

function qy_hex_rgba($hex, $alpha = 0.12)
{
    $hex = preg_replace('/[^0-9a-f]/i', '', (string) $hex);
    if (strlen($hex) === 3) {
        $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
    }
    if (strlen($hex) !== 6) {
        $hex = '12b886';
    }
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    return 'rgba(' . $r . ',' . $g . ',' . $b . ',' . $alpha . ')';
}

function qy_category_style($color)
{
    $color = preg_match('/^#[0-9a-fA-F]{6}$/', (string) $color) ? $color : '#12b886';
    return '--cat-color:' . $color . ';--cat-soft:' . qy_hex_rgba($color, 0.12) . ';--cat-glow:' . qy_hex_rgba($color, 0.3) . ';';
}

function qy_slugify($text)
{
    $text = trim(strip_tags((string) $text));
    $slug = preg_replace('~[^\p{L}\p{Nd}]+~u', '-', $text);
    $slug = trim((string) $slug, '-');
    $slug = preg_replace('~-+~', '-', $slug);
    if ($slug === '') {
        $slug = 'story-' . date('YmdHis');
    }
    if (function_exists('mb_substr')) {
        return mb_substr($slug, 0, 140, 'UTF-8');
    }
    return substr($slug, 0, 140);
}

function qy_unique_article_slug($slug, $ignoreId = 0)
{
    $base = qy_slugify($slug);
    $candidate = $base;
    $i = 2;
    while (true) {
        $stmt = qy_db()->prepare('SELECT id FROM qy_articles WHERE slug = ? AND id <> ? LIMIT 1');
        $stmt->execute(array($candidate, (int) $ignoreId));
        if (!$stmt->fetchColumn()) {
            return $candidate;
        }
        $candidate = $base . '-' . $i;
        $i++;
    }
}

function qy_unique_category_slug($slug, $ignoreId = 0)
{
    $base = qy_slugify($slug);
    $candidate = $base;
    $i = 2;
    while (true) {
        $stmt = qy_db()->prepare('SELECT id FROM qy_categories WHERE slug = ? AND id <> ? LIMIT 1');
        $stmt->execute(array($candidate, (int) $ignoreId));
        if (!$stmt->fetchColumn()) {
            return $candidate;
        }
        $candidate = $base . '-' . $i;
        $i++;
    }
}

function qy_strlen($text)
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($text, 'UTF-8');
    }
    return (int) ceil(strlen($text) / 3);
}

function qy_truncate($text, $limit = 80)
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)));
    if (qy_strlen($text) <= $limit) {
        return $text;
    }
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $limit, 'UTF-8') . '…';
    }
    return substr($text, 0, $limit * 3) . '…';
}

function qy_reading_time($content)
{
    $plain = html_entity_decode(strip_tags((string) $content), ENT_QUOTES, 'UTF-8');
    $plain = preg_replace('/\s+/u', '', $plain);
    $chars = qy_strlen($plain);
    return max(1, (int) ceil($chars / 380));
}

/**
 * 允许作者直接输入纯文本：空行分段、单换行保留。
 * 如果内容里已经包含 HTML 标签，则原样交给前台渲染。
 */
function qy_normalize_content($content)
{
    $content = trim((string) $content);
    if ($content === '') {
        return '';
    }
    if (preg_match('/<[a-z][^>]*>/i', $content)) {
        return $content;
    }

    $blocks = preg_split('/\R{2,}/u', $content);
    $html = array();
    foreach ($blocks as $block) {
        $block = trim($block);
        if ($block === '') {
            continue;
        }
        $html[] = '<p>' . nl2br(e($block), false) . '</p>';
    }
    return implode("\n", $html);
}

function qy_date($datetime, $format = 'Y.m.d')
{
    if (!$datetime) {
        return '—';
    }
    $timestamp = strtotime($datetime);
    return $timestamp ? date($format, $timestamp) : '—';
}

function qy_time_ago($datetime)
{
    if (!$datetime) {
        return '—';
    }
    $diff = time() - strtotime($datetime);
    if ($diff < 0) {
        return qy_date($datetime);
    }
    if ($diff < 60) {
        return '刚刚';
    }
    if ($diff < 3600) {
        return floor($diff / 60) . ' 分钟前';
    }
    if ($diff < 86400) {
        return floor($diff / 3600) . ' 小时前';
    }
    if ($diff < 86400 * 7) {
        return floor($diff / 86400) . ' 天前';
    }
    return qy_date($datetime);
}

function qy_number($number)
{
    return number_format((int) $number);
}

function qy_initials($name)
{
    $name = trim((string) $name);
    if ($name === '') {
        return '青';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($name, 0, 1, 'UTF-8');
    }
    return substr($name, 0, 1);
}

function qy_is_logged_in()
{
    return !empty($_SESSION['qy_admin_id']);
}

function qy_admin_name()
{
    return isset($_SESSION['qy_admin_name']) ? $_SESSION['qy_admin_name'] : '管理员';
}

function qy_require_admin()
{
    if (!qy_is_logged_in()) {
        qy_redirect(qy_url('admin.php'));
    }
}

function qy_login_attempts_exceeded()
{
    if (empty($_SESSION['qy_login_attempts']) || empty($_SESSION['qy_login_block_until'])) {
        return false;
    }
    return time() < (int) $_SESSION['qy_login_block_until'];
}

function qy_login_wait_seconds()
{
    return max(0, (int) $_SESSION['qy_login_block_until'] - time());
}

function qy_record_login_failure()
{
    $attempts = isset($_SESSION['qy_login_attempts']) ? (int) $_SESSION['qy_login_attempts'] : 0;
    $attempts++;
    $_SESSION['qy_login_attempts'] = $attempts;
    if ($attempts >= 6) {
        $_SESSION['qy_login_block_until'] = time() + 300;
        $_SESSION['qy_login_attempts'] = 0;
    }
}

function qy_handle_login($username, $password)
{
    $stmt = qy_db()->prepare('SELECT * FROM qy_users WHERE username = ? LIMIT 1');
    $stmt->execute(array($username));
    $user = $stmt->fetch();
    if (!$user || !password_verify($password, $user['password_hash'])) {
        qy_record_login_failure();
        return false;
    }
    unset($_SESSION['qy_login_attempts'], $_SESSION['qy_login_block_until']);
    session_regenerate_id(true);
    $_SESSION['qy_admin_id'] = (int) $user['id'];
    $_SESSION['qy_admin_name'] = $user['display_name'] ?: $user['username'];
    $_SESSION['qy_admin_username'] = $user['username'];
    qy_db()->prepare('UPDATE qy_users SET last_login_at = NOW() WHERE id = ?')->execute(array((int) $user['id']));
    return true;
}

function qy_logout()
{
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function qy_increment_view($id)
{
    $key = 'qy_viewed_article_' . (int) $id;
    if (!empty($_SESSION[$key])) {
        return;
    }
    qy_db()->prepare('UPDATE qy_articles SET views = views + 1 WHERE id = ?')->execute(array((int) $id));
    $_SESSION[$key] = 1;
}

/**
 * 给正文标题加锚点，并生成目录。
 */
function qy_enhance_content($html)
{
    $toc = array();
    $counter = 0;
    $enhanced = preg_replace_callback('~<h([23])([^>]*)>(.*?)</h\\1>~is', function ($matches) use (&$toc, &$counter) {
        $level = (int) $matches[1];
        $attrs = $matches[2];
        $inner = $matches[3];
        $label = trim(html_entity_decode(strip_tags($inner), ENT_QUOTES, 'UTF-8'));
        if ($label === '') {
            return $matches[0];
        }
        $counter++;
        if (preg_match('/\bid\s*=\s*["\']([^"\']+)["\']/i', $attrs, $idMatch)) {
            $id = $idMatch[1];
        } else {
            $id = 'section-' . $counter;
            $attrs .= ' id="' . $id . '"';
        }
        $toc[] = array('id' => $id, 'label' => $label, 'level' => $level);
        return '<h' . $level . $attrs . '>' . $inner . '</h' . $level . '>';
    }, (string) $html);

    return array($enhanced, $toc);
}

function qy_handle_cover_upload($field = 'cover_file')
{
    if (empty($_FILES[$field]) || !is_array($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return array('ok' => true, 'path' => null, 'error' => '');
    }
    $file = $_FILES[$field];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return array('ok' => false, 'path' => null, 'error' => '封面上传失败，请检查文件大小后重试。');
    }
    if ((int) $file['size'] > QY_UPLOAD_MAX) {
        return array('ok' => false, 'path' => null, 'error' => '封面不能超过 4MB。');
    }

    $info = @getimagesize($file['tmp_name']);
    $allowed = array(
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_WEBP => 'webp',
    );
    if (!$info || !isset($allowed[$info[2]])) {
        return array('ok' => false, 'path' => null, 'error' => '封面仅支持 JPG、PNG 或 WebP 图片。');
    }

    $ext = $allowed[$info[2]];
    $relativeDir = 'assets/uploads';
    $absoluteDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($absoluteDir) && !@mkdir($absoluteDir, 0775, true)) {
        return array('ok' => false, 'path' => null, 'error' => '上传目录不可写，请检查 assets/uploads 权限。');
    }
    $filename = 'cover-' . date('Ym') . '-' . bin2hex(random_bytes(6)) . '.' . $ext;
    $target = $absoluteDir . DIRECTORY_SEPARATOR . $filename;
    if (!@move_uploaded_file($file['tmp_name'], $target)) {
        return array('ok' => false, 'path' => null, 'error' => '封面保存失败，请稍后重试。');
    }
    return array('ok' => true, 'path' => $relativeDir . '/' . $filename, 'error' => '');
}

function qy_delete_uploaded_cover($cover)
{
    $cover = str_replace('\\', '/', (string) $cover);
    if (strpos($cover, 'assets/uploads/') !== 0) {
        return;
    }
    $filename = basename($cover);
    $target = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $filename;
    if (is_file($target)) {
        @unlink($target);
    }
}

function qy_preset_covers()
{
    $files = glob(dirname(__DIR__) . '/assets/img/story-*.jpg');
    $covers = array();
    if ($files) {
        sort($files);
        foreach ($files as $file) {
            $covers[] = 'assets/img/' . basename($file);
        }
    }
    return $covers;
}

function qy_parse_datetime($value)
{
    $value = trim((string) $value);
    if ($value === '') {
        return null;
    }
    $value = str_replace('T', ' ', $value);
    if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}(:\d{2})?$/', $value)) {
        $timestamp = strtotime($value);
        return $timestamp ? date('Y-m-d H:i:s', $timestamp) : null;
    }
    return null;
}

function qy_datetime_local($datetime)
{
    if (!$datetime) {
        return '';
    }
    $timestamp = strtotime($datetime);
    return $timestamp ? date('Y-m-d\TH:i', $timestamp) : '';
}

function qy_public_article_sql()
{
    return "a.status = 'published' AND a.published_at IS NOT NULL AND a.published_at <= NOW()";
}

function qy_admin_page_title($page)
{
    $titles = array(
        'dashboard' => '概览',
        'articles' => '文章管理',
        'article-edit' => '编辑文章',
        'categories' => '分类管理',
        'settings' => '站点设置',
    );
    return isset($titles[$page]) ? $titles[$page] : '管理后台';
}

/**
 * 内联图标集，避免引入外部图标依赖。
 */
function qy_icon($name, $class = '')
{
    $icons = array(
        'arrow-up-right' => '<path d="M7 17 17 7M7 7h10v10"/>',
        'arrow-right' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
        'arrow-left' => '<path d="M19 12H5m6 6-6-6 6-6"/>',
        'arrow-down' => '<path d="M12 5v14m-6-6 6 6 6-6"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
        'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.4-3.4"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'eye' => '<path d="M2.5 12s3.5-6.5 9.5-6.5S21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M8 3v4M16 3v4M3 10h18"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4.5 21c.6-4 3.5-6 7.5-6s6.9 2 7.5 6"/>',
        'sparkles' => '<path d="m12 3-1.4 4.6L6 9l4.6 1.4L12 15l1.4-4.6L18 9l-4.6-1.4L12 3Z"/><path d="M5 16.5 4.2 19l-2.2.8 2.2.7.8 2.5.7-2.5 2.3-.7-2.3-.8-.7-2.5ZM19 14l-.5 1.7-1.5.5 1.5.5.5 1.6.5-1.6 1.5-.5-1.5-.5L19 14Z"/>',
        'copy' => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
        'check' => '<path d="m5 12 4.5 4.5L19 6.5"/>',
        'link' => '<path d="M10 13a4.5 4.5 0 0 0 6.4.1l2-2a4.5 4.5 0 0 0-6.4-6.4l-1.2 1.2"/><path d="M14 11a4.5 4.5 0 0 0-6.4-.1l-2 2a4.5 4.5 0 0 0 6.4 6.4l1.2-1.2"/>',
        'grid' => '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
        'file' => '<path d="M7 3h7l5 5v13H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z"/><path d="M14 3v5h5M9 13h6M9 17h6"/>',
        'folder' => '<path d="M3.5 7.5A2.5 2.5 0 0 1 6 5h4l2 2h6a2.5 2.5 0 0 1 2.5 2.5v7A2.5 2.5 0 0 1 18 19H6a2.5 2.5 0 0 1-2.5-2.5v-9Z"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .34 1.87l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06A1.7 1.7 0 0 0 15 19.4a1.7 1.7 0 0 0-1 .6 1.7 1.7 0 0 0-.4 1.1V21a2 2 0 1 1-4 0v-.09A1.7 1.7 0 0 0 8.6 19.4a1.7 1.7 0 0 0-1.87.34l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.7 1.7 0 0 0 4.6 15a1.7 1.7 0 0 0-.6-1 1.7 1.7 0 0 0-1.1-.4H3a2 2 0 1 1 0-4h.09A1.7 1.7 0 0 0 4.6 8.6a1.7 1.7 0 0 0-.34-1.87l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.7 1.7 0 0 0 9 4.6a1.7 1.7 0 0 0 1-.6 1.7 1.7 0 0 0 .4-1.1V3a2 2 0 1 1 4 0v.09A1.7 1.7 0 0 0 15.4 4.6a1.7 1.7 0 0 0 1.87-.34l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.7 1.7 0 0 0 19.4 9c.1.4.32.75.6 1 .3.28.7.42 1.1.42H21a2 2 0 1 1 0 4h-.09a1.7 1.7 0 0 0-1.51.58Z"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'edit' => '<path d="M4 20h4L19 9a2.8 2.8 0 0 0-4-4L4 16v4Z"/><path d="m14 6 4 4"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14M10 11v6M14 11v6"/>',
        'logout' => '<path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/>',
        'external' => '<path d="M14 4h6v6M20 4 11 13"/><path d="M18 14v4a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4"/>',
        'image' => '<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="9" cy="10" r="2"/><path d="m21 16-5-5L5 20"/>',
        'save' => '<path d="M4 4h12l4 4v12H4V4Z"/><path d="M8 4v6h8V4M8 20v-6h8v6"/>',
        'lock' => '<rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'at' => '<circle cx="12" cy="12" r="4"/><path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-4 8"/>',
        'trend' => '<path d="m3 17 6-6 4 4 8-9"/><path d="M15 6h6v6"/>',
        'heart' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7 8 6 8-6"/>',
        'play' => '<path d="m9 7 8 5-8 5V7Z"/>',
        'more' => '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
        'quote' => '<path d="M10 11H5.5A2.5 2.5 0 0 1 3 8.5v-1A2.5 2.5 0 0 1 5.5 5h2A2.5 2.5 0 0 1 10 7.5V16H5M21 11h-4.5A2.5 2.5 0 0 1 14 8.5v-1A2.5 2.5 0 0 1 16.5 5h2A2.5 2.5 0 0 1 21 7.5V16h-5"/>',
        'leaf' => '<path d="M20 4C12 4 5 8 5 15c0 3 2 5 5 5 7 0 10-8 10-16Z"/><path d="M4 21c2-6 6-10 12-13"/>',
    );
    $path = isset($icons[$name]) ? $icons[$name] : $icons['sparkles'];
    $classAttr = $class !== '' ? ' class="' . e($class) . '"' : '';
    return '<svg' . $classAttr . ' viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}
