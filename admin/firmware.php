<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/project_lib.php';

if (!project_schema_ready()) {
    $page_title = '固件管理';
    require __DIR__ . '/../includes/admin_header.php';
    ?>
    <h1>固件管理</h1>
    <section class="card">
      <p class="help">项目资料还没有准备好。请先点下面按钮，系统会自动准备，不会删除已有资料。</p>
      <a class="btn green" href="/admin/project_setup.php">一键准备</a>
      <a class="btn secondary" href="/admin/">返回后台</a>
    </section>
    <?php
    require __DIR__ . '/../includes/admin_footer.php';
    exit;
}

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$projectFilter = trim($_GET['project'] ?? '');
$flowMode = (($_GET['flow'] ?? $_POST['flow'] ?? '') === '1');
$flowStep = trim((string)($_GET['step'] ?? $_POST['step'] ?? ''));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $op = $_POST['op'] ?? '';

    if ($op === 'delete') {
        db_exec('DELETE FROM firmware_versions WHERE id=?', [(int)$_POST['id']]);
        flash_set('已删除固件版本。');
        $ret = '/admin/firmware.php';
        if ($projectFilter !== '') $ret .= '?project=' . rawurlencode($projectFilter);
        redirect($ret);
    }

    $projectCode = project_code_clean($_POST['project_code'] ?? 'Common');
    $device = trim($_POST['device'] ?? '');
    if ($device === '') $device = $projectCode;
    $product = trim($_POST['product_name'] ?? '');
    if ($product === '') $product = project_display_name($projectCode);
    $version = trim($_POST['version'] ?? '');
    $fileUrl = trim($_POST['file_url'] ?? '');
    $sha = trim($_POST['sha256'] ?? '');
    $size = (int)($_POST['file_size'] ?? 0);
    $note = trim($_POST['release_note'] ?? '');
    $latest = isset($_POST['is_latest']) ? 1 : 0;
    $force = isset($_POST['force_update']) ? 1 : 0;
    $enabled = isset($_POST['is_enabled']) ? 1 : 0;

    try {
        if (!empty($_FILES['upload_file']['name'])) {
            [$url, $bytes, $filename] = project_save_uploaded_file($_FILES['upload_file'], $projectCode, 'firmware');
            $fileUrl = $url;
            if ($size <= 0) $size = $bytes;
        }

        if ($fileUrl === '') {
            $fileUrl = '/download/projects/' . rawurlencode($projectCode) . '/firmware/latest/' . rawurlencode($projectCode . '.bin');
        }

        if ($size <= 0) {
            $autoBytes = project_local_file_size($fileUrl, 'firmware', $projectCode);
            if ($autoBytes > 0) {
                $size = $autoBytes;
            }
        }

        if ($device === '' || $version === '') throw new RuntimeException('设备型号和版本必填。');

        if ($latest) db_exec('UPDATE firmware_versions SET is_latest=0 WHERE project_code=?', [$projectCode]);

        if ($op === 'save_new') {
            db_exec("INSERT INTO firmware_versions(device,project_code,product_name,version,file_url,sha256,file_size,release_note,is_latest,force_update,is_enabled) VALUES(?,?,?,?,?,?,?,?,?,?,?)",
                [$device,$projectCode,$product,$version,$fileUrl,$sha,$size,$note,$latest,$force,$enabled]);
            flash_set('已新增固件版本。');
        } else {
            $id = (int)$_POST['id'];
            db_exec("UPDATE firmware_versions SET device=?,project_code=?,product_name=?,version=?,file_url=?,sha256=?,file_size=?,release_note=?,is_latest=?,force_update=?,is_enabled=? WHERE id=?",
                [$device,$projectCode,$product,$version,$fileUrl,$sha,$size,$note,$latest,$force,$enabled,$id]);
            flash_set('已保存固件版本。');
        }

        $nextUrl = '/admin/firmware.php' . ($projectCode ? '?project=' . rawurlencode($projectCode) : '');
        if ($flowMode && $op === 'save_new' && $flowStep === 'firmware') {
            flash_set('固件已保存，继续上传说明文档。');
            $nextUrl = '/admin/downloads.php?action=new&project=' . rawurlencode($projectCode) . '&category=docs&flow=1&step=docs';
        }
        redirect($nextUrl);
    } catch(Throwable $e) {
        flash_set($e->getMessage(), 'err');
        $retry = '/admin/firmware.php' . ($op==='save_new' ? '?action=new' : '?action=edit&id=' . (int)($_POST['id'] ?? 0));
        if ($flowMode && $op === 'save_new') {
            $retry .= '&flow=1';
            if ($flowStep !== '') $retry .= '&step=' . rawurlencode($flowStep);
            if ($projectCode !== '') $retry .= '&project=' . rawurlencode($projectCode);
        }
        redirect($retry);
    }
}

