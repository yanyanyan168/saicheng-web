<?php
require_once __DIR__ . '/auth.php';
$flash = flash_get();
$currentAdmin = current_admin();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($page_title ?? '&#31649;&#29702;&#21518;&#21488;') ?> | &#36187;&#25104;&#30005;&#23376;&#31185;&#25216;</title>
<?php $scSiteIcon = site_icon_url_with_version('/assets/icons/favicon-64.png'); ?>
<link rel="icon" href="<?= e($scSiteIcon) ?>">
<link rel="apple-touch-icon" href="<?= e($scSiteIcon) ?>">
<link rel="shortcut icon" href="/favicon.ico" type="image/x-icon">
<meta name="theme-color" content="#2563eb">
<link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>
<header class="topbar">
  <a class="brand" href="/admin/">&#36187;&#25104;&#30005;&#23376;&#31185;&#25216;&#31649;&#29702;&#21518;&#21488;</a>
  <nav>
    <a href="/admin/">后台首页</a>
    <a href="/admin/projects.php">&#39033;&#30446;&#31649;&#29702;</a>
    <a href="/admin/downloads.php">&#19979;&#36733;&#36164;&#28304;</a>
    <a href="/admin/firmware.php">&#22266;&#20214;&#31649;&#29702;</a>
    <a href="/admin/news.php">&#20844;&#21578;&#31649;&#29702;</a>
    <a href="/admin/blog.php">技术文章</a>
    <a href="/admin/settings.php">&#31449;&#28857;&#35774;&#32622;</a>
    <?php if ($currentAdmin && ($currentAdmin['role'] ?? '') === 'admin'): ?>
      <a href="/admin/users.php">账号管理</a>
    <?php endif; ?>
    <a href="/" target="_blank">&#25171;&#24320;&#39318;&#39029;</a>
    <a href="/admin/logout.php">退出<?= $currentAdmin ? '（' . e((string)($currentAdmin['display_name'] ?: $currentAdmin['username'])) . '）' : '' ?></a>
  </nav>
</header>
<main class="wrap">
<?php if ($flash): ?>
  <div class="flash <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>