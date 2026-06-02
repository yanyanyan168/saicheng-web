<?php
function admin_save_project_logo(array $file, string $projectCode): string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('产品 LOGO 上传失败，错误码：' . (int)$file['error']);
    }
    if (!is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
        throw new RuntimeException('产品 LOGO 上传来源无效。');
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 2 * 1024 * 1024) {
        throw new RuntimeException('产品 LOGO 图片不能超过 2MB。');
    }

    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allowed = ['png', 'jpg', 'jpeg', 'webp'];
    if (!in_array($ext, $allowed, true)) {
        throw new RuntimeException('产品 LOGO 只支持 PNG、JPG、WEBP 图片。');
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
            throw new RuntimeException('产品 LOGO 图片内容与扩展名不匹配，请重新选择图片。');
        }
    }

    $projectCode = project_code_clean($projectCode);
    $cfg = app_config();
    ensure_upload_dirs();
    $baseDir = rtrim((string)($cfg['upload_dir'] ?? (__DIR__ . '/../uploads')), '/\\') . '/project-logos';
    $baseUrl = rtrim((string)($cfg['upload_url'] ?? '/uploads'), '/') . '/project-logos';
    if (!is_dir($baseDir) && !@mkdir($baseDir, 0775, true)) {
        throw new RuntimeException('无法创建产品 LOGO 目录，请检查目录是否允许写入：' . $baseDir);
    }
    if (!is_writable($baseDir)) {
        throw new RuntimeException('产品 LOGO 目录不可写，请检查权限：' . $baseDir);
    }

    $name = $projectCode . '-logo-' . date('YmdHis') . '-' . bin2hex(random_bytes(3)) . '.' . $ext;
    $target = $baseDir . '/' . $name;
    if (!move_uploaded_file((string)$file['tmp_name'], $target)) {
        throw new RuntimeException('无法保存产品 LOGO，请检查目录是否允许写入：' . $baseDir);
    }
    @chmod($target, 0664);
    return $baseUrl . '/' . rawurlencode($name);
}
