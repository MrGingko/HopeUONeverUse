<?php
if (!defined('QY_APP')) {
    http_response_code(404);
    exit('Not found');
}

$isNewArticle = empty($articleForm['id']);
$currentCover = !isset($articleForm['cover']) || $articleForm['cover'] === '' ? (!empty($presetCovers) ? $presetCovers[0] : '') : $articleForm['cover'];
$currentCoverUrl = qy_cover_url($currentCover);
$articleIsPublished = $articleForm['status'] === 'published';
$selectedCategory = (int) $articleForm['category_id'];
$initialReadingTime = qy_reading_time($articleForm['content']);
$initialCharCount = qy_strlen(html_entity_decode(strip_tags($articleForm['content']), ENT_QUOTES, 'UTF-8'));
$previewIsLive = false;
$previewSlug = $articleForm['slug'];
if (!$isNewArticle) {
    $previewStmt = qy_db()->prepare('SELECT status, published_at, slug FROM qy_articles WHERE id = ? LIMIT 1');
    $previewStmt->execute(array((int) $articleForm['id']));
    $previewRow = $previewStmt->fetch();
    if ($previewRow) {
        $previewIsLive = $previewRow['status'] === 'published' && !empty($previewRow['published_at']) && strtotime($previewRow['published_at']) <= time();
        $previewSlug = $previewRow['slug'];
    }
}
?>
<div class="admin-page-head editor-page-head">
    <div>
        <a class="back-link" href="<?= e(admin_url('articles')) ?>"><?= qy_icon('arrow-left') ?> 返回文章管理</a>
        <p class="admin-kicker"><?= $isNewArticle ? 'NEW STORY · 空白也是一种开始' : 'EDIT STORY · ID ' . str_pad((string) $articleForm['id'], 3, '0', STR_PAD_LEFT) ?></p>
        <h1><?= $isNewArticle ? '种下一颗新故事。' : '继续照料这篇故事。' ?></h1>
        <p><?= $isNewArticle ? '先写下来，再慢慢让它长出形状。' : '每一次修改，都会让文字更接近它该有的样子。' ?></p>
    </div>
    <div class="admin-page-head__actions">
        <?php if ($previewIsLive): ?>
            <a class="btn btn-ghost" href="<?= e(qy_article_url($previewSlug)) ?>" target="_blank" rel="noopener"><?= qy_icon('external') ?> 前台预览</a>
        <?php endif; ?>
        <button class="btn btn-primary" type="submit" form="article-form"><?= qy_icon('save') ?> 保存文章</button>
    </div>
</div>

