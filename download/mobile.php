<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/i18n.php';

$type = strtolower(trim((string)($_GET['type'] ?? '')));
$project = trim((string)($_GET['project'] ?? ''));
$name = trim((string)($_GET['name'] ?? ''));
$downloadUrl = trim((string)($_GET['url'] ?? ''));
$manifestUrl = trim((string)($_GET['manifest'] ?? ''));

$version = trim((string)($_GET['version'] ?? ''));
$size = trim((string)($_GET['size'] ?? ''));
$updated = trim((string)($_GET['updated'] ?? ''));
$platform = trim((string)($_GET['platform'] ?? ''));

$type = in_array($type, ['android', 'ios'], true) ? $type : '';

$origin = (is_https_request() ? 'https://' : 'http://') . (string)($_SERVER['HTTP_HOST'] ?? 'localhost');
if ($downloadUrl !== '' && str_starts_with($downloadUrl, '/')) {
    $downloadUrl = $origin . $downloadUrl;
}
if ($manifestUrl !== '' && str_starts_with($manifestUrl, '/')) {
    $manifestUrl = $origin . $manifestUrl;
}

$valid = false;
if ($type !== '' && $downloadUrl !== '' && preg_match('#^https?://#i', $downloadUrl)) {
    $p = parse_url($downloadUrl);
    $valid = is_array($p) && !empty($p['scheme']) && !empty($p['host']);
}
$manifestValid = false;
if ($type === 'ios' && $manifestUrl !== '' && preg_match('#^https?://#i', $manifestUrl)) {
    $p2 = parse_url($manifestUrl);
    $manifestValid = is_array($p2) && !empty($p2['scheme']) && !empty($p2['host']);
}
$iosInstallUrl = $manifestValid ? build_itms_services_url($manifestUrl) : '';

$pageTitle = $type === 'ios' ? sc_t('mobile_title_ios') : sc_t('mobile_title_android');
$chipText = $type === 'ios' ? sc_t('qr_badge_ios') : sc_t('qr_badge_android');
$downloadBtnText = $type === 'ios'
    ? ($iosInstallUrl !== '' ? sc_t('ios_install_now_btn') : sc_t('ios_download_guide_btn'))
    : sc_t('mobile_download_btn');
