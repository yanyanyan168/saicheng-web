<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/project_lib.php';
require_once __DIR__ . '/../includes/admin_project_logo.php';

if (!project_schema_ready()) {
    flash_set('请先准备项目资料。', 'err');
    redirect('/admin/project_setup.php');
}

$projectOptions = project_options();
$project = project_code_clean($_GET['project'] ?? ($_POST['project_code'] ?? ''));
if ($project === '' || !isset($projectOptions[$project])) {
    $project = (string)(array_key_first($projectOptions) ?: 'Common');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $postProject = project_code_clean($_POST['project_code'] ?? $project);
    try {
        if ($postProject === '' || !isset($projectOptions[$postProject])) {
            throw new RuntimeException('请选择正确的产品项目。');
        }
        $logoUrl = admin_save_project_logo($_FILES['logo_file'] ?? [], $postProject);
        if ($logoUrl === '') {
            throw new RuntimeException('请先选择产品 LOGO 图片。');
        }
        db_exec('UPDATE projects SET logo_url=? WHERE project_code=?', [$logoUrl, $postProject]);
        flash_set($projectOptions[$postProject] . ' 的产品 LOGO 已保存，APP 下载二维码会自动使用新 LOGO。');
        redirect('/admin/project_logo.php?project=' . rawurlencode($postProject));
    } catch (Throwable $e) {
        flash_set($e->getMessage(), 'err');
        redirect('/admin/project_logo.php?project=' . rawurlencode($postProject ?: $project));
    }
}

$projectRow = db_fetch_one('SELECT * FROM projects WHERE project_code=?', [$project]) ?: [];
$page_title = '更换产品 LOGO';
require __DIR__ . '/../includes/admin_header.php';
?>
<h1>更换产品 LOGO</h1>
<p class="page-subtitle">这个 LOGO 会显示在该产品 APP 下载二维码中间。只需要选择产品、选择图片、保存即可。</p>

<section class="simple-steps">
  <div class="simple-step">1. 选择产品<small>例如 M80、M90 或通用资源</small></div>
  <div class="simple-step">2. 选择 LOGO 图片<small>建议正方形 PNG/JPG/WEBP</small></div>
  <div class="simple-step">3. 保存并检查<small>保存后到下载页查看二维码效果</small></div>
</section>

<section class="card logo-admin-card">
  <form method="post" enctype="multipart/form-data" class="form-grid logo-page-form" data-logo-form>
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">

    <label class="full">所属产品项目
      <select name="project_code" id="logo-project-select">
        <?php foreach ($projectOptions as $code => $name): ?>
          <option value="<?=e($code)?>" <?= $project === $code ? 'selected' : '' ?>><?=e($name)?> (<?=e($code)?>)</option>
        <?php endforeach; ?>
      </select>
      <span class="field-tip">先选哪个产品要更换 LOGO。</span>
    </label>

    <div class="logo-page-preview full">
      <div class="logo-preview-box logo-page-preview-box">
        <div class="logo-upload-preview" data-logo-preview>
          <?php if (trim((string)($projectRow['logo_url'] ?? '')) !== ''): ?>
            <img src="<?=e((string)$projectRow['logo_url'])?>" alt="当前产品 LOGO">
          <?php else: ?>
            <span><?=e(project_short_text((string)($projectRow['icon_text'] ?? $project), 2))?></span>
          <?php endif; ?>
        </div>
        <div>
          <strong>当前 LOGO / 新图预览</strong>
          <small>选择图片后这里会立即预览；点“保存产品 LOGO”后才会正式生效。</small>
        </div>
      </div>
    </div>

    <label class="full">选择图片</label>
    <div class="upload-drop full logo-drop-zone" data-logo-drop>
      <input class="upload-native" type="file" name="logo_file" accept="image/png,image/jpeg,image/webp" required data-logo-file>
      <div class="upload-drop-main">把图片拖到这里，或点击下方按钮选择图片</div>
      <div class="upload-choose-btn">选择 LOGO 图片</div>
      <div class="upload-drop-sub">支持 PNG、JPG、WEBP，建议正方形图片，大小不超过 2MB。</div>
      <div class="upload-drop-sub">系统会自动处理文件名，文员不用管服务器目录。</div>
      <div class="upload-drop-name" data-logo-status>未选择图片</div>
    </div>

    <div class="full actions form-submit-row">
      <button class="btn big-save" type="submit" data-logo-submit>保存产品 LOGO</button>
      <a class="btn secondary" href="/admin/">返回后台首页</a>
      <a class="btn secondary" href="/download/" target="_blank">查看下载页</a>
    </div>
  </form>
</section>

<section class="card">
  <h3 style="margin-top:0;">操作提示</h3>
  <div class="friendly-tips">
    <p><b>选错图片：</b>重新选择一张，再点保存即可覆盖。</p>
    <p><b>看效果：</b>保存后打开下载页，看二维码中间是否变成新 LOGO。</p>
  </div>
</section>

<script>
(function(){
  var select = document.getElementById('logo-project-select');
  if(select){
    select.addEventListener('change', function(){
      var url = new URL(window.location.href);
      url.searchParams.set('project', select.value);
      window.location.href = url.toString();
    });
  }
  document.querySelectorAll('[data-logo-form]').forEach(function(form){
    var file = form.querySelector('[data-logo-file]');
    var status = form.querySelector('[data-logo-status]');
    var preview = form.querySelector('[data-logo-preview]');
    var submit = form.querySelector('[data-logo-submit]');
    var drop = form.querySelector('[data-logo-drop]');
    function refreshLogoPreview(){
      var f = file && file.files && file.files[0];
      if(!f){
        if(status) status.textContent = '未选择图片';
        if(drop) drop.classList.remove('has-file');
        return;
      }
      if(status) status.textContent = '已选择：' + f.name + '，点“保存产品 LOGO”完成上传。';
      if(drop) drop.classList.add('has-file');
      if(preview && f.type && f.type.indexOf('image/') === 0){
        var reader = new FileReader();
        reader.onload = function(e){ preview.innerHTML = '<img src="'+e.target.result+'" alt="新 LOGO 预览">'; };
        reader.readAsDataURL(f);
      }
    }
    if(file){
      file.addEventListener('change', refreshLogoPreview);
    }
    if(drop && file){
      ['dragenter','dragover'].forEach(function(evt){
        drop.addEventListener(evt, function(e){
          e.preventDefault();
          e.stopPropagation();
          drop.classList.add('dragover');
          if(e.dataTransfer) e.dataTransfer.dropEffect = 'copy';
        });
      });
      ['dragleave','drop'].forEach(function(evt){
        drop.addEventListener(evt, function(e){
          e.preventDefault();
          e.stopPropagation();
          drop.classList.remove('dragover');
        });
      });
      drop.addEventListener('drop', function(e){
        var files = e.dataTransfer && e.dataTransfer.files;
        if(!files || files.length === 0) return;
        file.files = files;
        file.dispatchEvent(new Event('change', { bubbles: true }));
      });
    }
    form.addEventListener('submit', function(){
      if(submit){ submit.textContent = '正在保存...'; submit.disabled = true; }
      if(status){ status.textContent = '正在上传，请稍等...'; }
    });
  });
})();
</script>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
