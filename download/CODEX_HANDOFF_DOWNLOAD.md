# 赛成电子资源中心项目交接文档（交给 CODEX）

> 文档时间：2026-05-24  
> 当前站点：`saichengs123.top`  
> 当前部署环境：群晖 NAS + Web Station + PHP 8.2 + MariaDB 10 + Cloudflare Tunnel  
> 交接目的：后续由 CODEX 接手继续完善“项目管理后台 + 项目化资源中心”。

---

## 1. 项目背景

这个网站最初是一个静态“赛成电子服务中心 / 下载中心”页面，后来逐步升级为：

1. 支持后台管理下载资源；
2. 支持后台管理固件版本；
3. 支持 MariaDB 数据库存储；
4. 支持 Cloudflare Tunnel 外网访问；
5. 支持 Cloudflare 缓存静态资源；
6. 支持按项目管理 APP、固件、文档、工具等资源；
7. 支持“文件未上传时按钮灰色，有文件时可点击”的下载体验；
8. 目标是最终成为“赛成电子项目化资源中心”。

当前重点不是继续美化页面，而是让系统稳定、结构清晰、后续可维护。

---

## 2. 当前总体状态

### 2.1 已经打通

目前已经确认过：

```text
后台登录：可用
MariaDB：可用
项目化数据库初始化：已完成
/download/firmware.php：200 OK
/api/downloads.php：可返回 JSON
/download/index.php：曾经 500，已用最小稳定版修复到 200 OK
```

本地最近一次测试结果：

```powershell
curl.exe -I http://192.168.1.114/download/index.php
```

返回：

```text
HTTP/1.1 200 OK
```

固件页最近测试：

```powershell
curl.exe -I http://192.168.1.114/download/firmware.php
```

返回：

```text
HTTP/1.1 200 OK
```

下载 API 最近测试：

```powershell
curl.exe http://192.168.1.114/api/downloads.php
```

返回示例：

```json
{
  "ok": true,
  "items": [
    {
      "id": 1,
      "title": "M80 Android 安装包",
      "category": "android",
      "product": "M80",
      "version": "v1.0.0",
      "file_url": "/download/apps/android/M80/latest/M80-V1.0.0.0.apk",
      "file_size": "待填写",
      "description": "M80 Android 最新安装包。",
      "tags": "APK,Android,推荐",
      "project_code": "M80"
    }
  ]
}
```

---

## 3. 当前关键风险

### 3.1 不要覆盖这些文件

之前出现过后台 500，原因是某些前台包覆盖了 `web/includes/functions.php`，导致后台缺少函数。

因此后续修改必须遵守：

```text
严禁随意覆盖：
web/includes/config.php
web/includes/functions.php
web/admin/login.php
web/admin/logout.php
web/uploads/
MariaDB 数据库
```

除非 CODEX 已经完整读懂现有后台依赖，否则不要动。

### 3.2 当前最稳定可改范围

后续前台优化优先只改：

```text
web/index.php
web/download/index.php
web/download/firmware.php
web/assets/css/site.css
```

如果确实要改项目功能，可以谨慎改：

```text
web/includes/project_lib.php
web/admin/projects.php
web/admin/project_setup.php
```

但不要再改原始 `functions.php`。

---

## 4. Cloudflare 设置现状

### 4.1 DNS 记录

| 类型 | 名称 | 目标 | 代理状态 |
|---|---|---|---|
| CNAME | `saichengs123.top` | Cloudflare Tunnel：`synology-webstation` | 已代理 |
| CNAME | `www` | `saichengs123.top` | 已代理 |
| CNAME | `download` | `saichengs123.top` | 已代理，主要做跳转 |

### 4.2 Cloudflare Tunnel 公共主机名

| 主机名 | 源站服务 |
|---|---|
| `saichengs123.top` | `http://192.168.1.114:80` |
| `download.saichengs123.top` | `http://192.168.1.114:80` |

说明：

```text
download.saichengs123.top 不是独立源站，主要用于跳转到主域名 /download 路径。
```

### 4.3 SSL/TLS

