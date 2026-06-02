<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/project_lib.php';
require_once __DIR__ . '/../includes/i18n.php';

$project = trim((string)($_GET['project'] ?? ''));
$normalizeCategory = static function (string $value): string {
    $k = strtolower(trim($value));
    return match ($k) {
        '固件', '鍥轰欢' => 'firmware',
        '文档', '鏂囨。', 'doc' => 'docs',
        '工具', '宸ュ叿', 'tool' => 'tools',
        '安卓' => 'android',
        default => $k,
    };
};
$cat = $normalizeCategory((string)($_GET['cat'] ?? ''));

$pageError = '';
$items = [];
$projects = [];
$categories = [];
$baseOrigin = (is_https_request() ? 'https://' : 'http://') . (string)($_SERVER['HTTP_HOST'] ?? 'localhost');

$defaultCategories = [
    'android' => sc_is_en() ? 'Android' : '安卓',
    'ios' => sc_is_en() ? 'iOS' : '苹果',
    'firmware' => sc_is_en() ? 'Firmware' : '固件',
    'docs' => sc_is_en() ? 'Documents' : '文档',
    'tools' => sc_is_en() ? 'Tools' : '工具',
];

try {
    $projects = project_list(true);

    $catRows = db_fetch_all("SELECT DISTINCT category FROM download_items WHERE is_enabled=1 ORDER BY category ASC");
    foreach ($catRows as $row) {
        $k = $normalizeCategory((string)($row['category'] ?? ''));
        if ($k !== '') {
            $categories[$k] = $defaultCategories[$k] ?? strtoupper($k);
        }
    }
    if (!$categories) {
        $categories = $defaultCategories;
    }

    $where = ['is_enabled=1'];
    $params = [];

    if ($project !== '') {
        if (project_column_exists('download_items', 'project_code')) {
            $where[] = 'project_code=?';
            $params[] = $project;
        } else {
            $where[] = 'product=?';
            $params[] = $project;
        }
    }

    if ($cat !== '') {
        $catCandidates = [$cat];
        if ($cat === 'firmware') $catCandidates = ['firmware', '固件', '鍥轰欢'];
        if ($cat === 'docs') $catCandidates = ['docs', 'doc', '文档', '鏂囨。'];
        if ($cat === 'tools') $catCandidates = ['tools', 'tool', '工具', '宸ュ叿'];

        $catCandidates = array_values(array_unique(array_map('strtolower', $catCandidates)));
        $where[] = 'LOWER(category) IN (' . implode(',', array_fill(0, count($catCandidates), '?')) . ')';
        foreach ($catCandidates as $c) {
            $params[] = $c;
        }
    }

    $sql = 'SELECT * FROM download_items WHERE ' . implode(' AND ', $where) . ' ORDER BY sort_order DESC, id DESC';
    $items = db_fetch_all($sql, $params);
} catch (Throwable $e) {
    $pageError = $e->getMessage();
    $items = [];
}

$currentProjectInfo = null;
if ($project !== '') {
    foreach ($projects as $p) {
        if ((string)($p['project_code'] ?? '') === $project) {
            $currentProjectInfo = $p;
            break;
        }
    }
}
$productPageRel = $project !== '' ? sc_url('/download/', ['project' => $project]) : '';
$productPageUrl = $productPageRel !== '' ? ($baseOrigin . $productPageRel) : '';
$productPageName = '';
$productPageLogo = '';
if ($currentProjectInfo) {
    $productPageName = sc_is_en()
        ? $project
        : ((string)($currentProjectInfo['project_name'] ?? '') !== '' ? (string)$currentProjectInfo['project_name'] : project_display_name($project));
    $productPageLogo = trim((string)($currentProjectInfo['logo_url'] ?? ''));
}
?>
<!DOCTYPE html>
<html lang="<?= e(sc_html_lang()) ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(sc_t('dl_title')) ?> | <?= e(sc_t('brand_name')) ?></title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/core@latest/dist/css/tabler.min.css">
<link rel="stylesheet" href="/assets/css/tabler-portal.css?v=20260525-v12-ui">
<?php $scSiteIcon = site_icon_url_with_version('/assets/icons/favicon-64.png'); ?>
<link rel="icon" href="<?= e($scSiteIcon) ?>">
<link rel="apple-touch-icon" href="<?= e($scSiteIcon) ?>">
<link rel="shortcut icon" href="/favicon.ico" type="image/x-icon">
<style>
.sc-product-qr-panel {
  border: 1px solid var(--sc-line);
  background: #fff;
  border-radius: 18px;
  padding: 18px 20px;
  margin-bottom: 18px;
  box-shadow: 0 10px 28px rgba(15, 23, 42, .05);
}
.sc-product-qr-panel .sc-product-qr-layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 18px;
  align-items: center;
}
.sc-product-qr-panel h2 {
  margin: 0 0 8px;
  font-size: 24px;
}
.sc-product-qr-panel p {
  margin: 0;
  color: #64748b;
  line-height: 1.7;
}
.sc-product-qr-link {
  margin-top: 10px;
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 9px 11px;
  color: #475569;
  font-size: 13px;
}
.sc-product-qr-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-top: 12px;
}
@media (max-width: 760px) {
  .sc-product-qr-panel { padding: 16px; margin-left: 0; margin-right: 0; }
  .sc-product-qr-panel .sc-product-qr-layout { grid-template-columns: 1fr; }
  .sc-product-qr-panel .sc-qr { justify-self: center; }
}
</style>
</head>
<body class="sc-front">

