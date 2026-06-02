# SaiCheng 下载门户

赛成下载门户是一个面向客户扫码下载的轻量级 PHP 门户系统，用于统一管理产品 APP、说明书、固件包、工具软件等下载资源。

当前项目主要服务于产品包装盒、说明书、售后场景。客户扫码后进入对应产品的专属下载页，避免直接暴露 APK / PDF / 固件直链，便于后续版本更新和资源维护。

---

## 一、项目定位

本项目用于：

- 产品专属下载页
- 安卓 APP 下载
- 苹果 App Store / TestFlight 入口
- 说明书 / 文档下载
- 固件包下载
- 工具软件下载
- 后台资源维护
- 后续对接 Cloudflare R2 大文件下载

客户推荐入口格式：

```text
https://你的域名/download/?project=项目代号
```

示例：

```text
https://saichengs123.top/download/?project=M80
```

该地址适合印刷在：

- 产品包装盒
- 产品说明书
- 产品贴纸
- 售后服务资料

不建议把 APK、PDF、固件等文件直链直接印刷在包装物料上。

---

## 二、当前架构

当前主站仍运行在群晖 / Web Station / PHP 环境中，通过 Cloudflare Tunnel 对外访问。

```text
客户手机 / 电脑
   ↓
Cloudflare
   ↓
Cloudflare Tunnel
   ↓
群晖 Web Station
   ↓
PHP 下载门户
```

后续大文件下载规划使用 Cloudflare R2：

```text
客户
   ↓
Cloudflare
   ↓
Cloudflare R2
   ↓
APK / PDF / 固件 / 工具包
```

当前推荐分工：

```text
saichengs123.top/download/          PHP 下载门户
download.saichengs123.top           R2 大文件下载域名
/admin/                             后台管理，仅内网访问
```

---

## 三、主要功能

### 前台功能

- 首页展示
- 产品专属下载页
- 按项目筛选下载资源
- 安卓 / 苹果 / 文档 / 固件 / 工具分类显示
- App 内置浏览器下载指引
- 多语言前台支持
- 手机端适配

### 后台功能

- 项目管理
- 产品 LOGO 上传 / 更换
- 产品二维码生成
- 产品二维码下载
- 下载资源管理
- 上传安卓 APP
- 添加苹果入口
- 上传说明书
- 上传固件包
- 上传工具软件
- 覆盖当前文件
- 打开服务器目录
- 后台目录浏览
- 删除资源 / 删除项目

### 二维码规则

#### 产品二维码

产品二维码用于包装盒、说明书、产品贴纸。

规则：

```text
https://公网域名/download/?project=项目代号
```

示例：

```text
https://saichengs123.top/download/?project=M80
```

#### 资源二维码

资源二维码用于临时扫码下载某一个具体文件。

规则通常类似：

```text
/download/mobile.php?...url=具体文件
```

资源二维码不建议用于长期印刷。

---

## 四、Cloudflare 配置说明

当前 Cloudflare 主要承担：

- DNS 解析
- HTTPS / SSL
- Cloudflare Tunnel
- 静态资源缓存
- 下载文件短缓存
- 源站隐藏
- 基础 DDoS 防护
- 后续 R2 大文件承载

当前缓存规则顺序：

```text
1. 动态路径-绕过缓存
2. 静态资源-缓存 3600 秒
3. 下载文件-短缓存 300 秒
```

注意：

Cloudflare Cache Rules 多条命中时，后面的规则会覆盖前面的规则。因此“下载文件-短缓存 300 秒”需要放在“静态资源-缓存 3600 秒”下面。

已验证结果：

```text
第一次访问 APK：
cf-cache-status: MISS
cache-control: max-age=300

第二次访问 APK：
cf-cache-status: HIT
cache-control: max-age=300
```

---

## 五、R2 大文件规划

Cloudflare R2 当前规划用于存放大文件：

- APK
- PDF
- ZIP / RAR / 7Z
- BIN / HEX / FW
- 固件包
- 工具包

推荐 R2 路径：

```text
M80/android/M80_v1.0.3.apk
M80/docs/M80_manual_v1.0.pdf
M80/firmware/M80_fw_v1.0.3.bin
M80/tools/M80_tool_v1.0.zip
```

对应公网下载地址：

```text
https://download.saichengs123.top/M80/android/M80_v1.0.3.apk
https://download.saichengs123.top/M80/docs/M80_manual_v1.0.pdf
https://download.saichengs123.top/M80/firmware/M80_fw_v1.0.3.bin
```

当前状态：