| 设置 | 当前值 |
|---|---|
| SSL/TLS 模式 | Full(strict) |
| 始终使用 HTTPS | 开启 |
| 自动 HTTPS 重写 | 开启 |

### 4.4 重定向规则

#### www 跳转根域名

匹配条件：

```text
http.host eq "www.saichengs123.top"
```

动作：

```text
301 → concat("https://saichengs123.top", http.request.uri)
```

#### download 子域名跳转

匹配条件：

```text
http.host eq "download.saichengs123.top"
```

动作：

```text
301 → concat("https://saichengs123.top/download", http.request.uri)
```

### 4.5 缓存规则

#### 动态路径绕过缓存

建议继续保持绕过缓存：

```text
/
 /index.php
 /install.php
 /admin/
 /api/
 /download/
 /download/index.php
 /download/firmware.php
```

Cloudflare 表达式大致为：

```text
(http.request.uri.path eq "/")
or (http.request.uri.path eq "/index.php")
or (http.request.uri.path eq "/install.php")
or (starts_with(http.request.uri.path, "/admin/"))
or (starts_with(http.request.uri.path, "/api/"))
or (http.request.uri.path eq "/download/")
or (http.request.uri.path eq "/download/index.php")
or (http.request.uri.path eq "/download/firmware.php")
```

动作：

```text
Bypass Cache
```

#### 静态资源缓存

建议缓存：

```text
/assets/
/uploads/
.apk
.ipk
.bin
.hex
.zip
.rar
.7z
.pdf
.doc
.docx
.xls
.xlsx
.exe
.msi
.css
.js
.svg
.png
.jpg
.jpeg
.webp
.ico
```

建议：

```text
Edge TTL：1 天
Browser TTL：1 小时
404 不缓存
```

### 4.6 安全响应头

当前建议保留：

```text
X-Content-Type-Options: nosniff
X-Frame-Options: SAMEORIGIN
Referrer-Policy: strict-origin-when-cross-origin
```

---

## 5. 群晖环境与 Web Station 设置

### 5.1 群晖 IP

当前源站本地 IP：

```text
192.168.1.114
```

用户曾经通过 SMB 操作目录：

```text
\\192.168.1.115\web\
```

注意：`192.168.1.114` 是 Web 访问 IP，`192.168.1.115` 是用户当前 SMB 访问看到的 NAS 地址或另一个映射地址。后续 CODEX 不要假定两个一定相同，部署前以用户当前群晖实际地址为准。

### 5.2 Web Station

当前 Web Station 关键设置：

```text
HTTP 后端服务器：Nginx
PHP：Default Profile（PHP 8.2）
```

之前 PHP 页面全部 500，后来在 Web Station 把默认服务绑定到 PHP 8.2 后恢复正常。

### 5.3 PHP 扩展

已确认需要：

```text
pdo_mysql
mysqli
```

之前 `could not find driver` 是因为 PDO MySQL 未启用。

注意：

```text
mbstring / fileinfo 不一定存在
```

所以后续代码不要强依赖：

```php
mb_substr()
mime_content_type()
```

如果用，必须做 `function_exists()` 判断。

### 5.4 MariaDB 10

当前使用：

```text
MariaDB 10
phpMyAdmin
数据库名：saicheng_site
数据库用户：saicheng_user
```

数据库密码不要硬编码到交接文档或代码仓库里。需要时从：

```text
web/includes/config.php
```

或用户安全记录中读取。

---

## 6. 当前站点链接

### 6.1 本地链接

```text
首页：
http://192.168.1.114/

下载中心：
http://192.168.1.114/download/index.php

固件页：
http://192.168.1.114/download/firmware.php

后台：
http://192.168.1.114/admin/

项目管理：
http://192.168.1.114/admin/projects.php

项目初始化：
http://192.168.1.114/admin/project_setup.php

下载 API：
http://192.168.1.114/api/downloads.php

固件 latest API：
http://192.168.1.114/api/firmware_latest.php?device=M80
```

### 6.2 公网链接

