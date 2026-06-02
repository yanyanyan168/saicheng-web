# Cloudflare 当前配置、并发能力与后续 R2 规划说明

> 适用项目：赛成下载门户  
> 当前状态：主站 PHP 下载门户仍运行在群晖 / Web Station，通过 Cloudflare Tunnel 对外访问；Cloudflare R2 已准备作为后续大文件下载域名，但当前业务大文件尚未正式迁移到 R2。

---

## 1. 结论摘要

当前方案可以继续使用，不建议马上更换平台或大改架构。

目前网站的核心结构是：

```text
客户扫码入口：
https://saichengs123.top/download/?project=项目代号

主站 PHP 下载门户：
Cloudflare → Cloudflare Tunnel → 群晖 / Web Station / PHP

后续大文件下载：
download.saichengs123.top → Cloudflare R2
```

当前能力判断：

| 项目 | 当前状态 |
|---|---|
| 主站访问 | 已通过 Cloudflare Tunnel 对外访问 |
| 产品二维码入口 | 使用 `/download/?project=项目代号`，规则正确 |
| 后台安全 | `/admin/` 外网 4G/5G 访问返回 403，仅内网可访问 |
| 静态资源缓存 | 已由 Cloudflare 缓存 |
| 本地下载文件缓存 | `/download/projects/*` 缓存 300 秒 |
| R2 | Bucket 已准备，后续用于 APK / PDF / 固件等大文件 |
| 当前大文件 | 尚未正式迁移到 R2，仍主要走群晖本地文件 |

当前并发结论：

```text
普通客户扫码访问和中等规模下载：当前方案基本够用。
大量客户同时下载大 APK：当前仍可能受群晖上行、Tunnel、首次回源影响。
后续将 APK / PDF / 固件迁移到 R2 后，大文件下载并发能力会明显提升。
```

补充判断：本项目客户群体以国外客户为主，因此当前继续使用 Cloudflare 更符合实际访问场景。Cloudflare 的全球节点、Tunnel 和后续 R2 大文件下载能力更适合海外客户访问；国内 CDN / 对象存储更适合中国大陆客户访问，当前不建议作为优先替换方案。

---

## 2. Cloudflare 是什么？

Cloudflare 可以理解为网站前面的一层“全球加速 + 安全防护 + 代理入口”。

客户不是直接访问群晖服务器，而是先访问 Cloudflare：

```text
客户手机 / 电脑
   ↓
Cloudflare
   ↓
Cloudflare Tunnel
   ↓
群晖 / Web Station / PHP 下载门户
```

Cloudflare 在本项目中主要承担：

1. CDN 缓存：加快静态资源和重复下载文件访问；
2. HTTPS / SSL：让网站通过安全的 `https://` 访问；
3. DNS：管理 `saichengs123.top`、`download.saichengs123.top` 等域名指向；
4. Tunnel：把群晖内网服务安全发布到公网；
5. DDoS 防护：减少异常流量直接打到源站；
6. 后续 R2：承载 APK / PDF / 固件等大文件下载。

本项目使用 Cloudflare 的目的不是“炫技术”，而是：

```text
让客户扫码访问更稳定；
让群晖不直接暴露；
让静态资源和下载文件能被缓存；
后续把大文件下载从群晖剥离到 R2。
```

---

## 3. 当前网站访问结构

### 3.1 客户扫码入口

包装盒、说明书、产品贴纸二维码应使用：

```text
https://saichengs123.top/download/?project=项目代号
```

例如：

```text
https://saichengs123.top/download/?project=M80
```

这个页面是 PHP 下载门户，仍然运行在群晖上。

不建议把 APK 直链印在包装盒或说明书上，因为后续版本更新、苹果入口、说明书、固件、工具包都需要通过产品页统一承载。

---

### 3.2 大文件下载域名

已规划：

```text
download.saichengs123.top
```

当前已绑定到 Cloudflare R2 bucket：

```text
saichengs-download
```

后续用于：

