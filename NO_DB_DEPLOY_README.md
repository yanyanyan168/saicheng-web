# 无数据库版部署说明

本版本已改为“PHP 数据文件 + 后台网页上传”模式：

- 不需要 MySQL / MariaDB
- 不需要 SQLite
- 前台首页、下载页、固件页、二维码和手机专用下载页的 URL 与显示逻辑保持原样
- 后台继续通过网页管理资源，管理人员不需要群晖 DSM / File Station / SSH 权限

## 默认后台账号

首次部署默认账号：

- 用户名：`admin`
- 密码：`admin123`

部署后请在 `data/admin_users.php` 中替换密码哈希，或后续增加“修改密码”页面。

## 数据保存位置

后台保存的数据在：

```text
data/admin_users.php
data/site_settings.php
data/projects.php
data/download_items.php
data/firmware_versions.php
data/news_items.php
data/blog_posts.php
```

这些文件由后台自动写入。不要用 Word/WPS 修改。

## 目录权限

群晖 Web Station 需要允许 PHP 写入：

```text
data/
download/projects/
uploads/
```

如果后台保存失败，优先检查这几个目录权限。

## 后台上传逻辑

管理人员只需要网页操作：

1. 登录后台；
2. 进入项目管理 / 下载资源 / 固件管理；
3. 填标题、选分类、选文件；
4. 点击保存。

中文标题可以正常显示。上传文件的服务器文件名会自动转为安全英文/数字，避免中文 URL、空格、括号导致扫码下载异常。

## 苹果 APP 注意事项

苹果普通用户不能像安卓一样直接安装 IPA。

后台“苹果”分类建议填写：

- App Store 链接；或
- TestFlight 链接；或
- 企业签名分发链接。

只有企业签名分发场景，才考虑上传 IPA / manifest.plist。

## 安全说明

- `data/` 目录已带 `.htaccess` 防止直接访问。
- `download/projects/` 上传目录会自动写入 `.htaccess`，禁止执行 PHP、脚本类文件。
- 如果群晖使用 Nginx 且不读取 `.htaccess`，建议在 Web Station / Nginx 规则中禁止访问 `/data/`，并禁止 `/download/projects/` 下执行脚本。

## 博客预留

当前只预留了：

```text
data/blog_posts.php
```

前台首页没有接入博客，避免影响领导已经确认的首页 UI。后续确认博客 UI 后，再新增独立博客页面和后台博客管理。

## 回滚方式

原数据库版主要入口仍保留相同 URL。本版核心变化在：

```text
includes/db.php
includes/file_store.php
data/*.php
```

如需回滚到数据库版，请恢复原来的 `includes/db.php` 和数据库配置，并导入原 MySQL 数据。
