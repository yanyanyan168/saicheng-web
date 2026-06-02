<?php
require_once __DIR__ . '/../includes/auth.php';
if (current_admin()) redirect('/admin/');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (admin_login(trim($_POST['username'] ?? ''), (string)($_POST['password'] ?? ''))) {
        redirect('/admin/');
    }
    $error = admin_login_last_error();
    if ($error === '') {
        $error = '账号或密码错误。';
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>&#30331;&#24405;&#21518;&#21488;</title><?php $scSiteIcon = site_icon_url_with_version('/assets/icons/favicon-64.png'); ?>
<link rel="icon" href="<?= e($scSiteIcon) ?>">
<link rel="apple-touch-icon" href="<?= e($scSiteIcon) ?>">
<link rel="shortcut icon" href="/favicon.ico" type="image/x-icon">
<meta name="theme-color" content="#2563eb">
<link rel="stylesheet" href="/assets/css/admin.css"></head>
<body><main class="wrap"><section class="card login"><h1>&#30331;&#24405;&#31649;&#29702;&#21518;&#21488;</h1>
<?php if($error):?><div class="flash err"><?=e($error)?></div><?php endif;?>
<form method="post" class="form-grid">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<label class="full">&#36134;&#21495;<input name="username" required></label>
<label class="full">&#23494;&#30721;<input name="password" type="password" required></label>
<div class="full"><button class="btn" type="submit">&#30331;&#24405;</button></div>
</form></section></main></body></html>