```text
APK
PDF
ZIP / RAR / 7Z
BIN / HEX / FW
固件包
工具包
```

后续示例：

```text
https://download.saichengs123.top/M80/android/M80_v1.0.3.apk
https://download.saichengs123.top/M80/docs/M80_manual_v1.0.pdf
https://download.saichengs123.top/M80/firmware/M80_fw_v1.0.3.bin
```

注意：当前还没有正式把业务大文件迁移到 R2，因此目前大文件下载仍主要走群晖本地目录 + Cloudflare 缓存。

---

## 4. 当前 Cloudflare 配置状态

### 4.1 DNS / Tunnel

当前主站：

```text
saichengs123.top
```

仍然通过 Cloudflare Tunnel 指向本地群晖 Web Station。

当前 R2 大文件域名：

```text
download.saichengs123.top
```

已切到 R2，用于后续大文件。

当前重要判断：

```text
saichengs123.top/download/ 仍然走 Tunnel；
download.saichengs123.top 走 R2；
两者互不冲突。
```

---

### 4.2 后台访问控制

后台路径：

```text
/admin/
```

当前状态：

```text
内网访问：正常
4G/5G 外网访问：403
Cloudflare 缓存：Bypass Cache
```

因此当前后台安全主要由代码内网限制保证，不建议额外叠加复杂 Cloudflare Challenge 或 IP 白名单，避免影响内部人员使用。

---

## 5. 当前缓存规则

当前最终规则顺序：

```text
1. 动态路径-绕过缓存
2. 静态资源-缓存 3600 秒
3. 下载文件-短缓存 300 秒
```

### 5.1 动态路径绕过缓存

这些路径不缓存：

```text
/admin/*
/api/*
/download/index.php
/download/firmware.php
/login.php
/logout.php
```

目的：

```text
后台、登录、动态 PHP 页面不能被缓存，避免保存后看到旧页面或登录异常。
```

---

### 5.2 静态资源缓存 3600 秒

缓存对象：

```text
/assets/*
/uploads/*
CSS / JS / 图片 / SVG / 字体等
```

作用：

```text
客户访问首页、下载页、文章页时，页面用到的图片、CSS、JS 可以从 Cloudflare 节点返回，减少群晖压力。
```

---

### 5.3 下载文件短缓存 300 秒

当前规则：

```text
/download/projects/*
```

缓存对象：

```text
APK / PDF / ZIP / BIN / HEX / FW 等文件
```

TTL：

```text
300 秒 = 5 分钟
```

目的：

```text
测试阶段文件可能被覆盖，但链接不变。
如果缓存 1 小时，客户可能下载旧文件。
改成 5 分钟后，旧文件最多约 5 分钟内消失。
```

已验证：

```text
第一次访问：
cf-cache-status: MISS
cache-control: max-age=300

第二次访问：
cf-cache-status: HIT
cache-control: max-age=300
```

重要经验：

```text
Cloudflare Cache Rules 多条命中时，后面的规则会覆盖前面的规则。
```

所以“下载文件-短缓存 300 秒”必须放在“静态资源-缓存 3600 秒”下面，否则 APK 会被 3600 秒规则覆盖。

---

## 6. 当前高并发能力说明（未正式启用 R2）

### 6.1 当前真实架构

当前大部分业务文件仍在群晖：

```text
客户
 ↓
Cloudflare
 ↓
Cloudflare Tunnel
 ↓
群晖 / Web Station
 ↓
/download/projects/* 本地文件
```

Cloudflare 已经能缓存下载文件 300 秒，但第一次访问或缓存过期后，仍需要回源到群晖。

---

### 6.2 首页 / 下载页 / 文章页

这些页面体积小，主要是 HTML + 数据库简单查询。

```text
几十人同时访问：没有问题
几百人短时间访问：大概率可以
上千人同时刷新：取决于群晖 PHP / 数据库 / Tunnel 状态
```

这些不是主要瓶颈。

---

### 6.3 静态资源

CSS、JS、图片已走 Cloudflare 缓存：