$page_title = '固件管理';
require __DIR__ . '/../includes/admin_header.php';
$projectOptions = project_options();

if ($action === 'new' || ($action === 'edit' && $id > 0)):
$row = ['id'=>0,'device'=>'','project_code'=>($projectFilter ?: array_key_first($projectOptions) ?: 'Common'),'product_name'=>'','version'=>'','file_url'=>'','sha256'=>'','file_size'=>0,'release_note'=>'','is_latest'=>1,'force_update'=>0,'is_enabled'=>1];
if ($action === 'edit') {
    $row = db_fetch_one('SELECT * FROM firmware_versions WHERE id=?', [$id]) ?: $row;
    if (empty($row['project_code'])) $row['project_code'] = $row['device'] ?: 'Common';
}

$skipUrl = '';
$flowTitle = '';
if ($flowMode && $action === 'new' && $flowStep === 'firmware') {
    $flowTitle = '第 2 步（共 3 步）：上传固件';
    $skipUrl = '/admin/downloads.php?action=new&project=' . rawurlencode((string)$row['project_code']) . '&category=docs&flow=1&step=docs';
}
?>
<h1><?= $action==='new'?'新增固件版本':'编辑固件版本' ?></h1>
<p class="page-subtitle">给设备升级用的文件在这里发布；普通人员只需要选文件、填版本、保存。</p>
<?php if ($flowTitle !== ''): ?>
<section class="guide">
  <h3><?=e($flowTitle)?></h3>
  <span class="tip">点击“保存并发布”进入下一步；如本步不需要可点“跳过”。</span>
</section>
<?php endif; ?>
<section class="simple-steps">
  <div class="simple-step">1. 选择项目<small>确认是哪个产品</small></div>
  <div class="simple-step">2. 上传固件<small>选择 BIN/HEX/ZIP 文件</small></div>
  <div class="simple-step">3. 保存并预览<small>确认前台能下载</small></div>
</section>
<section class="card">
<form method="post" enctype="multipart/form-data" class="form-grid">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<input type="hidden" name="op" value="<?= $action==='new'?'save_new':'save_edit' ?>">
<input type="hidden" name="id" value="<?=e((string)$row['id'])?>">
<?php if ($flowMode): ?>
<input type="hidden" name="flow" value="1">
<input type="hidden" name="step" value="<?=e($flowStep)?>">
<?php endif; ?>

<label>所属项目<select name="project_code">
<?php foreach($projectOptions as $code=>$name): ?>
<option value="<?=e($code)?>" <?= $row['project_code']===$code?'selected':'' ?>><?=e($name)?> (<?=e($code)?>)</option>
<?php endforeach; ?>
</select>
</label>

<label>设备型号<input name="device" value="<?=e((string)$row['device'])?>" placeholder="默认等于所属项目，例如：M80"><span class="field-tip">不懂就留空，系统用所属项目代替。</span></label>
<label>版本号<input name="version" value="<?=e((string)$row['version'])?>" required placeholder="例如：1.0.2"><span class="field-tip">这个必须填写。</span></label>

