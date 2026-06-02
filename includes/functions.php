<?php
declare(strict_types=1);

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    $port = (int)($_SERVER['SERVER_PORT'] ?? 0);
    return $port === 443;
}

function apply_security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; script-src 'self' 'unsafe-inline'; img-src 'self' data: https:; font-src 'self' data: https://cdn.jsdelivr.net; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
}

function flash_set(string $message, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function flash_get(): ?array
{
    if (empty($_SESSION['flash'])) return null;
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_check(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(403);
        exit('CSRF verification failed');
    }
}

function setting(string $key, string $default = ''): string
{
    try {
        $row = db_fetch_one('SELECT setting_value FROM site_settings WHERE setting_key = ?', [$key]);
        return $row['setting_value'] ?? $default;
    } catch (Throwable $e) {
        return $default;
    }
}

function app_base_url(): string
{
    try {
        $c = app_config();
        return rtrim((string)($c['site_url'] ?? ''), '/');
    } catch (Throwable $e) {
        return '';
    }
}

function admin_entry_url(): string
{
    $fallback = '/admin/';
    $url = '';

    try {
        $url = trim(setting('admin_url', ''));
    } catch (Throwable $e) {
        $url = '';
    }

    if ($url === '') {
        try {
            $cfg = app_config();
            $url = trim((string)($cfg['admin_url'] ?? ''));
        } catch (Throwable $e) {
            $url = '';
        }
    }

    if ($url === '') {
        return $fallback;
    }
    if (str_starts_with($url, '/')) {
        return $url;
    }
    if (preg_match('#^https?://#i', $url)) {
        return rtrim($url, '/') . '/';
    }
    return $fallback;
}

function format_size(?int $bytes): string
{
    $bytes = (int)$bytes;
    if ($bytes <= 0) return '-';
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($bytes >= 1024 && $i < count($units) - 1) {
        $bytes /= 1024;
        $i++;
    }
    return $i === 0 ? $bytes . ' ' . $units[$i] : number_format($bytes, 2) . ' ' . $units[$i];
}

function ensure_upload_dirs(): void
{
    $cfg = app_config();
    $base = rtrim((string)$cfg['upload_dir'], '/\\');
    if ($base === '') return;

    if (!is_dir($base)) {
        @mkdir($base, 0775, true);
    }

    foreach (['apk', 'firmware', 'docs', 'tools', 'images', 'project-logos'] as $dir) {
        if (!is_dir($base . '/' . $dir)) {
            @mkdir($base . '/' . $dir, 0775, true);
        }
    }

    $htaccess = $base . '/.htaccess';
    if (!is_file($htaccess)) {
        @file_put_contents($htaccess, "Options -Indexes\nphp_flag engine off\n<FilesMatch \"\\.(php|phtml|phar|cgi|pl|sh)$\">\n  Require all denied\n</FilesMatch>\n");
    }
}

function storage_permission_checks(): array
{
    $cfg = app_config();
    ensure_upload_dirs();

    $paths = [
        '数据文件目录 data' => dirname(__DIR__) . '/data',
        '上传根目录 uploads' => rtrim((string)($cfg['upload_dir'] ?? dirname(__DIR__) . '/uploads'), '/\\'),
        '产品 LOGO 目录 uploads/project-logos' => rtrim((string)($cfg['upload_dir'] ?? dirname(__DIR__) . '/uploads'), '/\\') . '/project-logos',
        '站点图标目录 uploads/images' => rtrim((string)($cfg['upload_dir'] ?? dirname(__DIR__) . '/uploads'), '/\\') . '/images',
        '下载文件目录 uploads/apk' => rtrim((string)($cfg['upload_dir'] ?? dirname(__DIR__) . '/uploads'), '/\\') . '/apk',
        '说明书目录 uploads/docs' => rtrim((string)($cfg['upload_dir'] ?? dirname(__DIR__) . '/uploads'), '/\\') . '/docs',
        '固件目录 uploads/firmware' => rtrim((string)($cfg['upload_dir'] ?? dirname(__DIR__) . '/uploads'), '/\\') . '/firmware',
        '项目资源目录 download/projects' => dirname(__DIR__) . '/download/projects',
    ];

    $rows = [];
    foreach ($paths as $label => $path) {
        if (!is_dir($path)) {
            @mkdir($path, 0775, true);
        }
        $exists = is_dir($path);
        $writable = $exists && is_writable($path);
        $rows[] = [
            'label' => $label,
            'path' => $path,
            'exists' => $exists,
            'writable' => $writable,
            'ok' => $exists && $writable,
        ];
    }
    return $rows;
}

function save_uploaded_file(array $file, string $category): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['', 0, ''];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('文件上传失败，错误码：' . (int)$file['error']);
    }
    if (!is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
        throw new RuntimeException('无效上传来源。');
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 200 * 1024 * 1024) {
        throw new RuntimeException('上传文件大小不合法（最大 200MB）。');
    }

    $cfg = app_config();
    ensure_upload_dirs();

    $allowed = [
        'android' => ['apk', 'zip'],
        'firmware' => ['bin', 'hex', 'zip', 'json', 'txt'],
        'docs' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip'],
        'tools' => ['zip', 'exe', 'msi', 'rar', '7z'],
        'ios' => ['html', 'txt', 'pdf'],
    ];

    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $cat = $category ?: 'tools';
    $cat = $cat === 'android' ? 'apk' : ($cat === 'firmware' ? 'firmware' : ($cat === 'docs' ? 'docs' : 'tools'));

    $categoryKey = $category ?: 'tools';
    $allow = $allowed[$categoryKey] ?? ['zip', 'pdf', 'txt'];
    if (!in_array($ext, $allow, true)) {
        throw new RuntimeException('不允许上传该文件类型：' . $ext);
    }
    if (!upload_mime_allowed((string)($file['tmp_name'] ?? ''), $ext)) {
        throw new RuntimeException('文件内容与扩展名不匹配，请检查后重试。');
    }

    $prefix = 'upload';
    $dateStr = date('Ymd');
    $targetDir = rtrim((string)$cfg['upload_dir'], '/') . '/' . $cat;
    $counter = 1;
    if (is_dir($targetDir)) {
        foreach (scandir($targetDir) as $ef) {
            if (preg_match('/^' . preg_quote($prefix, '/') . '_' . $dateStr . '_(\d{3})\.' . preg_quote($ext, '/') . '$/i', $ef, $em)) {
                $counter = max($counter, (int)$em[1] + 1);
            }
        }
    }
    $finalName = $prefix . '_' . $dateStr . '_' . str_pad((string)$counter, 3, '0', STR_PAD_LEFT) . '.' . $ext;
    if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true)) {
        throw new RuntimeException('无法创建上传目录，请检查权限：' . $targetDir);
    }

    $target = $targetDir . '/' . $finalName;
    if (!move_uploaded_file((string)$file['tmp_name'], $target)) {
        throw new RuntimeException('无法保存上传文件，请检查目录是否允许写入：' . $targetDir);
    }

    $url = rtrim((string)$cfg['upload_url'], '/') . '/' . $cat . '/' . rawurlencode($finalName);
    return [$url, $size, $finalName];
}