```text
并发能力较强；
对群晖压力较小。
```

---

### 6.4 APK / PDF / 固件下载

这是当前主要瓶颈。

如果文件已经被 Cloudflare 缓存：

```text
客户从 Cloudflare 下载；
群晖压力较小；
并发能力较好。
```

如果是首次下载、刚覆盖文件、缓存过期、或者不同地区节点未命中：

```text
Cloudflare 会回源到群晖；
群晖上行带宽和 Tunnel 可能成为瓶颈。
```

---

### 6.5 当前并发能力总结

| 场景 | 当前能力 | 说明 |
|---|---|---|
| 首页浏览 | 较好 | 页面轻，静态资源已缓存 |
| 产品下载页浏览 | 较好 | PHP 页面轻量 |
| 图片 / CSS / JS | 好 | Cloudflare 缓存 |
| 同一个 APK 重复下载 | 中等偏好 | 命中 Cloudflare 后较稳 |
| APK 首次下载 | 一般 | 仍需群晖回源 |
| 多个大文件同时首次下载 | 一般 | 群晖上行可能吃紧 |
| 大规模宣传后集中扫码 | 有风险 | 首批请求可能集中回源 |
| 后台管理 | 不参与公网并发 | 外网访问 `/admin/` 返回 403 |

当前结论：

```text
普通客户扫码下载：够用。
少量到中等规模并发：基本够用。
大量客户同时下载大 APK：建议迁移 R2 后再正式放量。
```

---

## 7. R2 正式启用后的并发提升

R2 启用后，大文件链路变成：

```text
客户
 ↓
Cloudflare
 ↓
R2
```

不再经过：

```text
Tunnel
群晖
本地上行宽带
```

好处：

1. 大文件下载不再吃群晖上行；
2. 同时下载人数增加时更稳；
3. 文件下载由 Cloudflare 体系承载；
4. 后续销售量大时更适合长期使用；
5. 群晖只负责后台和 PHP 下载门户。

R2 特别适合：

```text
APK
PDF
ZIP
BIN
HEX
固件包
工具包
```

不适合：

```text
PHP 页面
后台 admin
数据库
登录系统
```

---

## 8. 客户区域对方案选择的影响

当前项目的客户群体以国外客户为主，这一点会直接影响平台选择。

在客户主要位于海外的前提下，继续使用 Cloudflare 的理由更充分：

1. Cloudflare 全球节点覆盖更适合海外客户访问；
2. 国外客户访问 Cloudflare 通常比访问国内 CDN 或国内对象存储更自然；
3. Cloudflare Tunnel 可以继续保护群晖源站，不直接暴露服务器；
4. 后续 R2 可作为大文件下载域名，适合 APK / PDF / 固件等海外分发；
5. 国内 CDN 的主要优势在中国大陆访问场景，对国外客户不一定更优；
6. 国内 CDN / 对象存储还可能涉及备案、跨境访问、计费和配置复杂度。

因此，当前不建议马上切换到阿里云、腾讯云、七牛云、又拍云等国内方案。

推荐路线仍然是：

```text
主站下载门户：继续使用 saichengs123.top + Cloudflare Tunnel
大文件下载：后续逐步迁移到 Cloudflare R2
客户入口二维码：继续使用 /download/?project=项目代号
```

如果未来客户重心明显转向中国大陆，再重新评估阿里云 OSS + CDN、腾讯云 COS + CDN / EdgeOne、七牛云、又拍云等国内方案。

---

## 9. Cloudflare 的优势

### 9.1 隐藏源站

当前群晖不需要直接暴露公网端口，外部访问通过 Cloudflare Tunnel 进入。

好处：

```text
减少直接暴露风险；
不用公网 IP 也可以访问；
源站 IP 不容易被客户或攻击者直接看到。
```

---

### 9.2 缓存和加速

Cloudflare 可以缓存静态资源和下载文件。

当前已实现：

```text
/assets/* 缓存 3600 秒
/download/projects/* 缓存 300 秒
```

好处：

