<?php
if (!defined('QY_APP')) {
    http_response_code(404);
    exit('Not found');
}

$isEditingCategory = !empty($categoryForm['id']);
$palette = array('#12b886', '#2f7df6', '#00a6a6', '#6cad19', '#0b9ed9', '#f59f45');
$totalCategorized = 0;
$totalPublic = 0;
foreach ($categoryRows as $categoryRow) {
    $totalCategorized += (int) $categoryRow['total_count'];
    $totalPublic += (int) $categoryRow['public_count'];
}
?>
<div class="admin-page-head">
    <div>
        <p class="admin-kicker">STRUCTURE &amp; SIGNPOSTS</p>
        <h1>栏目，是岛上的路标<span>。</span></h1>
        <p>给不同的故事找到属于它们的频道，也让读者更容易遇见喜欢的内容。</p>
    </div>
    <div class="admin-page-head__actions">
        <a class="btn btn-primary" href="<?= e(admin_url('categories')) ?>#category-form"><?= qy_icon('plus') ?> 新建栏目</a>
    </div>
</div>

<div class="categories-admin-grid">
    <section class="admin-card category-list-card">
        <div class="card-head">
            <div>
                <p class="admin-kicker">YOUR CHANNELS</p>
                <h2>全部栏目</h2>
            </div>
            <span class="card-head__metric"><strong><?= count($categoryRows) ?></strong> 个</span>
        </div>

        <div class="category-summary-strip">
            <div><strong><?= qy_number($totalCategorized) ?></strong><span>篇文章已归位</span></div>
            <i></i>
            <div><strong><?= qy_number($totalPublic) ?></strong><span>篇已公开</span></div>
            <p>删除栏目之前，需要先把它下面的文章移到别处。</p>
        </div>

        <div class="category-admin-list">
            <?php foreach ($categoryRows as $index => $category): ?>
                <?php $canDelete = (int) $category['total_count'] === 0 && count($categoryRows) > 1; ?>
                <article class="category-admin-item<?= $isEditingCategory && (int) $categoryForm['id'] === (int) $category['id'] ? ' is-editing' : '' ?>" style="--cat-color:<?= e($category['color']) ?>;--cat-soft:<?= e(qy_hex_rgba($category['color'], 0.13)) ?>">
                    <div class="category-admin-item__marker">
                        <span><?= str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) ?></span>
                        <i></i>
                    </div>
                    <div class="category-admin-item__body">
                        <div class="category-admin-item__title">
                            <h3><?= e($category['name']) ?></h3>
                            <span>/category/<?= e($category['slug']) ?></span>
                            <?php if ($isEditingCategory && (int) $categoryForm['id'] === (int) $category['id']): ?>
                                <em>正在编辑</em>
                            <?php endif; ?>
                        </div>
                        <p><?= e($category['description'] !== '' ? $category['description'] : '还没有栏目描述。') ?></p>
                        <div class="category-admin-item__meta">
                            <span><strong><?= (int) $category['total_count'] ?></strong> 篇文章</span>
                            <span><strong><?= (int) $category['public_count'] ?></strong> 篇已发布</span>
                            <span>排序 <?= (int) $category['sort_order'] ?></span>
                        </div>
                    </div>
                    <div class="category-admin-item__actions">
                        <a class="icon-mini" href="<?= e(admin_url('categories', array('edit' => $category['id']))) ?>#category-form" title="编辑栏目"><?= qy_icon('edit') ?></a>
                        <?php if ($canDelete): ?>
                            <form class="inline-form js-confirm-form" method="post" action="<?= e(qy_url('admin.php')) ?>"
                                  data-confirm-title="删除这个栏目？"
                                  data-confirm-message="「<?= e($category['name']) ?>」会从岛上的路标中消失，这个操作无法撤销。">
                                <?= qy_csrf_field() ?>
                                <input type="hidden" name="admin_action" value="delete_category">
                                <input type="hidden" name="id" value="<?= (int) $category['id'] ?>">
                                <button class="icon-mini icon-mini--danger" type="submit" title="删除栏目"><?= qy_icon('trash') ?></button>
                            </form>
                        <?php else: ?>
                            <button class="icon-mini is-disabled" type="button" title="<?= (int) $category['total_count'] > 0 ? '栏目下还有文章，暂时不能删除' : '至少保留一个栏目' ?>" disabled><?= qy_icon('trash') ?></button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <aside class="category-editor-col">
        <section class="admin-card category-form-card" id="category-form">
            <div class="card-head">
                <div>
                    <p class="admin-kicker"><?= $isEditingCategory ? 'EDIT CHANNEL' : 'NEW CHANNEL' ?></p>
                    <h2><?= $isEditingCategory ? '编辑栏目' : '新建栏目' ?></h2>
                </div>
                <span class="category-form-preview" data-color-preview style="background:<?= e($categoryForm['color']) ?>">
                    <?= qy_icon('folder') ?>
                </span>
            </div>

            <?php if (!empty($categoryErrors)): ?>
                <div class="form-inline-error" role="alert">
                    <?= qy_icon('close') ?>
                    <ul>
                        <?php foreach ($categoryErrors as $error): ?>
                            <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" action="<?= e(qy_url('admin.php')) ?>">
                <?= qy_csrf_field() ?>
                <input type="hidden" name="admin_action" value="save_category">
                <input type="hidden" name="id" value="<?= (int) $categoryForm['id'] ?>">

                <div class="admin-field">
                    <label class="admin-label" for="category-name">栏目名称 <span>*</span></label>
                    <input class="admin-input" id="category-name" type="text" name="name" value="<?= e($categoryForm['name']) ?>" placeholder="例如：灵感" maxlength="50" required>
                </div>

                <div class="admin-field">
                    <label class="admin-label" for="category-slug">英文标识 <span>Slug</span></label>
                    <div class="slug-input slug-input--compact">
                        <span>/</span>
                        <input id="category-slug" type="text" name="slug" value="<?= e($categoryForm['slug']) ?>" placeholder="留空自动生成" maxlength="100">
                    </div>
                </div>

                <div class="admin-field">
                    <label class="admin-label" for="category-description">栏目描述</label>
                    <textarea class="admin-textarea admin-textarea--short" id="category-description" name="description" rows="3" maxlength="255" placeholder="用一句话描述这个频道的气质。"><?= e($categoryForm['description']) ?></textarea>
                </div>

                <div class="admin-field">
                    <label class="admin-label" for="category-color">栏目色彩</label>
                    <div class="color-field-row">
                        <input id="category-color" type="color" name="color" value="<?= e($categoryForm['color']) ?>" data-color-input>
                        <div class="color-swatches">
                            <?php foreach ($palette as $swatch): ?>
                                <button type="button" class="color-swatch<?= strtolower($categoryForm['color']) === $swatch ? ' is-active' : '' ?>" style="--swatch:<?= e($swatch) ?>" data-color-swatch="<?= e($swatch) ?>" aria-label="选择颜色 <?= e($swatch) ?>"></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <p class="admin-help">颜色会出现在前台栏目卡片与分类标签上。</p>
                </div>

                <div class="admin-field">
                    <label class="admin-label" for="category-sort">排序</label>
                    <input class="admin-input" id="category-sort" type="number" name="sort_order" value="<?= (int) $categoryForm['sort_order'] ?>" min="0" max="999">
                    <p class="admin-help">数字越小越靠前。</p>
                </div>

                <div class="category-form-actions">
                    <button class="btn btn-primary btn-block" type="submit"><?= qy_icon('save') ?> <?= $isEditingCategory ? '保存栏目' : '创建栏目' ?></button>
                    <?php if ($isEditingCategory): ?>
                        <a class="btn btn-ghost btn-block" href="<?= e(admin_url('categories')) ?>">取消编辑</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="category-note">
            <span><?= qy_icon('sparkles') ?></span>
            <div>
                <p class="admin-kicker">LITTLE NOTE</p>
                <p>少而清晰的栏目，比塞满导航更让人愿意停留。</p>
            </div>
        </section>
    </aside>
</div>
