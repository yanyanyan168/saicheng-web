<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

function admin_save_setting_image(array $file, string $prefix): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('图片上传失败，错误码：' . (int)$file['error']);
    }
    if (!is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
        throw new RuntimeException('无效上传来源。');
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 2 * 1024 * 1024) {
        throw new RuntimeException('图标文件不能超过 2MB。');
    }

    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowed = ['png', 'jpg', 'jpeg', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('图标只支持 PNG、JPG、WEBP 图片。');
    }

    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? strtolower((string)finfo_file($finfo, (string)$file['tmp_name'])) : '';
        if ($finfo) finfo_close($finfo);
        $okMime = [
            'png' => ['image/png'],
            'jpg' => ['image/jpeg'],
            'jpeg' => ['image/jpeg'],
            'webp' => ['image/webp'],
        ];
        if ($mime !== '' && !in_array($mime, $okMime[$ext] ?? [], true)) {
            throw new RuntimeException('图片内容与扩展名不匹配，请重新选择图片。');
        }
    }

    $cfg = app_config();
    ensure_upload_dirs();
    $baseDir = rtrim((string)($cfg['upload_dir'] ?? (__DIR__ . '/../uploads')), '/\\') . '/images';
    $baseUrl = rtrim((string)($cfg['upload_url'] ?? '/uploads'), '/') . '/images';
    if (!is_dir($baseDir) && !@mkdir($baseDir, 0775, true)) {
        throw new RuntimeException('无法创建图片目录，请检查 uploads/images 权限。');
    }

    $prefix = preg_replace('/[^a-zA-Z0-9_-]+/', '-', $prefix) ?: 'icon';
    $name = $prefix . '-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
    $target = $baseDir . '/' . $name;
    if (!move_uploaded_file((string)$file['tmp_name'], $target)) {
        throw new RuntimeException('无法保存图标，请检查 uploads/images 目录权限。');
    }
    @chmod($target, 0664);
    return $baseUrl . '/' . rawurlencode($name);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    try {
        $siteTitle = trim((string)($_POST['site_title'] ?? ''));
        $siteSubtitle = trim((string)($_POST['site_subtitle'] ?? ''));
        $email = trim((string)($_POST['contact_email'] ?? ''));

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('联系邮箱格式不正确，请检查后再保存。');
        }

        store_upsert_setting('site_title', $siteTitle);
        store_upsert_setting('site_subtitle', $siteSubtitle);
        store_upsert_setting('contact_email', $email);

        $iconMap = [
            'site_icon_file' => ['site_icon_url', 'site-icon'],
        ];
        foreach ($iconMap as $input => [$key, $prefix]) {
            if (!empty($_FILES[$input]) && ($_FILES[$input]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $url = admin_save_setting_image($_FILES[$input], $prefix);
                if ($url !== '') {
                    store_upsert_setting($key, $url);
                    store_upsert_setting('site_icon_version', (string)time());
                }
            }
        }

        flash_set('站点设置已保存');
    } catch (Throwable $e) {
        flash_set($e->getMessage(), 'err');
    }
    redirect('/admin/settings.php');
}

$page_title='站点设置';
require __DIR__ . '/../includes/admin_header.php';
$siteIcon = site_icon_url('/assets/icons/favicon-64.png');
?>
<h1>站点设置</h1>
<section class="card">
<form method="post" enctype="multipart/form-data" class="form-grid">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<label>网站标题<input name="site_title" value="<?=e(setting('site_title','赛成电子'))?>"></label>
<label>联系邮箱<input name="contact_email" type="email" placeholder="例如：service@example.com" value="<?=e(setting('contact_email','contact@saichengs123.top'))?>"></label>
<label class="full">首页副标题<input name="site_subtitle" value="<?=e(setting('site_subtitle','多功能服务中心'))?>"></label>

<div class="full setting-help-box">
  <h2>网站图标</h2>
  <p>这里上传的是浏览器标签页、手机收藏和门户小图标。建议使用正方形 PNG 图片，尺寸 512×512 最稳。</p>
  <div class="icon-setting-row">
    <div class="icon-preview"><img src="<?=e(site_icon_url_with_version('/assets/icons/favicon-64.png'))?>" alt="当前网站图标"></div>
    <label class="icon-upload">上传网站图标<input type="file" name="site_icon_file" accept="image/png,image/jpeg,image/webp"></label>
  </div>
</div>

<div class="full setting-help-box">
  <h2>二维码说明</h2>
  <p>下载二维码中间的产品 LOGO 在“项目管理”里维护；二维码下方的安卓/苹果标识是系统固定样式，不需要在这里设置。</p>
</div>

<div class="full"><button class="btn" type="submit">保存设置</button></div>
</form>
</section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
