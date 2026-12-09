<?php
if (!defined('QY_APP')) {
    http_response_code(404);
    exit('Not found');
}

$site = qy_settings();
$defaultPasswordActive = false;
try {
    $defaultHash = qy_db()->query("SELECT password_hash FROM qy_users WHERE username = 'admin' LIMIT 1")->fetchColumn();
    $defaultPasswordActive = $defaultHash && password_verify('admin888', $defaultHash);
} catch (Throwable $e) {
    $defaultPasswordActive = false;
}
$loginArt = qy_asset('img/story-garden.jpg');
?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#08251f">
    <meta name="robots" content="noindex, nofollow">
    <title>登录工作台 · <?= e($site['site_title']) ?></title>
    <link rel="icon" type="image/svg+xml" href="<?= e(qy_asset('img/favicon.svg')) ?>">
    <link rel="stylesheet" href="<?= e(qy_asset('css/admin.css')) ?>?v=<?= e(QY_VERSION) ?>">
</head>
<body class="admin-login-body">
<main class="login-shell">
    <section class="login-art">
        <img src="<?= e($loginArt) ?>" alt="" class="login-art__image">
        <div class="login-art__shade"></div>
        <div class="login-art__top">
            <a class="admin-brand admin-brand--light" href="<?= e(qy_url('index.php')) ?>">
                <span class="admin-brand__mark"><?= qy_icon('leaf') ?></span>
                <span>
                    <strong>青屿</strong>
                    <small>QINGYU STUDIO</small>
                </span>
            </a>
            <a class="login-back" href="<?= e(qy_url('index.php')) ?>">返回网站 <?= qy_icon('arrow-up-right') ?></a>
        </div>

        <div class="login-art__copy">
            <p class="login-eyebrow"><span></span> EDITORIAL WORKSPACE</p>
            <h1>把好故事，<br><em>种在这里。</em></h1>
            <p>写作、编辑、发布。一个安静但明亮的创作空间，留给每一个认真记录的人。</p>
        </div>

        <div class="login-art__bottom">
            <div class="login-quote">
                <span class="login-quote__mark"><?= qy_icon('quote') ?></span>
                <p>不要急着把每一寸空地都种满。<br>留白，是给风和光预留的入口。</p>
                <small>— 青屿手记</small>
            </div>
            <span class="login-issue">ISSUE<br><strong>01</strong></span>
        </div>
    </section>

    <section class="login-panel">
        <div class="login-panel__inner">
            <div class="login-mobile-brand">
                <a class="admin-brand" href="<?= e(qy_url('index.php')) ?>">
                    <span class="admin-brand__mark"><?= qy_icon('leaf') ?></span>
                    <span>
                        <strong>青屿</strong>
                        <small>QINGYU STUDIO</small>
                    </span>
                </a>
            </div>

            <div class="login-heading">
                <p class="admin-kicker">WELCOME BACK</p>
                <h2>登录工作台<span>。</span></h2>
                <p>用你的账号，继续照料岛上的故事。</p>
            </div>

            <?php if ($logoutNotice && $loginError === ''): ?>
                <div class="login-message login-message--success" role="status">
                    <?= qy_icon('check') ?><span>你已安全退出。等你回来继续写。</span>
                </div>
            <?php endif; ?>
            <?php if ($loginError !== ''): ?>
                <div class="login-message login-message--error" role="alert">
                    <?= qy_icon('close') ?><span><?= e($loginError) ?></span>
                </div>
            <?php endif; ?>

            <form class="login-form" method="post" action="<?= e(qy_url('admin.php')) ?>" autocomplete="on">
                <?= qy_csrf_field() ?>
                <input type="hidden" name="admin_action" value="login">

                <label class="login-field">
                    <span>用户名</span>
                    <div class="login-input-wrap">
                        <?= qy_icon('user') ?>
                        <input type="text" name="username" value="<?= e($loginUsername) ?>" placeholder="输入你的用户名" maxlength="50" required autofocus autocomplete="username">
                    </div>
                </label>

                <label class="login-field">
                    <span>密码</span>
                    <div class="login-input-wrap">
                        <?= qy_icon('lock') ?>
                        <input type="password" name="password" placeholder="输入密码" required autocomplete="current-password" data-password-input>
                        <button type="button" class="password-toggle" data-password-toggle aria-label="显示密码">
                            <?= qy_icon('eye') ?>
                        </button>
                    </div>
                </label>

                <button class="login-submit" type="submit">
                    <span>进入青屿</span>
                    <i><?= qy_icon('arrow-right') ?></i>
                </button>
            </form>

            <?php if ($defaultPasswordActive): ?>
                <div class="login-default-hint">
                    <span><?= qy_icon('sparkles') ?></span>
                    <p>首次使用？默认账号 <strong>admin</strong>，密码 <strong>admin888</strong>。登录后可在「站点设置」中修改。</p>
                </div>
            <?php endif; ?>

            <div class="login-footer">
                <p><?= e($site['site_footer_note']) ?></p>
                <span>© <?= date('Y') ?> <?= e($site['site_title']) ?></span>
            </div>
        </div>
    </section>
</main>
<script src="<?= e(qy_asset('js/admin.js')) ?>?v=<?= e(QY_VERSION) ?>"></script>
</body>
</html>