$copyUrl = $iosInstallUrl !== '' ? $iosInstallUrl : $downloadUrl;
$guideTitle = $type === 'ios' ? sc_t('mobile_inapp_title_ios') : sc_t('mobile_inapp_title_android');
?>
<!DOCTYPE html>
<html lang="<?= e(sc_html_lang()) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?> | <?= e(sc_t('brand_name')) ?></title>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@latest/dist/css/tabler.min.css">
  <link rel="stylesheet" href="/assets/css/tabler-portal.css?v=20260530-dots-center-16">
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
        <a class="active" href="<?= e(sc_url('/download/index.php')) ?>"><?= e(sc_t('nav_download')) ?></a>
        <span class="sc-lang">
          <a class="<?= sc_lang() === 'zh' ? 'active' : '' ?>" href="<?= e(sc_switch_url('zh')) ?>"><?= e(sc_t('lang_zh')) ?></a>
          <a class="<?= sc_lang() === 'en' ? 'active' : '' ?>" href="<?= e(sc_switch_url('en')) ?>"><?= e(sc_t('lang_en')) ?></a>
        </span>
      </nav>
    </div>
  </header>

  <div class="sc-wechat-guide" id="app-browser-guide" aria-hidden="true">
    <div class="sc-wechat-guide-arrow" aria-hidden="true"></div>
    <div class="sc-wechat-guide-body">
      <div class="sc-wechat-guide-title"><?= e($guideTitle) ?></div>
      <div class="sc-wechat-guide-steps">
        <div>1. <?= e(sc_t('mobile_inapp_step_1')) ?></div>
        <div>2. <?= e(sc_t('mobile_inapp_step_2')) ?></div>
        <div>3. <?= e(sc_t('mobile_inapp_step_3')) ?></div>
      </div>
      <button class="sc-wechat-guide-close" id="app-browser-guide-close" type="button"><?= e(sc_t('mobile_inapp_got_it')) ?></button>
    </div>
  </div>

  <div class="sc-page-wrap sc-mobile-wrap">
    <section class="sc-mobile-card">
      <div class="sc-mobile-head">
        <h1 style="margin:0;font-size:28px;line-height:1.2;"><?= e($pageTitle) ?></h1>
        <span class="sc-mobile-chip"><?= e($chipText) ?></span>
      </div>

      <?php if ($project !== ''): ?>
        <div class="sc-tip"><?= e(sc_t('meta_project')) ?>: <?= e($project) ?></div>
      <?php endif; ?>
      <?php if ($name !== ''): ?>
        <div class="sc-tip"><?= e($name) ?></div>
      <?php endif; ?>
	  
		<?php if ($platform !== ''): ?>
		  <div class="sc-tip"><?= e(sc_t('meta_platform')) ?>: <?= e($platform) ?></div>
		<?php endif; ?>
		<?php if ($version !== ''): ?>
		  <div class="sc-tip"><?= e(sc_t('meta_version')) ?>: <?= e($version) ?></div>
		<?php endif; ?>
		<?php if ($size !== ''): ?>
		  <div class="sc-tip"><?= e(sc_t('meta_size')) ?>: <?= e($size) ?></div>
		<?php endif; ?>
		<?php if ($updated !== ''): ?>
		  <div class="sc-tip"><?= e(sc_t('meta_updated')) ?>: <?= e($updated) ?></div>
		<?php endif; ?>
	  

      <div class="sc-mobile-note" id="app-browser-tip">
        <strong><?= e(sc_t('mobile_tip_title')) ?>:</strong>
        <span id="app-browser-tip-body"><?= e(sc_t('mobile_tip_body')) ?></span>
      </div>

      <div class="sc-mobile-actions">
        <?php if ($valid): ?>
          <a class="sc-btn sc-btn-primary" href="<?= e($iosInstallUrl !== '' ? $iosInstallUrl : $downloadUrl) ?>" target="_blank" rel="noopener"><?= e($downloadBtnText) ?></a>
          <button class="sc-btn" type="button" id="copy-download-link"><?= e(sc_t('mobile_copy_btn')) ?></button>
        <?php else: ?>
          <span class="sc-btn sc-btn-disabled"><?= e(sc_t('mobile_invalid')) ?></span>
        <?php endif; ?>
      </div>
    </section>
  </div>

  <script>
  (function () {
    var ua = navigator.userAgent || '';
    var inWechat = /micromessenger/i.test(ua);
    var inApp = /micromessenger|whatsapp|fban|fbav|instagram|line\/|telegram|wxwork|qq\/|weibo|dingtalk/i.test(ua);
    var guide = document.getElementById('app-browser-guide');
    var guideClose = document.getElementById('app-browser-guide-close');
    var tip = document.getElementById('app-browser-tip');
    var tipBody = document.getElementById('app-browser-tip-body');

    if (guide && inApp) {
      guide.style.display = 'block';
      guide.setAttribute('aria-hidden', 'false');
    }
    if (guide && guideClose) {
      guideClose.addEventListener('click', function () {
        guide.style.display = 'none';
        guide.setAttribute('aria-hidden', 'true');
      });
    }
    if (tip && inApp) {
      tip.style.borderColor = '#f59e0b';
      tip.style.background = '#fef3c7';
      tip.style.color = '#92400e';
    }
    if (tipBody && inApp) {
      tipBody.textContent = <?= json_encode(sc_t('mobile_inapp_tip'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    }

    var copyBtn = document.getElementById('copy-download-link');
    if (!copyBtn) return;
    copyBtn.addEventListener('click', function () {
      var link = <?= json_encode($copyUrl, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
      if (!link) return;
      navigator.clipboard.writeText(link).then(function () {
        copyBtn.textContent = <?= json_encode(sc_t('mobile_copy_ok_browser'), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
      }).catch(function () {});
    });
  })();
  </script>
</body>
</html>
