# 赛成电子资源中心_CODEX交接文档（按当前站点状态）
> 更新时间：2026-05-25  
> 当前生产域名：[https://saichengs123.top](https://saichengs123.top)  
> 当前内网地址：`http://192.168.1.114/`  
> 当前代码分支：`master`

---

## 1. 项目现状总览

当前站点已从“下载页”升级为“企业门户 + 技术支持下载平台”，核心状态如下：

1. 前台三页（首页/下载资源/固件更新）已统一为 Tabler 风格模板。  
2. 中英文切换已支持（英文界面隐藏“管理后台”入口）。  
3. 后台为中文管理界面，支持项目化资源与固件管理。  
4. 公告支持中英文分字段录入，前台按语言显示。  
5. 上传已改为拖拽方式，支持项目流程化跳转（可跳过步骤）。  
6. 后台访问已限制为内网白名单，手机 4G 验证结果为 `403`。  

---

## 2. 当前关键提交（最近）

1. `1090542` 调整前台管理后台入口为内网地址  
2. `a6deb37` 完善后台安全限制并修复前台细节  
3. `ccd7f31` 前台接入 Tabler 模板并统一三页布局  
4. `78b3c78` 完善门户中英文与后台上传流程  
5. `278cbad` 首页升级为企业门户并新增公司简介与联系方式  

---

## 3. 技术栈与部署

当前环境（按现网）：

1. Synology / NAS Web Station  
2. PHP 8.2 + MariaDB 10  
3. Cloudflare Tunnel（公网接入）  
4. 前台模板：Tabler（MIT，可商用）  

项目中已留存第三方许可说明：`THIRD_PARTY_LICENSES.md`

---

## 4. 访问地址与入口策略

### 4.1 前台地址

1. 首页：`/`  
2. 下载资源：`/download/index.php`  
3. 固件更新：`/download/firmware.php`  

### 4.2 后台地址

1. 后台：`/admin/`  
2. 前台“管理后台”按钮目前已改为：`http://192.168.1.114:80/admin/`  

> 说明：该做法适合固定内网环境，若后续网段变化需同步修改该地址。

---

## 5. 已落地安全策略（重要）

### 5.1 后台访问网段限制

双层限制已启用：

1. `admin/.htaccess` 限制（Apache 层）  
2. `includes/auth.php` 应用层网段限制（不依赖 Web 服务器配置）

当前放行：

1. `192.168.1.0/24`  
2. `127.0.0.1`  
3. `::1`

现网验证结果：手机 4G 访问后台为 `403`。

### 5.2 登录与会话安全

`includes/auth.php` 已实现：

1. 登录失败限流与临时锁定  
2. 会话 Cookie 安全参数（HttpOnly、SameSite、Secure）  
3. 会话 ID 轮换（登录成功后重生）  
4. CSRF 校验（登录页及后台写操作）  
5. 代理场景真实 IP 识别（CF/XFF/X-Real-IP）

### 5.3 上传安全

`includes/functions.php` 与 `includes/project_lib.php` 已加固：

1. `is_uploaded_file` 来源校验  
2. 文件大小限制（200MB）  
3. 扩展名白名单 + MIME 校验  
4. 随机化文件名防覆盖/猜测  
5. 上传目录防执行（`download/projects/.htaccess`）

### 5.4 安全响应头

已设置：

1. `X-Content-Type-Options`  
2. `X-Frame-Options`  
3. `Referrer-Policy`  
4. `Permissions-Policy`  
5. 基础 `Content-Security-Policy`

---

## 6. 数据与目录结构

### 6.1 主要数据表

1. `projects`  
2. `download_items`  
3. `firmware_versions`  
4. `news_items`  
5. `site_settings`

### 6.2 推荐资源目录

`download/projects/<PROJECT>/` 下按分类管理：

1. `android/latest`  
2. `ios/latest`  
3. `firmware/latest`  
4. `docs`  
5. `tools`  
6. `ipk`

---

## 7. 多语言现状

1. 前台支持中英文（`includes/i18n.php`）。  
2. 英文界面隐藏“管理后台”。  
3. 公告支持中文字段 + 英文字段。  
4. 下载/固件页对英文场景做了中文残留兜底。  

---

## 8. 后台管理流程现状

1. 项目管理支持新增/编辑/启用状态。  
2. 项目新增后可自动进入上传流程：  
保存项目 -> APK 上传 -> 固件上传 -> 说明文档上传（每步可跳过）。  
3. 也支持手动进入单独上传入口（不自动跳转）。  
4. 管理页提供操作指引文案（面向管理员）。  

---

## 9. 图标与品牌现状

当前 favicon 采用多格式兼容：

1. `assets/icons/favicon.svg`  
2. `assets/icons/favicon-64.png`  
3. `favicon.ico`  

已避免浏览器显示“地球默认图标”。

---

## 10. iStoreOS 迁移准备（已生成文件）

按你的要求已在仓库根目录生成：

1. `iStoreOS迁移教程_命令行版.md`  
2. `docker-compose.yml`

> 这两个文件当前在工作区，尚未提交时请先确认再推送。

---

## 11. 接手注意事项（必须看）

1. 不要直接覆盖 `includes/auth.php`、`includes/functions.php`、`includes/project_lib.php`。  
2. 任何“后台可访问性”问题，先看网段限制与代理真实 IP。  
3. 若修改内网后台入口地址，记得同步修改前台链接与交接文档。  
4. 涉及 Cloudflare/Tunnel 变更时，优先保留后台内网限制策略。  

---

## 12. 下一步建议（按优先级）

1. 后台入口地址已改为可配置项（`includes/config.php` 的 `admin_url`，避免硬编码）。  
2. 给后台登录加验证码（与现有限流联动）。  
3. 增加后台操作审计日志（谁在何时改了什么）。  
4. 增加自动备份脚本（数据库 + `download/projects` + `uploads`）。  
