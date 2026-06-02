<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/project_lib.php';
require_once __DIR__ . '/includes/i18n.php';

$title = setting('site_title', sc_t('brand_name'));
$contactEmail = contact_email();
$news = db_fetch_all("SELECT * FROM news_items WHERE is_enabled=1 ORDER BY news_date DESC, sort_order DESC, id DESC LIMIT 5");
$newsView = [];
foreach ($news as $n) {
    $titleZh = trim((string)($n['title'] ?? ''));
    $contentZh = trim((string)($n['content'] ?? ''));
    $titleEn = trim((string)($n['title_en'] ?? ''));
    $contentEn = trim((string)($n['content_en'] ?? ''));

    if (sc_is_en()) {
        if ($titleEn === '' && $contentEn === '') {
            continue;
        }
        $newsTitle = $titleEn;
        $newsContent = $contentEn;
    } else {
        $newsTitle = $titleZh;
        $newsContent = $contentZh;
    }

    $n['view_title'] = $newsTitle;
    $n['view_content'] = $newsContent;
    $newsView[] = $n;
}
$articleRows = db_fetch_all("SELECT * FROM blog_posts WHERE is_enabled=1 ORDER BY sort_order DESC, published_at DESC, id DESC LIMIT 3");
$active = 'home';
?>
<!DOCTYPE html>
<html lang="<?= e(sc_html_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> | <?= e(sc_t('site_title_suffix')) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@latest/dist/css/tabler.min.css">
<link rel="stylesheet" href="/assets/css/tabler-portal.css?v=20260525-tabler-2">
<?php $scSiteIcon = site_icon_url_with_version('/assets/icons/favicon-64.png'); ?>
<link rel="icon" href="<?= e($scSiteIcon) ?>">
<link rel="apple-touch-icon" href="<?= e($scSiteIcon) ?>">
<link rel="shortcut icon" href="/favicon.ico" type="image/x-icon">
</head>
<body class="sc-front">

<header class="navbar sc-navbar">
  <div class="container-xl d-flex align-items-center justify-content-between gap-3 flex-wrap">
    <a class="sc-brand" href="<?= e(sc_url('/')) ?>">
      <span class="sc-brand-mark">SC</span>
      <span>
        <span class="sc-brand-name"><?= e(sc_t('brand_name')) ?></span>
        <span class="sc-brand-sub"><?= e(sc_t('brand_sub')) ?></span>
      </span>
    </a>
    <nav class="sc-top-nav">
      <a class="<?= $active === 'home' ? 'active' : '' ?>" href="<?= e(sc_url('/')) ?>"><?= e(sc_t('nav_home')) ?></a>
      <a class="<?= $active === 'download' ? 'active' : '' ?>" href="<?= e(sc_url('/download/index.php')) ?>"><?= e(sc_t('nav_download')) ?></a>
      <a class="<?= $active === 'firmware' ? 'active' : '' ?>" href="<?= e(sc_url('/download/firmware.php')) ?>"><?= e(sc_t('nav_firmware')) ?></a>
      <a class="<?= $active === 'articles' ? 'active' : '' ?>" href="<?= e(sc_url('/articles/')) ?>"><?= e(sc_t('nav_articles')) ?></a>
      <span class="sc-lang">
        <a class="<?= sc_lang() === 'zh' ? 'active' : '' ?>" href="<?= e(sc_switch_url('zh')) ?>"><?= e(sc_t('lang_zh')) ?></a>
        <a class="<?= sc_lang() === 'en' ? 'active' : '' ?>" href="<?= e(sc_switch_url('en')) ?>"><?= e(sc_t('lang_en')) ?></a>
      </span>
    </nav>
  </div>
</header>

