<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/project_lib.php';

if (!project_schema_ready()) {
    $page_title = '下载资源管理';
    require __DIR__ . '/../includes/admin_header.php';
    ?>
    <h1>下载资源管理</h1>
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
$categoryPref = trim((string)($_GET['category'] ?? $_POST['category'] ?? ''));
$validCategories = ['android', 'ios', 'firmware', 'docs', 'tools'];
if (!in_array($categoryPref, $validCategories, true)) {
    $categoryPref = '';
}


/*
 * 普通上传时，如果填写了版本号，就把版本号写入文件名。
 * 例如：M80 + v1.0.1 + apk => M80_v1.0.1.apk
 * 如果同名文件已存在，自动追加 _2、_3，避免覆盖已有正式包。
 * 注意：覆盖文件不走这里，覆盖文件仍然保持原链接不变。
 */
function admin_download_version_filename_slug(string $text): string
{
    $text = trim($text);
    if ($text === '') {
        return '';
    }

    $text = preg_replace('/[^A-Za-z0-9._-]+/', '-', $text);
    $text = trim((string)$text, '.-_');
    return $text;
}

function admin_download_apply_version_to_uploaded_file_url(string $fileUrl, string $projectCode, string $version): string
{
    $versionSlug = admin_download_version_filename_slug($version);
    if ($versionSlug === '' || $fileUrl === '' || preg_match('#^https?://#i', $fileUrl)) {
        return $fileUrl;
    }

    $path = parse_url($fileUrl, PHP_URL_PATH);
    if (!is_string($path) || $path === '' || $path[0] !== '/') {
        return $fileUrl;
    }

    $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if ($ext === '') {
        return $fileUrl;
    }

    $dir = str_replace('\\', '/', dirname($path));
    if ($dir === '' || $dir === '.') {
        return $fileUrl;
    }

    $projectSlug = project_code_clean($projectCode);
    if ($projectSlug === '') {
        $projectSlug = 'download';
    }

    $baseName = $projectSlug . '_' . $versionSlug;
    $newPath = $dir . '/' . rawurlencode($baseName . '.' . $ext);

    $docRoot = doc_root_path();
    $oldAbs = $docRoot . $path;
    if (!is_file($oldAbs)) {
        $decodedPath = rawurldecode($path);
        if ($decodedPath !== $path && is_file($docRoot . $decodedPath)) {
            $oldAbs = $docRoot . $decodedPath;
        }
    }

    $newAbs = $docRoot . rawurldecode($newPath);
    $i = 2;
    while (is_file($newAbs)) {
        $newPath = $dir . '/' . rawurlencode($baseName . '_' . $i . '.' . $ext);
        $newAbs = $docRoot . rawurldecode($newPath);
        $i++;
    }

    if (is_file($oldAbs) && @rename($oldAbs, $newAbs)) {
        return $newPath;
    }

    return $fileUrl;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $op = $_POST['op'] ?? '';

    if ($op === 'delete') {
        db_exec('DELETE FROM download_items WHERE id=?', [(int)$_POST['id']]);
        flash_set('已删除下载资源。');
        $ret = '/admin/downloads.php';
        if ($projectFilter !== '') $ret .= '?project=' . rawurlencode($projectFilter);
        redirect($ret);
    }
	
    if ($op === 'cover_file') {
        $coverId = (int)($_POST['id'] ?? 0);
        $row = db_fetch_one('SELECT * FROM download_items WHERE id=?', [$coverId]);

        if (!$row) {
            flash_set('资源不存在，无法覆盖。', 'err');
            redirect('/admin/downloads.php');
        }

        if (empty($_FILES['cover_file']['name'])) {
            flash_set('请选择要覆盖的新文件。', 'err');
            redirect('/admin/downloads.php?action=cover&id=' . $coverId);
        }

        $fileUrl = trim((string)($row['file_url'] ?? ''));
        if ($fileUrl === '' || preg_match('#^https?://#i', $fileUrl)) {
            flash_set('当前资源是外部链接，不能直接覆盖文件。请使用“编辑”修改链接。', 'err');
            redirect('/admin/downloads.php?action=cover&id=' . $coverId);
        }

        $path = parse_url($fileUrl, PHP_URL_PATH);
        if (!is_string($path) || $path === '' || $path[0] !== '/') {
            flash_set('当前文件路径不正确，不能覆盖。', 'err');
            redirect('/admin/downloads.php?action=cover&id=' . $coverId);
        }

        $target = doc_root_path() . $path;
        $targetDir = dirname($target);

        if (!is_dir($targetDir)) {
            flash_set('目标目录不存在，不能覆盖：' . $targetDir, 'err');
            redirect('/admin/downloads.php?action=cover&id=' . $coverId);
        }

        $category = trim((string)($row['category'] ?? 'tools'));
        $uploadExt = strtolower(pathinfo((string)($_FILES['cover_file']['name'] ?? ''), PATHINFO_EXTENSION));
        $targetExt = strtolower(pathinfo($target, PATHINFO_EXTENSION));

        if ($uploadExt === '') {
            flash_set('新文件没有扩展名，不能上传。', 'err');
            redirect('/admin/downloads.php?action=cover&id=' . $coverId);
        }

        $allow = project_allowed_upload_exts($category);
        if (!in_array($uploadExt, $allow, true)) {
            flash_set('当前分类不允许上传该文件类型：' . $uploadExt, 'err');
            redirect('/admin/downloads.php?action=cover&id=' . $coverId);
        }

        if ($targetExt !== '' && $uploadExt !== $targetExt) {
            flash_set('为避免前台链接异常，覆盖文件必须保持同样后缀。当前文件是 .' . $targetExt . '，新文件是 .' . $uploadExt, 'err');
            redirect('/admin/downloads.php?action=cover&id=' . $coverId);
        }

        if (($_FILES['cover_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            flash_set('文件上传失败，错误码：' . (int)($_FILES['cover_file']['error'] ?? 0), 'err');
            redirect('/admin/downloads.php?action=cover&id=' . $coverId);
        }

        if (!is_uploaded_file((string)($_FILES['cover_file']['tmp_name'] ?? ''))) {
            flash_set('无效上传来源。', 'err');
            redirect('/admin/downloads.php?action=cover&id=' . $coverId);
        }

        $size = (int)($_FILES['cover_file']['size'] ?? 0);
        if ($size <= 0 || $size > 200 * 1024 * 1024) {
            flash_set('上传文件大小不合法（最大 200MB）。', 'err');
            redirect('/admin/downloads.php?action=cover&id=' . $coverId);
        }

        if (!project_upload_mime_allowed((string)($_FILES['cover_file']['tmp_name'] ?? ''), $uploadExt)) {
            flash_set('文件内容与扩展名不匹配，请检查后重试。', 'err');
            redirect('/admin/downloads.php?action=cover&id=' . $coverId);
        }

        if (is_file($target)) {
            @copy($target, $target . '.bak');
        }

        if (!move_uploaded_file((string)$_FILES['cover_file']['tmp_name'], $target)) {
            flash_set('无法覆盖当前文件，请检查目录权限。', 'err');
            redirect('/admin/downloads.php?action=cover&id=' . $coverId);
        }

        db_exec('UPDATE download_items SET file_size=?, updated_at=NOW() WHERE id=?', [format_size($size), $coverId]);

        flash_set('覆盖成功。下载链接和二维码不变，文件大小和更新时间已更新。');
        redirect('/admin/downloads.php');
    }

    $title = trim($_POST['title'] ?? '');
    $category = trim($_POST['category'] ?? 'tools');
    if (!in_array($category, $validCategories, true)) $category = 'tools';
    $projectCode = project_code_clean($_POST['project_code'] ?? 'Common');
    $product = trim($_POST['product'] ?? '');
    if ($product === '') $product = $projectCode;
    $version = trim($_POST['version'] ?? '');
    $fileUrl = trim($_POST['file_url'] ?? '');
    $fileSize = trim($_POST['file_size'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $tags = trim($_POST['tags'] ?? '');
    $sort = (int)($_POST['sort_order'] ?? 0);
    $enabled = isset($_POST['is_enabled']) ? 1 : 0;

    try {
        if (!empty($_FILES['upload_file']['name'])) {
            [$url, $bytes, $filename] = project_save_uploaded_file($_FILES['upload_file'], $projectCode, $category);
            $fileUrl = admin_download_apply_version_to_uploaded_file_url($url, $projectCode, $version);
            if ($fileSize === '') $fileSize = format_size($bytes);
        }

        if ($fileUrl === '') {
            if ($category === 'ios') {
                throw new RuntimeException('苹果下载请填写 App Store、TestFlight 或企业分发链接；普通苹果用户不能像安卓一样直接安装 IPA。');
            }
            $dir = project_category_dir($category);
            $ext = match($category) {
                'android' => 'apk',
                'firmware' => 'bin',
                'docs' => 'pdf',
                default => 'zip',
            };
            $fileUrl = '/download/projects/' . rawurlencode($projectCode) . '/' . $dir . '/' . rawurlencode($projectCode . '.' . $ext);
        }

        if ($fileSize === '') {
            $autoBytes = project_local_file_size($fileUrl, $category, $projectCode);
            if ($autoBytes > 0) {
                $fileSize = format_size($autoBytes);
            }
        }

        if ($title === '') {
            throw new RuntimeException('标题必填。');
        }

        if ($op === 'save_new') {
            db_exec("INSERT INTO download_items(title,category,project_code,product,version,file_url,file_size,description,tags,sort_order,is_enabled) VALUES(?,?,?,?,?,?,?,?,?,?,?)",
                [$title,$category,$projectCode,$product,$version,$fileUrl,$fileSize,$description,$tags,$sort,$enabled]);
            flash_set('已新增下载资源。');
        } else {
            $id = (int)$_POST['id'];
            db_exec("UPDATE download_items SET title=?,category=?,project_code=?,product=?,version=?,file_url=?,file_size=?,description=?,tags=?,sort_order=?,is_enabled=? WHERE id=?",
                [$title,$category,$projectCode,$product,$version,$fileUrl,$fileSize,$description,$tags,$sort,$enabled,$id]);
            flash_set('已保存下载资源。');
        }

        $nextUrl = '/admin/downloads.php' . ($projectCode ? '?project=' . rawurlencode($projectCode) : '');
        if ($flowMode && $op === 'save_new') {
            if ($flowStep === 'apk') {
                flash_set('安装包已保存，继续上传固件。');
                $nextUrl = '/admin/firmware.php?action=new&project=' . rawurlencode($projectCode) . '&flow=1&step=firmware';
            } elseif ($flowStep === 'docs') {
                flash_set('上传流程已完成。');
                $nextUrl = '/admin/projects.php?flow_done=1&project=' . rawurlencode($projectCode);
            }
        }
        redirect($nextUrl);
    } catch (Throwable $e) {
        flash_set($e->getMessage(), 'err');
        $retry = '/admin/downloads.php' . ($op === 'save_new' ? '?action=new' : '?action=edit&id=' . (int)($_POST['id'] ?? 0));
        if ($flowMode && $op === 'save_new') {
            $retry .= '&flow=1';
            if ($flowStep !== '') $retry .= '&step=' . rawurlencode($flowStep);
            if ($projectCode !== '') $retry .= '&project=' . rawurlencode($projectCode);
            if ($category !== '') $retry .= '&category=' . rawurlencode($category);
        }
        redirect($retry);
    }
}

$page_title = '下载资源管理';
require __DIR__ . '/../includes/admin_header.php';
$projectOptions = project_options();
$categoryLabels = ['android'=>'安卓 APP','ios'=>'苹果 APP','firmware'=>'固件','docs'=>'说明书/文档','tools'=>'工具软件'];
$defaultCategory = $categoryPref !== '' ? $categoryPref : 'android';

if ($action === 'cover' && $id > 0):
    $row = db_fetch_one('SELECT * FROM download_items WHERE id=?', [$id]);
    if (!$row) {
        flash_set('资源不存在。', 'err');
        redirect('/admin/downloads.php');
    }
?>
<h1>覆盖当前文件</h1>
<p class="page-subtitle">用于测试阶段频繁替换文件。覆盖后，下载链接和二维码不变，版本号不会自动变化。</p>

<section class="guide">
  <h3>当前资源</h3>
  <p class="tip">请确认下面信息，确认无误后再覆盖文件。</p>
</section>

<section class="card">
  <div class="form-grid">
    <label>资源名称<input value="<?=e((string)$row['title'])?>" readonly></label>
    <label>分类<input value="<?=e($categoryLabels[(string)$row['category']] ?? (string)$row['category'])?>" readonly></label>
    <label>版本号<input value="<?=e((string)$row['version'])?>" readonly></label>
    <label>文件大小<input value="<?=e((string)$row['file_size'])?>" readonly></label>
    <label class="full">当前链接<input value="<?=e((string)$row['file_url'])?>" readonly></label>
  </div>
</section>

<section class="card">
<form method="post" enctype="multipart/form-data" class="form-grid" onsubmit="return confirm('确定要覆盖当前文件吗？覆盖后下载链接和二维码不变，但客户下载到的会是新文件。');">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<input type="hidden" name="op" value="cover_file">
<input type="hidden" name="id" value="<?=e((string)$row['id'])?>">

<label class="full">选择新文件</label>
<div class="upload-drop full" id="cover-drop-zone">
  <input id="cover-upload-file" class="upload-native" type="file" name="cover_file" required>
  <div class="upload-drop-main">把新文件拖到这里，或点击下方按钮选择文件</div>
  <div class="upload-choose-btn">选择文件</div>
  <div class="upload-drop-sub">覆盖后不会新增资源，不会改变二维码和下载链接。</div>
  <div class="upload-drop-sub">为避免出错，新文件后缀建议与当前文件一致，例如 APK 覆盖 APK，PDF 覆盖 PDF。</div>
  <div class="upload-drop-name" id="cover-upload-name">未选择文件</div>
</div>

<div class="full actions">
  <button class="btn big-save" type="submit">确认覆盖当前文件</button>
  <a class="btn secondary" href="/admin/downloads.php">返回列表</a>
</div>
</form>
</section>

<script>
(function () {
  const zone = document.getElementById('cover-drop-zone');
  const input = document.getElementById('cover-upload-file');
  const nameEl = document.getElementById('cover-upload-name');
  if (!zone || !input || !nameEl) return;

  const setName = () => {
    const hasFile = !!(input.files && input.files[0]);
    nameEl.textContent = hasFile ? ('已选择：' + input.files[0].name + '，确认后会覆盖当前文件。') : '未选择文件';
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

<?php elseif ($action === 'new' || ($action === 'edit' && $id > 0)):
    $row = ['id'=>0,'title'=>'','category'=>$defaultCategory,'project_code'=>($projectFilter ?: array_key_first($projectOptions) ?: 'Common'),'product'=>'','version'=>'','file_url'=>'','file_size'=>'','description'=>'','tags'=>'','sort_order'=>0,'is_enabled'=>1];
    if ($action === 'edit') {
        $row = db_fetch_one('SELECT * FROM download_items WHERE id=?', [$id]) ?: $row;
        if (empty($row['project_code'])) $row['project_code'] = $row['product'] ?: 'Common';
    }

    $skipUrl = '';
    $flowTitle = '';
    if ($flowMode && $action === 'new') {
        if ($flowStep === 'apk') {
            $flowTitle = '第 1 步（共 3 步）：上传安装包';
            $skipUrl = '/admin/firmware.php?action=new&project=' . rawurlencode((string)$row['project_code']) . '&flow=1&step=firmware';
        } elseif ($flowStep === 'docs') {
            $flowTitle = '第 3 步（共 3 步）：上传说明文档';
            $skipUrl = '/admin/projects.php?flow_done=1&project=' . rawurlencode((string)$row['project_code']);
        }
    }
?>
<h1><?= $action==='new' ? '新增下载资源' : '编辑下载资源' ?></h1>
<p class="page-subtitle">只填看得懂的内容即可；高级字段默认不用管。</p>
<?php if ($flowTitle !== ''): ?>
<section class="guide">
  <h3><?=e($flowTitle)?></h3>
  <span class="tip">点击“保存并发布”进入下一步；如本步不需要可点“跳过”。</span>
</section>
<?php endif; ?>
<section class="simple-steps">
  <div class="simple-step">1. 选项目和类型<small>例如 M80、安卓 APP</small></div>
  <div class="simple-step">2. 选择文件或填链接<small>安卓传 APK，苹果填商店链接</small></div>
  <div class="simple-step">3. 保存并预览<small>到前台确认能下载</small></div>
</section>
<section class="card">
<form method="post" enctype="multipart/form-data" class="form-grid">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<input type="hidden" name="op" value="<?= $action==='new' ? 'save_new' : 'save_edit' ?>">
<input type="hidden" name="id" value="<?=e((string)$row['id'])?>">
<?php if ($flowMode): ?>
<input type="hidden" name="flow" value="1">
<input type="hidden" name="step" value="<?=e($flowStep)?>">
<?php endif; ?>

<label>所属项目<select name="project_code" id="project-code">
<?php foreach($projectOptions as $code=>$name): ?>
<option value="<?=e($code)?>" <?= $row['project_code']===$code?'selected':'' ?>><?=e($name)?> (<?=e($code)?>)</option>
<?php endforeach; ?>
</select>
</label>

<label>分类<select name="category" id="download-category">
<?php foreach(['android'=>'安卓','ios'=>'苹果','firmware'=>'固件','docs'=>'文档','tools'=>'工具'] as $k=>$v): ?>
<option value="<?=e($k)?>" <?= $row['category']===$k?'selected':'' ?>><?=e($v)?></option>
<?php endforeach; ?>
</select></label>

<label class="full">资源名称<input name="title" id="download-title" value="<?=e((string)$row['title'])?>" required placeholder="例如：M80 安卓安装包"><span class="field-tip">客户会看到这个名称，尽量写清楚。</span></label>
<label>版本号<input name="version" value="<?=e((string)$row['version'])?>" placeholder="例如：v1.0.1"><span class="field-tip">普通上传会自动把这个版本号写入文件名；覆盖文件不会改版本号。</span></label>
<label><input type="checkbox" name="is_enabled" value="1" <?= $row['is_enabled']?'checked':'' ?>> 前台显示<span class="field-tip">取消勾选后客户看不到。</span></label>

<label class="full">选择文件</label>
<div class="upload-drop full" id="download-drop-zone">
  <input id="download-upload-file" class="upload-native" type="file" name="upload_file">
  <div class="upload-drop-main">把文件拖到这里，或点击下方按钮选择文件</div>
  <div class="upload-choose-btn">选择文件</div>
  <div class="upload-drop-sub">安卓请选择 APK；文档请选择 PDF/Word/Excel；工具请选择 ZIP/RAR/7Z。</div>
  <div class="upload-drop-sub" id="ios-manifest-tip" style="display:none;">苹果普通用户不能直接安装 IPA。请在下面“苹果下载链接”填写 App Store 或 TestFlight 链接。</div>
  <div class="upload-drop-sub">系统会自动处理服务器文件名，中文标题可以照常填写。</div>
  <div class="upload-drop-name" id="download-upload-name">未选择文件</div>
</div>
<label class="full">苹果下载链接 / 外部链接<input name="file_url" id="download-file-url" value="<?=e((string)$row['file_url'])?>" placeholder="安卓上传文件即可；苹果填 App Store 或 TestFlight 链接"><span class="field-tip">只有苹果 APP 或外部链接需要填写；普通上传文件可不填。</span></label>

<label class="full">说明文字<textarea name="description" placeholder="例如：适用于安卓手机扫码下载。"><?=e((string)$row['description'])?></textarea><span class="field-tip">客户会看到这段说明，建议写一句话即可。</span></label>

<details class="advanced-panel">
  <summary>高级设置（一般不用打开）</summary>
  <div class="advanced-grid">
    <label>产品型号<input name="product" id="product-code" value="<?=e((string)$row['product'])?>" placeholder="默认等于所属项目，例如：M80"></label>
    <label>文件大小<input name="file_size" value="<?=e((string)$row['file_size'])?>" placeholder="系统会自动识别"></label>
    <label>排序<input name="sort_order" type="number" value="<?=e((string)$row['sort_order'])?>"><span class="field-tip">数字越大越靠前。</span></label>
    <label>标签<input name="tags" value="<?=e((string)$row['tags'])?>" placeholder="安卓,推荐"></label>
  </div>
</details>

<div class="full actions"><button class="btn big-save" type="submit">保存并发布</button><?php if ($skipUrl !== ''): ?><a class="btn secondary" href="<?=e($skipUrl)?>">跳过</a><?php endif; ?><a class="btn secondary" href="/admin/downloads.php">返回列表</a></div>
</form>
</section>
<script>
(function () {
  const zone = document.getElementById('download-drop-zone');
  const input = document.getElementById('download-upload-file');
  const nameEl = document.getElementById('download-upload-name');
  const categoryEl = document.getElementById('download-category');
  const projectEl = document.getElementById('project-code');
  const productEl = document.getElementById('product-code');
  const titleEl = document.getElementById('download-title');
  const fileUrlEl = document.getElementById('download-file-url');
  const iosManifestTipEl = document.getElementById('ios-manifest-tip');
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

  const autoDirs = {
    android: 'android/latest',
    ios: '',
    firmware: 'firmware/latest',
    docs: 'docs',
    tools: 'tools'
  };
  const autoExts = {
    android: 'apk',
    ios: '',
    firmware: 'bin',
    docs: 'pdf',
    tools: 'zip'
  };
  const titlePlaceholders = {
    android: '例如：M80 安卓安装包',
    ios: '例如：M80 苹果下载入口',
    firmware: '例如：M80 固件升级包',
    docs: '例如：M80 说明文档',
    tools: '例如：M80 串口工具'
  };

  const autoUrlPattern = /^\/download\/projects\/[^/]+\/(?:android\/latest|ios\/latest|firmware\/latest|docs|tools)\/[^/]+$/i;
  let fileUrlManualEdited = false;

  if (fileUrlEl) {
    fileUrlEl.addEventListener('input', () => {
      const current = (fileUrlEl.value || '').trim();
      fileUrlManualEdited = current !== '' && !autoUrlPattern.test(current);
    });
  }

  function buildAutoFileUrl() {
    const cat = (categoryEl && categoryEl.value || 'tools').toLowerCase();
    const dir = autoDirs[cat] || 'tools';
    const ext = autoExts[cat] || 'zip';
    const code = (productEl && productEl.value.trim()) || (projectEl && projectEl.value.trim()) || 'Common';
    if (cat === 'ios') return '';
    return '/download/projects/' + encodeURIComponent(code) + '/' + dir + '/' + encodeURIComponent(code + '.' + ext);
  }

  function syncCategoryHints() {
    const cat = (categoryEl && categoryEl.value || 'tools').toLowerCase();
    if (titleEl) {
      titleEl.placeholder = titlePlaceholders[cat] || '例如：M80 下载资源';
    }
    if (fileUrlEl) {
      const sampleCode = (productEl && productEl.value.trim()) || (projectEl && projectEl.value.trim()) || 'M80';
      const dir = autoDirs[cat] || 'tools';
      const ext = autoExts[cat] || 'zip';
      if (cat === 'ios') {
        fileUrlEl.placeholder = 'https://apps.apple.com/... 或 https://testflight.apple.com/join/...';
      } else {
        fileUrlEl.placeholder = '/download/projects/' + sampleCode + '/' + dir + '/' + sampleCode + '.' + ext;
      }
    }
    if (iosManifestTipEl) {
      iosManifestTipEl.style.display = cat === 'ios' ? 'block' : 'none';
    }
  }

  function syncAutoFileUrl(force = false) {
    if (!fileUrlEl) return;
    const current = (fileUrlEl.value || '').trim();
    if (force || current === '' || (!fileUrlManualEdited && autoUrlPattern.test(current))) {
      fileUrlEl.value = buildAutoFileUrl();
    }
  }

  if (categoryEl) categoryEl.addEventListener('change', () => { syncAutoFileUrl(true); syncCategoryHints(); });
  if (projectEl) projectEl.addEventListener('change', () => syncAutoFileUrl());
  if (productEl) productEl.addEventListener('input', () => syncAutoFileUrl());
  syncAutoFileUrl();
  syncCategoryHints();
})();
</script>
<?php else:
$params = [];
$sql = 'SELECT * FROM download_items';
if ($projectFilter !== '') {
    $sql .= ' WHERE project_code=?';
    $params[] = $projectFilter;
}
$sql .= ' ORDER BY sort_order DESC,id DESC';
$rows = db_fetch_all($sql, $params);
?>
<div class="actions" style="justify-content:space-between">
<h1>下载资源管理</h1>
<a class="btn secondary" href="/download/index.php" target="_blank">打开前台下载页</a>
</div>
<p class="page-subtitle">给客户下载的 APP、说明书、工具都在这里管理。</p>
<section class="quick-grid">
  <a class="quick-card" href="/admin/downloads.php?action=new&category=android<?= $projectFilter!=='' ? '&project='.e($projectFilter) : '' ?>"><span class="icon">📱</span><span class="title">上传安卓 APP</span><span class="desc">选择 APK 文件，保存后二维码照旧可用。</span></a>
  <a class="quick-card" href="/admin/downloads.php?action=new&category=ios<?= $projectFilter!=='' ? '&project='.e($projectFilter) : '' ?>"><span class="icon">🍎</span><span class="title">添加苹果入口</span><span class="desc">填写 App Store 或 TestFlight 链接。</span></a>
  <a class="quick-card" href="/admin/downloads.php?action=new&category=docs<?= $projectFilter!=='' ? '&project='.e($projectFilter) : '' ?>"><span class="icon">📄</span><span class="title">上传说明书</span><span class="desc">PDF、Word、Excel 资料。</span></a>
  <a class="quick-card" href="/admin/downloads.php?action=new&category=firmware<?= $projectFilter!=='' ? '&project='.e($projectFilter) : '' ?>"><span class="icon">📦</span><span class="title">上传固件包</span><span class="desc">上传 BIN、HEX、ZIP 文件。</span></a>
  <a class="quick-card" href="/admin/downloads.php?action=new&category=tools<?= $projectFilter!=='' ? '&project='.e($projectFilter) : '' ?>"><span class="icon">🧰</span><span class="title">上传工具软件</span><span class="desc">调试工具、驱动、压缩包。</span></a>
</section>
<section class="guide">
  <h3>发布前只检查 3 件事</h3>
  <ol>
    <li>标题和版本是否写对。</li>
    <li>状态是否为“前台显示”。</li>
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
<a class="btn secondary" href="/admin/downloads.php">清除筛选</a>
</form>
</section>

<style>
.admin-download-list {
  display: grid;
  gap: 14px;
}
.admin-download-item {
  border: 1px solid #e5edf7;
  border-radius: 20px;
  background: #fff;
  padding: 18px 20px;
  box-shadow: 0 8px 20px rgba(15, 23, 42, .035);
}
.admin-download-item:hover {
  border-color: #cddcf0;
  box-shadow: 0 12px 28px rgba(15, 23, 42, .055);
}
.admin-download-head {
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 16px;
  align-items: start;
}
.admin-download-title-row {
  display: flex;
  align-items: center;
  gap: 9px;
  flex-wrap: wrap;
}
.admin-download-title {
  font-size: 20px;
  line-height: 1.35;
  color: #0f172a;
  font-weight: 800;
}
.admin-download-desc {
  margin-top: 8px;
  color: #64748b;
  font-size: 14px;
  line-height: 1.7;
}
.admin-download-tags {
  display: flex;
  gap: 7px;
  flex-wrap: wrap;
}
.admin-pill {
  display: inline-flex;
  align-items: center;
  height: 26px;
  padding: 0 10px;
  border-radius: 999px;
  background: #eef4ff;
  color: #2454d6;
  font-size: 12px;
  font-weight: 800;
  white-space: nowrap;
}
.admin-pill.soft {
  background: #f1f5f9;
  color: #475569;
}
.admin-pill.ok {
  background: #dcfce7;
  color: #166534;
}
.admin-pill.off {
  background: #f1f5f9;
  color: #64748b;
}
.admin-download-actions {
  display: flex;
  gap: 8px;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: wrap;
}
.admin-download-meta {
  margin-top: 15px;
  display: grid;
  grid-template-columns: repeat(4, minmax(110px, 1fr));
  gap: 10px;
}
.admin-meta-box {
  border: 1px solid #edf2f7;
  background: #f8fafc;
  border-radius: 14px;
  padding: 10px 12px;
}
.admin-meta-label {
  color: #94a3b8;
  font-size: 12px;
  margin-bottom: 4px;
}
.admin-meta-value {
  color: #334155;
  font-size: 14px;
  font-weight: 700;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.admin-download-link-row {
  margin-top: 14px;
  display: grid;
  grid-template-columns: minmax(0, 1fr) auto;
  gap: 10px;
  align-items: center;
}
.admin-download-link {
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 10px 12px;
  color: #475569;
  font-size: 13px;
}
.admin-download-link-actions {
  display: flex;
  gap: 8px;
  align-items: center;
  justify-content: flex-end;
  flex-wrap: wrap;
}
.admin-download-empty {
  padding: 28px 20px;
  text-align: center;
  color: #64748b;
}
@media (max-width: 900px) {
  .admin-download-head,
  .admin-download-link-row {
    grid-template-columns: 1fr;
  }
  .admin-download-actions,
  .admin-download-link-actions {
    justify-content: flex-start;
  }
  .admin-download-meta {
    grid-template-columns: repeat(2, minmax(120px, 1fr));
  }
}
@media (max-width: 520px) {
  .admin-download-meta {
    grid-template-columns: 1fr;
  }
}
</style>

<?php if (empty($rows)): ?>
<section class="card">
  <div class="admin-download-empty">暂无下载资源。可以点击上方卡片上传安卓 APP、苹果入口、说明书或工具软件。</div>
</section>
<?php else: ?>
<section class="card">
  <div class="admin-download-list">
  <?php foreach($rows as $r): ?>
    <?php
      $resId = (int)($r['id'] ?? 0);
      $resTitle = (string)($r['title'] ?? '');
      $resDesc = (string)($r['description'] ?? '');
      $resProject = (string)(($r['project_code'] ?? '') ?: ($r['product'] ?? ''));
      $resCategory = (string)($r['category'] ?? '');
      $resCategoryText = $categoryLabels[$resCategory] ?? $resCategory;
      $resVersion = (string)($r['version'] ?? '');
      $resFileUrl = (string)($r['file_url'] ?? '');
      $resFileSize = (string)($r['file_size'] ?? '');
      $resUpdated = substr((string)(($r['updated_at'] ?? '') ?: ($r['created_at'] ?? '')), 0, 10);
      $resEnabled = !empty($r['is_enabled']);

      // 后台目录浏览页使用网页路径，不再尝试 file:// 打开资源管理器。
      // 外部链接（App Store/TestFlight 等）没有服务器目录，所以不显示“查看目录”。
      $resDirUrlPath = '';
      $resDirSharePath = '';
      $resIsExternalUrl = preg_match('#^https?://#i', $resFileUrl) === 1;
      if ($resFileUrl !== '' && !$resIsExternalUrl) {
          $resFilePath = parse_url($resFileUrl, PHP_URL_PATH);
          if (is_string($resFilePath) && $resFilePath !== '' && str_starts_with($resFilePath, '/')) {
              $resDirUrlPath = str_replace('\\', '/', dirname($resFilePath));
              if ($resDirUrlPath === '.' || $resDirUrlPath === '') {
                  $resDirUrlPath = '';
              }

              // 顺手生成 Windows 共享路径，方便需要时复制后用 Win + R 打开。
              if ($resDirUrlPath !== '') {
                  $resHost = (string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '');
                  $resHost = preg_replace('/:\d+$/', '', $resHost) ?: '';
                  $resDocRoot = (string)($_SERVER['DOCUMENT_ROOT'] ?? '');
                  if ($resDocRoot === '' && function_exists('doc_root_path')) {
                      $resDocRoot = (string)doc_root_path();
                  }
                  $resShareName = basename(rtrim(str_replace('\\', '/', $resDocRoot), '/')) ?: 'web';
                  if ($resHost !== '') {
                      $resDirSharePath = '\\\\' . $resHost . '\\' . $resShareName . str_replace('/', '\\', $resDirUrlPath);
                  }
              }
          }
      }
    ?>
    <div class="admin-download-item">
      <div class="admin-download-head">
        <div>
          <div class="admin-download-title-row">
            <span class="admin-download-title"><?=e($resTitle)?></span>
            <?php if ($resProject !== ''): ?><span class="admin-pill"><?=e($resProject)?></span><?php endif; ?>
            <?php if ($resCategoryText !== ''): ?><span class="admin-pill soft"><?=e($resCategoryText)?></span><?php endif; ?>
            <?= $resEnabled ? '<span class="admin-pill ok">前台显示</span>' : '<span class="admin-pill off">已隐藏</span>' ?>
          </div>
          <?php if ($resDesc !== ''): ?>
            <div class="admin-download-desc"><?=e($resDesc)?></div>
          <?php endif; ?>
        </div>

        <div class="admin-download-actions">
          <a class="btn secondary" href="/admin/downloads.php?action=edit&id=<?=e((string)$resId)?>">编辑</a>
          <a class="btn secondary" href="/admin/downloads.php?action=cover&id=<?=e((string)$resId)?>">覆盖文件</a>
          <button class="copy-link-btn" type="button" data-copy="<?=e($resFileUrl)?>">复制链接</button>
          <form method="post" style="display:inline;" onsubmit="return confirm('确定删除该资源吗？删除后前台将无法下载。')">
            <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
            <input type="hidden" name="op" value="delete">
            <input type="hidden" name="id" value="<?=e((string)$resId)?>">
            <button class="btn danger" type="submit">删除</button>
          </form>
        </div>
      </div>

      <div class="admin-download-meta">
        <div class="admin-meta-box"><div class="admin-meta-label">ID</div><div class="admin-meta-value"><?=e((string)$resId)?></div></div>
        <div class="admin-meta-box"><div class="admin-meta-label">版本</div><div class="admin-meta-value"><?=e($resVersion !== '' ? $resVersion : '-')?></div></div>
        <div class="admin-meta-box"><div class="admin-meta-label">大小</div><div class="admin-meta-value"><?=e($resFileSize !== '' ? $resFileSize : '-')?></div></div>
        <div class="admin-meta-box"><div class="admin-meta-label">更新</div><div class="admin-meta-value"><?=e($resUpdated !== '' ? $resUpdated : '-')?></div></div>
      </div>

      <div class="admin-download-link-row">
        <code class="admin-download-link"><?=e($resFileUrl !== '' ? $resFileUrl : '-')?></code>
        <div class="admin-download-link-actions">
          <?php if ($resFileUrl !== ''): ?>
            <a class="btn secondary" href="<?=e($resFileUrl)?>" target="_blank">下载/预览</a>
          <?php endif; ?>
          <?php if ($resDirUrlPath !== ''): ?>
            <a class="btn secondary" href="/admin/file_browser.php?path=<?=e(rawurlencode($resDirUrlPath))?>">打开目录</a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  </div>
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

  function copyText(text, btn) {
    if (!text) return;
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(function(){
        showButtonText(btn, '已复制');
      }).catch(function(){
        fallbackCopy(text, btn);
      });
    } else {
      fallbackCopy(text, btn);
    }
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
    if (ok) {
      showButtonText(btn, '已复制');
    } else {
      window.prompt('自动复制失败，请手动复制：', text);
    }
  }

  document.querySelectorAll('[data-copy]').forEach(function(btn){
    btn.addEventListener('click', function(){
      copyText(btn.getAttribute('data-copy') || '', btn);
    });
  });
})();
</script>
<?php endif; require __DIR__ . '/../includes/admin_footer.php'; ?>
