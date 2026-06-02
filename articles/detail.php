<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/project_lib.php';
require_once __DIR__ . '/../includes/i18n.php';

$id = (int)($_GET['id'] ?? 0);
$post = $id > 0 ? db_fetch_one('SELECT * FROM blog_posts WHERE id=?', [$id]) : null;
if (!$post || (int)($post['is_enabled'] ?? 0) !== 1) {
    http_response_code(404);
}
$title = $post ? article_pick($post, 'title', 'title_en') : sc_t('articles_not_found');
$summary = $post ? article_pick($post, 'summary', 'summary_en') : '';
$content = $post ? article_pick($post, 'content', 'content_en') : '';
?>
<!DOCTYPE html>
<html lang="<?= e(sc_html_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> | <?= e(sc_t('articles_page_title')) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@latest/dist/css/tabler.min.css">
<link rel="stylesheet" href="/assets/css/tabler-portal.css?v=20260525-v12-ui">
<?php $scSiteIcon = site_icon_url_with_version('/assets/icons/favicon-64.png'); ?>
<link rel="icon" href="<?= e($scSiteIcon) ?>">
<link rel="apple-touch-icon" href="<?= e($scSiteIcon) ?>">
<link rel="shortcut icon" href="/favicon.ico" type="image/x-icon">
</head>
<body class="sc-front sc-articles-page">
<header class="navbar sc-navbar">
  <div class="container-xl d-flex align-items-center justify-content-between gap-3 flex-wrap">
    <a class="sc-brand" href="<?= e(sc_url('/')) ?>"><span class="sc-brand-mark">SC</span><span><span class="sc-brand-name"><?= e(sc_t('brand_name')) ?></span><span class="sc-brand-sub"><?= e(sc_t('brand_sub')) ?></span></span></a>
    <nav class="sc-top-nav">
      <a href="<?= e(sc_url('/')) ?>"><?= e(sc_t('nav_home')) ?></a>
      <a href="<?= e(sc_url('/download/index.php')) ?>"><?= e(sc_t('nav_download')) ?></a>
      <a href="<?= e(sc_url('/download/firmware.php')) ?>"><?= e(sc_t('nav_firmware')) ?></a>
      <a class="active" href="<?= e(sc_url('/articles/')) ?>"><?= e(sc_t('nav_articles')) ?></a>
      <span class="sc-lang"><a class="<?= sc_lang() === 'zh' ? 'active' : '' ?>" href="<?= e(sc_switch_url('zh')) ?>"><?= e(sc_t('lang_zh')) ?></a><a class="<?= sc_lang() === 'en' ? 'active' : '' ?>" href="<?= e(sc_switch_url('en')) ?>"><?= e(sc_t('lang_en')) ?></a></span>
    </nav>
  </div>
</header>

<div class="sc-page-wrap">
  <article class="sc-article-detail">
    <?php if (!$post): ?>
      <div class="sc-empty"><?= e(sc_t('articles_not_found')) ?></div>
    <?php else: ?>
      <a class="sc-back-link" href="<?= e(sc_url('/articles/')) ?>">← <?= e(sc_t('articles_back')) ?></a>
      <div class="sc-article-detail-meta"><span><?= e((string)($post['category'] ?? '')) ?></span><span><?= e((string)($post['published_at'] ?? '')) ?></span></div>
      <h1><?= e($title) ?></h1>
      <?php if ($summary !== ''): ?><p class="sc-article-lead"><?= e($summary) ?></p><?php endif; ?>
      <div class="sc-article-body"><?= render_article_body($content) ?></div>
    <?php endif; ?>
  </article>
</div>

<footer class="sc-footer"><div class="container-xl"><strong><?= e(sc_t('brand_name')) ?></strong> · <?= e(sc_t('footer_portal')) ?> · <?= e(sc_t('footer_support')) ?></div></footer>
</body>
</html>
