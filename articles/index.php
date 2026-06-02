<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/project_lib.php';
require_once __DIR__ . '/../includes/i18n.php';

$rows = db_fetch_all('SELECT * FROM blog_posts WHERE is_enabled=1 ORDER BY sort_order DESC,published_at DESC,id DESC');
?>
<!DOCTYPE html>
<html lang="<?= e(sc_html_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(sc_t('articles_page_title')) ?> | <?= e(sc_t('brand_name')) ?></title>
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
    <a class="sc-brand" href="<?= e(sc_url('/')) ?>">
      <span class="sc-brand-mark">SC</span>
      <span><span class="sc-brand-name"><?= e(sc_t('brand_name')) ?></span><span class="sc-brand-sub"><?= e(sc_t('brand_sub')) ?></span></span>
    </a>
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
  <section class="sc-banner sc-article-banner">
    <h1><?= e(sc_t('articles_page_title')) ?></h1>
    <p><?= e(sc_t('articles_page_sub')) ?></p>
  </section>

  <?php if (!$rows): ?>
    <div class="sc-empty"><?= e(sc_t('articles_empty')) ?></div>
  <?php else: ?>
    <section class="sc-article-grid">
      <?php foreach ($rows as $r):
        $title = article_pick($r, 'title', 'title_en');
        $summary = article_pick($r, 'summary', 'summary_en');
        if ($summary === '') $summary = article_excerpt(article_pick($r, 'content', 'content_en'), 110);
      ?>
        <article class="sc-article-card">
          <div class="sc-article-meta"><span><?= e((string)($r['category'] ?? '')) ?></span><span><?= e((string)($r['published_at'] ?? '')) ?></span></div>
          <h2><a href="<?= e(sc_url('/articles/detail.php', ['id' => (int)$r['id']])) ?>"><?= e($title) ?></a></h2>
          <p><?= e($summary) ?></p>
          <a class="sc-article-more" href="<?= e(sc_url('/articles/detail.php', ['id' => (int)$r['id']])) ?>"><?= e(sc_t('articles_read_more')) ?></a>
        </article>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
</div>

<footer class="sc-footer"><div class="container-xl"><strong><?= e(sc_t('brand_name')) ?></strong> · <?= e(sc_t('footer_portal')) ?> · <?= e(sc_t('footer_support')) ?></div></footer>
</body>
</html>
