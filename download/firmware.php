<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/project_lib.php';
require_once __DIR__ . '/../includes/i18n.php';

$projects = project_list(true);
$project = trim((string)($_GET['project'] ?? ''));
$pageError = '';
$items = [];

try {
    $where = ['is_enabled=1'];
    $params = [];

    if ($project !== '') {
        if (project_column_exists('firmware_versions', 'project_code')) {
            $where[] = 'project_code=?';
            $params[] = $project;
        } else {
            $where[] = 'device=?';
            $params[] = $project;
        }
    }

    $sql = 'SELECT * FROM firmware_versions WHERE ' . implode(' AND ', $where) . ' ORDER BY device ASC, is_latest DESC, id DESC';
    $items = db_fetch_all($sql, $params);
} catch (Throwable $e) {
    $pageError = sc_t('fw_list_error');
    $items = [];
}
?>
<!DOCTYPE html>
<html lang="<?= e(sc_html_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(sc_t('fw_page_title')) ?> | <?= e(sc_t('brand_name')) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@latest/dist/css/tabler.min.css">
<link rel="stylesheet" href="/assets/css/tabler-portal.css?v=20260525-v12-ui">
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
      <a href="<?= e(sc_url('/')) ?>"><?= e(sc_t('nav_home')) ?></a>
      <a href="<?= e(sc_url('/download/index.php')) ?>"><?= e(sc_t('nav_download')) ?></a>
      <a class="active" href="<?= e(sc_url('/download/firmware.php')) ?>"><?= e(sc_t('nav_firmware')) ?></a>
      <a href="<?= e(sc_url('/articles/')) ?>"><?= e(sc_t('nav_articles')) ?></a>
      <span class="sc-lang">
        <a class="<?= sc_lang() === 'zh' ? 'active' : '' ?>" href="<?= e(sc_switch_url('zh')) ?>"><?= e(sc_t('lang_zh')) ?></a>
        <a class="<?= sc_lang() === 'en' ? 'active' : '' ?>" href="<?= e(sc_switch_url('en')) ?>"><?= e(sc_t('lang_en')) ?></a>
      </span>
    </nav>
  </div>
</header>

<div class="sc-page-wrap">
  <section class="sc-banner">
    <h1><?= e(sc_t('fw_hero_title')) ?></h1>
    <p><?= e(sc_t('fw_hero_sub')) ?></p>
  </section>

  <?php if ($pageError !== ''): ?>
    <div class="sc-error"><?= e($pageError) ?></div>
  <?php endif; ?>

  <section class="sc-filter">
    <div class="sc-filter-label"><?= e(sc_t('fw_project_filter')) ?></div>
    <div class="sc-pills">
      <a class="sc-pill <?= $project === '' ? 'active' : '' ?>" href="<?= e(sc_url('/download/firmware.php')) ?>"><?= e(sc_t('fw_all_projects')) ?></a>
      <?php foreach ($projects as $p): $code = (string)($p['project_code'] ?? ''); if ($code === '') continue; $label = sc_is_en() ? $code : ((string)($p['project_name'] ?? '') !== '' ? (string)$p['project_name'] : project_display_name($code)); ?>
        <a class="sc-pill <?= $project === $code ? 'active' : '' ?>" href="<?= e(sc_url('/download/firmware.php', ['project' => $code])) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if (!$items): ?>
    <div class="sc-empty"><?= e(sc_t('fw_empty')) ?></div>
  <?php else: ?>
    <section class="sc-cards">
      <?php foreach ($items as $item): ?>
        <?php
          $code = project_resource_code($item, 'firmware');
          $resolved = resolve_resource_url((string)($item['file_url'] ?? ''), 'firmware', $code);
          $projectLabel = sc_is_en() ? $code : project_display_name($code);
          $title = sc_is_en() ? (($item['product_name'] ?? '') ?: ($item['device'] ?? '')) : project_display_name($code);
          $releaseNote = (string)($item['release_note'] ?? '');
          if (sc_is_en()) {
              if (preg_match('/[\x{4e00}-\x{9fff}]/u', (string)$title)) {
                  $title = $code . ' Device';
              }
              if (preg_match('/[\x{4e00}-\x{9fff}]/u', $releaseNote)) {
                  $releaseNote = 'Reserved firmware list.';
              }
          }
        ?>
        <article class="sc-card">
          <div class="sc-card-main">
            <h3><?= e((string)$title) ?></h3>
            <div class="sc-card-desc"><?= e($releaseNote) ?></div>
            <div class="sc-tags">
              <span class="sc-tag"><?= e($projectLabel) ?></span>
              <?php if ((int)($item['is_latest'] ?? 0) === 1): ?>
                <span class="sc-tag"><?= e(sc_t('label_latest')) ?></span>
              <?php endif; ?>
            </div>
          </div>
          <div class="sc-card-bottom">
            <div class="sc-meta">
              <div><?= e(sc_t('meta_device')) ?>: <?= e(sc_value_or_na($item['device'] ?? '')) ?></div>
              <div><?= e(sc_t('meta_version')) ?>: <?= e(sc_value_or_na($item['version'] ?? '')) ?></div>
              <?php
                $fwSizeText = project_display_file_size((string)($item['file_size'] ?? ''), (string)($item['file_url'] ?? ''), 'firmware', (string)($item['project_code'] ?? $item['device'] ?? ''));
                if ($fwSizeText === '') {
                    $fwSizeText = $resolved['available'] ? (sc_is_en() ? 'Unknown' : '未知') : (sc_is_en() ? 'Not uploaded' : '未上传');
                }
              ?>
              <div><?= e(sc_t('meta_size')) ?>: <?= e($fwSizeText) ?></div>
              <div><?= e(sc_t('meta_project')) ?>: <?= e($projectLabel) ?></div>
            </div>
            <div>
              <?php if ($resolved['available']): ?>
                <a class="sc-btn sc-btn-primary" href="<?= e((string)$resolved['url']) ?>" target="_blank" rel="noopener"><?= e(sc_t('btn_view_download')) ?></a>
                <?php if ($resolved['auto']): ?><div class="sc-tip"><?= e(sc_t('auto_label')) ?>: <?= e((string)$resolved['filename']) ?></div><?php endif; ?>
              <?php else: ?>
                <span class="sc-btn sc-btn-disabled"><?= e(sc_t('dl_file_missing')) ?></span>
              <?php endif; ?>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>
</div>
</body>
</html>

