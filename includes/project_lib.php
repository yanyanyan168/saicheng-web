<?php
declare(strict_types=1);

function project_safe_ident(string $name): string
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
        throw new RuntimeException('Invalid table or column name: ' . $name);
    }
    return $name;
}

function project_short_text(string $text, int $len = 2): string
{
    $text = trim($text);
    if ($text === '') return '';
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $len, 'UTF-8');
    }
    return substr($text, 0, $len);
}


/*
 * 项目资源中心辅助函数。
 * 本文件只负责项目、上传目录和资源分类相关逻辑。
 */

function project_table_exists(): bool
{
    try {
        $row = db_fetch_one("SHOW TABLES LIKE 'projects'");
        return (bool)$row;
    } catch (Throwable $e) {
        return false;
    }
}

function project_column_exists(string $table, string $column): bool
{
    try {
        $table = project_safe_ident($table);
        $column = project_safe_ident($column);

        /*
         * 不使用 LIKE ? 占位符，兼容部分 MariaDB + PDO native prepare 环境。
         */
        $rows = db_fetch_all("SHOW COLUMNS FROM `$table` LIKE " . db()->quote($column));
        return count($rows) > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function project_schema_ready(): bool
{
    return project_table_exists()
        && project_column_exists('download_items', 'project_code')
        && project_column_exists('firmware_versions', 'project_code');
}

function project_code_clean(string $code): string
{
    $code = trim($code);
    $code = preg_replace('/[^A-Za-z0-9_-]+/', '-', $code);
    $code = trim((string)$code, '-_');
    return $code === '' ? 'Common' : $code;
}

function project_infer_from_url(string $url): string
{
    $path = (string)(parse_url($url, PHP_URL_PATH) ?: $url);
    if (preg_match('#/download/projects/([^/]+)/#i', $path, $m)) {
        return project_code_clean(rawurldecode($m[1]));
    }
    if (preg_match('#/(M[0-9A-Za-z_-]+)/#', $path, $m)) {
        return project_code_clean($m[1]);
    }
    return 'Common';
}

function project_display_name(string $code): string
{
    if (project_schema_ready()) {
        $row = db_fetch_one('SELECT project_name FROM projects WHERE project_code=?', [$code]);
        if ($row && trim((string)$row['project_name']) !== '') {
            return (string)$row['project_name'];
        }
    }

    $isEn = function_exists('sc_is_en') && sc_is_en();
    if ($code === 'Common') {
        return $isEn ? 'Common Resources' : '通用资源';
    }
    return $isEn ? ($code . ' Project') : ($code . ' 项目');
}

function project_icon_text(string $code): string
{
    if (project_schema_ready()) {
        $row = db_fetch_one('SELECT icon_text FROM projects WHERE project_code=?', [$code]);
        if ($row && trim((string)$row['icon_text']) !== '') {
            return project_short_text((string)$row['icon_text'], 2);
        }
    }
    return project_short_text($code, 2);
}

function project_logo_url(string $code): string
{
    $code = project_code_clean($code);
    if ($code === '') return '';

    if (project_schema_ready() && project_column_exists('projects', 'logo_url')) {
        $row = db_fetch_one('SELECT logo_url FROM projects WHERE project_code=?', [$code]);
        $url = trim((string)($row['logo_url'] ?? ''));
        if ($url !== '') return $url;
    }

    return '';
}

function project_resource_code(array $row, string $kind = 'download'): string
{
    if (isset($row['project_code']) && trim((string)$row['project_code']) !== '') {
        return project_code_clean((string)$row['project_code']);
    }

    if ($kind === 'firmware') {
        if (!empty($row['device'])) return project_code_clean((string)$row['device']);
    } else {
        if (!empty($row['product'])) return project_code_clean((string)$row['product']);
    }

    if (!empty($row['file_url'])) return project_infer_from_url((string)$row['file_url']);
    return 'Common';
}

function project_list(bool $enabledOnly = true): array
{
    if (project_schema_ready()) {
        $sql = 'SELECT * FROM projects';
        if ($enabledOnly) $sql .= ' WHERE is_enabled=1';
        $sql .= ' ORDER BY sort_order DESC, id ASC';
        return db_fetch_all($sql);
    }

    $map = [];
    try {
        foreach (db_fetch_all("SELECT product, file_url FROM download_items WHERE is_enabled=1") as $r) {
            $code = trim((string)($r['product'] ?? ''));
            if ($code === '') $code = project_infer_from_url((string)($r['file_url'] ?? ''));
            $code = project_code_clean($code);
            $map[$code] = ['project_code'=>$code,'project_name'=>project_display_name($code),'description'=>'','icon_text'=>project_short_text($code, 2),'logo_url'=>'','sort_order'=>0,'is_enabled'=>1];
        }
        foreach (db_fetch_all("SELECT device, file_url FROM firmware_versions WHERE is_enabled=1") as $r) {
            $code = trim((string)($r['device'] ?? ''));
            if ($code === '') $code = project_infer_from_url((string)($r['file_url'] ?? ''));
            $code = project_code_clean($code);
            $map[$code] = ['project_code'=>$code,'project_name'=>project_display_name($code),'description'=>'','icon_text'=>project_short_text($code, 2),'logo_url'=>'','sort_order'=>0,'is_enabled'=>1];
        }
    } catch (Throwable $e) {
    }

    if (!$map) {
        $map['M80'] = ['project_code'=>'M80','project_name'=>'M80 Project','description'=>'M80 related resources','icon_text'=>'M80','logo_url'=>'','sort_order'=>10,'is_enabled'=>1];
        $map['Common'] = ['project_code'=>'Common','project_name'=>'Common Resources','description'=>'Shared docs and tools','icon_text'=>'CM','logo_url'=>'','sort_order'=>0,'is_enabled'=>1];
    }

    return array_values($map);
}

function project_options(): array
{
    $rows = project_list(true);
    $opts = [];
    foreach ($rows as $r) {
        $opts[(string)$r['project_code']] = (string)($r['project_name'] ?: $r['project_code']);
    }
    if (!$opts) $opts['Common'] = 'Common Resources';
    return $opts;
}

function project_stats(string $code): array
{
    $downloads = 0;
    $firmwares = 0;
    $latest = '';

    if (project_schema_ready()) {
        $downloads = (int)(db_fetch_one('SELECT COUNT(*) c FROM download_items WHERE is_enabled=1 AND project_code=?', [$code])['c'] ?? 0);
        $firmwares = (int)(db_fetch_one('SELECT COUNT(*) c FROM firmware_versions WHERE is_enabled=1 AND project_code=?', [$code])['c'] ?? 0);
        $row = db_fetch_one('SELECT version FROM firmware_versions WHERE is_enabled=1 AND project_code=? ORDER BY is_latest DESC, id DESC LIMIT 1', [$code]);
        $latest = $row['version'] ?? '';
    } else {
        $downloads = (int)(db_fetch_one('SELECT COUNT(*) c FROM download_items WHERE is_enabled=1 AND product=?', [$code])['c'] ?? 0);
        $firmwares = (int)(db_fetch_one('SELECT COUNT(*) c FROM firmware_versions WHERE is_enabled=1 AND device=?', [$code])['c'] ?? 0);
        $row = db_fetch_one('SELECT version FROM firmware_versions WHERE is_enabled=1 AND device=? ORDER BY is_latest DESC, id DESC LIMIT 1', [$code]);
        $latest = $row['version'] ?? '';
    }

    return ['downloads'=>$downloads, 'firmwares'=>$firmwares, 'latest'=>$latest];
}

function project_ensure_dirs(string $code): void
{
    $code = project_code_clean($code);
    $base = dirname(__DIR__) . '/download/projects/' . $code;
    $dirs = ['android/latest', 'ios/latest', 'firmware/latest', 'docs', 'tools', 'ipk'];
    if (!is_dir($base) && !@mkdir($base, 0775, true)) {
        throw new RuntimeException('无法创建项目资源根目录，请检查目录是否允许写入：' . $base);
    }
    project_write_guard_htaccess($base);
    foreach ($dirs as $d) {
        $dir = $base . '/' . $d;
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            throw new RuntimeException('无法创建项目资源目录，请检查目录是否允许写入：' . $dir);
        }
        project_write_guard_htaccess($dir);
        $keep = $dir . '/.keep';
        if (!file_exists($keep)) @file_put_contents($keep, '');
    }
}

function project_write_guard_htaccess(string $dir): void
{
    if (!is_dir($dir)) return;
    $ruleFile = rtrim($dir, '/\\') . '/.htaccess';
    if (is_file($ruleFile)) return;
    $rules = <<<HTACCESS
Options -Indexes
<FilesMatch "(?i)\\.(php|phtml|php3|php4|php5|phar|cgi|pl|asp|aspx|jsp|sh|bat|cmd)$">
  Require all denied
</FilesMatch>
HTACCESS;
    @file_put_contents($ruleFile, $rules . PHP_EOL);
}

function project_category_dir(string $category): string
{
    $category = strtolower(trim($category));
    return match($category) {
        'android' => 'android/latest',
        'firmware' => 'firmware/latest',
        'docs', 'doc' => 'docs',
        'tools', 'tool' => 'tools',
        'ios' => 'ios/latest',
        default => 'tools',
    };
}

function project_allowed_upload_exts(string $category): array
{
    $category = strtolower(trim($category));
    return match($category) {
        'android' => ['apk'],
        'ios' => ['ipa','plist','mobileconfig','pdf','html','htm'],
        'firmware' => ['bin','hex','ipk','zip','rar','7z','json'],
        'docs' => ['pdf','doc','docx','xls','xlsx','txt','md','zip'],
        'tools' => ['zip','rar','7z','exe','msi','ipk','pdf','txt'],
        default => ['apk','ipk','bin','hex','zip','rar','7z','pdf','doc','docx','xls','xlsx','txt','md','exe','msi','json'],
    };
}

function project_save_uploaded_file(array $file, string $projectCode, string $category): array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return ['', 0, ''];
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

    $projectCode = project_code_clean($projectCode);
    project_ensure_dirs($projectCode);

    $ext = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
    $allow = project_allowed_upload_exts($category);
    if (!in_array($ext, $allow, true)) {
        throw new RuntimeException('当前分类不允许上传该文件类型：' . $ext);
    }
    if (!project_upload_mime_allowed((string)($file['tmp_name'] ?? ''), $ext)) {
        throw new RuntimeException('文件内容与扩展名不匹配，请检查后重试。');
    }

    $rawBase = preg_replace('/[^a-zA-Z0-9._-]+/', '_', pathinfo((string)($file['name'] ?? ''), PATHINFO_FILENAME));
    $rawBase = trim($rawBase, '_');
    $prefix = $projectCode !== '' ? $projectCode : '';
    if ($prefix === '' && $rawBase !== '') {
        $prefix = substr($rawBase, 0, 20);
        $prefix = trim($prefix, '_');
    }
    if ($prefix === '') $prefix = 'upload';
    $dateStr = date('Ymd');
    $relDir = project_category_dir($category);
    $targetDir = dirname(__DIR__) . '/download/projects/' . $projectCode . '/' . $relDir;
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
        throw new RuntimeException('无法创建项目上传目录，请检查目录是否允许写入：' . $targetDir);
    }
    project_write_guard_htaccess($targetDir);

    $target = $targetDir . '/' . $finalName;
    if (!move_uploaded_file((string)$file['tmp_name'], $target)) {
        throw new RuntimeException('无法保存上传文件，请检查目录是否允许写入：' . $targetDir);
    }

    $url = '/download/projects/' . rawurlencode($projectCode) . '/' . $relDir . '/' . rawurlencode($finalName);
    return [$url, $size, $finalName];
}

