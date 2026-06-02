<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();
require_once __DIR__ . '/../includes/project_lib.php';

function setup_safe_ident(string $name): string
{
    if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
        throw new RuntimeException('非法表名或字段名：' . $name);
    }
    return $name;
}

function setup_sql_quote(string $value): string
{
    return db()->quote($value);
}

function setup_short_text(string $text, int $len = 2): string
{
    $text = trim($text);
    if ($text === '') return '';
    if (function_exists('mb_substr')) {
        return mb_substr($text, 0, $len, 'UTF-8');
    }
    return substr($text, 0, $len);
}


function maintenance_password_hash_value(): string
{
    /*
     * 技术维护二级密码。
     * 默认二级密码：888888
     * 如需修改，可由技术人员在 data/site_settings.php 中增加/修改：
     * ['setting_key' => 'maintenance_password_hash', 'setting_value' => password_hash生成值]
     */
    $defaultHash = '$2y$12$6TcSprp8I4/dHibc2DhDPuPreRm2SeWu6nDzelESCXWtJD1ZYB7Pq';
    try {
        foreach (store_read_rows('site_settings') as $row) {
            if (($row['setting_key'] ?? '') === 'maintenance_password_hash') {
                $hash = trim((string)($row['setting_value'] ?? ''));
                if ($hash !== '') return $hash;
            }
        }
    } catch (Throwable $e) {
        // 数据文件异常时退回默认二级密码，避免维护入口彻底不可用。
    }
    return $defaultHash;
}

function maintenance_password_ok(string $password): bool
{
    $password = trim($password);
    if ($password === '') return false;
    return password_verify($password, maintenance_password_hash_value());
}

function setup_column_exists(string $table, string $column): bool
{
    $table = setup_safe_ident($table);
    $column = setup_safe_ident($column);

    /*
     * MariaDB 的 SHOW COLUMNS ... LIKE 在部分 PDO/native prepare 环境下
     * 不接受 ? 占位符，所以这里使用 db()->quote() 后拼接。
     */
    $rows = db_fetch_all("SHOW COLUMNS FROM `$table` LIKE " . setup_sql_quote($column));
    return count($rows) > 0;
}