```text
首页：
https://saichengs123.top/

下载中心：
https://saichengs123.top/download/index.php

固件页：
https://saichengs123.top/download/firmware.php

后台：
https://saichengs123.top/admin/

项目管理：
https://saichengs123.top/admin/projects.php

项目初始化：
https://saichengs123.top/admin/project_setup.php

下载 API：
https://saichengs123.top/api/downloads.php

固件 latest API：
https://saichengs123.top/api/firmware_latest.php?device=M80
```

---

## 7. 数据库与后台功能

### 7.1 已有主要表

当前至少涉及：

```text
download_items
firmware_versions
news_items
site_settings
projects
```

### 7.2 项目化 v2 已完成

用户已经点击：

```text
/admin/project_setup.php
```

并反馈：

```text
项目化数据库初始化完成
```

说明：

```text
projects 表已创建
download_items / firmware_versions 可能已增加 project_code 字段
旧资源已迁移或部分迁移到项目
```

### 7.3 项目管理后台

目标后台入口：

```text
/admin/projects.php
```

用途：

```text
新增项目
编辑项目
启用/禁用项目
设置项目代号
设置项目名称
设置项目简介
设置图标文字
设置排序
```

### 7.4 当前后台首页

后台首页已有按钮：

```text
项目管理
新增下载资源
新增固件版本
打开资源中心
查看下载 API
```

其中曾经圈出的：

```text
打开资源中心
查看下载 API
```

有过 505 问题。后续要把跳转统一成：

```text
打开资源中心 → /download/index.php
查看下载 API → 可移除，或只给开发人员使用
```

---

## 8. 资源目录规范

最终推荐统一按项目放，不再以 M80 写死全站。

### 8.1 推荐目录

```text
web/download/projects/
├─ M80/
│  ├─ android/
│  │  └─ latest/
│  ├─ firmware/
│  │  └─ latest/
│  ├─ docs/
│  └─ tools/
├─ M90/
│  ├─ android/
│  │  └─ latest/
│  ├─ firmware/
│  │  └─ latest/
│  ├─ docs/
│  └─ tools/
└─ Common/
   ├─ docs/
   ├─ tools/
   └─ ipk/
```

### 8.2 M80 Android 示例

后台：

```text
分类：android
产品型号 / 项目：M80
文件链接：/download/projects/M80/android/latest/M80.apk
```

实际文件：

```text
web/download/projects/M80/android/latest/M80-APP-V1.0.0.0-release.apk
```

### 8.3 M80 固件示例

后台：

```text
设备型号 / 项目：M80
文件链接：/download/projects/M80/firmware/latest/M80.bin
```

实际文件：

```text
web/download/projects/M80/firmware/latest/M80-FW-V1.0.3.hex
```

### 8.4 M80 文档示例

后台：

```text
分类：docs
产品型号 / 项目：M80
文件链接：/download/projects/M80/docs/M80_User_Manual.pdf
```

实际文件：

```text
web/download/projects/M80/docs/M80说明书_V1.2.pdf
```

### 8.5 通用工具 / IPK 示例

后台：

```text
分类：tools
产品型号 / 项目：Common
文件链接：/download/projects/Common/ipk/openappfilter.ipk
```

实际文件：

```text
web/download/projects/Common/ipk/openappfilter_1.0.0.ipk
```

---

## 9. 文件自动识别目标

期望逻辑：

```text
1. 后台链接文件存在 → 直接下载
2. 后台链接文件不存在 → 扫描同目录
3. 同目录有同类型文件 → 选择最新修改时间的文件
4. 同目录没有文件 → 按钮灰色，显示“文件未上传”
```

### 9.1 支持扩展名

```text
.apk
.ipa
.plist
.mobileconfig
.ipk
.bin
.hex
.zip
.rar
.7z
.pdf
.doc
.docx
.xls
.xlsx
.txt
.md
.exe
.msi
.json
```

### 9.2 分类对应

```text
android → .apk
ios → .ipa / .plist / .mobileconfig / .pdf / .html
firmware → .bin / .hex / .ipk / .zip / .rar / .7z / .json
docs → .pdf / .doc / .docx / .xls / .xlsx / .txt / .md
tools → .zip / .rar / .7z / .exe / .msi / .ipk
```

### 9.3 当前实际状态

注意：由于 `/download/index.php` 出现过 500，当前已临时切换为“最小稳定版”。

