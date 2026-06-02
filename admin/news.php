<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

function news_column_exists(string $column): bool
{
    try {
        $rows = db_fetch_all("SHOW COLUMNS FROM news_items LIKE " . db()->quote($column));
        return count($rows) > 0;
    } catch (Throwable $e) {
        return false;
    }
}

function news_schema_ensure(): void
{
    if (!news_column_exists('title_en')) {
        db_exec('ALTER TABLE news_items ADD COLUMN title_en VARCHAR(255) NULL AFTER title');
    }
    if (!news_column_exists('content_en')) {
        db_exec('ALTER TABLE news_items ADD COLUMN content_en TEXT NULL AFTER content');
    }
}

news_schema_ensure();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $op = $_POST['op'] ?? '';

    if ($op === 'delete') {
        db_exec('DELETE FROM news_items WHERE id=?', [(int)$_POST['id']]);
        flash_set('已删除公告。');
        redirect('/admin/news.php');
    }

    $id = (int)($_POST['id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $titleEn = trim($_POST['title_en'] ?? '');
    $contentEn = trim($_POST['content_en'] ?? '');
    $date = trim($_POST['news_date'] ?? date('Y-m-d'));
    $sort = (int)($_POST['sort_order'] ?? 0);
    $enabled = isset($_POST['is_enabled']) ? 1 : 0;

    if ($title === '') {
        flash_set('中文标题不能为空。', 'err');
        redirect('/admin/news.php');
    }

    if ($id > 0) {
        db_exec(
            'UPDATE news_items SET title=?,content=?,title_en=?,content_en=?,news_date=?,sort_order=?,is_enabled=? WHERE id=?',
            [$title, $content, $titleEn, $contentEn, $date, $sort, $enabled, $id]
        );
    } else {
        db_exec(
            'INSERT INTO news_items(title,content,title_en,content_en,news_date,sort_order,is_enabled) VALUES(?,?,?,?,?,?,?)',
            [$title, $content, $titleEn, $contentEn, $date, $sort, $enabled]
        );
    }

    flash_set('公告已保存。');
    redirect('/admin/news.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $edit = db_fetch_one('SELECT * FROM news_items WHERE id=?', [(int)$_GET['edit']]);
}

$rows = db_fetch_all('SELECT * FROM news_items ORDER BY news_date DESC,sort_order DESC,id DESC');
$page_title = '公告管理';
require __DIR__ . '/../includes/admin_header.php';
?>

<h1>公告管理</h1>
<section class="guide">
  <h3>中英文公告录入说明</h3>
  <ol>
    <li>中文标题为必填；英文标题和英文内容可选填。</li>
    <li>前台中文界面读取“中文标题/中文内容”，英文界面读取“英文标题/英文内容”。</li>
    <li>若英文字段留空，英文前台会回退显示中文内容。</li>
  </ol>
</section>

<section class="card">
<form method="post" class="form-grid">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="id" value="<?= e((string)($edit['id'] ?? 0)) ?>">

<label>中文标题
  <input name="title" value="<?= e((string)($edit['title'] ?? '')) ?>" required>
</label>
<label>公告日期
  <input name="news_date" type="date" value="<?= e((string)($edit['news_date'] ?? date('Y-m-d'))) ?>">
</label>

<label class="full">中文内容
  <textarea name="content"><?= e((string)($edit['content'] ?? '')) ?></textarea>
</label>

<label>英文标题
  <input name="title_en" value="<?= e((string)($edit['title_en'] ?? '')) ?>" placeholder="例如：Website Online">
</label>
<label>排序
  <input name="sort_order" type="number" value="<?= e((string)($edit['sort_order'] ?? 0)) ?>">
</label>

<label class="full">英文内容
  <textarea name="content_en" placeholder="例如：System is now online."><?= e((string)($edit['content_en'] ?? '')) ?></textarea>
</label>

<label>
  <input type="checkbox" name="is_enabled" value="1" <?= !isset($edit['is_enabled']) || $edit['is_enabled'] ? 'checked' : '' ?>> 启用显示
</label>

<div class="full actions">
  <button class="btn" type="submit">保存公告</button>
  <a class="btn secondary" href="/admin/news.php">清空表单</a>
</div>
</form>
</section>

<section class="card table-wrap">
<table>
  <thead>
    <tr>
      <th>日期</th>
      <th>中文公告</th>
      <th>英文公告</th>
      <th>显示</th>
      <th>操作</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e((string)$r['news_date']) ?></td>
      <td>
        <strong><?= e((string)$r['title']) ?></strong><br>
        <span class="muted"><?= e((string)$r['content']) ?></span>
      </td>
      <td>
        <strong><?= e((string)($r['title_en'] ?? '')) ?></strong><br>
        <span class="muted"><?= e((string)($r['content_en'] ?? '')) ?></span>
      </td>
      <td><?= (int)$r['is_enabled'] === 1 ? '显示' : '隐藏' ?></td>
      <td class="actions">
        <a class="btn secondary" href="/admin/news.php?edit=<?= e((string)$r['id']) ?>">编辑</a>
        <form method="post" onsubmit="return confirm('确定删除？')">
          <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="op" value="delete">
          <input type="hidden" name="id" value="<?= e((string)$r['id']) ?>">
          <button class="btn danger" type="submit">删除</button>
        </form>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
</section>

<?php require __DIR__ . '/../includes/admin_footer.php'; ?>