function project_upload_mime_allowed(string $tmpFile, string $ext): bool
{
    if ($tmpFile === '' || !is_file($tmpFile)) return false;
    if (strtolower($ext) === 'ipa') return true;
    if (!function_exists('finfo_open')) return true;

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    if ($finfo === false) return true;
    $mime = strtolower((string)finfo_file($finfo, $tmpFile));
    finfo_close($finfo);

    $allow = [
        'apk' => ['application/vnd.android.package-archive', 'application/zip', 'application/octet-stream'],
        'bin' => ['application/octet-stream'],
        'hex' => ['text/plain', 'application/octet-stream'],
        'ipk' => ['application/octet-stream', 'application/x-ipkg'],
        'zip' => ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'],
        'rar' => ['application/vnd.rar', 'application/x-rar-compressed', 'application/octet-stream'],
        '7z' => ['application/x-7z-compressed', 'application/octet-stream'],
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/octet-stream'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/octet-stream'],
        'xls' => ['application/vnd.ms-excel', 'application/octet-stream'],
        'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'],
        'txt' => ['text/plain', 'application/octet-stream'],
        'md' => ['text/plain', 'text/markdown', 'application/octet-stream'],
        'json' => ['application/json', 'text/plain', 'application/octet-stream'],
        'exe' => ['application/x-msdownload', 'application/octet-stream'],
        'msi' => ['application/x-msi', 'application/octet-stream'],
        'ipa' => ['application/octet-stream', 'application/zip', 'application/x-zip-compressed', 'application/vnd.iphone', 'application/x-itunes-ipa'],
        'plist' => ['application/xml', 'text/xml', 'text/plain'],
        'mobileconfig' => ['application/x-apple-aspen-config', 'application/octet-stream', 'application/xml', 'text/xml'],
        'html' => ['text/html', 'application/xhtml+xml', 'text/plain'],
        'htm' => ['text/html', 'application/xhtml+xml', 'text/plain'],
    ];

    $expected = $allow[strtolower($ext)] ?? ['application/octet-stream'];
    return in_array($mime, $expected, true);
}