function upload_mime_allowed(string $tmpFile, string $ext): bool
{
    if ($tmpFile === '' || !is_file($tmpFile)) return false;
    if (!function_exists('finfo_open')) return true;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) return true;
    $mime = strtolower((string)finfo_file($finfo, $tmpFile));
    finfo_close($finfo);

    $allow = [
        'apk' => ['application/vnd.android.package-archive', 'application/zip', 'application/octet-stream'],
        'bin' => ['application/octet-stream'],
        'hex' => ['text/plain', 'application/octet-stream'],
        'zip' => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
        'rar' => ['application/vnd.rar', 'application/x-rar-compressed', 'application/octet-stream'],
        '7z' => ['application/x-7z-compressed', 'application/octet-stream'],
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xls' => ['application/vnd.ms-excel', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'txt' => ['text/plain', 'application/octet-stream'],
        'json' => ['application/json', 'text/plain', 'application/octet-stream'],
        'exe' => ['application/x-msdownload', 'application/octet-stream'],
        'msi' => ['application/x-msi', 'application/octet-stream'],
        'html' => ['text/html', 'application/xhtml+xml', 'text/plain'],
    ];

    $expected = $allow[strtolower($ext)] ?? ['application/octet-stream'];
    return in_array($mime, $expected, true);
}

