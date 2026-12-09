<?php
if (!defined('QY_APP')) {
    http_response_code(404);
    exit('Not found');
}

$settingKeys = array('site_title', 'site_tagline', 'site_badge', 'site_intro', 'site_description', 'site_footer_note', 'site_copyright');
$storedSettings = qy_settings();
$settingsView = array();
foreach ($settingKeys as $key) {
    $settingsView[$key] = isset($storedSettings[$key]) ? $storedSettings[$key] : '';
}
if (is_array($settingsForm)) {
    foreach ($settingKeys as $key) {
        if (array_key_exists($key, $settingsForm)) {
            $settingsView[$key] = $settingsForm[$key];
        }
    }
}

$userStmt = qy_db()->prepare('SELECT * FROM qy_users WHERE id = ? LIMIT 1');
$userStmt->execute(array((int) $_SESSION['qy_admin_id']));
$account = $userStmt->fetch();
$usingDefaultPassword = $account && password_verify('admin888', $account['password_hash']);
$accountLastLogin = $account && $account['last_login_at'] ? $account['last_login_at'] : null;
$accountCreated = $account ? $account['created_at'] : date('Y-m-d H:i:s');
?>
<div class="admin-page-head">
    <div>
        <p class="admin-kicker">SITE SETTINGS</p>
        <h1>把青屿，调成你喜欢的样子<span>。</span></h1>
        <p>网站的名称、语气和落款。改完保存，前台会立刻跟着变化。</p>
    </div>
    <div class="admin-page-head__actions">
        <a class="btn btn-ghost" href="<?= e(qy_url('index.php')) ?>" target="_blank" rel="noopener"><?= qy_icon('external') ?> 打开网站</a>
        <button class="btn btn-primary" type="submit" form="settings-form"><?= qy_icon('save') ?> 保存设置</button>
    </div>
</div>