function allowed_exts_for_resource(string $category = '', string $url = ''): array
{
    $category = strtolower(trim($category));
    $urlLower = strtolower($url);

    if ($category === 'android' || str_contains($urlLower, '/android/') || str_contains($urlLower, '/apk/')) return ['apk'];
    if ($category === 'ios' || str_contains($urlLower, '/ios/') || str_contains($urlLower, '/apple/')) return ['ipa','plist','mobileconfig','pdf','html','htm'];
    if ($category === 'firmware' || $category === '固件' || $category === '鍥轰欢' || str_contains($urlLower, '/firmware/') || str_contains($urlLower, '/fw/') || str_contains($urlLower, '/ota/') || str_contains($urlLower, '/ipk/')) return ['bin','hex','ipk','zip','rar','7z','json'];
    if ($category === 'docs' || $category === 'doc' || $category === '文档' || $category === '鏂囨。' || str_contains($urlLower, '/docs/') || str_contains($urlLower, '/doc/') || str_contains($urlLower, '/manual/') || str_contains($urlLower, '/pdf/')) return ['pdf','doc','docx','xls','xlsx','txt','md'];
    if ($category === 'tools' || $category === 'tool' || $category === '工具' || $category === '宸ュ叿' || str_contains($urlLower, '/tools/') || str_contains($urlLower, '/tool/') || str_contains($urlLower, '/driver/') || str_contains($urlLower, '/drivers/')) return ['zip','rar','7z','exe','msi','ipk','pdf','txt'];

    return ['apk','ipa','plist','mobileconfig','bin','hex','ipk','zip','rar','7z','pdf','doc','docx','xls','xlsx','txt','md','exe','msi','json'];
}