function site_icon_url(string $default = '/assets/icons/favicon-64.png'): string
{
    $url = trim(setting('site_icon_url', ''));
    return $url !== '' ? $url : $default;
}

function site_icon_version(): string
{
    $v = trim(setting('site_icon_version', ''));
    return $v !== '' ? $v : '1';
}

function site_icon_url_with_version(string $default = '/assets/icons/favicon-64.png'): string
{
    $url = site_icon_url($default);
    $v = site_icon_version();
    if ($v === '') return $url;
    return $url . (str_contains($url, '?') ? '&' : '?') . 'v=' . rawurlencode($v);
}

function qr_platform_icon_url(string $platform): string
{
    // 平台标识是固定样式，不在后台维护，避免管理员误改。
    $platform = strtolower(trim($platform));
    if ($platform === 'android') return '/assets/icons/qr-android.svg';
    if ($platform === 'ios') return '/assets/icons/qr-ios.svg';
    return site_icon_url('/assets/icons/favicon-64.png');
}

function contact_email(): string
{
    $email = trim(setting('contact_email', ''));
    if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return $email;
    }
    return '';
}

function json_response($data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

apply_security_headers();



function article_slug(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\x{4e00}-\x{9fff}]+/u', '-', $text) ?: '';
    $text = trim($text, '-');
    if ($text === '' || preg_match('/[\x{4e00}-\x{9fff}]/u', $text)) {
        $text = 'article-' . date('YmdHis');
    }
    return substr($text, 0, 80);
}

function article_pick(array $row, string $fieldZh, string $fieldEn = ''): string
{
    $fieldEn = $fieldEn !== '' ? $fieldEn : $fieldZh . '_en';
    if (function_exists('sc_is_en') && sc_is_en()) {
        $v = trim((string)($row[$fieldEn] ?? ''));
        if ($v !== '') return $v;
    }
    return trim((string)($row[$fieldZh] ?? ''));
}

function article_excerpt(string $text, int $limit = 120): string
{
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
    if (function_exists('mb_strlen') && mb_strlen($text, 'UTF-8') > $limit) {
        return mb_substr($text, 0, $limit, 'UTF-8') . '…';
    }
    if (strlen($text) > $limit * 3) {
        return substr($text, 0, $limit * 3) . '…';
    }
    return $text;
}

function render_article_body(string $text): string
{
    $text = str_replace(["\r\n", "\r"], "\n", trim($text));
    if ($text === '') return '';

    $lines = explode("\n", $text);
    $html = '';
    $paragraph = [];
    $inList = false;

    $flushParagraph = static function() use (&$html, &$paragraph): void {
        if (!$paragraph) return;
        $html .= '<p>' . e(trim(implode(' ', $paragraph))) . '</p>' . "\n";
        $paragraph = [];
    };
    $closeList = static function() use (&$html, &$inList): void {
        if ($inList) {
            $html .= "</ul>\n";
            $inList = false;
        }
    };

    foreach ($lines as $line) {
        $line = rtrim($line);
        $trim = trim($line);
        if ($trim === '') {
            $flushParagraph();
            $closeList();
            continue;
        }
        if (str_starts_with($trim, '### ')) {
            $flushParagraph();
            $closeList();
            $html .= '<h3>' . e(substr($trim, 4)) . '</h3>' . "\n";
            continue;
        }
        if (str_starts_with($trim, '## ')) {
            $flushParagraph();
            $closeList();
            $html .= '<h2>' . e(substr($trim, 3)) . '</h2>' . "\n";
            continue;
        }
        if (str_starts_with($trim, '# ')) {
            $flushParagraph();
            $closeList();
            $html .= '<h2>' . e(substr($trim, 2)) . '</h2>' . "\n";
            continue;
        }
        if (preg_match('/^[-*]\s+(.+)$/u', $trim, $m)) {
            $flushParagraph();
            if (!$inList) {
                $html .= "<ul>\n";
                $inList = true;
            }
            $html .= '<li>' . e($m[1]) . '</li>' . "\n";
            continue;
        }
        $paragraph[] = $trim;
    }
    $flushParagraph();
    $closeList();
    return $html;
}
