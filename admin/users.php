<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

/*
 * 后台账号管理
 *
 * 设计目标：
 * 1. 账号和密码存放在数据文件/数据库中，后续迁移到香港服务器时可随数据一起迁移。
 * 2. 不开放注册，不做客户会员系统；后台账号只能由管理员创建。
 * 3. 远程后台建议由 Cloudflare Zero Trust 先保护，本页面只负责应用内部账号管理。
 */

$currentAdmin = current_admin();
$isAdmin = $currentAdmin && (($currentAdmin['role'] ?? '') === 'admin');

function admin_users_all(): array
{
    $rows = db_fetch_all('SELECT * FROM admin_users ORDER BY id ASC');
    return array_map(static fn($u) => admin_normalize_user($u), $rows);
}

function admin_users_find(int $id): ?array
{
    return admin_normalize_user(db_fetch_one('SELECT * FROM admin_users WHERE id = ?', [$id]));
}

function admin_username_exists(string $username, int $exceptId = 0): bool
{
    $rows = db_fetch_all('SELECT * FROM admin_users');
    foreach ($rows as $row) {
        if ((int)($row['id'] ?? 0) === $exceptId) continue;
        if (strcasecmp((string)($row['username'] ?? ''), $username) === 0) {
            return true;
        }
    }
    return false;
}

function admin_active_admin_count(): int
{
    $count = 0;
    foreach (admin_users_all() as $user) {
        if (($user['role'] ?? '') === 'admin' && (int)($user['is_enabled'] ?? 0) === 1) {
            $count++;
        }
    }
    return $count;
}

function admin_password_policy_ok(string $password, ?string &$error = null): bool
{
    if (strlen($password) < 8) {
        $error = '密码至少需要 8 位。';
        return false;
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $error = '密码建议同时包含字母和数字。';
        return false;
    }
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $op = (string)($_POST['op'] ?? '');

    try {
        if ($op === 'change_my_password') {
            $oldPassword = (string)($_POST['old_password'] ?? '');
            $newPassword = (string)($_POST['new_password'] ?? '');
            $newPassword2 = (string)($_POST['new_password2'] ?? '');

            $fresh = admin_users_find((int)($currentAdmin['id'] ?? 0));
            if (!$fresh || !password_verify($oldPassword, (string)$fresh['password_hash'])) {
                throw new RuntimeException('当前密码不正确。');
            }
            if ($newPassword !== $newPassword2) {
                throw new RuntimeException('两次输入的新密码不一致。');
            }
            $policyError = null;
            if (!admin_password_policy_ok($newPassword, $policyError)) {
                throw new RuntimeException((string)$policyError);
            }

            db_exec('UPDATE admin_users SET password_hash=? WHERE id=?', [password_hash($newPassword, PASSWORD_DEFAULT), (int)$fresh['id']]);
            flash_set('密码已修改，请妥善保存新密码。');
            redirect('/admin/users.php');
        }

        if (!$isAdmin) {
            throw new RuntimeException('只有管理员可以管理其他后台账号。');
        }

        if ($op === 'create_user') {
            $username = trim((string)($_POST['username'] ?? ''));
            $displayName = trim((string)($_POST['display_name'] ?? ''));
            $role = (string)($_POST['role'] ?? 'staff');
            $password = (string)($_POST['password'] ?? '');

            if (!preg_match('/^[A-Za-z0-9_\-]{3,40}$/', $username)) {
                throw new RuntimeException('账号只能使用字母、数字、下划线和短横线，长度 3-40 位。');
            }
            if (admin_username_exists($username)) {
                throw new RuntimeException('账号已存在。');
            }
            $role = in_array($role, ['admin', 'staff'], true) ? $role : 'staff';
            $policyError = null;
            if (!admin_password_policy_ok($password, $policyError)) {
                throw new RuntimeException((string)$policyError);
            }
            if ($displayName === '') {
                $displayName = $username;
            }

            db_exec('INSERT INTO admin_users(username,password_hash,display_name,role,is_enabled) VALUES(?,?,?,?,?)', [
                $username,
                password_hash($password, PASSWORD_DEFAULT),
                $displayName,
                $role,
                1,
            ]);
            flash_set('后台账号已创建。');
            redirect('/admin/users.php');
        }

        if ($op === 'update_user') {
            $id = (int)($_POST['id'] ?? 0);
            $user = admin_users_find($id);
            if (!$user) throw new RuntimeException('账号不存在。');

            $displayName = trim((string)($_POST['display_name'] ?? '')) ?: (string)$user['username'];
            $role = (string)($_POST['role'] ?? 'staff');
            $role = in_array($role, ['admin', 'staff'], true) ? $role : 'staff';
            $enabled = isset($_POST['is_enabled']) ? 1 : 0;

            if ((string)$user['role'] === 'admin' && (int)$user['is_enabled'] === 1 && ($role !== 'admin' || $enabled !== 1) && admin_active_admin_count() <= 1) {
                throw new RuntimeException('不能停用或降级最后一个启用状态的管理员。');
            }

            db_exec('UPDATE admin_users SET display_name=?,role=?,is_enabled=? WHERE id=?', [$displayName, $role, $enabled, $id]);
            flash_set('账号信息已保存。');
            redirect('/admin/users.php');
        }

        if ($op === 'reset_password') {
            $id = (int)($_POST['id'] ?? 0);
            $user = admin_users_find($id);
            if (!$user) throw new RuntimeException('账号不存在。');
            $password = (string)($_POST['password'] ?? '');
            $password2 = (string)($_POST['password2'] ?? '');
            if ($password !== $password2) {
                throw new RuntimeException('两次输入的新密码不一致。');
            }
            $policyError = null;
            if (!admin_password_policy_ok($password, $policyError)) {
                throw new RuntimeException((string)$policyError);
            }
            db_exec('UPDATE admin_users SET password_hash=? WHERE id=?', [password_hash($password, PASSWORD_DEFAULT), $id]);
            flash_set('密码已重置。');
            redirect('/admin/users.php');
        }

        if ($op === 'delete_user') {
            $id = (int)($_POST['id'] ?? 0);
            $user = admin_users_find($id);
            if (!$user) throw new RuntimeException('账号不存在。');
            if ($id === (int)($currentAdmin['id'] ?? 0)) {
                throw new RuntimeException('不能删除当前正在登录的账号。');
            }
            if ((string)$user['role'] === 'admin' && (int)$user['is_enabled'] === 1 && admin_active_admin_count() <= 1) {
                throw new RuntimeException('不能删除最后一个启用状态的管理员。');
            }
            db_exec('DELETE FROM admin_users WHERE id=?', [$id]);
            flash_set('账号已删除。');
            redirect('/admin/users.php');
        }
    } catch (Throwable $e) {
        flash_set($e->getMessage(), 'err');
        redirect('/admin/users.php');
    }
}