```text
重复访问不一定回源；
减轻群晖压力；
客户访问速度更稳定。
```

---

### 9.3 HTTPS / SSL

Cloudflare 提供 HTTPS 证书能力。

客户访问：

```text
https://saichengs123.top/
https://download.saichengs123.top/
```

浏览器不会提示“不安全”。

---

### 9.4 安全能力

Cloudflare 提供 WAF、DDoS 防护、安全规则、Bot 管理等能力。

当前后台已经通过代码限制外网访问：

```text
4G/5G 访问 /admin/ 返回 403
内网访问正常
```

所以后台安全暂时不需要再复杂化。

---

### 9.5 R2 无公网出站流量费

Cloudflare R2 的重要优势是公网下载出站不按传统对象存储那样收取 egress 流量费。对 APK / PDF / 固件下载场景很有价值。

---

## 10. 类似平台对比

### 10.1 Cloudflare

适合：

```text
外网访问
客户扫码
无需备案或暂时不走大陆 CDN
隐藏源站
中小企业下载门户
R2 大文件
快速部署
```

优势：

```text
免费层能力强；
Tunnel 好用；
CDN、DNS、SSL、WAF、R2 一体；
全球访问友好；
配置相对简单。
```

不足：

```text
国内大陆网络访问有时不如国内 CDN 稳；
复杂规则容易配错；
中文后台和国内生态不如阿里云 / 腾讯云；
如果需要大陆节点加速，通常国内云厂商更适合。
```

---

### 10.2 阿里云

类似组合：

```text
CDN + OSS + WAF + Anti-DDoS
```

优势：

```text
大陆访问更适合；
国内企业生态成熟；
工单、备案、短信、支付、云服务器配套完整；
适合真正面向中国大陆大规模客户。
```

不足：

```text
使用大陆 CDN 通常涉及备案；
对象存储 + CDN + 流量费用需要仔细计算；
配置项多，费用模型比 Cloudflare 更复杂；
免费能力不如 Cloudflare 直观。
```

---

### 10.3 腾讯云

类似组合：

```text
CDN / EdgeOne + COS + WAF + Anti-DDoS
```

优势：

```text
国内访问体验好；
适合微信生态和大陆用户；
对象存储 COS、CDN、WAF、DDoS 配套完整；
腾讯 EdgeOne 类似 Cloudflare 一体化边缘安全加速平台。
```

不足：

```text
大陆 CDN / 全球加速涉及备案要求；
费用模型需要评估；
如果当前网站主要通过 Cloudflare Tunnel 访问，迁移成本较高。
```

---

### 10.4 七牛云 / 又拍云

适合：

```text
图片
静态文件
下载文件
对象存储 + CDN
```

优势：

```text
国内静态文件分发成熟；
价格可能有优势；
适合图片、安装包、文档分发。
```

不足：

```text
后台、PHP、Tunnel、安全能力不如 Cloudflare 一体化；
仍需考虑备案、域名、CDN、对象存储计费；
整体生态比阿里云 / 腾讯云窄一些。
```

---

## 11. 国内是否有平替？

有，但不是完全一比一平替。

国内比较接近的方案：

```text
阿里云：CDN + OSS + WAF + Anti-DDoS
腾讯云：EdgeOne / CDN + COS + WAF + Anti-DDoS
七牛云：对象存储 + CDN
又拍云：对象存储 + CDN
华为云：CDN + OBS + WAF
百度智能云：CDN + BOS
```

如果只看“大文件下载”，国内平替很多：

```text
OSS / COS / OBS / 七牛 / 又拍云
```

如果看“Cloudflare Tunnel + CDN + DNS + SSL + WAF + R2 一体化”，国内没有完全一样的低门槛平替。

---

## 12. 是否建议更换国内平台？

当前不建议马上换。

原因：

1. 当前客户群体以国外客户为主，Cloudflare 全球节点更符合访问场景；
2. 当前站点已经跑通；
3. 产品二维码规则已稳定；
4. 后台 `/admin/` 只允许内网访问；
5. Cloudflare 缓存已验证；
6. R2 已准备作为大文件域名；
7. 现在迁移国内云，会引入备案、费用、配置复杂度和新风险。

