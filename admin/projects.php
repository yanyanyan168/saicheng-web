<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/project_lib.php';


require_once __DIR__ . '/../includes/admin_project_logo.php';

if (!project_schema_ready()) {
    $page_title = '项目管理';
    require __DIR__ . '/../includes/admin_header.php';
    ?>
    <h1>项目管理</h1>
    <section class="card">
      <p class="help">项目资料还没有准备好。请点下面按钮，系统会自动准备，不会删除已有资料。</p>
      <a class="btn green" href="/admin/project_setup.php">一键准备</a>
    </section>
    <?php
    require __DIR__ . '/../includes/admin_footer.php';
    exit;
}

$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);
$flowDone = isset($_GET['flow_done']) && $_GET['flow_done'] === '1';
$flowProject = project_code_clean($_GET['project'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $op = $_POST['op'] ?? '';

    if ($op === 'delete') {
        $id = (int)$_POST['id'];
        $row = db_fetch_one('SELECT * FROM projects WHERE id=?', [$id]);
        if (!$row) {
            flash_set('项目不存在', 'err');
            redirect('/admin/projects.php');
        }
        $code = (string)$row['project_code'];
        $d = (int)(db_fetch_one('SELECT COUNT(*) c FROM download_items WHERE project_code=?', [$code])['c'] ?? 0);
        $f = (int)(db_fetch_one('SELECT COUNT(*) c FROM firmware_versions WHERE project_code=?', [$code])['c'] ?? 0);
        if (($d + $f) > 0) {
            flash_set('该项目下还有资源，不能删除。可以先设为隐藏。', 'err');
            redirect('/admin/projects.php');
        }
        db_exec('DELETE FROM projects WHERE id=?', [$id]);
        flash_set('已删除项目');
        redirect('/admin/projects.php');
    }

    if ($op === 'quick_logo') {
        $code = project_code_clean($_POST['project_code'] ?? '');
        try {
            if ($code === '') throw new RuntimeException('请选择项目。');
            $row = db_fetch_one('SELECT * FROM projects WHERE project_code=?', [$code]);
            if (!$row) throw new RuntimeException('项目不存在。');
            $logoUrl = admin_save_project_logo($_FILES['logo_file'] ?? [], $code);
            if ($logoUrl === '') throw new RuntimeException('请先选择产品 LOGO 图片。');
            db_exec('UPDATE projects SET logo_url=? WHERE project_code=?', [$logoUrl, $code]);
            flash_set('产品 LOGO 已更新。');
        } catch (Throwable $e) {
            flash_set($e->getMessage(), 'err');
        }
        redirect('/admin/projects.php');
    }

    $code = project_code_clean($_POST['project_code'] ?? '');
    $name = trim($_POST['project_name'] ?? '');
    $desc = trim($_POST['description'] ?? '');
    $icon = trim($_POST['icon_text'] ?? '');
    $logoUrl = trim((string)($_POST['old_logo_url'] ?? ''));
    $sort = (int)($_POST['sort_order'] ?? 0);
    $enabled = isset($_POST['is_enabled']) ? 1 : 0;

    try {
        if ($code === '' || $name === '') throw new RuntimeException('项目代号和项目名称必填。');
        if (!preg_match('/^[A-Za-z0-9_-]{1,80}$/', $code)) throw new RuntimeException('项目代号只能使用英文字母、数字、横线、下划线。');

        $uploadedLogo = admin_save_project_logo($_FILES['logo_file'] ?? [], $code);
        if ($uploadedLogo !== '') $logoUrl = $uploadedLogo;

        if ($icon === '') $icon = project_short_text($code, 2);

        if ($op === 'save_new') {
            db_exec("INSERT INTO projects(project_code, project_name, description, icon_text, logo_url, sort_order, is_enabled) VALUES(?,?,?,?,?,?,?)",
                [$code,$name,$desc,$icon,$logoUrl,$sort,$enabled]);
            project_ensure_dirs($code);
            if (isset($_POST['start_upload_flow'])) {
                flash_set('项目已创建，请继续上传安装包、固件和说明文档。');
                redirect('/admin/downloads.php?action=new&project=' . rawurlencode($code) . '&category=android&flow=1&step=apk');
            }
            flash_set('已新增项目，并创建项目目录');
        } else {
            $id = (int)$_POST['id'];
            $old = db_fetch_one('SELECT project_code FROM projects WHERE id=?', [$id]);
            if (!$old) throw new RuntimeException('项目不存在。');
            $oldCode = (string)$old['project_code'];

            db_exec("UPDATE projects SET project_code=?, project_name=?, description=?, icon_text=?, logo_url=?, sort_order=?, is_enabled=? WHERE id=?",
                [$code,$name,$desc,$icon,$logoUrl,$sort,$enabled,$id]);

            if ($oldCode !== $code) {
                db_exec("UPDATE download_items SET project_code=? WHERE project_code=?", [$code, $oldCode]);
                db_exec("UPDATE firmware_versions SET project_code=? WHERE project_code=?", [$code, $oldCode]);
            }
            project_ensure_dirs($code);
            flash_set('已保存项目');
        }
        redirect('/admin/projects.php');
    } catch (Throwable $e) {
        flash_set($e->getMessage(), 'err');
        redirect('/admin/projects.php' . ($op === 'save_new' ? '?action=new' : '?action=edit&id=' . (int)($_POST['id'] ?? 0)));
    }
}

$page_title = '项目管理';
require __DIR__ . '/../includes/admin_header.php';

if ($action === 'new' || ($action === 'edit' && $id > 0)):
    $row = ['id'=>0,'project_code'=>'','project_name'=>'','description'=>'','icon_text'=>'','logo_url'=>'','sort_order'=>0,'is_enabled'=>1];
    if ($action === 'edit') $row = db_fetch_one('SELECT * FROM projects WHERE id=?', [$id]) ?: $row;
?>
<h1><?= $action==='new' ? '新增项目' : '编辑项目' ?></h1>
<section class="card">
<form method="post" enctype="multipart/form-data" class="form-grid">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<input type="hidden" name="op" value="<?= $action==='new' ? 'save_new' : 'save_edit' ?>">
<input type="hidden" name="id" value="<?=e((string)$row['id'])?>">
<input type="hidden" name="old_logo_url" value="<?=e((string)($row['logo_url'] ?? ''))?>">
<label>项目代号<input name="project_code" value="<?=e((string)$row['project_code'])?>" required placeholder="例如：M80、D9000、Common"></label>
<label>项目名称<input name="project_name" value="<?=e((string)$row['project_name'])?>" required placeholder="例如：M80 项目"></label>
<label>图标文字<input name="icon_text" value="<?=e((string)$row['icon_text'])?>" placeholder="例如：M80、通"></label>
<label>产品 LOGO<input type="file" name="logo_file" accept="image/png,image/jpeg,image/webp"><span class="help">用于 APP 下载二维码中间的产品图标。建议正方形 PNG。</span></label>
<?php if (trim((string)($row['logo_url'] ?? '')) !== ''): ?>
<div class="full icon-setting-row"><div class="icon-preview"><img src="<?=e((string)$row['logo_url'])?>" alt="当前产品 LOGO"></div><span class="help">当前产品 LOGO，重新选择图片并保存即可替换。</span></div>
<?php endif; ?>
<label>排序<input name="sort_order" type="number" value="<?=e((string)$row['sort_order'])?>"></label>
<label class="full">项目简介<textarea name="description" placeholder="用于首页项目卡片展示"><?=e((string)$row['description'])?></textarea></label>
<label><input type="checkbox" name="is_enabled" value="1" <?= $row['is_enabled']?'checked':'' ?>> 前台显示</label>
<?php if ($action === 'new'): ?>
<label class="full"><input type="checkbox" name="start_upload_flow" value="1" checked> 保存后继续上传流程（安装包 -> 固件 -> 说明文档）</label>
<?php endif; ?>
<div class="full actions">
<button class="btn" type="submit">保存</button>
<a class="btn secondary" href="/admin/projects.php">返回</a>
</div>
</form>
</section>
<?php else:
$rows = db_fetch_all('SELECT * FROM projects ORDER BY sort_order DESC, id ASC');
?>
<div class="actions" style="justify-content:space-between">
<h1>项目管理</h1>
<div class="actions">
<a class="btn" href="/admin/projects.php?action=new">新增项目</a>
</div>
</div>
<?php if ($flowDone): ?>
<section class="card">
  <p class="help">上传流程已结束<?= $flowProject !== '' ? '：' . e($flowProject) : '' ?>。你可以随时继续维护资源。</p>
</section>
<?php endif; ?>

<style>
.admin-product-qr-details {
  display: inline-block;
  position: relative;
}
.admin-product-qr-details summary {
  list-style: none;
  cursor: pointer;
}
.admin-product-qr-details summary::-webkit-details-marker {
  display: none;
}
.admin-product-qr-pop {
  margin-top: 8px;
  width: 190px;
  border: 1px solid #dbe5f0;
  border-radius: 14px;
  background: #fff;
  padding: 10px;
  box-shadow: 0 12px 30px rgba(15, 23, 42, .12);
}
.admin-product-qr-box {
  width: 150px;
  height: 150px;
  margin: 0 auto 8px;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  display: grid;
  place-items: center;
  background: #fff;
}
.admin-product-qr-img {
  width: 136px;
  height: 136px;
  display: block;
}
.admin-product-link {
  display: block;
  max-width: 170px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  font-size: 12px;
  color: #64748b;
  background: #f8fafc;
  border: 1px solid #edf2f7;
  border-radius: 8px;
  padding: 6px 8px;
  margin-bottom: 8px;
}
.admin-product-qr-tip {
  color: #64748b;
  font-size: 12px;
  line-height: 1.5;
  margin-bottom: 8px;
}

.admin-project-delete-form {
  margin-left: 8px;
  padding-left: 10px;
  border-left: 1px solid #e5edf7;
}
@media (max-width: 900px) {
  .admin-project-delete-form {
    margin-left: 0;
    padding-left: 0;
    border-left: none;
    width: 100%;
  }
}

.admin-product-qr-modal[hidden] { display: none; }
.admin-product-qr-modal { position: fixed; inset: 0; z-index: 9999; padding: 22px; }
.admin-product-qr-mask { position: absolute; inset: 0; background: rgba(15, 23, 42, .48); backdrop-filter: blur(3px); }
.admin-product-qr-dialog {
  position: relative;
  width: min(620px, 100%);
  max-height: calc(100vh - 44px);
  overflow: auto;
  margin: 0 auto;
  background: #fff;
  border-radius: 24px;
  border: 1px solid #dbe5f0;
  box-shadow: 0 28px 90px rgba(15, 23, 42, .30);
  padding: 26px;
}
.admin-product-qr-dialog-head {
  display: flex;
  justify-content: space-between;
  gap: 18px;
  align-items: flex-start;
  margin-bottom: 22px;
}
.admin-product-qr-dialog h3 { margin: 0 0 8px; font-size: 24px; line-height: 1.25; color: #0f172a; }
.admin-product-qr-dialog p { margin: 0; color: #64748b; line-height: 1.65; font-size: 15px; }
.admin-product-qr-close { min-width: auto; padding: 0 16px; height: 42px; border-radius: 14px; }
.admin-product-public-label { display: block; font-weight: 800; color: #334155; margin-bottom: 10px; }
.admin-product-public-label input {
  width: 100%;
  height: 48px;
  margin-top: 8px;
  border-radius: 14px;
  border: 1px solid #d7e2f0;
  padding: 0 14px;
  font-size: 15px;
}
.admin-product-url-hint {
  margin: 10px 0 16px;
  border: 1px solid #e2e8f0;
  background: #f8fafc;
  border-radius: 14px;
  padding: 12px 14px;
  color: #64748b;
  font-size: 13px;
  line-height: 1.7;
}
.admin-product-path-preview { color: #1d4ed8; font-weight: 800; word-break: break-all; }
.admin-product-qr-actions { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
.admin-product-qr-result { margin-top: 20px; border-top: 1px solid #e2e8f0; padding-top: 20px; }
.admin-product-qr-result-inner { display: grid; grid-template-columns: 220px minmax(0, 1fr); gap: 18px; align-items: center; }
.admin-product-qr-box.large { width: 220px; height: 220px; margin: 0; }
.admin-product-qr-box.large .admin-product-qr-img { width: 200px; height: 200px; }
.admin-product-link.full { max-width: none; white-space: normal; word-break: break-all; font-size: 13px; padding: 10px 12px; }
.admin-product-qr-tip { margin-top: 10px; }
@media (max-width: 640px) {
  .admin-product-qr-modal { padding: 12px; }
  .admin-product-qr-dialog { padding: 20px; border-radius: 20px; }
  .admin-product-qr-dialog-head { gap: 12px; }
  .admin-product-qr-dialog h3 { font-size: 20px; }
  .admin-product-qr-result-inner { grid-template-columns: 1fr; }
  .admin-product-qr-box.large { margin: 0 auto; }
}

</style>

<section class="card table-wrap">
<table>
<thead><tr><th>ID</th><th>LOGO</th><th>项目</th><th>简介</th><th>资源统计</th><th>显示</th><th>操作</th></tr></thead>
<tbody>
<?php foreach($rows as $r):
$st = project_stats((string)$r['project_code']);
$projectCode = (string)($r['project_code'] ?? '');
$productDownloadRel = '/download/?project=' . rawurlencode($projectCode);
?>
<tr>
<td><?=e((string)$r['id'])?></td>
<td>
<?php if (trim((string)($r['logo_url'] ?? '')) !== ''): ?>
  <img class="admin-project-logo" src="<?=e((string)$r['logo_url'])?>" alt="LOGO">
<?php else: ?>
  <span class="badge"><?=e(project_short_text((string)$r['icon_text'], 2))?></span>
<?php endif; ?>
<form class="mini-upload-form" method="post" enctype="multipart/form-data">
  <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
  <input type="hidden" name="op" value="quick_logo">
  <input type="hidden" name="project_code" value="<?=e((string)$r['project_code'])?>">
  <label class="mini-upload-btn">上传/更换<input type="file" name="logo_file" accept="image/png,image/jpeg,image/webp" onchange="this.form.submit()"></label>
</form>
</td>
<td><strong><?=e((string)$r['project_name'])?></strong><br><span class="muted"><?=e((string)$r['project_code'])?></span></td>
<td><?=e((string)$r['description'])?></td>
<td>
<span class="badge">下载 <?=e((string)$st['downloads'])?></span>
<span class="badge">固件 <?=e((string)$st['firmwares'])?></span>
<?php if($st['latest']): ?><span class="badge">最新 <?=e((string)$st['latest'])?></span><?php endif; ?>
</td>
<td><?= $r['is_enabled'] ? '显示' : '隐藏' ?></td>
<td class="actions">
<a class="btn secondary" href="/admin/projects.php?action=edit&id=<?=e((string)$r['id'])?>">编辑</a>
<a class="btn secondary" href="/admin/project_upload.php?project=<?=e($projectCode)?>">上传入口</a>
<a class="btn secondary" href="<?=e($productDownloadRel)?>" target="_blank">产品下载页</a>
<button class="btn secondary admin-copy-product-link" type="button" data-product-rel="<?=e($productDownloadRel)?>">复制产品链接</button>
<button class="btn secondary admin-product-qr-btn" type="button"
        data-project-name="<?=e((string)$r['project_name'])?>"
        data-project-code="<?=e($projectCode)?>"
        data-product-rel="<?=e($productDownloadRel)?>"
        data-qr-logo="<?=e((string)($r['logo_url'] ?? ''))?>">产品二维码</button>
<form class="admin-project-delete-form" method="post" onsubmit="return confirm('确定删除项目：<?=e((string)$r['project_name'])?> 吗？

注意：项目下还有下载资源或固件时，系统会阻止删除。')">
<input type="hidden" name="csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="op" value="delete"><input type="hidden" name="id" value="<?=e((string)$r['id'])?>">
<button class="btn danger" type="submit">删除项目</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</section>

<div class="admin-product-qr-modal" id="admin-product-qr-modal" hidden>
  <div class="admin-product-qr-mask" data-close="1"></div>
  <div class="admin-product-qr-dialog" role="dialog" aria-modal="true" aria-labelledby="admin-product-qr-title">
    <div class="admin-product-qr-dialog-head">
      <div>
        <h3 id="admin-product-qr-title">产品二维码</h3>
        <p id="admin-product-qr-sub">输入公网域名后，系统会自动生成该产品的专属下载页二维码。</p>
      </div>
      <button class="btn secondary admin-product-qr-close" type="button" data-close="1">关闭</button>
    </div>

    <label class="admin-product-public-label" for="admin-product-public-url">公网网址</label>
    <input id="admin-product-public-url" type="text" placeholder="例如：https://saichengs123.top">
    <div class="admin-product-url-hint">
      只填域名即可，不要填写 <strong>/download/</strong>。未填写 <strong>https://</strong> 时会自动补上。<br>
      将生成：<span class="admin-product-path-preview" id="admin-product-path-preview">/download/?project=项目代号</span>
    </div>

    <div class="admin-product-qr-actions">
      <button class="btn" type="button" id="admin-product-generate-qr">生成二维码</button>
      <button class="btn secondary" type="button" id="admin-product-copy-url">复制链接</button>
      <button class="btn secondary" type="button" id="admin-product-download-qr">下载二维码</button>
    </div>

    <div class="admin-product-qr-result" id="admin-product-qr-result" hidden>
      <div class="admin-product-qr-result-inner">
        <div class="admin-product-qr-box large"><img class="admin-product-qr-img" id="admin-product-qr-preview" src="" alt="产品二维码"></div>
        <div>
          <code class="admin-product-link full" id="admin-product-final-url"></code>
          <div class="admin-product-qr-tip">用于包装盒、说明书和产品贴纸。扫码后进入该产品专属下载页。</div>
        </div>
      </div>
    </div>
  </div>
</div>

<script src="/assets/js/vendor/qrcode-generator-1.4.4.min.js"></script>
<script>
(function () {
  function showButtonText(btn, text) {
    if (!btn) return;
    var old = btn.getAttribute('data-old-text') || btn.textContent;
    btn.setAttribute('data-old-text', old);
    btn.textContent = text;
    window.setTimeout(function(){ btn.textContent = old; }, 1500);
  }

  function copyText(text, btn) {
    if (!text) return;
    if (navigator.clipboard && window.isSecureContext) {
      navigator.clipboard.writeText(text).then(function(){ showButtonText(btn, '已复制'); }).catch(function(){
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
    if (ok) showButtonText(btn, '已复制');
    else window.prompt('自动复制失败，请手动复制：', text);
  }

  function normalizePublicBase(input) {
    var raw = String(input || '').trim();
    if (!raw) throw new Error('请输入公网网址。');
    raw = raw.replace(/\\/g, '/');
    if (!/^https?:\/\//i.test(raw)) raw = 'https://' + raw;

    var u;
    try { u = new URL(raw); } catch (e) { throw new Error('网址格式不正确，请输入例如：https://saichengs123.top'); }
    if (u.protocol !== 'http:' && u.protocol !== 'https:') throw new Error('网址必须以 http:// 或 https:// 开头。');
    if (!u.hostname || u.hostname.indexOf('.') < 0) throw new Error('请输入有效公网域名，例如：https://saichengs123.top');
    if (/^(localhost|127\.0\.0\.1)$/i.test(u.hostname)) throw new Error('不能使用本机地址，请输入公网域名。');
    if (/^(10\.|192\.168\.|172\.(1[6-9]|2\d|3[0-1])\.)/.test(u.hostname)) throw new Error('不能使用内网 IP，请输入公网域名。');

    return u.origin.replace(/\/+$/, '');
  }

  function buildProductUrl(publicBase, productRel) {
    var rel = String(productRel || '').trim();
    if (!rel) throw new Error('产品路径为空。');
    if (rel.charAt(0) !== '/') rel = '/' + rel;
    return publicBase.replace(/\/+$/, '') + rel;
  }

  var rememberedBase = '';
  var currentProduct = null;
  var currentFinalUrl = '';

  var modal = document.getElementById('admin-product-qr-modal');
  var input = document.getElementById('admin-product-public-url');
  var title = document.getElementById('admin-product-qr-title');
  var sub = document.getElementById('admin-product-qr-sub');
  var generateBtn = document.getElementById('admin-product-generate-qr');
  var copyBtn = document.getElementById('admin-product-copy-url');
  var downloadBtn = document.getElementById('admin-product-download-qr');
  var result = document.getElementById('admin-product-qr-result');
  var preview = document.getElementById('admin-product-qr-preview');
  var finalUrlEl = document.getElementById('admin-product-final-url');
  var pathPreviewEl = document.getElementById('admin-product-path-preview');

  function openModal(btn) {
    currentProduct = {
      name: btn.getAttribute('data-project-name') || '',
      code: btn.getAttribute('data-project-code') || '',
      rel: btn.getAttribute('data-product-rel') || '',
      logo: btn.getAttribute('data-qr-logo') || ''
    };
    currentFinalUrl = '';
    if (title) title.textContent = '产品二维码：' + (currentProduct.name || currentProduct.code || '当前项目');
    if (sub) sub.textContent = '输入公网域名后，系统会自动生成该产品的专属下载页二维码。';
    if (pathPreviewEl) pathPreviewEl.textContent = currentProduct.rel || '/download/?project=项目代号';
    if (input) input.value = rememberedBase || '';
    if (result) result.hidden = true;
    if (preview) preview.removeAttribute('src');
    if (finalUrlEl) finalUrlEl.textContent = '';
    if (downloadBtn) downloadBtn.disabled = true;
    if (modal) modal.hidden = false;
    setTimeout(function(){ if (input) input.focus(); }, 30);
  }

  function closeModal() {
    if (modal) modal.hidden = true;
  }

  document.querySelectorAll('[data-close]').forEach(function(el){
    el.addEventListener('click', closeModal);
  });
  document.addEventListener('keydown', function(e){ if (e.key === 'Escape') closeModal(); });

  document.querySelectorAll('.admin-product-qr-btn').forEach(function(btn){
    btn.addEventListener('click', function(){ openModal(btn); });
  });

  document.querySelectorAll('.admin-copy-product-link[data-product-rel]').forEach(function(btn){
    btn.addEventListener('click', function(){
      try {
        var defaultText = rememberedBase || '';
        var entered = window.prompt('请输入公网网址，例如：https://saichengs123.top\n系统会自动拼接产品下载路径。', defaultText);
        if (entered === null) return;
        var base = normalizePublicBase(entered);
        rememberedBase = base;
        copyText(buildProductUrl(base, btn.getAttribute('data-product-rel') || ''), btn);
      } catch (e) {
        alert(e.message || '网址不合法。');
      }
    });
  });

  if (input) {
    input.addEventListener('keydown', function(e){
      if (e.key === 'Enter') {
        e.preventDefault();
        if (generateBtn) generateBtn.click();
      }
    });
  }

  if (generateBtn) {
    generateBtn.addEventListener('click', function(){
      try {
        if (!currentProduct) return;
        var base = normalizePublicBase(input ? input.value : '');
        rememberedBase = base;
        currentFinalUrl = buildProductUrl(base, currentProduct.rel);
        renderProductQr(preview, currentFinalUrl, currentProduct.logo);
        if (finalUrlEl) finalUrlEl.textContent = currentFinalUrl;
        if (result) result.hidden = false;
        if (downloadBtn) downloadBtn.disabled = false;
      } catch (e) {
        alert(e.message || '网址不合法。');
      }
    });
  }

  if (copyBtn) {
    copyBtn.addEventListener('click', function(){
      try {
        if (!currentFinalUrl) {
          if (!currentProduct) return;
          var base = normalizePublicBase(input ? input.value : '');
          rememberedBase = base;
          currentFinalUrl = buildProductUrl(base, currentProduct.rel);
          if (finalUrlEl) finalUrlEl.textContent = currentFinalUrl;
        }
        copyText(currentFinalUrl, copyBtn);
      } catch (e) {
        alert(e.message || '网址不合法。');
      }
    });
  }

  if (downloadBtn) {
    downloadBtn.disabled = true;
    downloadBtn.addEventListener('click', function(){
      if (!preview || !preview.src) {
        alert('请先生成二维码。');
        return;
      }
      var code = currentProduct && currentProduct.code ? currentProduct.code : 'product';
      var safeCode = String(code).replace(/[^A-Za-z0-9_-]+/g, '_') || 'product';
      var a = document.createElement('a');
      a.href = preview.src;
      a.download = safeCode + '_product_qr.png';
      document.body.appendChild(a);
      a.click();
      document.body.removeChild(a);
      showButtonText(downloadBtn, '已下载');
    });
  }

  if (typeof qrcode !== 'function') return;

  function loadImage(src) {
    return new Promise(function(resolve) {
      var s = (src || '').trim();
      if (!s) return resolve(null);
      var img = new Image();
      img.decoding = 'async';
      img.onload = function(){ resolve(img); };
      img.onerror = function(){ resolve(null); };
      img.src = s;
    });
  }

  function roundedRect(ctx, x, y, w, h, r) {
    var rr = Math.max(0, Math.min(r, Math.min(w, h) / 2));
    ctx.beginPath();
    ctx.moveTo(x + rr, y);
    ctx.arcTo(x + w, y, x + w, y + h, rr);
    ctx.arcTo(x + w, y + h, x, y + h, rr);
    ctx.arcTo(x, y + h, x, y, rr);
    ctx.arcTo(x, y, x + w, y, rr);
    ctx.closePath();
  }

  function renderProductQr(el, value, logoSrc) {
    if (!el || !value) return;

    var qr = qrcode(0, 'H');
    qr.addData(value, 'Byte');
    qr.make();

    var modules = qr.getModuleCount ? qr.getModuleCount() : 29;
    var cell = Math.max(2, Math.floor(176 / modules));
    var margin = 2;
    var qrSize = (modules + margin * 2) * cell;
    var canvas = document.createElement('canvas');
    canvas.width = qrSize;
    canvas.height = qrSize;
    var ctx = canvas.getContext('2d');
    if (!ctx) return;

    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, qrSize, qrSize);
    ctx.fillStyle = '#111111';
    for (var r = 0; r < modules; r++) {
      for (var c = 0; c < modules; c++) {
        if (qr.isDark(r, c)) ctx.fillRect((c + margin) * cell, (r + margin) * cell, cell, cell);
      }
    }

    loadImage(logoSrc).then(function(logoImg){
      if (logoImg) {
        var logoSize = Math.max(34, Math.round(qrSize * 0.23));
        var lx = Math.round((qrSize - logoSize) / 2);
        var ly = Math.round((qrSize - logoSize) / 2);
        roundedRect(ctx, lx - 5, ly - 5, logoSize + 10, logoSize + 10, 13);
        ctx.fillStyle = '#ffffff';
        ctx.fill();
        roundedRect(ctx, lx, ly, logoSize, logoSize, 10);
        ctx.save();
        ctx.clip();
        ctx.drawImage(logoImg, lx, ly, logoSize, logoSize);
        ctx.restore();
      }
      el.src = canvas.toDataURL('image/png');
      el.setAttribute('width', String(qrSize));
      el.setAttribute('height', String(qrSize));
    }).catch(function(){ el.src = canvas.toDataURL('image/png'); });
  }
})();
</script>
<?php endif; require __DIR__ . '/../includes/admin_footer.php'; ?>