<label class="full">选择固件文件</label>
<div class="upload-drop full" id="firmware-drop-zone">
  <input id="firmware-upload-file" class="upload-native" type="file" name="upload_file">
  <div class="upload-drop-main">把固件拖到这里，或点击下方按钮选择文件</div>
  <div class="upload-choose-btn">选择固件文件</div>
  <div class="upload-drop-sub">常见格式：BIN、HEX、ZIP。系统会自动保存并记录大小。</div>
  <div class="upload-drop-sub">文件名可以是中文，系统会自动转成安全文件名。</div>
  <div class="upload-drop-name" id="firmware-upload-name">未选择文件</div>
</div>
<label class="full">更新说明<textarea name="release_note" placeholder="例如：优化连接稳定性，修复已知问题。"><?=e((string)$row['release_note'])?></textarea><span class="field-tip">客户可能会看到，写简单一点即可。</span></label>

<label><input type="checkbox" name="is_latest" value="1" <?= $row['is_latest']?'checked':'' ?>> 设为最新版本<span class="field-tip">一般要勾选。</span></label>
<label><input type="checkbox" name="force_update" value="1" <?= $row['force_update']?'checked':'' ?>> 强制更新<span class="field-tip">不确定就不要勾。</span></label>
<label><input type="checkbox" name="is_enabled" value="1" <?= $row['is_enabled']?'checked':'' ?>> 前台显示<span class="field-tip">取消后客户看不到。</span></label>

<details class="advanced-panel">
  <summary>高级设置（一般不用打开）</summary>
  <div class="advanced-grid">
    <label>产品名称<input name="product_name" value="<?=e((string)$row['product_name'])?>" placeholder="例如：M80 设备"></label>
    <label>文件大小（字节）<input name="file_size" type="number" value="<?=e((string)$row['file_size'])?>"><span class="field-tip">上传文件时系统会自动识别。</span></label>
    <label class="full">文件链接<input name="file_url" value="<?=e((string)$row['file_url'])?>" placeholder="/download/projects/M80/firmware/latest/M80.bin"></label>
    <label class="full">SHA256<input name="sha256" value="<?=e((string)$row['sha256'])?>"></label>
  </div>
</details>

<div class="full actions"><button class="btn big-save" type="submit">保存并发布</button><?php if ($skipUrl !== ''): ?><a class="btn secondary" href="<?=e($skipUrl)?>">跳过</a><?php endif; ?><a class="btn secondary" href="/admin/firmware.php">返回列表</a></div>
</form>
</section>
<script>
(function () {
  const zone = document.getElementById('firmware-drop-zone');
  const input = document.getElementById('firmware-upload-file');
  const nameEl = document.getElementById('firmware-upload-name');
  if (!zone || !input || !nameEl) return;

  const setName = () => {
    const hasFile = !!(input.files && input.files[0]);
    nameEl.textContent = hasFile ? ('已选择：' + input.files[0].name + '，点保存后上传。') : '未选择文件';
    zone.classList.toggle('has-file', hasFile);
  };
  input.addEventListener('change', setName);

  ['dragenter', 'dragover'].forEach((evt) => {
    zone.addEventListener(evt, (e) => {
      e.preventDefault();
      e.stopPropagation();
      zone.classList.add('dragover');
    });
  });
  ['dragleave', 'drop'].forEach((evt) => {
    zone.addEventListener(evt, (e) => {
      e.preventDefault();
      e.stopPropagation();
      zone.classList.remove('dragover');
    });
  });
  zone.addEventListener('drop', (e) => {
    const files = e.dataTransfer && e.dataTransfer.files;
    if (!files || files.length === 0) return;
    input.files = files;
    input.dispatchEvent(new Event('change', { bubbles: true }));
  });
})();
</script>
<?php else:
$params = [];
$sql = 'SELECT * FROM firmware_versions';
if ($projectFilter !== '') {
    $sql .= ' WHERE project_code=?';
    $params[] = $projectFilter;
}
$sql .= ' ORDER BY project_code ASC, is_latest DESC, id DESC';
$rows = db_fetch_all($sql, $params);
?>
<div class="actions" style="justify-content:space-between">
<h1>固件管理</h1>
<div class="actions">
<a class="btn green" href="/admin/firmware.php?action=new<?= $projectFilter!=='' ? '&project='.e($projectFilter) : '' ?>">上传新固件</a>
<a class="btn secondary" href="/download/firmware.php" target="_blank">打开前台固件页</a>
</div>
</div>
<p class="page-subtitle">设备升级包在这里管理。发布前请点“打开”确认文件能下载。</p>
<section class="guide">
  <h3>发布前只检查 3 件事</h3>
  <ol>
    <li>版本号是否正确。</li>
    <li>是否勾选“最新版本”和“前台显示”。</li>
    <li>点“打开”确认文件能下载。</li>
  </ol>
