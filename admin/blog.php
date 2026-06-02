<?php
require_once __DIR__ . '/../includes/auth.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $op = $_POST['op'] ?? '';

    if ($op === 'delete') {
        db_exec('DELETE FROM blog_posts WHERE id=?', [(int)$_POST['id']]);
        flash_set('技术文章已删除。');
        redirect('/admin/blog.php');
    }

    $id = (int)($_POST['id'] ?? 0);
    $title = trim((string)($_POST['title'] ?? ''));
    $category = trim((string)($_POST['category'] ?? '技术文章'));
    $summary = trim((string)($_POST['summary'] ?? ''));
    $content = trim((string)($_POST['content'] ?? ''));
    $titleEn = trim((string)($_POST['title_en'] ?? ''));
    $summaryEn = trim((string)($_POST['summary_en'] ?? ''));
    $contentEn = trim((string)($_POST['content_en'] ?? ''));
    $coverUrl = trim((string)($_POST['cover_url'] ?? ''));
    $publishedAt = trim((string)($_POST['published_at'] ?? date('Y-m-d')));
    $sort = (int)($_POST['sort_order'] ?? 0);
    $enabled = isset($_POST['is_enabled']) ? 1 : 0;
    $slug = trim((string)($_POST['slug'] ?? ''));

    if ($title === '') {
        flash_set('文章标题不能为空。', 'err');
        redirect('/admin/blog.php');
    }
    if ($summary === '') {
        $summary = article_excerpt($content, 90);
    }
    if ($slug === '') {
        $slug = article_slug($titleEn !== '' ? $titleEn : $title);
    } else {
        $slug = article_slug($slug);
    }

    $params = [$title, $slug, $category, $summary, $content, $titleEn, $summaryEn, $contentEn, $coverUrl, $publishedAt, $sort, $enabled];
    if ($id > 0) {
        $params[] = $id;
        db_exec('UPDATE blog_posts SET title=?,slug=?,category=?,summary=?,content=?,title_en=?,summary_en=?,content_en=?,cover_url=?,published_at=?,sort_order=?,is_enabled=? WHERE id=?', $params);
        flash_set('技术文章已更新。');
    } else {
        db_exec('INSERT INTO blog_posts(title,slug,category,summary,content,title_en,summary_en,content_en,cover_url,published_at,sort_order,is_enabled) VALUES(?,?,?,?,?,?,?,?,?,?,?,?)', $params);
        flash_set('技术文章已新增。');
    }
    redirect('/admin/blog.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $edit = db_fetch_one('SELECT * FROM blog_posts WHERE id=?', [(int)$_GET['edit']]);
}
$rows = db_fetch_all('SELECT * FROM blog_posts ORDER BY sort_order DESC,published_at DESC,id DESC');
$page_title = '技术文章管理';
require __DIR__ . '/../includes/admin_header.php';
?>

<h1>技术文章管理</h1>
<p class="page-subtitle">这里用于维护前台“技术文章”。可以新增、修改、删除；英文内容可先不填，后续再补。</p>

<section class="guide">
  <h3>给文员看的说明</h3>
  <ol>
    <li><b>中文标题、中文正文</b>建议填写，英文可以先不填。</li>
    <li>英文没填时，英文页面会先显示中文内容，不会空白。</li>
    <li>正文排版很简单：空一行就是分段；小标题前面写 <code>## </code>；列表前面写 <code>- </code>。</li>
    <li>不确定是否发布时，先取消勾选“前台显示”。</li>
  </ol>
</section>

<section class="card">
<form method="post" class="form-grid">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<input type="hidden" name="id" value="<?= e((string)($edit['id'] ?? 0)) ?>">

<label>文章标题（中文）
  <input name="title" value="<?= e((string)($edit['title'] ?? '')) ?>" placeholder="例如：气体检测仪日常维护要注意什么？" required>
