# 赛成网站迁移到 iStoreOS（命令行详细版）

适用项目：`SaiCheng-web`（PHP + MariaDB）

## 0. 目标

1. 在 iStoreOS 上用 Docker 跑网站和数据库。  
2. 保留现有数据（数据库、上传文件、下载资源）。  
3. 迁移后可回滚。  

---

## 1. 旧服务器备份

进入项目目录：

```bash
cd /path/to/SaiCheng-web
```

备份数据库：

```bash
mysqldump -u saicheng_user -p --default-character-set=utf8mb4 saicheng_site > saicheng_site_$(date +%F_%H%M%S).sql
```

打包网站：

```bash
tar -czf saicheng_web_$(date +%F_%H%M%S).tar.gz .
```

确认备份文件：

```bash
ls -lh saicheng_site_*.sql saicheng_web_*.tar.gz
```

---

## 2. 传到 iStoreOS

假设 iStoreOS 是 `192.168.1.114`：

```bash
scp saicheng_site_*.sql root@192.168.1.114:/mnt/sda1/saicheng-migrate/
scp saicheng_web_*.tar.gz root@192.168.1.114:/mnt/sda1/saicheng-migrate/
```

---

## 3. iStoreOS 准备目录

登录：

```bash
ssh root@192.168.1.114
```

创建目录：

```bash
mkdir -p /mnt/sda1/docker/saicheng-web
mkdir -p /mnt/sda1/docker/saicheng-web/db_data
mkdir -p /mnt/sda1/docker/saicheng-web/webroot
```

解压代码：

```bash
cd /mnt/sda1/docker/saicheng-web/webroot
tar -xzf /mnt/sda1/saicheng-migrate/saicheng_web_*.tar.gz
```

---

## 4. 放置 docker-compose.yml

把仓库里的 `docker-compose.yml` 放到：

`/mnt/sda1/docker/saicheng-web/docker-compose.yml`

---

## 5. 修改站点配置

编辑：

`/mnt/sda1/docker/saicheng-web/webroot/includes/config.php`

数据库连接改为：

```php
'db_host' => 'mariadb',
'db_port' => 3306,
'db_name' => 'saicheng_site',
'db_user' => 'saicheng_user',
'db_pass' => '你的数据库密码',
```

---

## 6. 启动容器

```bash
cd /mnt/sda1/docker/saicheng-web
docker compose up -d
docker compose ps
```

查看日志：

```bash
docker compose logs -f --tail=100 web
docker compose logs -f --tail=100 mariadb
```

---

## 7. 导入数据库

```bash
cd /mnt/sda1/docker/saicheng-web
docker compose exec -T mariadb sh -c "mysql -u saicheng_user -p\"你的数据库密码\" saicheng_site" < saicheng_site_*.sql
```

---

## 8. 验证访问

1. 前台：`http://192.168.1.114:8080/`  
2. 后台：`http://192.168.1.114:8080/admin/`  

验收点：

1. 首页可访问。  
2. 下载资源/固件更新可访问。  
3. 后台可登录。  
4. 上传后可下载。  

---

## 9. 资源目录规范（迁移后保持一致）

推荐路径：`/download/projects/项目代号/{android|ios|firmware}/latest/文件`，`tools/docs` 直接放目录下。

1. Android：`/download/projects/M80/android/latest/M80-APP-V1.0.0.apk`  
2. iOS：`/download/projects/M80/ios/latest/M80.ipa`  
3. Firmware：`/download/projects/M80/firmware/latest/M80-FW-V1.0.3.bin`  
4. Docs：`/download/projects/M80/docs/M80_User_Manual_V1.2.pdf`  
5. Tools：`/download/projects/Common/tools/SerialTool.zip`

---

## 10. Cloudflare 配置（用网页 AI 指导）

你提到 Cloudflare 页面有 AI。下面是可直接复制给 Cloudflare AI 的指令。

### 10.1 先发总指令

```text
你是我的 Cloudflare 运维助手。请用中文一步一步指导我，每一步都按“点击路径 -> 填什么 -> 保存后如何验证”的格式输出。每次只给一个步骤，等我回复“完成”再继续下一步。
```

### 10.2 让 AI 先盘点当前配置

```text
请先盘点我的域名 saichengs123.top 当前配置：DNS、Tunnel、公网主机名、SSL/TLS、缓存规则、WAF 和 Rate Limiting。输出“现状清单 + 建议修改清单”。
```

### 10.3 配置 Tunnel 指向 iStoreOS

```text
我要把源站切到 iStoreOS。源站地址是 http://192.168.1.114:8080。请指导我在 Cloudflare Tunnel 里把 saichengs123.top 和 www.saichengs123.top 都指向这个源站。
```

### 10.4 DNS 与跳转

```text
请指导我设置 DNS：根域名和 www 都走 Tunnel，并把 www 301 跳转到根域名（保留路径和参数）。
```

### 10.5 SSL/TLS

```text
请指导我配置 SSL/TLS 为生产推荐模式，并确认“始终使用 HTTPS”和“自动 HTTPS 重写”。
```

### 10.6 缓存规则

```text
请指导我创建缓存规则：/admin/*、/api/*、/download/index.php、/download/firmware.php 走 Bypass Cache；/assets/* 和静态文件扩展名走缓存。请给表达式和规则顺序。
```

### 10.7 防护规则

```text
请指导我给 /admin/login.php 和 /api/* 增加 Rate Limiting，并开启基础 WAF 托管规则。请按“具体点击路径”输出。
```

### 10.8 迁移验收

```text
请输出迁移验收 URL 清单（首页、下载页、固件页、后台）和每个 URL 的成功标准。
```

---

## 11. 常用维护命令

重启：

```bash
cd /mnt/sda1/docker/saicheng-web
docker compose restart
```

停止/启动：

```bash
docker compose stop
docker compose start
```

拉新镜像并重建：

```bash
docker compose pull
docker compose up -d
```

数据库备份：

```bash
cd /mnt/sda1/docker/saicheng-web
docker compose exec -T mariadb sh -c "mysqldump -u saicheng_user -p\"你的数据库密码\" --default-character-set=utf8mb4 saicheng_site" > backup_$(date +%F_%H%M%S).sql
```

---

## 12. 回滚

1. 旧站先不下线。  
2. 新站验收完成再切域名。  
3. 有异常时域名切回旧站。  