当前最小稳定版：

```text
只检查后台 file_url 指向的文件是否存在
暂时没有完整自动识别同目录最新文件
```

因此当前如果后台写：

```text
/download/apps/android/M80/latest/M80-V1.0.0.0.apk
```

实际文件是：

```text
/download/apps/android/M80/latest/M80-APP-V1.0.0.0-release.apk
```

按钮可能仍会灰色。

短期解决：

```text
把后台 file_url 改成真实文件名
```

长期目标：

```text
恢复并修好“同目录自动识别最新文件”
```

---

## 10. 当前已知问题

### 10.1 下载中心曾经 500

现象：

```powershell
curl.exe -I http://192.168.1.114/download/index.php
```

曾返回：

```text
500 Internal Server Error
```

后来用最小稳定版覆盖 `web/download/index.php` 后恢复：

```text
200 OK
```

判断：

```text
不是数据库坏
不是 Web Station 坏
不是 MariaDB 坏
而是项目化下载中心页面里的函数/字段兼容逻辑有问题
```

### 10.2 圈出的按钮曾经 505

用户截图中圈出的按钮包括：

```text
首页：查看全部资源
首页：项目入口中的资源统计区域
后台：首页的打开资源中心 / 查看下载 API
推荐资源区：查看全部资源
```

这些按钮跳转后出现过 505。

已尝试修复方向：

```text
把 /download/ 改成 /download/index.php
/api/downloads.php 加容错
/download/firmware.php 可正常
```

但 `/download/index.php` 高级版仍曾 500，当前先用最小稳定版。

### 10.3 当前项目化首页可能仍不完美

项目化首页 v2 已覆盖过，但后续为了修复下载中心，部分功能可能处于“可用但不完美”状态。

CODEX 接手时应先：

```text
只读检查当前实际文件
不要盲目套用之前任一 zip 包
```

---

## 11. 目前使用过的关键修复包

### 11.1 后台函数恢复包

用途：

```text
恢复 web/includes/functions.php
修复后台 500
```

结果：

```text
后台管理恢复可用
```

### 11.2 项目管理 v2 初始化包

用途：

```text
增加项目管理后台
增加项目化首页
增加项目表 projects
```

结果：

```text
初始化时曾报 SQL 1064
```

### 11.3 项目初始化修复包

修复：

```text
SHOW COLUMNS FROM table LIKE ? 在 MariaDB/PDO 下报错
```

改法：

```text
不再用 SHOW ... LIKE ? 占位符
改用 db()->quote()
```

结果：

```text
项目化数据库初始化完成
```

### 11.4 链接与 505 修复包

尝试修复：

```text
/download/ 跳转
/api/downloads.php
/download/index.php
/download/firmware.php
```

结果：

```text
firmware.php OK
api/downloads.php OK
download/index.php 仍 500
```

### 11.5 download_index_min_fix.zip

用途：

```text
只覆盖 web/download/index.php
把下载中心从 500 恢复到 200
```

结果：

```text
/download/index.php 当前 200 OK
```

---

## 12. CODEX 接手建议流程

### 12.1 第一步：只读检查

CODEX 首先不要写文件，先做只读检查：

```text
1. 列出 web/ 根目录
2. 查看 web/includes/config.php
3. 查看 web/includes/functions.php
4. 查看 web/includes/project_lib.php
5. 查看 web/admin/projects.php
6. 查看 web/download/index.php
7. 查看 web/download/firmware.php
8. 查看 web/api/downloads.php
9. 查看数据库表结构
```

### 12.2 第二步：确认当前状态

执行：

```powershell
curl.exe -I http://192.168.1.114/
curl.exe -I http://192.168.1.114/admin/
curl.exe -I http://192.168.1.114/admin/projects.php
curl.exe -I http://192.168.1.114/download/index.php
curl.exe -I http://192.168.1.114/download/firmware.php
curl.exe http://192.168.1.114/api/downloads.php
```

### 12.3 第三步：先不要美化

优先修：

```text
项目筛选稳定
下载中心不 500
自动识别文件名
按钮灰/蓝状态
```

最后再做 UI 美化。