$page_title = '后台账号管理';
$users = admin_users_all();
require __DIR__ . '/../includes/admin_header.php';
?>
<h1>后台账号管理</h1>
<p class="page-subtitle">后台账号由管理员统一创建，不开放注册。迁移到香港服务器后，这些账号会随数据一起迁移。</p>

<section class="card">
  <h2>修改我的密码</h2>
  <p class="help">建议上线前立即修改默认密码。密码只保存哈希值，系统不会保存明文密码。</p>
  <form method="post" class="form-grid">
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <input type="hidden" name="op" value="change_my_password">
    <label>当前密码<input type="password" name="old_password" required autocomplete="current-password"></label>
    <label>新密码<input type="password" name="new_password" required autocomplete="new-password"></label>
    <label>再次输入新密码<input type="password" name="new_password2" required autocomplete="new-password"></label>
    <div class="full actions"><button class="btn" type="submit">修改我的密码</button></div>
  </form>
</section>

<?php if ($isAdmin): ?>
<section class="card">
  <h2>新增后台账号</h2>
  <p class="help">用于文员、技术人员等内部账号。不要给客户开放注册入口。</p>
  <form method="post" class="form-grid">
    <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
    <input type="hidden" name="op" value="create_user">
    <label>账号<input name="username" required placeholder="例如：staff01"></label>
    <label>显示名称<input name="display_name" placeholder="例如：文员小李"></label>
    <label>角色<select name="role"><option value="staff">文员</option><option value="admin">管理员</option></select></label>
    <label>初始密码<input type="password" name="password" required autocomplete="new-password" placeholder="至少 8 位，包含字母和数字"></label>
    <div class="full actions"><button class="btn green" type="submit">创建账号</button></div>
  </form>