<section class="sc-hero">
  <div class="container-xl sc-hero-wrap">
    <div class="row g-4 align-items-stretch">
      <div class="col-lg-7">
        <span class="sc-kicker"><?= e(sc_t('hero_kicker')) ?></span>
        <h1><?= e(sc_t('hero_title')) ?></h1>
        <p><?= e(sc_t('hero_lead_prefix')) ?><br><?= e(sc_t('hero_subtitle')) ?></p>
        <div class="sc-hero-actions">
          <a class="sc-hero-action sc-hero-action-primary" href="<?= e(sc_url('/download/index.php')) ?>"><?= e(sc_t('nav_download')) ?></a>
          <a class="sc-hero-action sc-hero-action-ghost" href="<?= e(sc_url('/download/firmware.php')) ?>"><?= e(sc_t('nav_firmware')) ?></a>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="card sc-overview h-100">
          <div class="card-body">
            <div class="d-flex align-items-center justify-content-between mb-3">
              <h3 class="card-title text-white mb-0"><?= e(sc_t('panel_overview')) ?></h3>
              <span class="badge"><?= e(sc_t('status_online')) ?></span>
            </div>
            <div class="list-group list-group-flush">
              <div class="list-group-item d-flex justify-content-between px-0">
                <span><?= e(sc_t('status_project_mgmt')) ?></span>
                <span class="badge"><?= project_schema_ready() ? e(sc_t('status_enabled')) : e(sc_t('status_pending')) ?></span>
              </div>
              <div class="list-group-item d-flex justify-content-between px-0">
                <span><?= e(sc_t('status_support_center')) ?></span>
                <span class="badge"><?= e(sc_t('status_normal')) ?></span>
              </div>
              <div class="list-group-item d-flex justify-content-between px-0">
                <span><?= e(sc_t('status_fw_api')) ?></span>
                <span class="badge"><?= e(sc_t('status_enabled')) ?></span>
              </div>
              <div class="list-group-item d-flex justify-content-between px-0">
                <span><?= e(sc_t('status_auto_detect')) ?></span>
                <span class="badge"><?= e(sc_t('status_on')) ?></span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="sc-section">
  <div class="container-xl sc-about">
    <h2><?= e(sc_t('about_title')) ?></h2>
    <p class="sc-sub mb-4"><?= e(sc_t('about_intro')) ?></p>
    <p><?= e(sc_t('about_p1')) ?></p>
    <p><?= e(sc_t('about_p2')) ?></p>
    <p><?= e(sc_t('about_p3')) ?></p>
    <p><?= e(sc_t('about_p4')) ?></p>
  </div>
</section>

<section class="sc-section pt-0">
  <div class="container-xl">
    <h2><?= e(sc_t('news_title')) ?></h2>
    <p class="sc-sub"><?= e(sc_t('news_sub')) ?></p>
    <?php if (!$newsView): ?>
      <div class="sc-empty mt-3"><?= e(sc_t('no_news')) ?></div>
    <?php else: ?>
      <div class="sc-news-list">
        <?php foreach ($newsView as $n): ?>
          <article class="sc-news-item">
            <div class="sc-news-date"><?= e((string)$n['news_date']) ?></div>
            <div class="sc-news-title"><?= e((string)($n['view_title'] ?? '')) ?></div>
            <div><?= e((string)($n['view_content'] ?? '')) ?></div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>


<section class="sc-section pt-0">
  <div class="container-xl">
    <div class="sc-section-head">
      <div>
        <h2><?= e(sc_t('articles_title')) ?></h2>
        <p class="sc-sub"><?= e(sc_t('articles_sub')) ?></p>
      </div>
      <a class="sc-link-btn" href="<?= e(sc_url('/articles/')) ?>"><?= e(sc_t('articles_more')) ?></a>
    </div>
    <?php if (!$articleRows): ?>
      <div class="sc-empty mt-3"><?= e(sc_t('articles_empty')) ?></div>
    <?php else: ?>
      <div class="sc-article-grid sc-article-grid-home">
        <?php foreach ($articleRows as $r):
          $articleTitle = article_pick($r, 'title', 'title_en');
          $articleSummary = article_pick($r, 'summary', 'summary_en');
          if ($articleSummary === '') $articleSummary = article_excerpt(article_pick($r, 'content', 'content_en'), 100);
        ?>
          <article class="sc-article-card">
            <div class="sc-article-meta"><span><?= e((string)($r['category'] ?? '')) ?></span><span><?= e((string)($r['published_at'] ?? '')) ?></span></div>
            <h2><a href="<?= e(sc_url('/articles/detail.php', ['id' => (int)$r['id']])) ?>"><?= e($articleTitle) ?></a></h2>
            <p><?= e($articleSummary) ?></p>
            <a class="sc-article-more" href="<?= e(sc_url('/articles/detail.php', ['id' => (int)$r['id']])) ?>"><?= e(sc_t('articles_read_more')) ?></a>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<section class="sc-contact" id="contact">
  <div class="container-xl">
    <h2><?= e(sc_t('contact_title')) ?></h2>
    <div class="sc-contact-body mt-3">
      <p><strong><?= e(sc_t('contact_company')) ?></strong></p>
      <p><?= e(sc_t('contact_person')) ?></p>
      <p><?= e(sc_t('contact_phone')) ?></p>
      <?php if ($contactEmail !== ''): ?><p><?= e(sc_t('label_email')) ?>：<a href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a></p><?php endif; ?>
      <p><?= e(sc_t('contact_addr')) ?></p>
    </div>
  </div>
</section>

<footer class="sc-footer"><div class="container-xl"><strong><?= e($title) ?></strong> · <?= e(sc_t('footer_portal')) ?> · <?= e(sc_t('footer_support')) ?><?php if (!sc_is_en()): ?> · <a class="text-reset" href="<?= e(admin_entry_url()) ?>"><?= e(sc_t('nav_admin')) ?></a><?php endif; ?></div></footer>

</body>
</html>