<?php if (!empty($articleErrors)): ?>
    <div class="form-error-summary" role="alert">
        <div class="form-error-summary__head">
            <span><?= qy_icon('close') ?></span>
            <strong>还有几处需要再确认</strong>
        </div>
        <ul>
            <?php foreach ($articleErrors as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (empty($articleCategories)): ?>
    <div class="admin-alert admin-alert--warning">
        <?= qy_icon('folder') ?>
        <p>还没有栏目，文章需要一个落脚的频道。先去创建一个栏目吧。</p>
        <a class="btn btn-sm btn-dark" href="<?= e(admin_url('categories')) ?>">创建栏目</a>
    </div>
<?php endif; ?>

<form id="article-form" class="editor-form" method="post" action="<?= e(qy_url('admin.php')) ?>" enctype="multipart/form-data">
    <?= qy_csrf_field() ?>
    <input type="hidden" name="admin_action" value="save_article">
    <input type="hidden" name="id" value="<?= (int) $articleForm['id'] ?>">

    <div class="editor-grid">
        <div class="editor-main">
            <section class="admin-card editor-body-card">
                <div class="editor-row-title">
                    <label class="admin-label" for="article-title">标题 <span>*</span></label>
                    <span class="admin-help">清楚、诚实，留一点好奇。</span>
                </div>
                <input class="editor-title-input" id="article-title" type="text" name="title" value="<?= e($articleForm['title']) ?>" placeholder="给这个故事一个名字..." maxlength="180" required>

                <div class="editor-meta-row">
                    <div class="admin-field">
                        <label class="admin-label" for="article-slug">链接别名 <span>Slug</span></label>
                        <div class="slug-input">
                            <span>/article.php?slug=</span>
                            <input id="article-slug" type="text" name="slug" value="<?= e($articleForm['slug']) ?>" placeholder="留空会自动生成" maxlength="180" data-slug-input>
                        </div>
                        <p class="admin-help">建议使用简短英文；留空会自动根据标题生成。</p>
                    </div>
                </div>

                <div class="admin-field">
                    <div class="field-label-row">
                        <label class="admin-label" for="article-excerpt">摘要 <span>Excerpt</span></label>
                        <span class="char-counter" data-excerpt-count><?= qy_strlen($articleForm['excerpt']) ?> / 300</span>
                    </div>
                    <textarea class="admin-textarea admin-textarea--short" id="article-excerpt" name="excerpt" rows="3" maxlength="310" placeholder="用一两句话介绍这个故事。留空时会自动截取正文开头。" data-excerpt-input><?= e($articleForm['excerpt']) ?></textarea>
                </div>

                <div class="admin-field editor-content-field">
                    <div class="editor-tabs-head">
                        <div>
                            <label class="admin-label">正文 <span>*</span></label>
                            <p class="admin-help">可直接输入纯文本（空行分段）；也支持 HTML：<code>&lt;p&gt;</code>、<code>&lt;h2&gt;</code>、<code>&lt;blockquote&gt;</code>、<code>&lt;ul&gt;</code> 等。</p>
                        </div>
                        <div class="editor-mode-tabs" role="tablist" aria-label="编辑模式">
                            <button class="is-active" type="button" role="tab" aria-selected="true" data-editor-tab="write">编写</button>
                            <button type="button" role="tab" aria-selected="false" data-editor-tab="preview">预览</button>
                        </div>
                    </div>

                    <div class="editor-toolbar" data-editor-toolbar aria-label="格式工具">
                        <button type="button" data-format="h2" title="小标题">H2</button>
                        <button type="button" data-format="bold" title="加粗"><strong>B</strong></button>
                        <button type="button" data-format="italic" title="斜体"><em>I</em></button>
                        <span></span>
                        <button type="button" data-format="quote" title="引用"><?= qy_icon('quote') ?></button>
                        <button type="button" data-format="list" title="列表"><?= qy_icon('menu') ?></button>
                        <button type="button" data-format="link" title="链接"><?= qy_icon('link') ?></button>
                        <span class="editor-toolbar__spacer"></span>
                        <span class="editor-count"><strong data-content-count><?= (int) $initialCharCount ?></strong> 字 · 约 <?= (int) $initialReadingTime ?> 分钟</span>
                    </div>

                    <div class="editor-write-panel" data-editor-write>
                        <textarea class="editor-textarea" id="article-content" name="content" rows="22" placeholder="从这里开始写。可以从一个具体的画面、一个问题，或者一句让你停下来很久的话开始..." required data-editor-input><?= e($articleForm['content']) ?></textarea>
                    </div>
                    <div class="editor-preview-panel" data-editor-preview hidden>
                        <iframe title="文章预览" sandbox="" data-editor-preview-frame></iframe>
                    </div>
                </div>
            </section>

            <section class="admin-card cover-editor-card">
                <div class="card-head">
                    <div>
                        <p class="admin-kicker">COVER IMAGE</p>
                        <h2>封面与氛围</h2>
                    </div>
                    <span class="admin-badge">推荐 4:3 横图</span>
                </div>

                <div class="cover-editor">
                    <div class="cover-current">
                        <img src="<?= e($currentCoverUrl) ?>" alt="当前封面" data-cover-preview>
                        <span class="cover-current__label">当前封面</span>
                        <span class="cover-current__shape" aria-hidden="true"></span>
                    </div>
                    <label class="upload-zone">
                        <input type="file" name="cover_file" accept="image/jpeg,image/png,image/webp" data-cover-file>
                        <span class="upload-zone__icon"><?= qy_icon('image') ?></span>
                        <strong>上传一张新封面</strong>
                        <p>JPG / PNG / WebP，不超过 4MB。上传后会替换当前封面。</p>
                        <span class="upload-zone__filename" data-upload-filename>选择文件</span>
                    </label>
                </div>

                <div class="cover-presets-head">
                    <p class="admin-label">或者，从青屿的预设封面中选一张</p>
                    <span>点击缩略图即可替换</span>
                </div>
                <div class="cover-preset-grid">
                    <?php foreach ($presetCovers as $preset): ?>
                        <label class="cover-preset">
                            <input type="radio" name="cover_preset" value="<?= e($preset) ?>"<?= $currentCover === $preset ? ' checked' : '' ?> data-cover-preset>
                            <img src="<?= e(qy_cover_url($preset)) ?>" alt="">
                            <span class="cover-preset__check"><?= qy_icon('check') ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </section>
        </div>

        <aside class="editor-side">
            <section class="admin-card publish-card">
                <div class="card-head">
                    <div>
                        <p class="admin-kicker">PUBLISH</p>
                        <h2>发布设置</h2>
                    </div>
                    <?= qy_icon('settings', 'publish-card__gear') ?>
                </div>

                <div class="status-choices">
                    <label class="status-choice<?= $articleIsPublished ? ' is-selected' : '' ?>">
                        <input type="radio" name="status" value="published"<?= $articleIsPublished ? ' checked' : '' ?>>
                        <span class="status-choice__dot"></span>
                        <span><strong>发布</strong><small>让读者看到</small></span>
                    </label>
                    <label class="status-choice<?= !$articleIsPublished ? ' is-selected' : '' ?>">
                        <input type="radio" name="status" value="draft"<?= !$articleIsPublished ? ' checked' : '' ?>>
                        <span class="status-choice__dot"></span>
                        <span><strong>草稿</strong><small>先放在抽屉里</small></span>
                    </label>
                </div>

                <div class="admin-field">
                    <label class="admin-label" for="article-category">栏目 <span>*</span></label>
                    <div class="admin-select-wrap admin-select-wrap--block">
                        <select id="article-category" name="category_id" required>
                            <?php foreach ($articleCategories as $category): ?>
                                <option value="<?= (int) $category['id'] ?>"<?= $selectedCategory === (int) $category['id'] ? ' selected' : '' ?>><?= e($category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?= qy_icon('chevron-down') ?>
                    </div>
                </div>

                <div class="admin-field">
                    <label class="admin-label" for="article-author">作者</label>
                    <input class="admin-input" id="article-author" type="text" name="author" value="<?= e($articleForm['author']) ?>" maxlength="60" placeholder="写作者署名">
                </div>

                <div class="admin-field">
                    <label class="admin-label" for="article-date">发布时间</label>
                    <input class="admin-input" id="article-date" type="datetime-local" name="published_at" value="<?= e($articleForm['published_at']) ?>">
                    <p class="admin-help">留空时，发布文章会自动使用当前时间。</p>
                </div>

                <label class="switch-row">
                    <input type="checkbox" name="is_featured" value="1"<?= !empty($articleForm['is_featured']) ? ' checked' : '' ?>>
                    <span class="switch"><i></i></span>
                    <span class="switch-row__text"><strong>推荐到首页</strong><small>会出现在「本期精选」区域</small></span>
                </label>

                <button class="btn btn-primary btn-block" type="submit"<?= empty($articleCategories) ? ' disabled' : '' ?>><?= qy_icon('save') ?> <?= $isNewArticle ? '保存并发布 / 收进草稿' : '保存修改' ?></button>

                <div class="publish-card__meta">
                    <?php if (!$isNewArticle): ?>
                        <span>文章 ID #<?= (int) $articleForm['id'] ?></span>
                        <a href="<?= e(admin_url('articles')) ?>">全部文章</a>
                    <?php else: ?>
                        <span>新文章尚未保存</span>
                        <a href="<?= e(admin_url('categories')) ?>">管理栏目</a>
                    <?php endif; ?>
                </div>
            </section>

            <section class="editor-tip">
                <span class="editor-tip__icon"><?= qy_icon('sparkles') ?></span>
                <p class="admin-kicker">A SMALL REMINDER</p>
                <h3>先把具体的<br>东西写下来。</h3>
                <p>一个声音、一种光线、一段对话。细节会让读者自己走到故事里。</p>
                <div class="editor-tip__leaf" aria-hidden="true"><?= qy_icon('leaf') ?></div>
            </section>

            <div class="editor-side-links">
                <a href="<?= e(qy_url('index.php')) ?>" target="_blank" rel="noopener"><?= qy_icon('external') ?> 查看前台网站</a>
                <a href="<?= e(admin_url('settings')) ?>"><?= qy_icon('settings') ?> 站点设置</a>
            </div>
        </aside>
    </div>
</form>