function doc_root_path(): string
{
    $root = $_SERVER['DOCUMENT_ROOT'] ?? dirname(__DIR__);
    return rtrim(str_replace('\\', '/', $root), '/');
}

function url_path_join(string $dir, string $file): string
{
    return rtrim($dir, '/') . '/' . rawurlencode($file);
}

function scan_latest_file(string $urlDir, string $category): ?array
{
    $root = doc_root_path();
    $diskDir = $root . $urlDir;
    if (!is_dir($diskDir)) return null;

    $allowed = allowed_exts_for_resource($category, $urlDir);
    $candidates = [];
    foreach (scandir($diskDir) ?: [] as $name) {
        if ($name === '.' || $name === '..' || $name === '.keep') continue;
        $full = $diskDir . '/' . $name;
        if (!is_file($full)) continue;
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true)) continue;
        $candidates[] = ['name'=>$name, 'mtime'=>@filemtime($full) ?: 0];
    }
    if (!$candidates) return null;
    usort($candidates, fn($a,$b) => $b['mtime'] <=> $a['mtime']);
    return $candidates[0];
}

function resolve_resource_url($url, string $category = '', string $projectCode = ''): array
{
    $url = trim((string)$url);
    if ($url === '') return ['available'=>false,'url'=>'','auto'=>false,'filename'=>''];

    if (preg_match('#^https?://#i', $url)) {
        return ['available'=>true,'url'=>$url,'auto'=>false,'filename'=>basename(parse_url($url, PHP_URL_PATH) ?: $url)];
    }

    $path = parse_url($url, PHP_URL_PATH);
    if (!is_string($path) || $path === '' || $path[0] !== '/') {
        return ['available'=>false,'url'=>$url,'auto'=>false,'filename'=>''];
    }

    $root = doc_root_path();
    $fullPath = $root . $path;
    if (is_file($fullPath)) return ['available'=>true,'url'=>$path,'auto'=>false,'filename'=>basename($path)];

    $urlDir = rtrim(str_replace('\\','/', dirname($path)), '/');
    if ($urlDir === '' || $urlDir === '.') $urlDir = '/';

    $best = scan_latest_file($urlDir, $category);
    if ($best) return ['available'=>true,'url'=>url_path_join($urlDir, $best['name']),'auto'=>true,'filename'=>$best['name']];

    if ($projectCode !== '') {
        $projectCode = project_code_clean($projectCode);
        $kind = project_category_dir($category);
        $fallbackDirs = [
            '/download/projects/' . $projectCode . '/' . $kind,
            '/download/projects/' . $projectCode . '/' . trim(strtolower($category), '/'),
        ];
        foreach (array_unique($fallbackDirs) as $dir) {
            $best = scan_latest_file($dir, $category);
            if ($best) return ['available'=>true,'url'=>url_path_join($dir, $best['name']),'auto'=>true,'filename'=>$best['name']];
        }
    }

    return ['available'=>false,'url'=>$path,'auto'=>false,'filename'=>''];
}