当前推荐：

```text
继续用 Cloudflare 作为主方案；
等 R2 测试通过后，把大文件逐步迁到 R2；
不要急着换国内 CDN。
```

什么时候考虑国内平替？

1. 客户几乎全部在中国大陆；
2. 后续访问量非常大；
3. 要求国内备案、国内云厂商；
4. Cloudflare 在某些地区访问不稳定；
5. 下载速度实测不如国内 CDN；
6. 公司愿意承担备案和云费用。

到那时再考虑：

```text
阿里云 OSS + CDN
腾讯云 COS + EdgeOne / CDN
```

---

## 13. 常见问答

### 13.1 Cloudflare 是什么？

Cloudflare 是放在网站前面的一层全球加速和安全服务。客户访问网站时先经过 Cloudflare，再到我们的群晖服务器。它能做 HTTPS、安全防护、缓存加速、隐藏源站，还能通过 R2 承载大文件下载。

---

### 13.2 它对并发有什么帮助？

当前 Cloudflare 已经缓存静态资源和下载文件，重复访问会由 Cloudflare 返回，能减轻群晖压力。

但当前大文件还没有正式迁到 R2，首次下载或缓存未命中时仍会回源群晖。后续把 APK、PDF、固件迁到 R2 后，大文件下载就不再压群晖，并发能力会明显提升。

---

### 13.3 有没有国内平替？

有，阿里云 OSS + CDN、腾讯云 COS + CDN / EdgeOne、七牛云、又拍云都能做类似的大文件分发。

但国内 CDN 通常涉及备案和费用配置，而且当前客户群体以国外客户为主，Cloudflare 更符合现阶段访问场景。当前网站已经通过 Cloudflare 跑通，建议先不换，等访问量、下载量和客户区域变化后再评估国内 CDN。

---

### 13.4 现在能不能扛并发？

普通访问和中等规模下载没问题。当前 Cloudflare 已经缓存下载文件 5 分钟，重复下载不会每次打到群晖。

但由于 R2 还没正式启用，大文件首次下载仍会走群晖。后续把大文件迁到 R2 后，并发能力会更稳。

---

## 14. 常见网络服务名词说明

### 14.1 CDN

CDN 全称是 Content Delivery Network，中文通常叫“内容分发网络”。

简单理解：客户访问网站时，不一定直接访问服务器，而是优先访问离客户更近的 CDN 节点。

没有 CDN：

```text
客户 → 我们服务器
```

有 CDN：

```text
客户 → 就近 CDN 节点 → 必要时再回源到我们服务器
```

CDN 的主要作用：

1. 加快网页、图片、CSS、JS、安装包等资源访问速度；
2. 减少源站服务器压力；
3. 减少客户跨地区访问延迟；
4. 提高高并发访问能力；
5. 源站短时间故障时，部分缓存内容仍可能继续访问。

在本项目中，Cloudflare 对静态资源和下载文件做缓存。客户重复下载同一个 APK / PDF 时，Cloudflare 可以直接返回缓存文件，不必每次都回源到群晖服务器。

---

### 14.2 WAF

WAF 全称是 Web Application Firewall，中文叫“Web 应用防火墙”。

它不是传统电脑防火墙，而是专门保护网站的防火墙。

WAF 主要防护：

1. SQL 注入攻击；
2. XSS 跨站脚本攻击；
3. 恶意扫描；
4. 暴力请求；
5. 异常访问行为；
6. 常见 Web 漏洞攻击。

简单理解：

```text
没有 WAF：
攻击请求可能直接打到网站服务器

有 WAF：
攻击请求先经过 WAF 检查，异常请求会被拦截
```

当前后台 `/admin/` 已通过代码限制为仅内网访问，外网 4G / 5G 访问会返回 403。因此后台安全主要由代码内网限制保证，Cloudflare 暂时不需要额外给 `/admin/` 增加复杂挑战规则。