<div class="settings-grid">
    <div class="settings-main">
        <section class="admin-card settings-form-card">
            <div class="card-head">
                <div>
                    <p class="admin-kicker">IDENTITY &amp; VOICE</p>
                    <h2>站点信息</h2>
                </div>
                <span class="settings-brand-dot"><?= qy_icon('leaf') ?></span>
            </div>

            <?php if (!empty($settingsErrors)): ?>
                <div class="form-inline-error" role="alert">
                    <?= qy_icon('close') ?>
                    <ul>
                        <?php foreach ($settingsErrors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="settings-preview">
                <span class="settings-preview__mark"><?= qy_icon('leaf') ?></span>
                <div>
                    <strong><?= e($settingsView['site_title']) ?></strong>
                    <p><?= e($settingsView['site_tagline']) ?></p>
                </div>
                <span class="settings-preview__badge">LIVE PREVIEW</span>
            </div>

            <form id="settings-form" method="post" action="<?= e(qy_url('admin.php')) ?>">
                <?= qy_csrf_field() ?>
                <input type="hidden" name="admin_action" value="save_settings">

                <div class="field-row field-row--two">
                    <div class="admin-field">
                        <label class="admin-label" for="site-title">站点名称 <span>*</span></label>
                        <input class="admin-input" id="site-title" type="text" name="site_title" value="<?= e($settingsView['site_title']) ?>" maxlength="80" required>
                        <p class="admin-help">显示在浏览器标题、页头和页脚。</p>
                    </div>
                    <div class="admin-field">
                        <label class="admin-label" for="site-tagline">站点标语</label>
                        <input class="admin-input" id="site-tagline" type="text" name="site_tagline" value="<?= e($settingsView['site_tagline']) ?>" maxlength="100">
                        <p class="admin-help">一句能代表青屿气质的短句。</p>
                    </div>
                </div>

                <div class="admin-field">
                    <label class="admin-label" for="site-badge">首页小徽章</label>
                    <input class="admin-input" id="site-badge" type="text" name="site_badge" value="<?= e($settingsView['site_badge']) ?>" maxlength="100">
                    <p class="admin-help">出现在首页大标题上方的小字。</p>
                </div>

                <div class="admin-field">
                    <div class="field-label-row">
                        <label class="admin-label" for="site-intro">首页介绍</label>
                        <span class="char-counter" data-count-for="site-intro"><?= qy_strlen($settingsView['site_intro']) ?> / 400</span>
                    </div>
                    <textarea class="admin-textarea" id="site-intro" name="site_intro" rows="4" maxlength="400" data-count-target="site-intro"><?= e($settingsView['site_intro']) ?></textarea>
                    <p class="admin-help">一段话介绍这座小岛，读者会在首页读到它。</p>
                </div>

                <div class="admin-field">
                    <div class="field-label-row">
                        <label class="admin-label" for="site-description">SEO 站点描述</label>
                        <span class="char-counter" data-count-for="site-description"><?= qy_strlen($settingsView['site_description']) ?> / 300</span>
                    </div>
                    <textarea class="admin-textarea admin-textarea--short" id="site-description" name="site_description" rows="3" maxlength="300" data-count-target="site-description"><?= e($settingsView['site_description']) ?></textarea>
                    <p class="admin-help">用于搜索结果的描述，建议控制在 120 字以内。</p>
                </div>

                <div class="field-row field-row--two">
                    <div class="admin-field">
                        <label class="admin-label" for="site-footer-note">页脚短语</label>
                        <input class="admin-input" id="site-footer-note" type="text" name="site_footer_note" value="<?= e($settingsView['site_footer_note']) ?>" maxlength="120">
                    </div>
                    <div class="admin-field">
                        <label class="admin-label" for="site-copyright">版权信息</label>
                        <input class="admin-input" id="site-copyright" type="text" name="site_copyright" value="<?= e($settingsView['site_copyright']) ?>" maxlength="160">
                    </div>
                </div>

                <div class="settings-form-footer">
                    <p><?= qy_icon('sparkles') ?> 修改会在保存后立即同步到前台。</p>
                    <button class="btn btn-primary" type="submit"><?= qy_icon('save') ?> 保存站点信息</button>
                </div>
            </form>
        </section>

        <section class="admin-card security-card">
            <div class="card-head">
                <div>
                    <p class="admin-kicker">ACCOUNT SECURITY</p>
                    <h2>账号安全</h2>
                </div>
                <span class="settings-lock"><?= qy_icon('lock') ?></span>
            </div>

            <?php if (!empty($securityErrors)): ?>
                <div class="form-inline-error" role="alert">
                    <?= qy_icon('close') ?>
                    <ul>
                        <?php foreach ($securityErrors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <?php if ($usingDefaultPassword): ?>
                <div class="admin-alert admin-alert--warning security-warning">
                    <?= qy_icon('lock') ?>
                    <p>当前仍在使用默认密码。为了安全，建议马上换成一个只属于你的密码。</p>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(qy_url('admin.php')) ?>">
                <?= qy_csrf_field() ?>
                <input type="hidden" name="admin_action" value="change_password">

                <div class="admin-field">
                    <label class="admin-label" for="current-password">当前密码</label>
                    <div class="password-input-wrap">
                        <input class="admin-input" id="current-password" type="password" name="current_password" required autocomplete="current-password" data-password-input>
                        <button class="password-toggle password-toggle--admin" type="button" data-password-toggle aria-label="显示密码"><?= qy_icon('eye') ?></button>
                    </div>
                </div>

                <div class="field-row field-row--two">
                    <div class="admin-field">
                        <label class="admin-label" for="new-password">新密码</label>
                        <div class="password-input-wrap">
                            <input class="admin-input" id="new-password" type="password" name="new_password" required minlength="6" autocomplete="new-password" data-password-input>
                            <button class="password-toggle password-toggle--admin" type="button" data-password-toggle aria-label="显示密码"><?= qy_icon('eye') ?></button>
                        </div>
                    </div>
                    <div class="admin-field">
                        <label class="admin-label" for="confirm-password">确认新密码</label>
                        <input class="admin-input" id="confirm-password" type="password" name="confirm_password" required minlength="6" autocomplete="new-password">
                    </div>
                </div>

                <p class="admin-help">至少 6 个字符。建议混合字母、数字和符号。修改后需要用新密码重新登录。</p>
                <button class="btn btn-dark" type="submit"><?= qy_icon('lock') ?> 更新密码</button>
            </form>
        </section>
    </div>

    <aside class="settings-side">
        <section class="admin-card account-card">
            <div class="account-card__head">
                <span class="admin-avatar admin-avatar--large"><?= e(qy_initials($adminUser['name'])) ?></span>
                <div>
                    <h2><?= e($adminUser['name']) ?></h2>
                    <p>@<?= e($account['username'] ?? $adminUser['username']) ?></p>
                </div>
                <span class="account-role">OWNER</span>
            </div>
            <div class="account-info">
                <div><span>账号创建</span><strong><?= e(qy_date($accountCreated, 'Y.m.d')) ?></strong></div>
                <div><span>上次登录</span><strong><?= e($accountLastLogin ? qy_time_ago($accountLastLogin) : '第一次登录') ?></strong></div>
                <div><span>角色权限</span><strong>超级管理员</strong></div>
            </div>
            <div class="account-card__foot">
                <?= qy_icon('sparkles') ?>
                <p>这个工作台现在只有你一个人。安静写作，不被打扰。</p>
            </div>
        </section>

        <section class="settings-color-card">
            <p class="admin-kicker">THE ISLAND PALETTE</p>
            <h3>青屿的绿色与蓝色</h3>
            <div class="palette-row">
                <span style="background:#12bd86"></span>
                <span style="background:#2f7df6"></span>
                <span style="background:#d3f660"></span>
                <span style="background:#08251f"></span>
                <span style="background:#f4f8f2"></span>
            </div>
            <p>「灵感、清新、安静但有生命力。」这是整套视觉的色彩基底。</p>
        </section>

        <section class="settings-meta-card">
            <p class="admin-kicker">SYSTEM INFO</p>
            <div><span>内容系统</span><strong>青屿 CMS v<?= e(QY_VERSION) ?></strong></div>
            <div><span>运行环境</span><strong>PHP <?= e(PHP_VERSION) ?></strong></div>
            <div><span>数据存储</span><strong>MySQL / <?= e(DB_NAME) ?></strong></div>
            <div><span>后台入口</span><strong>admin.php</strong></div>
        </section>

        <section class="settings-help-card">
            <span><?= qy_icon('sparkles') ?></span>
            <div>
                <p class="admin-kicker">NEED A HAND?</p>
                <h3>所有内容都会自动保存到数据库。</h3>
                <p>封面推荐使用 4:3 横图。上传的图片会保存在 <code>assets/uploads</code> 中。</p>
            </div>
        </section>
    </aside>
</div>