function project_local_file_size(string $url, string $category = '', string $projectCode = ''): int
{
    $url = trim($url);
    if ($url === '' || preg_match('#^https?://#i', $url)) {
        return 0;
    }

    $resolved = resolve_resource_url($url, $category, $projectCode);
    if (empty($resolved['available'])) {
        return 0;
    }

    $path = parse_url((string)($resolved['url'] ?? ''), PHP_URL_PATH);
    if (!is_string($path) || $path === '' || $path[0] !== '/') {
        return 0;
    }

    $fullPath = doc_root_path() . $path;
    if (!is_file($fullPath)) {
        return 0;
    }

    $bytes = @filesize($fullPath);
    return $bytes === false ? 0 : (int)$bytes;
}

function project_display_file_size($storedSize, string $url, string $category = '', string $projectCode = ''): string
{
    $stored = trim((string)$storedSize);
    if ($stored !== '' && $stored !== '-' && strcasecmp($stored, 'n/a') !== 0) {
        if (ctype_digit($stored)) {
            return format_size((int)$stored);
        }
        return $stored;
    }

    $bytes = project_local_file_size($url, $category, $projectCode);
    return $bytes > 0 ? format_size($bytes) : '';
}

function qr_logo_candidates(): array
{
    return [
        'qrcode-logo.png',
        'qrcode_logo.png',
        'qr-logo.png',
        'qr_logo.png',
        'logo.png',
        'icon.png',
        'qrcode-logo.jpg',
        'qr-logo.jpg',
        'logo.jpg',
        'icon.jpg',
        'qrcode-logo.jpeg',
        'qr-logo.jpeg',
        'logo.jpeg',
        'icon.jpeg',
        'qrcode-logo.webp',
        'qr-logo.webp',
        'logo.webp',
        'icon.webp',
        'qrcode-logo.svg',
        'qr-logo.svg',
        'logo.svg',
        'icon.svg',
    ];
}

function find_qr_logo_in_dir(string $urlDir): string
{
    $urlDir = '/' . trim($urlDir, '/');
    if ($urlDir === '//') $urlDir = '/';

    $diskDir = doc_root_path() . $urlDir;
    if (!is_dir($diskDir)) return '';

    $names = scandir($diskDir) ?: [];
    if (!$names) return '';

    $map = [];
    foreach ($names as $name) {
        if ($name === '.' || $name === '..') continue;
        $full = $diskDir . '/' . $name;
        if (!is_file($full)) continue;
        $map[strtolower($name)] = $name;
    }

    foreach (qr_logo_candidates() as $candidate) {
        $k = strtolower($candidate);
        if (isset($map[$k])) {
            return url_path_join($urlDir, $map[$k]);
        }
    }

    return '';
}