---

### 14.3 DNS

DNS 全称是 Domain Name System，中文叫“域名系统”。

它的作用是把域名解析成服务器地址。

例如客户访问：

```text
https://saichengs123.top
```

DNS 会告诉浏览器这个域名应该去哪里访问。

简单理解：

```text
域名 = 门牌号
DNS = 查门牌号对应地址的系统
服务器 IP / Tunnel / R2 = 真实目的地
```

在本项目中：

```text
saichengs123.top 指向 Cloudflare Tunnel，访问群晖上的 PHP 下载门户；
download.saichengs123.top 后续指向 Cloudflare R2，用于大文件下载。
```

---

### 14.4 DDoS

DDoS 全称是 Distributed Denial of Service，中文叫“分布式拒绝服务攻击”。

简单理解：攻击者控制大量设备，同时访问网站，让服务器承受不了，导致正常客户打不开。

正常访问：

```text
几十、几百个客户访问网站
```

DDoS 攻击：

```text
几万、几十万甚至更多异常请求同时打过来
```

DDoS 的危害：

1. 网站打不开；
2. 服务器带宽被打满；
3. 后台无法管理；
4. 正常客户无法下载；
5. 源站服务器压力过大。

Cloudflare 位于客户和源站之间，可以吸收、过滤大量异常流量。攻击流量优先打到 Cloudflare，而不是直接打到群晖服务器。

---

### 14.5 Zero Trust

Zero Trust 中文通常叫“零信任”。

核心思想是：

```text
不要因为某个人在公司网络里，就默认相信他。
每一次访问都要验证身份、权限和设备状态。
```

传统安全思路：

```text
公司内网 = 默认可信
外网 = 不可信
```

Zero Trust 思路：

```text
无论内网还是外网，都需要验证身份和权限。
```

Zero Trust 可以做：

1. 限制只有指定人员能访问后台；
2. 访问后台前要求登录验证；
3. 按邮箱、账号、设备、地区控制访问权限；
4. 远程访问内网服务；
5. 替代传统 VPN 的部分功能。

当前后台 `/admin/` 已经通过代码限制只允许内网访问。如果后续希望外地人员也能安全访问后台，可以考虑 Cloudflare Zero Trust。例如只有指定邮箱登录后，才能访问 `/admin/`。

当前阶段暂时不是必须。

---

## 15. 当前建议结论

当前方案可继续使用，不建议马上换平台。尤其在客户群体以国外客户为主的前提下，Cloudflare 作为当前主方案更合适。

Cloudflare 继续负责：

```text
主站代理
缓存
安全
Tunnel
HTTPS
DNS
```

R2 后续负责：

```text
APK / PDF / 固件 / 工具包等大文件
```

国内云作为备选方案，不作为当前立即替换方案。

当前优先级：

1. 保持现有 Cloudflare 配置不乱改；
2. 等 R2 SSL active；
3. 测试 R2 hello.txt；
4. 测试 R2 APK；
5. 后台手动填 R2 文件链接；
6. 再考虑开发后台 R2 上传 / 同步页面。

---

## 16. 参考资料

- Cloudflare 官方平台介绍：CDN、DNS、DDoS、Zero Trust、WAF 等能力。
- Cloudflare WAF 文档：WAF 可提供漏洞自动防护和自定义规则能力。
- Cloudflare R2 文档：R2 支持公开桶、自定义域名、对象存储访问。
- Cloudflare R2 价格文档：R2 不收取公网 egress 出站流量费用。
- 阿里云 OSS / CDN / WAF 官方文档：OSS 适合对象存储，CDN / WAF 适合国内加速和安全。
- 阿里云 ICP 文档：大陆或全球 CDN 加速通常需要 ICP 备案。
- 腾讯云 CDN / COS / WAF / Anti-DDoS 官方文档：提供国内 CDN、对象存储和安全防护能力。
- 腾讯云 ICP / CDN 文档：中国大陆或全球 CDN 加速通常需要 ICP 备案。