<div class="sc-wechat-guide" id="app-browser-guide" aria-hidden="true">
  <div class="sc-wechat-guide-arrow" aria-hidden="true"></div>
  <div class="sc-wechat-guide-body">
    <div class="sc-wechat-guide-title"><?= e(sc_is_en() ? 'Open in browser, then tap Download' : '请在浏览器打开后点击下载按钮') ?></div>
    <div class="sc-wechat-guide-steps">
      <div>1. <?= e(sc_is_en() ? 'Tap the menu in the top-right corner' : '点击右上角菜单') ?></div>
      <div>2. <?= e(sc_is_en() ? 'Choose “Open in browser”' : '选择“在浏览器打开”') ?></div>
      <div>3. <?= e(sc_is_en() ? 'Then tap the download button on this page' : '回到页面后点击下载按钮') ?></div>
    </div>
    <button class="sc-wechat-guide-close" id="app-browser-guide-close" type="button"><?= e(sc_t('mobile_inapp_got_it')) ?></button>
  </div>
</div>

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
      <a href="<?= e(sc_url('/download/firmware.php')) ?>"><?= e(sc_t('nav_firmware')) ?></a>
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
    <h1><?= e(sc_t('dl_hero_title')) ?></h1>
    <p><?= e(sc_t('dl_hero_sub')) ?></p>
  </section>

  <div class="sc-mobile-note" id="app-browser-tip" style="display:none;margin-bottom:16px;">
    <strong><?= e(sc_is_en() ? 'Tip' : '提示') ?>:</strong>
    <span id="app-browser-tip-body"><?= e(sc_is_en() ? 'If download fails in this app, open this page in your browser, then tap the download button.' : '如在当前 App 内无法下载，请点击右上角菜单，选择“在浏览器打开”，然后点击下载按钮。') ?></span>
  </div>


  <?php if ($pageError !== ''): ?>
    <div class="sc-error"><?= e(sc_t('dl_read_error')) ?><?= e($pageError) ?></div>
  <?php endif; ?>

  <section class="sc-filter">
    <div class="sc-filter-label"><?= e(sc_t('dl_filter_project')) ?></div>
    <div class="sc-pills">
      <a class="sc-pill <?= $project === '' ? 'active' : '' ?>" href="<?= e(sc_url('/download/index.php', $cat !== '' ? ['cat' => $cat] : [])) ?>"><?= e(sc_t('dl_filter_all_project')) ?></a>
      <?php foreach ($projects as $p): $code = (string)($p['project_code'] ?? ''); if ($code === '') continue; $label = sc_is_en() ? $code : ((string)($p['project_name'] ?? '') !== '' ? (string)$p['project_name'] : project_display_name($code)); ?>
        <a class="sc-pill <?= $project === $code ? 'active' : '' ?>" href="<?= e(sc_url('/download/index.php', array_filter(['project' => $code, 'cat' => $cat !== '' ? $cat : null], fn($v) => $v !== null))) ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </div>

    <div class="sc-filter-label mt-3"><?= e(sc_t('dl_filter_category')) ?></div>
    <div class="sc-pills">
      <a class="sc-pill <?= $cat === '' ? 'active' : '' ?>" href="<?= e(sc_url('/download/index.php', $project !== '' ? ['project' => $project] : [])) ?>"><?= e(sc_t('dl_filter_all_category')) ?></a>
      <?php foreach ($categories as $code => $name): ?>
        <a class="sc-pill <?= $cat === $code ? 'active' : '' ?>" href="<?= e(sc_url('/download/index.php', array_filter(['project' => $project !== '' ? $project : null, 'cat' => $code], fn($v) => $v !== null))) ?>"><?= e($name) ?></a>
      <?php endforeach; ?>
    </div>
  </section>

  <?php if (!$items): ?>
    <div class="sc-empty"><?= e(sc_t('dl_empty')) ?></div>
  <?php else: ?>
    <section class="sc-cards">
      <?php foreach ($items as $item): ?>
        <?php
          $itemCat = $normalizeCategory((string)($item['category'] ?? ''));
          $itemCatLabel = $defaultCategories[$itemCat] ?? strtoupper($itemCat);
          $itemProject = project_resource_code($item, 'download');
          $resolved = resolve_resource_url((string)($item['file_url'] ?? ''), $itemCat, $itemProject);
          $showQr = $resolved['available'] && in_array($itemCat, ['android', 'ios'], true);
          $downloadHref = (string)($resolved['url'] ?? '');
          $downloadAbsUrl = $downloadHref !== '' && preg_match('#^https?://#i', $downloadHref)
              ? $downloadHref
              : ($downloadHref !== '' ? $baseOrigin . $downloadHref : '');
          $iosManifestRel = ($itemCat === 'ios' && $resolved['available']) ? resolve_ios_manifest_url($downloadHref, $itemProject) : '';
          $iosManifestAbs = '';
          if ($iosManifestRel !== '') {
              $iosManifestAbs = preg_match('#^https?://#i', $iosManifestRel) ? $iosManifestRel : ($baseOrigin . $iosManifestRel);
          }
          $iosInstallUrl = $iosManifestAbs !== '' ? build_itms_services_url($iosManifestAbs) : '';
          $actionHref = (string)($resolved['url'] ?? '');
          $actionText = sc_t('btn_download_view');
          if ($itemCat === 'ios') {
              if ($iosInstallUrl !== '') {
                  $actionHref = $iosInstallUrl;
                  $actionText = sc_t('ios_install_now_btn');
              } else {
                  $actionHref = sc_url('/download/mobile.php', [
                      'type' => 'ios',
                      'project' => $itemProject,
                      'url' => $downloadAbsUrl,
                  ]);
                  $actionText = sc_t('ios_download_guide_btn');
              }
          }
          $qrTargetUrl = $downloadAbsUrl;
          $qrLogoUrl = $showQr ? resolve_qr_logo_url((string)($item['file_url'] ?? ''), $itemCat, $itemProject) : '';
          $qrBadgeUrl = ''; // 平台标识固定绘制在二维码图片下方，不由后台维护。
          $qrBadgeText = $itemCat === 'android' ? 'Android' : ($itemCat === 'ios' ? 'iOS' : '');
          $qrPlatformLabel = $showQr ? ($itemCat === 'android' ? 'Android' : ($itemCat === 'ios' ? 'iOS' : '')) : '';
          $projectLabel = sc_is_en() ? $itemProject : project_display_name($itemProject);
          $titleText = (string)($item['title'] ?? sc_t('dl_unnamed'));
          $descText = (string)($item['description'] ?? '');
          if (sc_is_en()) {
              if (preg_match('/[\x{4e00}-\x{9fff}]/u', $titleText)) {
                  $titleText = $itemProject . ' ' . ($itemCatLabel !== '' ? $itemCatLabel : 'Resource');
              }
              if (preg_match('/[\x{4e00}-\x{9fff}]/u', $descText)) {
                  $descText = $itemProject . ' latest ' . strtolower($itemCatLabel !== '' ? $itemCatLabel : 'resource') . '.';
              }
          }
          if ($showQr && $downloadAbsUrl !== '') {
			  $qrParams = [
				'type' => $itemCat,
				'project' => $itemProject,
				'name' => $titleText,
				'url' => $downloadAbsUrl,
				'version' => (string)($item['version'] ?? ''),
				'size' => project_display_file_size($item['file_size'] ?? '', (string)($item['file_url'] ?? ''), $itemCat, $itemProject),
				'updated' => substr((string)($item['updated_at'] ?? $item['created_at'] ?? ''), 0, 10),
				'platform' => $itemCatLabel,
			  ];
              if ($itemCat === 'ios' && $iosManifestAbs !== '') {
                  $qrParams['manifest'] = $iosManifestAbs;
              }
              $qrTargetUrl = $baseOrigin . sc_url('/download/mobile.php', $qrParams);
          }
        ?>
        <article class="sc-card">
          <div class="sc-card-main">
            <h3><?= e($titleText) ?></h3>
            <div class="sc-card-desc"><?= e($descText) ?></div>
            <div class="sc-tags">
              <?php if ($itemCat !== ''): ?><span class="sc-tag"><?= e($itemCatLabel) ?></span><?php endif; ?>
              <span class="sc-tag"><?= e($projectLabel) ?></span>
              <?php foreach (array_filter(array_map('trim', explode(',', (string)($item['tags'] ?? '')))) as $tag): ?>
                <?php
                  $tagText = $tag;
                  if (sc_is_en() && preg_match('/[\x{4e00}-\x{9fff}]/u', $tagText)) continue;
                  if (!sc_is_en()) {
                      $lowerTag = strtolower($tagText);
                      if (in_array($lowerTag, ['android', 'ios'], true)) continue;
                      if ($lowerTag === 'app') $tagText = '应用';
                      if ($tagText === $itemCatLabel || $tagText === $projectLabel) continue;
                  }
                ?>
                <span class="sc-tag"><?= e($tagText) ?></span>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="sc-card-bottom">
			<div class="sc-meta">
			  <div><?= e(sc_t('meta_version')) ?>: <?= e(sc_value_or_na($item['version'] ?? '')) ?></div>
			  <div><?= e(sc_t('meta_size')) ?>: <?= e(sc_value_or_na(project_display_file_size($item['file_size'] ?? '', (string)($item['file_url'] ?? ''), $itemCat, $itemProject))) ?></div>
			  <div><?= e(sc_t('meta_platform')) ?>: <?= e($itemCatLabel) ?></div>
			  <div><?= e(sc_t('meta_updated')) ?>: <?= e(sc_value_or_na(substr((string)($item['updated_at'] ?? $item['created_at'] ?? ''), 0, 10))) ?></div>
			  <div><?= e(sc_t('meta_project')) ?>: <?= e($projectLabel) ?></div>
			</div>
            <div>
              <?php if ($resolved['available']): ?>
                <a class="sc-btn sc-btn-primary" href="<?= e($actionHref) ?>" target="_blank" rel="noopener"><?= e($actionText) ?></a>
                <?php if ($resolved['auto']): ?><div class="sc-tip"><?= e(sc_t('auto_label')) ?>: <?= e((string)$resolved['filename']) ?></div><?php endif; ?>
                <?php if ($showQr): ?>
                  <div class="sc-qr">
                    <div class="sc-qr-title"><?= e(sc_t('qr_title')) ?></div>
                    <div class="sc-qr-box">
                      <img
                        class="sc-qr-code"
                        data-qr-url="<?= e($qrTargetUrl) ?>"
                        data-qr-logo="<?= e($qrLogoUrl) ?>"
                        data-qr-badge="<?= e($qrBadgeUrl) ?>"
                        data-qr-platform="<?= e($itemCat) ?>"
                        alt="QR"
                        <?php if ($qrBadgeText !== ''): ?>aria-label="<?= e($qrBadgeText) ?>" title="<?= e($qrBadgeText) ?>"<?php endif; ?>
                      >
                    </div>
                    <?php if ($qrPlatformLabel !== ''): ?><div class="sc-qr-platform-label"><?= e($qrPlatformLabel) ?></div><?php endif; ?>
                  </div>
                <?php endif; ?>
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