</section>

<section class="card">
<form method="get" class="actions">
<label style="min-width:260px">按项目筛选<select name="project" onchange="this.form.submit()">
<option value="">全部项目</option>
<?php foreach($projectOptions as $code=>$name): ?>
<option value="<?=e($code)?>" <?= $projectFilter===$code?'selected':'' ?>><?=e($name)?> (<?=e($code)?>)</option>
<?php endforeach; ?>
</select>
</label>
<a class="btn secondary" href="/admin/firmware.php">清除筛选</a>
</form>
</section>

<section class="card table-wrap">
<table>
<thead><tr><th>ID</th><th>项目</th><th>设备</th><th>版本</th><th>大小</th><th>最新</th><th>链接</th><th>启用</th><th>操作</th></tr></thead>
<tbody>
<?php foreach($rows as $r): ?>
<?php
  $adminFwSize = project_display_file_size((string)($r['file_size'] ?? ''), (string)($r['file_url'] ?? ''), 'firmware', (string)($r['project_code'] ?? $r['device'] ?? ''));
  if ($adminFwSize === '') $adminFwSize = '未上传';
?>
<tr>
<td><?=e((string)$r['id'])?></td>
<td><span class="badge"><?=e((string)($r['project_code'] ?: $r['device']))?></span></td>
<td><strong><?=e((string)$r['product_name'])?></strong><br><span class="muted"><?=e((string)$r['device'])?></span></td>
<td><?=e((string)$r['version'])?></td>
<td><?=e($adminFwSize)?></td>
<td><?= $r['is_latest'] ? '<span class="status-on">最新</span>' : '<span class="muted">旧版</span>' ?></td>
<td><a class="btn secondary" href="<?=e((string)$r['file_url'])?>" target="_blank">打开</a><br><span class="muted"><?=e((string)$r['file_url'])?></span></td>
<td><?= $r['is_enabled'] ? '<span class="status-on">前台显示</span>' : '<span class="status-off">已隐藏</span>' ?></td>
<td class="actions">
<a class="btn secondary" href="/admin/firmware.php?action=edit&id=<?=e((string)$r['id'])?>">编辑</a>
<button class="copy-link-btn" type="button" data-copy="<?=e((string)$r['file_url'])?>">复制链接</button>
<form method="post" onsubmit="return confirm('确定删除该固件版本吗？')">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?=e((string)$r['id'])?>">
<button class="btn danger" type="submit">删除</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</section>
<script>
(function(){
  document.querySelectorAll('[data-copy]').forEach(function(btn){
    btn.addEventListener('click', function(){
      var text = btn.getAttribute('data-copy') || '';
      if (!text) return;
      navigator.clipboard.writeText(text).then(function(){ btn.textContent = '已复制'; });
    });
  });
})();
</script>
<?php endif; require __DIR__ . '/../includes/admin_footer.php'; ?>
