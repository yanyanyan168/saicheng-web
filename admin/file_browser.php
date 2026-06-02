<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/project_lib.php';

$page_title = '后台目录浏览';

function admin_file_browser_normalize_path(string $path): string
{
    $path = trim(rawurldecode($path));
    $path = str_replace('\\', '/', $path);
    $path = preg_replace('#/+#', '/', $path);
    if ($path === '') return '/download/projects';
    if ($path[0] !== '/') $path = '/' . $path;
    $parts = [];
    foreach (explode('/', $path) as $part) {
        if ($part === '' || $part === '.') continue;
        if ($part === '..') {
            array_pop($parts);
            continue;
        }
        $parts[] = $part;
    }
    return '/' . implode('/', $parts);
}

function admin_file_browser_format_size(int $bytes): string
{
    if ($bytes >= 1024 * 1024 * 1024) return round($bytes / 1024 / 1024 / 1024, 2) . ' GB';
    if ($bytes >= 1024 * 1024) return round($bytes / 1024 / 1024, 2) . ' MB';
    if ($bytes >= 1024) return round($bytes / 1024, 2) . ' KB';
    return $bytes . ' B';
}

function admin_file_browser_share_path(string $urlPath): string
{
    $host = (string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
    $host = preg_replace('/:\\d+$/', '', $host) ?: '';
    $docRoot = (string)($_SERVER['DOCUMENT_ROOT'] ?? '');
    if ($docRoot === '' && function_exists('doc_root_path')) {
        $docRoot = (string)doc_root_path();
    }
    $shareName = basename(rtrim(str_replace('\\', '/', $docRoot), '/')) ?: 'web';
    if ($host === '') return '';
    return '\\\\' . $host . '\\' . $shareName . str_replace('/', '\\', $urlPath);
}

$path = admin_file_browser_normalize_path((string)($_GET['path'] ?? '/download/projects'));

// 安全限制：只允许浏览下载资源目录，避免误浏览 admin、data、includes 等敏感目录。
$allowedRoots = ['/download/projects', '/uploads'];
$allowed = false;
foreach ($allowedRoots as $root) {
    if ($path === $root || str_starts_with($path, $root . '/')) {
        $allowed = true;
        break;
    }
}
if (!$allowed) {
    $path = '/download/projects';
    flash_set('只能浏览下载资源目录。', 'err');
}

$docRoot = doc_root_path();
$diskPath = $docRoot . $path;
$realDocRoot = realpath($docRoot) ?: $docRoot;
$realDiskPath = realpath($diskPath);
$exists = is_string($realDiskPath) && is_dir($realDiskPath) && str_starts_with(str_replace('\\', '/', $realDiskPath), str_replace('\\', '/', $realDocRoot));

$items = [];
if ($exists) {
    foreach (scandir($realDiskPath) ?: [] as $name) {
        if ($name === '.' || $name === '..') continue;
        $full = $realDiskPath . DIRECTORY_SEPARATOR . $name;
        $isDir = is_dir($full);
        $childPath = rtrim($path, '/') . '/' . $name;
        $items[] = [
            'name' => $name,
            'is_dir' => $isDir,
            'url_path' => $childPath,
            'size' => $isDir ? '' : admin_file_browser_format_size((int)(@filesize($full) ?: 0)),
            'mtime' => @filemtime($full) ?: 0,
        ];
    }
    usort($items, function ($a, $b) {
        if ($a['is_dir'] !== $b['is_dir']) return $a['is_dir'] ? -1 : 1;
        return strnatcasecmp($a['name'], $b['name']);
    });
}

$parentPath = dirname($path);
if ($parentPath === '.' || $parentPath === '/' || !str_starts_with($parentPath, '/download/projects')) {
    $parentPath = '';
}
$sharePath = admin_file_browser_share_path($path);

require __DIR__ . '/../includes/admin_header.php';
?>
<div class="actions" style="justify-content:space-between">
  <h1>后台目录浏览</h1>
  <a class="btn secondary" href="/admin/downloads.php">返回下载资源</a>
</div>
<p class="page-subtitle">这里直接在后台查看服务器下载目录，不再依赖浏览器打开 file://。</p>

<style>
.file-browser-toolbar {
  display: flex;
  gap: 10px;
  align-items: center;
  flex-wrap: wrap;
  margin-top: 10px;
}
.file-browser-path {
  display: block;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 10px 12px;
  color: #475569;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.file-browser-list {
  display: grid;
  gap: 10px;
}
.file-browser-row {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 120px 160px auto;
  gap: 12px;
  align-items: center;
  border: 1px solid #e5edf7;
  border-radius: 16px;
  background: #fff;
  padding: 12px 14px;
}
.file-browser-name {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-weight: 800;
  color: #0f172a;
}
.file-browser-name small {
  color: #64748b;
  font-weight: 700;
  margin-right: 8px;
}
.file-browser-muted {
  color: #64748b;
  font-size: 13px;
}
.file-browser-actions {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  justify-content: flex-end;
}
.file-browser-empty {
  color: #64748b;
  text-align: center;
  padding: 26px 12px;
}
@media (max-width: 760px) {
  .file-browser-row {
    grid-template-columns: 1fr;
  }
  .file-browser-actions {
    justify-content: flex-start;
  }
}
</style>

<section class="card">
  <?php if ($sharePath !== ''): ?>
    <div class="file-browser-muted">Windows 共享路径</div>
    <code class="file-browser-path"><?=e($sharePath)?></code>
  <?php endif; ?>
  <div class="file-browser-toolbar">
    <?php if ($parentPath !== ''): ?>
      <a class="btn secondary" href="/admin/file_browser.php?path=<?=e(rawurlencode($parentPath))?>">返回上级</a>
    <?php endif; ?>
    <?php if ($sharePath !== ''): ?>
      <button class="copy-link-btn" type="button" data-copy="<?=e($sharePath)?>">复制共享路径</button>
    <?php endif; ?>
  </div>
</section>

<?php if (!$exists): ?>
<section class="card">
  <div class="file-browser-empty">目录不存在，或 Web 服务账号没有权限读取。</div>
</section>
<?php else: ?>
<section class="card">
  <?php if (empty($items)): ?>
    <div class="file-browser-empty">当前目录为空。</div>
  <?php else: ?>
    <div class="file-browser-list">
      <?php foreach ($items as $item): ?>
        <div class="file-browser-row">
          <div class="file-browser-name">
            <small><?= $item['is_dir'] ? '📁' : '📄' ?></small><?=e((string)$item['name'])?>
          </div>
          <div class="file-browser-muted"><?= $item['is_dir'] ? '文件夹' : e((string)$item['size']) ?></div>
          <div class="file-browser-muted"><?= $item['mtime'] ? e(date('Y-m-d H:i', (int)$item['mtime'])) : '-' ?></div>
          <div class="file-browser-actions">
            <?php if ($item['is_dir']): ?>
              <a class="btn secondary" href="/admin/file_browser.php?path=<?=e(rawurlencode((string)$item['url_path']))?>">进入</a>
            <?php else: ?>
              <a class="btn secondary" href="<?=e((string)$item['url_path'])?>" target="_blank">下载/预览</a>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<?php endif; ?>

<script>
(function(){
  function showButtonText(btn, text) {
    var old = btn.getAttribute('data-old-text') || btn.textContent;
    btn.setAttribute('data-old-text', old);
    btn.textContent = text;
    window.setTimeout(function(){ btn.textContent = old; }, 1600);
  }
  function fallbackCopy(text, btn) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', 'readonly');
    ta.style.position = 'fixed';
    ta.style.left = '-9999px';
    document.body.appendChild(ta);
    ta.select();
    var ok = false;
    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
    document.body.removeChild(ta);
    if (ok) showButtonText(btn, '已复制');
    else window.prompt('自动复制失败，请手动复制：', text);
  }
  function copyText(text, btn) {
    if (!text) return;
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(function(){ showButtonText(btn, '已复制'); }).catch(function(){ fallbackCopy(text, btn); });
    } else {
      fallbackCopy(text, btn);
    }
  }
  document.querySelectorAll('[data-copy]').forEach(function(btn){
    btn.addEventListener('click', function(){ copyText(btn.getAttribute('data-copy') || '', btn); });
  });
})();
</script>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
