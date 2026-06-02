<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/project_lib.php';

if (!project_schema_ready()) {
    flash_set('请先准备项目资料。', 'err');
    redirect('/admin/project_setup.php');
}

$projectOptions = project_options();
$project = project_code_clean($_GET['project'] ?? '');
if ($project === '' || !isset($projectOptions[$project])) {
    $project = (string)(array_key_first($projectOptions) ?: 'Common');
}

$projectRow = db_fetch_one('SELECT * FROM projects WHERE project_code=?', [$project]) ?: [];
$pageTitle = isset($projectOptions[$project]) ? ($projectOptions[$project] . ' (' . $project . ')') : $project;
$page_title = '项目上传入口';
require __DIR__ . '/../includes/admin_header.php';
?>
<div class="actions" style="justify-content:space-between">
  <div>
    <h1>项目上传入口</h1>
    <p class="page-subtitle">先选择产品项目，再选择要上传的内容。这里适合按项目一步一步维护资料。</p>
  </div>
  <a class="btn secondary" href="/admin/projects.php">返回项目管理</a>
</div>

<section class="simple-steps">
  <div class="simple-step">1. 选择项目<small>例如 M80、M90 或通用资源</small></div>
  <div class="simple-step">2. 选择操作<small>上传 APP、固件、说明书或 LOGO</small></div>
  <div class="simple-step">3. 保存后检查<small>点前台预览确认客户能打开</small></div>
</section>

<section class="card project-entry-card">
  <form method="get" class="form-grid project-picker-form">
    <label class="full">当前产品项目
      <select name="project" onchange="this.form.submit()">
        <?php foreach ($projectOptions as $code => $name): ?>
          <option value="<?=e($code)?>" <?= $project === $code ? 'selected' : '' ?>><?=e($name)?> (<?=e($code)?>)</option>
        <?php endforeach; ?>
      </select>
      <span class="field-tip">下面所有操作都会默认归到这个项目。</span>
    </label>
  </form>
  <div class="project-current-box">
    <div class="logo-upload-preview project-current-logo">
      <?php if (trim((string)($projectRow['logo_url'] ?? '')) !== ''): ?>
        <img src="<?=e((string)$projectRow['logo_url'])?>" alt="产品 LOGO">
      <?php else: ?>
        <span><?=e(project_short_text((string)($projectRow['icon_text'] ?? $project), 2))?></span>
      <?php endif; ?>
    </div>
    <div>
      <strong><?=e($pageTitle)?></strong>
      <p>选择下面的操作卡片，系统会自动带上这个项目，不需要文员再记路径。</p>
    </div>
  </div>
</section>

<section class="card clean-card">
  <h2>这个项目要做什么？</h2>
  <div class="task-grid project-action-grid">
    <a class="task-card blue" href="/admin/downloads.php?action=new&project=<?=e($project)?>&category=android">
      <span class="task-icon">📱</span>
      <strong>上传安卓 APP</strong>
      <small>选择 APK 文件，填写名称和版本，保存后到前台检查。</small>
    </a>
    <a class="task-card pink" href="/admin/downloads.php?action=new&project=<?=e($project)?>&category=ios">
      <span class="task-icon">🍎</span>
      <strong>添加苹果下载</strong>
      <small>粘贴 App Store 或 TestFlight 链接。普通用户不要上传 IPA。</small>
    </a>
    <a class="task-card green" href="/admin/downloads.php?action=new&project=<?=e($project)?>&category=docs">
      <span class="task-icon">📄</span>
      <strong>上传说明书</strong>
      <small>上传 PDF、Word、Excel 等资料文件。</small>
    </a>
    <a class="task-card orange" href="/admin/firmware.php?action=new&project=<?=e($project)?>">
      <span class="task-icon">📦</span>
      <strong>上传固件包</strong>
      <small>上传 BIN、HEX、ZIP 文件。不确定时不要勾强制更新。</small>
    </a>
    <a class="task-card logo" href="/admin/project_logo.php?project=<?=e($project)?>">
      <span class="task-icon">🖼️</span>
      <strong>更换产品 LOGO</strong>
      <small>LOGO 会显示在该项目 APP 下载二维码中间。</small>
    </a>
  </div>
</section>

<section class="card clean-card">
  <h2>文员操作提醒</h2>
  <div class="friendly-tips">
    <p><b>不知道传哪个：</b>先确认产品项目，再问清楚是 APP、固件还是说明书。</p>
    <p><b>上传完成：</b>打开前台下载页，用手机或电脑试一下是否能打开。</p>
    <p><b>传错了：</b>不要重复乱传，去“下载资源”或“固件管理”里编辑/删除。</p>
    <p><b>苹果下载：</b>优先填写 App Store 或 TestFlight 链接。</p>
  </div>
</section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