</section>

<section class="card">
  <h2>账号列表</h2>
  <div class="help">管理员账号可管理账号；文员账号用于日常资源维护。不能删除或停用最后一个启用的管理员。</div>
  <div style="overflow:auto;margin-top:12px">
    <table class="admin-table" style="width:100%;border-collapse:collapse;min-width:860px">
      <thead>
        <tr>
          <th style="text-align:left;padding:10px;border-bottom:1px solid #e5e7eb">ID</th>
          <th style="text-align:left;padding:10px;border-bottom:1px solid #e5e7eb">账号</th>
          <th style="text-align:left;padding:10px;border-bottom:1px solid #e5e7eb">显示名称</th>
          <th style="text-align:left;padding:10px;border-bottom:1px solid #e5e7eb">角色</th>
          <th style="text-align:left;padding:10px;border-bottom:1px solid #e5e7eb">状态</th>
          <th style="text-align:left;padding:10px;border-bottom:1px solid #e5e7eb">上次登录</th>
          <th style="text-align:left;padding:10px;border-bottom:1px solid #e5e7eb">操作</th>
        </tr>
      </thead>
      <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td style="padding:10px;border-bottom:1px solid #eef2f7"><?=e((string)$u['id'])?></td>
          <td style="padding:10px;border-bottom:1px solid #eef2f7"><strong><?=e((string)$u['username'])?></strong></td>
          <td style="padding:10px;border-bottom:1px solid #eef2f7">
            <form method="post" class="actions" style="gap:6px;align-items:center;flex-wrap:nowrap">
              <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
              <input type="hidden" name="op" value="update_user">
              <input type="hidden" name="id" value="<?=e((string)$u['id'])?>">
              <input name="display_name" value="<?=e((string)$u['display_name'])?>" style="min-width:120px">
          </td>
          <td style="padding:10px;border-bottom:1px solid #eef2f7">
              <select name="role">
                <option value="staff" <?= $u['role']==='staff'?'selected':'' ?>>文员</option>
                <option value="admin" <?= $u['role']==='admin'?'selected':'' ?>>管理员</option>
              </select>
          </td>
          <td style="padding:10px;border-bottom:1px solid #eef2f7">
              <label style="display:flex;gap:6px;align-items:center"><input type="checkbox" name="is_enabled" value="1" <?= ((int)$u['is_enabled'] === 1) ? 'checked' : '' ?>> 启用</label>
          </td>
          <td style="padding:10px;border-bottom:1px solid #eef2f7"><?=e((string)($u['last_login_at'] ?: '-'))?></td>
          <td style="padding:10px;border-bottom:1px solid #eef2f7;white-space:nowrap">
              <button class="btn secondary" type="submit">保存</button>
            </form>
            <details style="display:inline-block;margin-left:6px">
              <summary class="btn secondary" style="cursor:pointer;display:inline-block">重置密码</summary>
              <form method="post" class="form-grid" style="margin-top:8px;min-width:260px;background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:12px;box-shadow:0 8px 20px rgba(15,23,42,.08)">
                <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                <input type="hidden" name="op" value="reset_password">
                <input type="hidden" name="id" value="<?=e((string)$u['id'])?>">
                <label class="full">新密码<input type="password" name="password" required autocomplete="new-password"></label>
                <label class="full">再次输入<input type="password" name="password2" required autocomplete="new-password"></label>
                <button class="btn" type="submit">确认重置</button>
              </form>
            </details>
            <?php if ((int)$u['id'] !== (int)$currentAdmin['id']): ?>
            <form method="post" style="display:inline" onsubmit="return confirm('确定删除账号：<?=e((string)$u['username'])?> 吗？');">
              <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
              <input type="hidden" name="op" value="delete_user">
              <input type="hidden" name="id" value="<?=e((string)$u['id'])?>">
              <button class="btn danger" type="submit">删除</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php else: ?>
<section class="card">
  <h2>权限说明</h2>
  <p class="help">当前账号不是管理员，只能修改自己的密码。如需新增、停用或重置其他账号，请联系管理员。</p>
</section>
<?php endif; ?>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