function resolve_qr_logo_url($url, string $category = '', string $projectCode = ''): string
{
    $default = '/assets/icons/favicon-64.png';
    $url = trim((string)$url);
    $dirs = [];

    // APP 二维码中间优先显示“项目管理”里上传的产品 LOGO。
    if ($projectCode !== '') {
        $projectLogo = project_logo_url($projectCode);
        if ($projectLogo !== '') return $projectLogo;
    }

    if ($url !== '' && !preg_match('#^https?://#i', $url)) {
        $path = parse_url($url, PHP_URL_PATH);
        if (is_string($path) && $path !== '' && $path[0] === '/') {
            $dirs[] = dirname($path);
        }
    }

    if ($projectCode !== '') {
        $projectCode = project_code_clean($projectCode);
        $dirs[] = '/download/projects/' . $projectCode . '/' . project_category_dir($category);
        if ($category !== '') {
            $dirs[] = '/download/projects/' . $projectCode . '/' . trim(strtolower($category), '/');
        }
    }

    $seen = [];
    foreach ($dirs as $dir) {
        $norm = '/' . trim(str_replace('\\', '/', (string)$dir), '/');
        if ($norm === '//' || isset($seen[$norm])) continue;
        $seen[$norm] = true;
        $logo = find_qr_logo_in_dir($norm);
        if ($logo !== '') return $logo;
    }

    return $default;
}

function resolve_ios_manifest_url($url, string $projectCode = ''): string
{
    $url = trim((string)$url);
    if ($url === '') return '';

    $dirs = [];
    $path = parse_url($url, PHP_URL_PATH);
    if (is_string($path) && $path !== '' && $path[0] === '/') {
        $dirs[] = dirname($path);
    }

    if ($projectCode !== '') {
        $projectCode = project_code_clean($projectCode);
        $dirs[] = '/download/projects/' . $projectCode . '/ios/latest';
        $dirs[] = '/download/projects/' . $projectCode . '/ios';
    }

    $seen = [];
    foreach ($dirs as $dir) {
        $urlDir = '/' . trim(str_replace('\\', '/', (string)$dir), '/');
        if ($urlDir === '//' || isset($seen[$urlDir])) continue;
        $seen[$urlDir] = true;

        $best = scan_latest_file($urlDir, 'ios');
        if ($best && strtolower(pathinfo((string)$best['name'], PATHINFO_EXTENSION)) === 'plist') {
            return url_path_join($urlDir, (string)$best['name']);
        }

        $diskDir = doc_root_path() . $urlDir;
        if (!is_dir($diskDir)) continue;
        $candidates = [];
        foreach (scandir($diskDir) ?: [] as $name) {
            if ($name === '.' || $name === '..' || $name === '.keep') continue;
            $full = $diskDir . '/' . $name;
            if (!is_file($full)) continue;
            if (strtolower(pathinfo($name, PATHINFO_EXTENSION)) !== 'plist') continue;
            $candidates[] = ['name' => $name, 'mtime' => @filemtime($full) ?: 0];
        }
        if ($candidates) {
            usort($candidates, fn($a, $b) => $b['mtime'] <=> $a['mtime']);
            return url_path_join($urlDir, (string)$candidates[0]['name']);
        }
    }

    return '';
}

function build_itms_services_url(string $manifestAbsUrl): string
{
    $manifestAbsUrl = trim($manifestAbsUrl);
    if ($manifestAbsUrl === '' || !preg_match('#^https?://#i', $manifestAbsUrl)) return '';
    return 'itms-services://?action=download-manifest&url=' . rawurlencode($manifestAbsUrl);
}

function resource_button($url, string $text = 'Download / View', string $category = '', string $projectCode = ''): string
{
    $res = resolve_resource_url($url, $category, $projectCode);
    if ($res['available']) return '<a class="btn-primary" href="' . e($res['url']) . '">' . e($text) . '</a>';
    return '<span class="btn-disabled" title="File is not uploaded yet">File Not Uploaded</span>';
}

function resource_note($url, string $category = '', string $projectCode = ''): string
{
    $res = resolve_resource_url($url, $category, $projectCode);
    if (!$res['available']) return '<div class="resource-missing-note">Local file missing</div>';
    if ($res['auto']) return '<div class="resource-auto-note">Auto: ' . e($res['filename']) . '</div>';
    return '';
}


