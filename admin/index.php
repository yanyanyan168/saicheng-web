<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/project_lib.php';

$page_title = '后台首页';
$downloadCount = db_fetch_one("SELECT COUNT(*) c FROM download_items")['c'] ?? 0;
$firmwareCount = db_fetch_one("SELECT COUNT(*) c FROM firmware_versions")['c'] ?? 0;
$newsCount = db_fetch_one("SELECT COUNT(*) c FROM news_items")['c'] ?? 0;
$blogCount = db_fetch_one("SELECT COUNT(*) c FROM blog_posts")['c'] ?? 0;
$projectReady = project_schema_ready();
$projectCount = $projectReady ? (db_fetch_one("SELECT COUNT(*) c FROM projects")['c'] ?? 0) : 0;

require __DIR__ . '/../includes/admin_header.php';
?>
<section class="welcome-card">
  <div>
    <h1>后台管理</h1>
    <p>看不懂的地方不用填，系统会自动处理。上传完成后，记得点“查看前台效果”确认一下。</p>
  </div>
  <a class="btn secondary" href="/download/index.php" target="_blank">查看前台效果</a>
</section>

<?php if (!$projectReady): ?>
<section class="card">
  <h2>需要先点一次：准备项目资料</h2>
  <div class="help">这个操作只需要做一次。点完后，系统会自动把项目资料准备好，不会删除已有内容。</div>
  <div class="actions" style="margin-top:12px">
    <a class="btn green" href="/admin/project_setup.php">一键准备</a>
  </div>
</section>
<?php endif; ?>

<section class="card clean-card">
  <h2>我要做什么？</h2>
  <div class="task-grid">
    <a class="task-card blue" href="/admin/downloads.php?action=new&category=android">
      <span class="task-icon">📱</span>
      <strong>上传安卓 APP</strong>
      <small>选择 APK 文件，填写名称和版本，然后保存。</small>
    </a>
    <a class="task-card pink" href="/admin/downloads.php?action=new&category=ios">
      <span class="task-icon">🍎</span>
      <strong>添加苹果下载</strong>
      <small>粘贴 App Store 或 TestFlight 链接。普通苹果用户不要上传 IPA。</small>
    </a>
    <a class="task-card green" href="/admin/downloads.php?action=new&category=docs">
      <span class="task-icon">📄</span>
      <strong>上传说明书</strong>
      <small>上传 PDF、Word、Excel 等资料文件。</small>
    </a>
    <a class="task-card orange" href="/admin/firmware.php?action=new">
      <span class="task-icon">📦</span>
      <strong>上传固件包</strong>
      <small>上传 BIN、HEX、ZIP 文件。不确定时不要勾“强制更新”。</small>
    </a>
    <a class="task-card purple" href="/admin/blog.php">
      <span class="task-icon">📝</span>
      <strong>新增技术文章</strong>
      <small>发布产品应用、常见问题和技术说明。英文不会写也可以先不填。</small>
    </a>
    <a class="task-card logo" href="/admin/project_logo.php">
      <span class="task-icon">🖼️</span>
      <strong>更换产品 LOGO</strong>
      <small>每个产品都可以上传自己的 LOGO，二维码中间会自动使用。</small>
    </a>
  </div>
</section>

<section class="card clean-card">
  <h2>已经上传的内容</h2>
  <div class="manage-list">
    <a href="/admin/downloads.php"><span>APP / 说明书 / 工具资料</span><b><?=e((string)$downloadCount)?> 个</b></a>
    <a href="/admin/firmware.php"><span>固件包</span><b><?=e((string)$firmwareCount)?> 个</b></a>
    <a href="/admin/projects.php"><span>产品项目</span><b><?=e((string)$projectCount)?> 个</b></a>
    <a href="/admin/news.php"><span>公告</span><b><?=e((string)$newsCount)?> 条</b></a>
    <a href="/admin/blog.php"><span>技术文章</span><b><?=e((string)$blogCount)?> 篇</b></a>
  </div>
</section>

<section class="card clean-card">
  <h2>不会出错的小提示</h2>
  <div class="friendly-tips">
    <p><b>上传前：</b>先确认文件是最终版本，不要上传临时文件。</p>
    <p><b>上传后：</b>点“查看前台效果”，用手机或电脑试一下能不能打开。</p>
    <p><b>上传错了：</b>进入“已经上传的内容”，找到那一项，点编辑或删除。</p>
    <p><b>苹果下载：</b>一般只填 App Store 或 TestFlight 链接，不要把 IPA 当安卓 APP 上传。</p>
    <p><b>技术文章：</b>中文先写好即可，英文不会写可以空着，后续再补。</p>
  </div>
</section>

<div class="admin-bottom-tools">
  <a href="/admin/project_setup.php">技术维护</a>
  <span>平时不用点，只有技术人员要求时使用。</span>
</div>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