```text
R2 bucket：saichengs-download
R2 域名：download.saichengs123.top
用途：后续大文件下载
```

注意：

R2 不运行 PHP，也不替代后台系统和数据库。

---

## 六、后台安全

当前后台路径：

```text
/admin/
```

安全策略：

- 外网 4G / 5G 访问返回 403
- 仅内网允许访问后台
- Cloudflare 中 `/admin/*` 绕过缓存
- 不建议把后台页面暴露给公网
- 暂不建议叠加复杂 Cloudflare Challenge，避免影响内部操作

---

## 七、文件命名规则

普通上传时，如果填写版本号，文件名自动带用户定义版本号。

示例：

```text
项目：M80
版本号：v1.0.3
文件名：M80_v1.0.3.apk
```

如果同名文件已存在：

```text
M80_v1.0.3_2.apk
M80_v1.0.3_3.apk
```

覆盖文件时：

- 不改文件名
- 不改版本号
- 不改下载链接
- 不改二维码
- 只替换文件本体并更新文件大小和更新时间

---

## 八、目录建议

当前本地下载目录用于现有 PHP 下载门户：

```text
web/download/projects/
```

后续 R2 待上传文件建议单独放：

```text
/volume1/web/r2_uploads/
```

建议结构：

```text
/volume1/web/r2_uploads/
├── M80/
│   ├── android/
│   ├── docs/
│   ├── firmware/
│   └── tools/
└── D9000/
    ├── android/
    ├── docs/
    ├── firmware/
    └── tools/
```

不要把 R2 待上传文件和当前本地下载站文件混在一起。

---

## 九、上线前检查清单

正式开放前建议确认：

- [ ] 首页手机端显示正常
- [ ] `/download/?project=M80` 只显示对应产品资源
- [ ] 微信 / QQ / App 内置浏览器提示正常
- [ ] 安卓 APK 下载正常
- [ ] 苹果入口跳转正常
- [ ] 说明书打开或下载正常
- [ ] 固件包下载正常
- [ ] 后台外网访问返回 403
- [ ] Cloudflare 缓存规则顺序正确
- [ ] APK 第二次访问能看到 `cf-cache-status: HIT`
- [ ] 数据库已备份
- [ ] web 目录已备份
- [ ] Cloudflare 配置已截图备份

---

## 十、后续待办

### 近期

- 等待 R2 自定义域名 SSL 状态变为 active
- 上传 `test/hello.txt` 到 R2 测试
- 上传测试 APK 到 R2
- 在后台资源中手动填写 R2 链接
- 手机扫码完整测试

### 中期

- 新增后台 R2 上传页面
- 新增后台 R2 同步页面
- 上传成功后自动生成 R2 链接
- 稳定后支持“上传并添加到下载资源”

### 后期

- 正式文件逐步迁移 R2
- 下载统计
- 后台操作日志
- 版本历史和回滚
- 多用户权限管理

---

## 十一、部署说明

本项目是轻量 PHP 项目，当前运行环境为：

```text
Synology / 群晖 Web Station
PHP
数据库
Cloudflare Tunnel
Cloudflare DNS / Cache Rules
```

部署时需要注意：

- 保持 PHP 文件编码为 UTF-8
- 不要破坏中文注释
- 不要缓存 `/admin/*`
- 不要把 R2 密钥写入前端 JS
- 不要把后台暴露给公网
- 不要把客户二维码指向 APK 直链

---

## 十二、项目维护原则

- 包装盒二维码永远指向产品专属下载页
- 大文件下载可以换位置，但产品二维码不变
- 测试阶段可以覆盖文件
- 正式发布建议使用新版本文件名
- Cloudflare 配置不要频繁改
- R2 功能先独立测试，再接入主流程
- 后台新功能优先独立页面，避免破坏现有稳定功能

---

## 十三、推荐说明

当前方案适合：

- 海外客户为主
- 客户扫码下载
- 中小型产品下载门户
- 多产品资源维护
- 逐步迁移大文件到 R2

当前不建议立即切换国内 CDN 或对象存储。若未来客户重心转向中国大陆，再评估阿里云 OSS + CDN、腾讯云 COS + CDN / EdgeOne、七牛云、又拍云等方案。

---

## License

内部项目，暂未指定开源协议。

如果该仓库公开到 GitHub，请先确认：

- 不包含数据库密码
- 不包含 Cloudflare API Token
- 不包含 R2 Secret Access Key
- 不包含后台账号密码
- 不包含客户隐私数据
- 不包含真实生产配置文件