</label>
<label>分类
  <select name="category">
    <?php $catNow = (string)($edit['category'] ?? '技术说明'); foreach (['技术说明','产品应用','常见问题','资料解读','公司动态'] as $c): ?>
      <option value="<?= e($c) ?>" <?= $catNow === $c ? 'selected' : '' ?>><?= e($c) ?></option>
    <?php endforeach; ?>
  </select>
</label>

<label class="full">一句话简介（中文）
  <textarea name="summary" placeholder="显示在文章列表里，简单说这篇文章讲什么。"><?= e((string)($edit['summary'] ?? '')) ?></textarea>
</label>

<label class="full">正文（中文）
  <textarea name="content" class="article-editor" placeholder="示例：&#10;## 1. 小标题&#10;这里写正文。&#10;&#10;- 第一条&#10;- 第二条"><?= e((string)($edit['content'] ?? '')) ?></textarea>
</label>

<details class="advanced-panel full">
  <summary>英文内容 / 高级设置（不会英文可以不打开）</summary>
  <div class="advanced-grid">
    <label>英文标题
      <input name="title_en" value="<?= e((string)($edit['title_en'] ?? '')) ?>" placeholder="Optional">
    </label>
    <label>发布时间
      <input name="published_at" type="date" value="<?= e((string)($edit['published_at'] ?? date('Y-m-d'))) ?>">
    </label>
    <label class="full">英文简介
      <textarea name="summary_en" placeholder="Optional. Leave it blank if not available."><?= e((string)($edit['summary_en'] ?? '')) ?></textarea>
    </label>
    <label class="full">英文正文
      <textarea name="content_en" class="article-editor" placeholder="Optional. English page will use Chinese content if blank."><?= e((string)($edit['content_en'] ?? '')) ?></textarea>
    </label>
    <label>封面图链接
      <input name="cover_url" value="<?= e((string)($edit['cover_url'] ?? '')) ?>" placeholder="可不填">
    </label>
    <label>排序
      <input name="sort_order" type="number" value="<?= e((string)($edit['sort_order'] ?? 0)) ?>">
    </label>
    <label class="full">英文链接名（自动生成，一般不用填）
      <input name="slug" value="<?= e((string)($edit['slug'] ?? '')) ?>" placeholder="gas-detector-maintenance">
    </label>
  </div>
</details>

<label class="full">
  <span><input type="checkbox" name="is_enabled" value="1" <?= !isset($edit['is_enabled']) || (int)$edit['is_enabled'] === 1 ? 'checked' : '' ?>> 前台显示</span>
</label>

<div class="full actions">
  <button class="btn big-save" type="submit"><?= $edit ? '保存修改' : '新增文章' ?></button>
  <a class="btn secondary" href="/admin/blog.php">清空表单</a>
  <a class="btn secondary" href="/articles/" target="_blank">查看前台技术文章</a>
</div>
</form>
</section>

<section class="card table-wrap">
<table>
  <thead>
    <tr>
      <th>日期</th>
      <th>文章</th>
      <th>分类</th>
      <th>显示</th>
      <th>操作</th>
    </tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e((string)($r['published_at'] ?? '')) ?></td>
      <td>
        <strong><?= e((string)($r['title'] ?? '')) ?></strong><br>
        <span class="muted"><?= e((string)($r['summary'] ?? '')) ?></span>
      </td>
      <td><?= e((string)($r['category'] ?? '')) ?></td>
      <td><?= (int)($r['is_enabled'] ?? 0) === 1 ? '<span class="status-on">前台显示</span>' : '<span class="status-off">已隐藏</span>' ?></td>
      <td class="actions">
        <a class="btn secondary" href="/articles/detail.php?id=<?= e((string)$r['id']) ?>" target="_blank">预览</a>
        <a class="btn secondary" href="/admin/blog.php?edit=<?= e((string)$r['id']) ?>">编辑</a>
        <form method="post" onsubmit="return confirm('确定删除这篇技术文章？')">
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