### 12.4 第四步：小步修改

每次只改一个目标：

```text
1. 只改 download/index.php
2. 测试
3. 再改 project_lib.php
4. 测试
5. 再改首页
6. 测试
```

不要一次性覆盖多个后台、前台、API 文件。

---

## 13. CODEX 编码注意事项

### 13.1 PHP 兼容

必须兼容：

```text
PHP 8.2
MariaDB 10
Synology Web Station + Nginx
```

避免强依赖：

```php
mb_substr()
mime_content_type()
shell_exec()
exec()
```

如果使用，必须做：

```php
function_exists()
```

### 13.2 MariaDB / PDO 注意

不要写：

```sql
SHOW COLUMNS FROM table LIKE ?
SHOW INDEX FROM table WHERE Key_name=?
```

在当前环境可能报：

```text
SQLSTATE[42000]: Syntax error or access violation: 1064 ... near '?'
```

建议：

```php
$column = db()->quote($column);
db_fetch_all("SHOW COLUMNS FROM `$table` LIKE " . $column);
```

但表名、字段名必须先做白名单校验：

```php
preg_match('/^[A-Za-z0-9_]+$/', $name)
```

### 13.3 不要覆盖原始核心函数

特别注意：

```text
web/includes/functions.php
```

后台依赖里面很多函数，例如：

```text
redirect()
flash_set()
flash_get()
csrf_token()
csrf_check()
save_uploaded_file()
require_login()
```

不要用简化版覆盖。

### 13.4 错误处理

面向用户的前台页面不要直接白屏或 500。建议：

```php
try {
    ...
} catch (Throwable $e) {
    $pageError = $e->getMessage();
}
```

后台开发期可以显示错误，正式部署应写日志。

### 13.5 URL 编码

文件名最好用英文、数字、下划线，避免中文路径：

推荐：

```text
M80_User_Manual.pdf
M80-APP-V1.0.0.0-release.apk
M80-FW-V1.0.3.hex
```

不推荐：

```text
M80说明书最终版（新）.pdf
```

---

## 14. 期望最终目标

最终目标是：

```text
赛成电子项目化资源中心
```

应具备：

```text
1. 后台项目管理
2. 下载资源绑定项目
3. 固件版本绑定项目
4. 首页显示项目入口
5. 下载中心按项目筛选
6. 下载中心按分类筛选
7. 固件中心按项目筛选
8. 文件自动识别同目录最新版本
9. 文件不存在时按钮灰色
10. 文件存在时按钮可点击
11. 支持 APP / 固件 / 文档 / 工具 / IPK
12. Cloudflare 缓存静态文件，但不缓存动态页
13. 后台稳定，不再因为前台覆盖导致 500
```

---

## 15. 当前最优下一步

建议 CODEX 下一步只做一件事：

```text
修复 download/index.php 的项目筛选与自动识别，但保持 200 OK
```

不要先动首页，也不要动后台。

### 15.1 具体目标

在当前最小稳定版基础上加回：

```text
1. 项目筛选按钮
2. 分类筛选按钮
3. project_code 兼容
4. 自动识别同目录最新文件
5. 出错时页面显示错误块，不直接 500
```

### 15.2 验收

本地：

```powershell
curl.exe -I http://192.168.1.114/download/index.php
curl.exe -I "http://192.168.1.114/download/index.php?project=M80"
curl.exe -I "http://192.168.1.114/download/index.php?project=M80&cat=android"
```

都必须：

```text
HTTP/1.1 200 OK
```

公网：

```powershell
curl.exe -I https://saichengs123.top/download/index.php
curl.exe -I "https://saichengs123.top/download/index.php?project=M80"
curl.exe -I "https://saichengs123.top/download/index.php?project=M80&cat=android"
```

都必须：

```text
HTTP/1.1 200 OK
```

---

## 16. 当前一句话总结

当前项目已经完成了从“静态下载页”到“PHP + MariaDB + 后台 + 项目化数据库”的基础升级，但“下载中心项目筛选页”仍处于临时稳定版本，需要 CODEX 后续在不破坏后台的前提下，逐步恢复项目筛选、文件自动识别和更完整的项目化前台展示。
