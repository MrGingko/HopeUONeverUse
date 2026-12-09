<?php
if (!defined('QY_APP')) {
    http_response_code(404);
    exit('Not found');
}
$footerArticleCount = (int) qy_db()->query("SELECT COUNT(*) FROM qy_articles WHERE status = 'published' AND published_at <= NOW()")->fetchColumn();
$footerCategories = qy_categories(false);
?>
</main>

<footer class="site-footer">
    <div class="footer-glow" aria-hidden="true"></div>
    <div class="footer-marquee" aria-hidden="true">
        <div class="footer-marquee__track">
            <span>STAY CURIOUS</span><i>✳</i><span>GROW SLOWLY</span><i>✳</i><span>READ DEEPLY</span><i>✳</i>
            <span>STAY CURIOUS</span><i>✳</i><span>GROW SLOWLY</span><i>✳</i><span>READ DEEPLY</span><i>✳</i>
        </div>
    </div>

    <div class="footer-top">
        <div class="footer-invite">
            <p class="eyebrow eyebrow--light">A NOTE BEFORE YOU GO</p>
            <h2>好故事不赶时间，<br><em>就像生长一样。</em></h2>
        </div>
        <div class="footer-invite__aside">
            <p>如果今天的某一个句子让你停了一下，那就再好不过了。青屿会继续收集那些关于灵感、设计与日常的微小发现。</p>
            <a class="text-link text-link--light" href="<?= e(qy_url('index.php?view=stories')) ?>">
                去读全部故事 <?= qy_icon('arrow-up-right') ?>
            </a>
        </div>
    </div>

    <div class="footer-main">
        <div class="footer-brand">
            <a class="brand brand--footer" href="<?= e(qy_url('index.php')) ?>">
                <span class="brand__mark"><?= qy_icon('leaf') ?></span>
                <span class="brand__text">
                    <strong><?= e($brandMain) ?></strong>
                    <small><?= e($brandSub) ?></small>
                </span>
            </a>
            <p><?= e($site['site_description']) ?></p>
            <span class="footer-count"><?= qy_number($footerArticleCount) ?> 篇故事 · 持续生长中</span>
        </div>
        <div class="footer-links">
            <div>
                <p class="footer-label">栏目</p>
                <?php foreach (array_slice($footerCategories, 0, 3) as $footerCategory): ?>
                    <a href="<?= e(qy_category_url($footerCategory['slug'])) ?>"><?= e($footerCategory['name']) ?></a>
                <?php endforeach; ?>
            </div>
            <div>
                <p class="footer-label">继续</p>
                <?php foreach (array_slice($footerCategories, 3) as $footerCategory): ?>
                    <a href="<?= e(qy_category_url($footerCategory['slug'])) ?>"><?= e($footerCategory['name']) ?></a>
                <?php endforeach; ?>
                <a href="<?= e(qy_url('index.php?view=stories')) ?>">全部故事</a>
            </div>
            <div>
                <p class="footer-label">岛屿</p>
                <a href="<?= e(qy_url('index.php')) ?>">关于青屿</a>
                <a href="<?= e(qy_url('admin.php')) ?>">写作者入口</a>
                <a href="https://unsplash.com" target="_blank" rel="noopener noreferrer">影像素材 ↗</a>
            </div>
        </div>
    </div>

    <div class="footer-bottom">
        <p><?= e($site['site_copyright']) ?></p>
        <p><?= e($site['site_footer_note']) ?> / Made with greens &amp; blues.</p>
        <a href="#top" data-back-to-top>回到顶部 <?= qy_icon('arrow-up-right') ?></a>
    </div>

    <div class="footer-wordmark" aria-hidden="true">
        <span>QINGYU</span>
    </div>
</footer>

<button class="back-to-top" type="button" data-back-to-top aria-label="回到顶部"><?= qy_icon('arrow-up-right') ?></button>
<script src="<?= e(qy_asset('js/main.js')) ?>?v=<?= e(QY_VERSION) ?>"></script>
</body>
</html>
