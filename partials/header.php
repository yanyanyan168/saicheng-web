<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/i18n.php';
?>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="<?= e(sc_url('/')) ?>">
      <span class="brand-mark">SC</span>
      <span>
        <span class="brand-name"><?= e(sc_t('brand_name')) ?></span>
        <span class="brand-sub"><?= e(sc_t('brand_sub')) ?></span>
      </span>
    </a>
    <nav class="nav">
      <a class="<?= ($active ?? '') === 'home' ? 'active' : '' ?>" href="<?= e(sc_url('/')) ?>"><?= e(sc_t('nav_home')) ?></a>
      <a class="<?= ($active ?? '') === 'download' ? 'active' : '' ?>" href="<?= e(sc_url('/download/')) ?>"><?= e(sc_t('nav_download')) ?></a>
      <a class="<?= ($active ?? '') === 'firmware' ? 'active' : '' ?>" href="<?= e(sc_url('/download/firmware.php')) ?>"><?= e(sc_t('nav_firmware')) ?></a>
      <a href="/admin/"><?= e(sc_t('nav_admin')) ?></a>
    </nav>
  </div>
</header>