function setup_index_exists(string $table, string $index): bool
{
    $table = setup_safe_ident($table);
    $index = setup_safe_ident($index);

    /*
     * 避免 SHOW INDEX ... WHERE Key_name=? 的占位符兼容问题。
     */
    $rows = db_fetch_all("SHOW INDEX FROM `$table`");
    foreach ($rows as $r) {
        if (($r['Key_name'] ?? '') === $index) {
            return true;
        }
    }
    return false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $isMaintenanceMode = project_schema_ready();
    if ($isMaintenanceMode && ($_POST['confirm_maintenance'] ?? '') !== '1') {
        flash_set('没有勾选确认，系统没有执行任何操作。', 'err');
        redirect('/admin/project_setup.php');
    }
    if ($isMaintenanceMode && !maintenance_password_ok((string)($_POST['maintenance_password'] ?? ''))) {
        flash_set('二级密码不正确，系统没有执行任何操作。', 'err');
        redirect('/admin/project_setup.php');
    }
    try {
        db_exec("CREATE TABLE IF NOT EXISTS projects (
            id INT AUTO_INCREMENT PRIMARY KEY,
            project_code VARCHAR(80) NOT NULL UNIQUE,
            project_name VARCHAR(160) NOT NULL,
            description TEXT,
            icon_text VARCHAR(20) DEFAULT '',
            sort_order INT DEFAULT 0,
            is_enabled TINYINT(1) DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_enabled(is_enabled),
            INDEX idx_sort(sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        if (!setup_column_exists('download_items', 'project_code')) {
            db_exec("ALTER TABLE download_items ADD COLUMN project_code VARCHAR(80) DEFAULT '' AFTER category");
        }
        if (!setup_column_exists('firmware_versions', 'project_code')) {
            db_exec("ALTER TABLE firmware_versions ADD COLUMN project_code VARCHAR(80) DEFAULT '' AFTER device");
        }
        if (!setup_index_exists('download_items', 'idx_project_code')) {
            db_exec("ALTER TABLE download_items ADD INDEX idx_project_code(project_code)");
        }
        if (!setup_index_exists('firmware_versions', 'idx_project_code')) {
            db_exec("ALTER TABLE firmware_versions ADD INDEX idx_project_code(project_code)");
        }

        $codes = [];

        foreach (db_fetch_all("SELECT id, product, file_url, project_code FROM download_items") as $r) {
            $code = trim((string)($r['project_code'] ?? ''));
            if ($code === '') $code = trim((string)($r['product'] ?? ''));
            if ($code === '') $code = project_infer_from_url((string)($r['file_url'] ?? ''));
            $code = project_code_clean($code);
            $codes[$code] = true;
            db_exec("UPDATE download_items SET project_code=? WHERE id=?", [$code, (int)$r['id']]);
        }

        foreach (db_fetch_all("SELECT id, device, file_url, project_code FROM firmware_versions") as $r) {
            $code = trim((string)($r['project_code'] ?? ''));
            if ($code === '') $code = trim((string)($r['device'] ?? ''));
            if ($code === '') $code = project_infer_from_url((string)($r['file_url'] ?? ''));
            $code = project_code_clean($code);
            $codes[$code] = true;
            db_exec("UPDATE firmware_versions SET project_code=? WHERE id=?", [$code, (int)$r['id']]);
        }

        if (!$codes) {
            $codes['M80'] = true;
            $codes['Common'] = true;
        }

        foreach (array_keys($codes) as $code) {
            $name = $code === 'Common' ? '通用资源' : $code . ' 项目';
            $desc = $code === 'Common' ? '通用文档、工具和插件资源。' : $code . ' 项目相关 APP、固件、文档和工具。';
            db_exec("INSERT INTO projects(project_code, project_name, description, icon_text, sort_order, is_enabled)
                     VALUES(?,?,?,?,?,1)
                     ON DUPLICATE KEY UPDATE project_name=VALUES(project_name)",
                     [$code, $name, $desc, setup_short_text($code, 2), $code === 'Common' ? 0 : 10]);
            project_ensure_dirs($code);
        }

        flash_set('项目资料已准备好');
        redirect('/admin/projects.php');
    } catch (Throwable $e) {
        flash_set('准备失败：' . $e->getMessage(), 'err');
        redirect('/admin/project_setup.php');
    }
}

$readyNow = project_schema_ready();
$storageChecks = function_exists('storage_permission_checks') ? storage_permission_checks() : [];
$page_title = $readyNow ? '技术维护' : '项目资料准备';
require __DIR__ . '/../includes/admin_header.php';
?>
<h1><?= $readyNow ? '技术维护' : '项目资料准备' ?></h1>
<section class="card">
<?php if ($readyNow): ?>
  <h2>这个页面平时不用点</h2>
  <p class="help">项目资料已经是正常状态。这里是给技术人员在数据异常时使用的维护入口，普通上传 APP、说明书、固件不需要进入这里。</p>
  <div class="friendly-tips">
    <p><b>什么时候才用？</b>只有出现“项目不显示”“上传入口提示项目资料没准备好”“技术人员让你点”时才用。</p>
    <p><b>会不会删除文件？</b>不会主动删除已经上传的文件，但它属于维护操作，没必要就不要点。</p>
  </div>
  <form method="post" onsubmit="return confirm('这是维护操作。平时不需要执行，确定继续吗？');">
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <label class="full"><input id="confirmMaintenance" type="checkbox" name="confirm_maintenance" value="1" required> 我确认现在需要做项目资料维护</label>
    <div id="maintenancePasswordBox" style="display:none">
      <label class="full">二级密码
        <input id="maintenancePasswordInput" type="password" name="maintenance_password" autocomplete="off" placeholder="请输入二级密码">
        <span class="field-tip">不知道密码就不要操作。这个密码只给技术人员使用。</span>
      </label>
      <div class="actions" style="margin-top:12px">
        <button class="btn danger" type="submit">确认维护</button>
        <a class="btn secondary" href="/admin/">返回后台首页</a>
      </div>
    </div>
    <div id="maintenanceBackOnly" class="actions" style="margin-top:12px">
      <a class="btn secondary" href="/admin/">返回后台首页</a>
    </div>
  </form>
  <script>
  (function(){
    var checkbox = document.getElementById('confirmMaintenance');
    var box = document.getElementById('maintenancePasswordBox');
    var input = document.getElementById('maintenancePasswordInput');
    var backOnly = document.getElementById('maintenanceBackOnly');
    function refreshMaintenancePasswordBox(){
      var checked = checkbox && checkbox.checked;
      if(box){ box.style.display = checked ? 'block' : 'none'; }
      if(backOnly){ backOnly.style.display = checked ? 'none' : 'flex'; }
      if(input){ input.required = !!checked; if(!checked){ input.value = ''; } }
    }
    if(checkbox){
      checkbox.addEventListener('change', refreshMaintenancePasswordBox);
      refreshMaintenancePasswordBox();
    }
  })();
  </script>
<?php else: ?>
  <h2>第一次使用，需要先准备项目资料</h2>
  <p class="help">这个操作只需要点一次。系统会自动准备项目资料，方便后续上传 APP、说明书和固件。不会删除已有内容。</p>
  <form method="post">
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <div class="actions" style="margin-top:12px">
      <button class="btn green" type="submit">开始准备</button>
      <a class="btn secondary" href="/admin/">返回后台首页</a>
    </div>
  </form>
<?php endif; ?>
</section>

<section class="card">
  <h2>上传权限检查</h2>
  <p class="help">如果上传产品 LOGO、APP、说明书或固件失败，通常就是下面某个目录没有写入权限。正常状态应全部显示“正常”。</p>
  <div class="table-wrap">
    <table>
      <thead><tr><th>项目</th><th>状态</th><th>服务器目录</th></tr></thead>
      <tbody>
      <?php foreach ($storageChecks as $check): ?>
        <tr>
          <td><?=e((string)$check['label'])?></td>
          <td><?= $check['ok'] ? '<span class="badge">正常</span>' : '<span class="badge danger">需要处理</span>' ?></td>
          <td><span class="muted"><?=e((string)$check['path'])?></span></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="help">如果显示“需要处理”，请让技术人员在群晖 File Station 或 SSH 中给对应目录写入权限。管理人员不用自己处理。</p>
</section>
<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