<script src="/assets/js/vendor/qrcode-generator-1.4.4.min.js"></script>
<script>
(function () {
  if (typeof qrcode !== 'function') return;

  function loadImage(src) {
    return new Promise(function (resolve) {
      var s = (src || '').trim();
      if (!s) return resolve(null);
      var img = new Image();
      img.decoding = 'async';
      img.onload = function () { resolve(img); };
      img.onerror = function () { resolve(null); };
      img.src = s;
    });
  }

  function roundedRect(ctx, x, y, w, h, r) {
    var rr = Math.max(0, Math.min(r, Math.min(w, h) / 2));
    ctx.beginPath();
    ctx.moveTo(x + rr, y);
    ctx.arcTo(x + w, y, x + w, y + h, rr);
    ctx.arcTo(x + w, y + h, x, y + h, rr);
    ctx.arcTo(x, y + h, x, y, rr);
    ctx.arcTo(x, y, x + w, y, rr);
    ctx.closePath();
  }

  function renderQrImage(el) {
    var value = (el.getAttribute('data-qr-url') || '').trim();
    if (!value) return;

    var logoSrc = (el.getAttribute('data-qr-logo') || '').trim();
    var platform = (el.getAttribute('data-qr-platform') || '').trim().toLowerCase();
    var badgeSrc = (el.getAttribute('data-qr-badge') || '').trim();
    if (!badgeSrc) {
      badgeSrc = platform === 'android'
        ? '/assets/icons/qr-android.svg'
        : (platform === 'ios' ? '/assets/icons/qr-ios.svg' : '');
    }

    var qr = qrcode(0, 'H');
    qr.addData(value, 'Byte');
    qr.make();

    var modules = qr.getModuleCount ? qr.getModuleCount() : 29;
    var target = 112;
    var cell = Math.max(2, Math.floor(target / modules));
    var margin = 2;
    var qrSize = (modules + margin * 2) * cell;
    var size = qrSize;
    var canvas = document.createElement('canvas');
    canvas.width = size;
    canvas.height = qrSize;
    var ctx = canvas.getContext('2d');
    if (!ctx) return;

    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#111111';
    for (var r = 0; r < modules; r++) {
      for (var c = 0; c < modules; c++) {
        if (qr.isDark(r, c)) {
          ctx.fillRect((c + margin) * cell, (r + margin) * cell, cell, cell);
        }
      }
    }

    Promise.all([loadImage(logoSrc), loadImage(badgeSrc)]).then(function (imgs) {
      var logoImg = imgs[0];
      var badgeImg = imgs[1];

      if (logoImg) {
        var logoSize = Math.max(24, Math.round(qrSize * 0.24));
        var lx = Math.round((qrSize - logoSize) / 2);
        var ly = Math.round((qrSize - logoSize) / 2);
        roundedRect(ctx, lx - 3, ly - 3, logoSize + 6, logoSize + 6, 10);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        roundedRect(ctx, lx, ly, logoSize, logoSize, 8);
        ctx.save();
        ctx.clip();
        ctx.drawImage(logoImg, lx, ly, logoSize, logoSize);
        ctx.restore();
      }

      el.setAttribute('src', canvas.toDataURL('image/png'));
      el.setAttribute('width', String(canvas.width));
      el.setAttribute('height', String(canvas.height));
    }).catch(function () {
      el.removeAttribute('src');
    });
  }

  document.querySelectorAll('img.sc-qr-code[data-qr-url]').forEach(renderQrImage);

  function copyText(text, btn) {
    if (!text) return;
    var old = btn.textContent;
    var done = function () {
      btn.textContent = '<?= sc_is_en() ? 'Copied' : '已复制' ?>';
      window.setTimeout(function () { btn.textContent = old; }, 1400);
    };
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(done).catch(function () {
        window.prompt('<?= sc_is_en() ? 'Copy manually:' : '自动复制失败，请手动复制：' ?>', text);
      });
    } else {
      window.prompt('<?= sc_is_en() ? 'Copy manually:' : '请手动复制：' ?>', text);
    }
  }

  document.querySelectorAll('.sc-copy-product-link[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      copyText(btn.getAttribute('data-copy') || '', btn);
    });
  });
})();
</script>

<script>
(function () {
  var ua = navigator.userAgent || '';
  var inApp = /micromessenger|whatsapp|fban|fbav|instagram|line\/|telegram|wxwork|qq\/|weibo|dingtalk|tiktok|bytedance|bytedancewebview|messenger|snapchat|linkedinapp/i.test(ua);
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
    tip.style.display = 'block';
    tip.style.borderColor = '#f59e0b';
    tip.style.background = '#fef3c7';
    tip.style.color = '#92400e';
  }
  if (tipBody && inApp) {
    tipBody.textContent = <?= json_encode(sc_is_en() ? 'If download fails in this app, open this page in your browser, then tap the download button.' : '如在当前 App 内无法下载，请点击右上角菜单，选择“在浏览器打开”，然后点击下载按钮。', JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
  }
})();
</script>
</body>
</html>

