<?php
declare(strict_types=1);

/*
 * File based data store for Saicheng portal.
 * Purpose: remove MySQL/MariaDB/SQLite dependency while keeping existing pages and APIs unchanged.
 * Data files are PHP return-array files under /data and are written with lock + temp file + rename.
 */

const FILE_STORE_VERSION = '2026-05-25-no-db-1';

function store_dir(): string
{
    $dir = dirname(__DIR__) . '/data';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    store_write_guard($dir);
    return $dir;
}

function store_table_file(string $table): string
{
    $table = store_table_name($table);
    return store_dir() . '/' . $table . '.php';
}

function store_table_name(string $table): string
{
    $table = trim($table, " `\t\r\n");
    if (!preg_match('/^[A-Za-z0-9_]+$/', $table)) {
        throw new RuntimeException('非法数据表名称：' . $table);
    }
    return $table;
}

function store_write_guard(string $dir): void
{
    if (!is_dir($dir)) return;
    $ht = rtrim($dir, '/\\') . '/.htaccess';
    if (!is_file($ht)) {
        @file_put_contents($ht, "Options -Indexes\n<FilesMatch \".*\">\n  Require all denied\n</FilesMatch>\n");
    }
    $nginx = rtrim($dir, '/\\') . '/README_SECURITY.txt';
    if (!is_file($nginx)) {
        @file_put_contents($nginx, "This directory stores PHP array data files. Do not expose raw data files.\n");
    }
}

function store_default_rows(string $table): array
{
    $today = date('Y-m-d');
    $now = date('Y-m-d H:i:s');

    return match ($table) {
        'admin_users' => [
            [
                'id' => 1,
                'username' => 'admin',
                // Default password: admin123. Change this after first login if you keep this account.
                'password_hash' => '$2y$12$MEKAiEUG94C7yGoFu8vjS.EpXFlZL8.9aa6Uh172jUZDS5BT42X9W',
                'display_name' => '系统管理员',
                'role' => 'admin',
                'is_enabled' => 1,
                'last_login_at' => '',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ],
        'site_settings' => [
            ['setting_key' => 'site_title', 'setting_value' => '赛成电子'],
            ['setting_key' => 'site_subtitle', 'setting_value' => '多功能服务中心'],
            ['setting_key' => 'contact_email', 'setting_value' => 'contact@saichengs123.top'],
            ['setting_key' => 'site_icon_url', 'setting_value' => '/assets/icons/favicon-64.png'],
            ['setting_key' => 'qr_android_icon_url', 'setting_value' => '/assets/icons/qr-android.svg'],
            ['setting_key' => 'qr_ios_icon_url', 'setting_value' => '/assets/icons/qr-ios.svg'],
            ['setting_key' => 'site_icon_version', 'setting_value' => '1'],
            ['setting_key' => 'admin_url', 'setting_value' => '/admin/'],
        ],
        'projects' => [
            ['id'=>1,'project_code'=>'M80','project_name'=>'M80 Project','description'=>'M80 related resources','icon_text'=>'M80','logo_url'=>'','sort_order'=>30,'is_enabled'=>1,'created_at'=>$now,'updated_at'=>$now],
            ['id'=>2,'project_code'=>'M90','project_name'=>'M90 Project','description'=>'M90 related resources','icon_text'=>'M90','logo_url'=>'','sort_order'=>20,'is_enabled'=>1,'created_at'=>$now,'updated_at'=>$now],
            ['id'=>3,'project_code'=>'Common','project_name'=>'Common Resources','description'=>'Shared docs and tools','icon_text'=>'CM','logo_url'=>'','sort_order'=>10,'is_enabled'=>1,'created_at'=>$now,'updated_at'=>$now],
        ],
        'download_items' => [
            ['id'=>1,'title'=>'M80 安卓安装包','category'=>'android','project_code'=>'M80','product'=>'M80','version'=>'v1.0.0.0','file_url'=>'/download/apps/android/M80/latest/M80-APP-V1.0.0.0-release.apk','file_size'=>'15.22 MB','description'=>'安卓用户扫码或点击下载。','tags'=>'安卓,APP','sort_order'=>100,'is_enabled'=>1,'created_at'=>$now,'updated_at'=>$now],
        ],
        'firmware_versions' => [
            ['id'=>1,'device'=>'M80','project_code'=>'M80','product_name'=>'M80 Project','version'=>'1.0.0','file_url'=>'/download/projects/M80/firmware/latest/M80.bin','sha256'=>'','file_size'=>0,'release_note'=>'','is_latest'=>1,'force_update'=>0,'is_enabled'=>1,'created_at'=>$now,'updated_at'=>$now],
        ],
        'news_items' => [
            ['id'=>1,'title'=>'资源中心上线','content'=>'资源中心已上线，后续可在后台维护下载资源。','title_en'=>'Resource Center Online','content_en'=>'The resource center is online. Downloads can be maintained in the admin panel.','news_date'=>$today,'sort_order'=>10,'is_enabled'=>1,'created_at'=>$now,'updated_at'=>$now],
        ],
        'blog_posts' => [
            [
                'id' => 1,
                'title' => '气体检测仪日常维护要注意什么？',
                'slug' => 'gas-detector-maintenance',
                'category' => '技术说明',
                'summary' => '从传感器保护、校准、充电和存放几个方面，说明气体检测类产品日常维护要点。',
                'content' => "气体检测仪属于长期工作的安全类设备，日常维护会直接影响检测稳定性。

## 1. 保持传感器进气口清洁
不要让油污、粉尘、胶水、酒精等物质长期堵塞传感器进气口。设备不用时，应放在干燥、清洁的位置。

## 2. 定期做校准和功能检查
如果设备用于现场检测，建议按照使用频率定期做零点检查、标准气体校准或功能测试。校准周期应以客户现场管理要求为准。

## 3. 注意电池和充电状态
长期不用时不要让电池完全亏电，重新启用前先充电并观察设备启动、自检和报警功能是否正常。

## 4. 异常时不要继续强行使用
如果出现读数漂移大、报警异常、显示错误或无法稳定开机，应及时联系技术人员处理。",
                'title_en' => 'Daily Maintenance Tips for Gas Detection Devices',
                'summary_en' => 'Maintenance points for sensor protection, calibration, charging, and storage.',
                'content_en' => "Gas detection devices are safety-related products. Proper daily maintenance helps improve stability and reliability.

## 1. Keep the sensor inlet clean
Avoid oil, dust, glue, alcohol, or other contaminants blocking the sensor inlet for long periods. Store the device in a dry and clean place when not in use.

## 2. Perform calibration and function checks regularly
For field use, zero checks, standard gas calibration, or functional tests should be performed according to the usage frequency and site requirements.

## 3. Pay attention to battery and charging status
Do not leave the battery deeply discharged for long periods. Before reuse, charge the device and check startup, self-test, and alarm functions.

## 4. Stop using the device when abnormalities occur
If readings drift heavily, alarms behave abnormally, or the device cannot start reliably, contact technical support for inspection.",
                'cover_url' => '',
                'published_at' => $today,
                'sort_order' => 30,
                'is_enabled' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 2,
                'title' => '电池充电器选择时应关注哪些参数？',
                'slug' => 'charger-selection-parameters',
                'category' => '产品应用',
                'summary' => '介绍电压、电流、充电阶段、保护功能和通信接口等充电器选型重点。',
                'content' => "选择电池充电器时，不建议只看功率大小，还要结合电池类型、串数、容量和使用场景综合判断。

## 1. 电压平台要匹配
充电器输出电压必须和电池包平台匹配，例如铅酸、锂电、磷酸铁锂等不同体系的满充电压并不相同。

## 2. 电流大小要结合容量
充电电流过小会导致充电时间长，过大则可能影响电池寿命或触发保护。实际项目中应按电芯规格和客户需求确定。

## 3. 保护功能很重要
常见保护包括过压、过流、短路、过温、反接、通信超时等。可靠的保护逻辑比单纯追求高电流更重要。

## 4. 是否需要通信
部分电池包需要通过 UART、CAN 或单线通信与充电器交互，充电器软件需要按协议执行启动、限流、停充和故障处理。",
                'title_en' => 'Key Parameters When Selecting a Battery Charger',
                'summary_en' => 'Voltage, current, charging stages, protection features, and communication interfaces for charger selection.',
                'content_en' => "When selecting a battery charger, do not only look at power. Battery type, cell count, capacity, and application scenario should all be considered.

## 1. Match the voltage platform
The charger output voltage must match the battery pack platform. Lead-acid, lithium-ion, and LiFePO4 systems have different full-charge voltages.

## 2. Match current with capacity
Too little current increases charging time, while too much current may affect battery life or trigger protection. The actual value should follow cell specifications and customer requirements.

## 3. Protection features matter
Common protections include over-voltage, over-current, short circuit, over-temperature, reverse polarity, and communication timeout. Reliable protection logic is more important than simply increasing current.

## 4. Check whether communication is required
Some battery packs need UART, CAN, or single-wire communication with the charger. The charger firmware must follow the protocol for startup, current limiting, stop charging, and fault handling.",
                'cover_url' => '',
                'published_at' => $today,
                'sort_order' => 20,
                'is_enabled' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'id' => 3,
                'title' => 'PCBA 定制开发一般需要准备哪些资料？',
                'slug' => 'pcba-custom-development-materials',
                'category' => '常见问题',
                'summary' => '说明客户在沟通 PCBA 定制开发时，建议准备功能需求、供电条件、接口说明和外壳尺寸等资料。',
                'content' => "PCBA 定制开发前，资料准备越清楚，方案评估和打样效率越高。

## 1. 功能需求
说明产品要实现什么功能，例如检测、显示、报警、通信、控制输出、数据记录等。

## 2. 供电和接口
提供输入电压范围、功耗要求、传感器接口、按键、显示、通信接口和外部连接器要求。

## 3. 尺寸和安装方式
如果已有外壳或结构限制，应提供 PCB 尺寸、固定孔位置、高度限制和接口位置要求。

## 4. 样机和量产要求
说明预计数量、打样周期、测试方法和后续量产计划，方便提前考虑工艺和成本。",
                'title_en' => 'What Materials Are Needed for PCBA Custom Development?',
                'summary_en' => 'Function requirements, power conditions, interface descriptions, enclosure dimensions, and production plans.',
                'content_en' => "Before PCBA custom development, clear preparation improves evaluation and prototyping efficiency.

## 1. Function requirements
Describe what the product needs to do, such as detection, display, alarm, communication, control output, and data recording.

## 2. Power and interfaces
Provide input voltage range, power requirements, sensor interfaces, keys, display, communication interfaces, and connector requirements.

## 3. Size and installation
If an enclosure already exists, provide PCB size, mounting holes, height limits, and connector position requirements.

## 4. Prototype and production requirements
Describe estimated quantity, prototype schedule, test method, and production plan so process and cost can be considered early.",
                'cover_url' => '',
                'published_at' => $today,
                'sort_order' => 10,
                'is_enabled' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ],
        default => [],
    };
}

function store_bootstrap(): void
{
    foreach (['admin_users','site_settings','projects','download_items','firmware_versions','news_items','blog_posts'] as $table) {
        $file = store_table_file($table);
        if (!is_file($file)) {
            store_write_rows($table, store_default_rows($table));
        }
    }
}

function store_read_rows(string $table): array
{
    $table = store_table_name($table);
    store_bootstrap();
    $file = store_table_file($table);
    if (!is_file($file)) return [];
    $rows = require $file;
    return is_array($rows) ? array_values($rows) : [];
}

function store_write_rows(string $table, array $rows): void
{
    $table = store_table_name($table);
    $dir = store_dir();
    $file = store_table_file($table);
    $lockFile = $dir . '/.' . $table . '.lock';
    $fp = @fopen($lockFile, 'c+');
    if (!$fp) {
        throw new RuntimeException('无法创建数据锁文件：' . $lockFile);
    }

    try {
        if (!flock($fp, LOCK_EX)) {
            throw new RuntimeException('无法锁定数据文件：' . $table);
        }

        $export = "<?php\n// Auto-generated data file. Edit via admin panel, not manually.\nreturn " . var_export(array_values($rows), true) . ";\n";
        $tmp = $file . '.tmp.' . getmypid() . '.' . bin2hex(random_bytes(4));
        if (@file_put_contents($tmp, $export, LOCK_EX) === false) {
            throw new RuntimeException('无法写入临时数据文件：' . $table);
        }
        @chmod($tmp, 0664);
        if (is_file($file)) {
            @copy($file, $file . '.bak');
        }
        if (!@rename($tmp, $file)) {
            @unlink($tmp);
            throw new RuntimeException('无法替换数据文件：' . $table);
        }
        flock($fp, LOCK_UN);
    } finally {
        fclose($fp);
    }
}

function store_next_id(array $rows): int
{
    $max = 0;
    foreach ($rows as $r) {
        $max = max($max, (int)($r['id'] ?? 0));
    }
    return $max + 1;
}

function store_now(): string
{
    return date('Y-m-d H:i:s');
}

function store_normalize_row(string $table, array $row): array
{
    $now = store_now();
    $defs = [
        'admin_users' => ['id'=>0,'username'=>'','password_hash'=>'','display_name'=>'','role'=>'staff','is_enabled'=>1,'last_login_at'=>'','created_at'=>$now,'updated_at'=>$now],
        'site_settings' => ['setting_key'=>'','setting_value'=>''],
        'projects' => ['id'=>0,'project_code'=>'','project_name'=>'','description'=>'','icon_text'=>'','logo_url'=>'','sort_order'=>0,'is_enabled'=>1,'created_at'=>$now,'updated_at'=>$now],
        'download_items' => ['id'=>0,'title'=>'','category'=>'tools','project_code'=>'Common','product'=>'','version'=>'','file_url'=>'','file_size'=>'','description'=>'','tags'=>'','sort_order'=>0,'is_enabled'=>1,'created_at'=>$now,'updated_at'=>$now],
        'firmware_versions' => ['id'=>0,'device'=>'','project_code'=>'Common','product_name'=>'','version'=>'','file_url'=>'','sha256'=>'','file_size'=>0,'release_note'=>'','is_latest'=>0,'force_update'=>0,'is_enabled'=>1,'created_at'=>$now,'updated_at'=>$now],
        'news_items' => ['id'=>0,'title'=>'','content'=>'','title_en'=>'','content_en'=>'','news_date'=>date('Y-m-d'),'sort_order'=>0,'is_enabled'=>1,'created_at'=>$now,'updated_at'=>$now],
        'blog_posts' => ['id'=>0,'title'=>'','slug'=>'','category'=>'技术文章','summary'=>'','content'=>'','title_en'=>'','summary_en'=>'','content_en'=>'','cover_url'=>'','published_at'=>date('Y-m-d'),'sort_order'=>0,'is_enabled'=>0,'created_at'=>$now,'updated_at'=>$now],
    ];
    $out = array_merge($defs[$table] ?? [], $row);
    foreach (['id','sort_order','is_enabled','is_latest','force_update','file_size'] as $k) {
        if (array_key_exists($k, $out) && is_numeric($out[$k])) $out[$k] = (int)$out[$k];
    }
    return $out;
}

function store_insert(string $table, array $row): bool
{
    $table = store_table_name($table);
    $rows = store_read_rows($table);
    if ($table !== 'site_settings') {
        $row['id'] = (int)($row['id'] ?? 0) > 0 ? (int)$row['id'] : store_next_id($rows);
    }
    $row['created_at'] = $row['created_at'] ?? store_now();
    $row['updated_at'] = store_now();
    $rows[] = store_normalize_row($table, $row);
    store_write_rows($table, $rows);
    return true;
}

function store_update_by_id(string $table, int $id, array $changes): bool
{
    $rows = store_read_rows($table);
    $changed = false;
    foreach ($rows as &$r) {
        if ((int)($r['id'] ?? 0) === $id) {
            $r = array_merge($r, $changes, ['updated_at' => store_now()]);
            $r = store_normalize_row($table, $r);
            $changed = true;
            break;
        }
    }
    unset($r);
    if ($changed) store_write_rows($table, $rows);
    return $changed;
}

function store_delete_by_id(string $table, int $id): bool
{
    $rows = store_read_rows($table);
    $new = array_values(array_filter($rows, static fn($r): bool => (int)($r['id'] ?? 0) !== $id));
    store_write_rows($table, $new);
    return true;
}

function store_upsert_setting(string $key, string $value): bool
{
    $rows = store_read_rows('site_settings');
    $found = false;
    foreach ($rows as &$r) {
        if ((string)($r['setting_key'] ?? '') === $key) {
            $r['setting_value'] = $value;
            $found = true;
            break;
        }
    }
    unset($r);
    if (!$found) $rows[] = ['setting_key'=>$key, 'setting_value'=>$value];
    store_write_rows('site_settings', $rows);
    return true;
}

function store_sql_table(string $sql): string
{
    if (preg_match('/\bFROM\s+`?([A-Za-z0-9_]+)`?/i', $sql, $m)) return store_table_name($m[1]);
    if (preg_match('/\bINTO\s+`?([A-Za-z0-9_]+)`?/i', $sql, $m)) return store_table_name($m[1]);
    if (preg_match('/\bUPDATE\s+`?([A-Za-z0-9_]+)`?/i', $sql, $m)) return store_table_name($m[1]);
    if (preg_match('/\bDELETE\s+FROM\s+`?([A-Za-z0-9_]+)`?/i', $sql, $m)) return store_table_name($m[1]);
    return '';
}

function store_columns(string $table): array
{
    $rows = store_read_rows($table);
    $cols = [];
    foreach ($rows as $r) {
        foreach (array_keys($r) as $k) $cols[$k] = true;
    }
    foreach (store_default_rows($table) as $r) {
        foreach (array_keys($r) as $k) $cols[$k] = true;
    }
    return array_keys($cols);
}

function store_apply_where(array $rows, string $sql, array $params): array
{
    $where = '';
    if (preg_match('/\bWHERE\b(.+?)(\bORDER\s+BY\b|\bLIMIT\b|$)/is', $sql, $m)) {
        $where = trim($m[1]);
    }
    if ($where === '') return $rows;

    $parts = preg_split('/\s+AND\s+/i', $where) ?: [];
    $pi = 0;
    foreach ($parts as $part) {
        $part = trim($part, " ()\t\r\n");
        if ($part === '') continue;

        if (preg_match('/^`?([A-Za-z0-9_]+)`?\s*=\s*\?$/', $part, $m)) {
            $col = $m[1];
            $val = $params[$pi++] ?? null;
            $rows = array_values(array_filter($rows, static fn($r): bool => (string)($r[$col] ?? '') === (string)$val));
            continue;
        }
        if (preg_match('/^`?([A-Za-z0-9_]+)`?\s*=\s*([0-9]+)$/', $part, $m)) {
            $col = $m[1];
            $val = (int)$m[2];
            $rows = array_values(array_filter($rows, static fn($r): bool => (int)($r[$col] ?? 0) === $val));
            continue;
        }
        if (preg_match('/^`?([A-Za-z0-9_]+)`?\s+LIKE\s+\?$/i', $part, $m)) {
            $col = $m[1];
            $needle = str_replace('%', '', (string)($params[$pi++] ?? ''));
            $rows = array_values(array_filter($rows, static fn($r): bool => $needle === '' || stripos((string)($r[$col] ?? ''), $needle) !== false));
            continue;
        }
        if (preg_match('/^LOWER\(`?([A-Za-z0-9_]+)`?\)\s+IN\s*\((.+)\)$/i', $part, $m)) {
            $col = $m[1];
            $count = substr_count($m[2], '?');
            $vals = array_map('strtolower', array_map('strval', array_slice($params, $pi, $count)));
            $pi += $count;
            $rows = array_values(array_filter($rows, static fn($r): bool => in_array(strtolower((string)($r[$col] ?? '')), $vals, true)));
            continue;
        }
    }
    return $rows;
}

function store_apply_order(array $rows, string $sql): array
{
    if (!preg_match('/\bORDER\s+BY\s+(.+?)(\bLIMIT\b|$)/is', $sql, $m)) return $rows;
    $order = trim($m[1]);
    $specs = array_map('trim', explode(',', $order));
    usort($rows, static function($a, $b) use ($specs): int {
        foreach ($specs as $spec) {
            if (!preg_match('/`?([A-Za-z0-9_]+)`?(?:\s+(ASC|DESC))?/i', $spec, $mm)) continue;
            $col = $mm[1];
            $dir = strtoupper($mm[2] ?? 'ASC');
            $av = $a[$col] ?? null;
            $bv = $b[$col] ?? null;
            if (is_numeric($av) && is_numeric($bv)) $cmp = (int)$av <=> (int)$bv;
            else $cmp = strcmp((string)$av, (string)$bv);
            if ($cmp !== 0) return $dir === 'DESC' ? -$cmp : $cmp;
        }
        return 0;
    });
    return $rows;
}

function store_apply_limit(array $rows, string $sql): array
{
    if (preg_match('/\bLIMIT\s+([0-9]+)/i', $sql, $m)) {
        return array_slice($rows, 0, (int)$m[1]);
    }
    return $rows;
}

function store_project_count_by_code(string $table, string $code): int
{
    $rows = store_read_rows($table);
    $rows = array_filter($rows, static fn($r): bool => (int)($r['is_enabled'] ?? 1) === 1 && (string)($r['project_code'] ?? '') === $code);
    return count($rows);
}

function db_fetch_all(string $sql, array $params = []): array
{
    $sqlTrim = trim($sql);

    if (preg_match('/^SHOW\s+TABLES\s+LIKE\s+/i', $sqlTrim)) {
        return [['Tables_in_file_store' => 'projects']];
    }
    if (preg_match('/^SHOW\s+COLUMNS\s+FROM\s+`?([A-Za-z0-9_]+)`?\s+LIKE\s+(.+)$/i', $sqlTrim, $m)) {
        $table = store_table_name($m[1]);
        $col = trim($m[2], " '\"`%\t\r\n");
        return in_array($col, store_columns($table), true) ? [['Field'=>$col]] : [];
    }
    if (preg_match('/^SHOW\s+INDEX\s+FROM\s+`?([A-Za-z0-9_]+)`?/i', $sqlTrim)) {
        return [];
    }

    $table = store_sql_table($sqlTrim);
    if ($table === '') return [];
    $rows = store_read_rows($table);

    if (preg_match('/^SELECT\s+DISTINCT\s+`?([A-Za-z0-9_]+)`?/i', $sqlTrim, $m)) {
        $col = $m[1];
        $rows = store_apply_where($rows, $sqlTrim, $params);
        $vals = [];
        foreach ($rows as $r) {
            $v = (string)($r[$col] ?? '');
            if ($v !== '') $vals[$v] = [$col => $v];
        }
        $out = array_values($vals);
        usort($out, static fn($a,$b): int => strcmp((string)$a[$col], (string)$b[$col]));
        return $out;
    }

    $rows = store_apply_where($rows, $sqlTrim, $params);

    if (preg_match('/^SELECT\s+COUNT\(\*\)\s+c\s+FROM/i', $sqlTrim)) {
        return [['c' => count($rows)]];
    }

    $rows = store_apply_order($rows, $sqlTrim);
    $rows = store_apply_limit($rows, $sqlTrim);

    if (preg_match('/^SELECT\s+(.+?)\s+FROM/is', $sqlTrim, $m)) {
        $colsText = trim($m[1]);
        if ($colsText !== '*' && stripos($colsText, 'COUNT(') === false) {
            $cols = array_map(static fn($c) => trim($c, " `\t\r\n"), explode(',', $colsText));
            $rows = array_map(static function($r) use ($cols): array {
                $out = [];
                foreach ($cols as $c) {
                    if ($c === '') continue;
                    $out[$c] = $r[$c] ?? null;
                }
                return $out;
            }, $rows);
        }
    }

    return array_values($rows);
}

function db_fetch_one(string $sql, array $params = []): ?array
{
    $rows = db_fetch_all($sql, $params);
    return $rows[0] ?? null;
}

function db_exec(string $sql, array $params = []): bool
{
    $sqlTrim = trim($sql);

    if (preg_match('/^(CREATE|ALTER)\s+/i', $sqlTrim)) return true;

    if (preg_match('/^DELETE\s+FROM\s+`?([A-Za-z0-9_]+)`?\s+WHERE\s+id\s*=\s*\?/i', $sqlTrim, $m)) {
        return store_delete_by_id($m[1], (int)($params[0] ?? 0));
    }

    if (preg_match('/^UPDATE\s+firmware_versions\s+SET\s+is_latest\s*=\s*0\s+WHERE\s+project_code\s*=\s*\?/i', $sqlTrim)) {
        $code = (string)($params[0] ?? '');
        $rows = store_read_rows('firmware_versions');
        foreach ($rows as &$r) {
            if ((string)($r['project_code'] ?? '') === $code) $r['is_latest'] = 0;
        }
        unset($r);
        store_write_rows('firmware_versions', $rows);
        return true;
    }

    if (preg_match('/^UPDATE\s+download_items\s+SET\s+project_code\s*=\s*\?\s+WHERE\s+project_code\s*=\s*\?/i', $sqlTrim)) {
        [$new, $old] = [$params[0] ?? '', $params[1] ?? ''];
        $rows = store_read_rows('download_items');
        foreach ($rows as &$r) if ((string)($r['project_code'] ?? '') === (string)$old) $r['project_code'] = (string)$new;
        unset($r);
        store_write_rows('download_items', $rows);
        return true;
    }
    if (preg_match('/^UPDATE\s+firmware_versions\s+SET\s+project_code\s*=\s*\?\s+WHERE\s+project_code\s*=\s*\?/i', $sqlTrim)) {
        [$new, $old] = [$params[0] ?? '', $params[1] ?? ''];
        $rows = store_read_rows('firmware_versions');
        foreach ($rows as &$r) if ((string)($r['project_code'] ?? '') === (string)$old) $r['project_code'] = (string)$new;
        unset($r);
        store_write_rows('firmware_versions', $rows);
        return true;
    }

    if (preg_match('/^UPDATE\s+projects\s+SET\s+logo_url\s*=\s*\?\s+WHERE\s+project_code\s*=\s*\?/i', $sqlTrim)) {
        [$logoUrl, $code] = [$params[0] ?? '', $params[1] ?? ''];
        $rows = store_read_rows('projects');
        $changed = false;
        foreach ($rows as &$r) {
            if ((string)($r['project_code'] ?? '') === (string)$code) {
                $r['logo_url'] = (string)$logoUrl;
                $r['updated_at'] = store_now();
                $changed = true;
                break;
            }
        }
        unset($r);
        if ($changed) {
            store_write_rows('projects', $rows);
        }
        return $changed;
    }

    // Admin account table support.
    // Keep this generic so the migration branch can add role/display_name/is_enabled without changing callers again.
    if (preg_match('/^INSERT\s+INTO\s+admin_users\s*\(([^)]+)\)/i', $sqlTrim, $m)) {
        $cols = array_map(static fn($c) => trim($c, " `\t\r\n"), explode(',', $m[1]));
        return store_insert('admin_users', array_combine($cols, $params) ?: []);
    }
    if (preg_match('/^UPDATE\s+admin_users\s+SET\s+(.+?)\s+WHERE\s+id\s*=\s*\?/is', $sqlTrim, $m)) {
        $cols = [];
        foreach (explode(',', $m[1]) as $assign) {
            if (preg_match('/`?([A-Za-z0-9_]+)`?\s*=/', $assign, $mm)) $cols[] = $mm[1];
        }
        $id = (int)end($params);
        return store_update_by_id('admin_users', $id, array_combine($cols, array_slice($params, 0, count($cols))) ?: []);
    }

    if (preg_match('/^INSERT\s+INTO\s+download_items\s*\(([^)]+)\)/i', $sqlTrim, $m)) {
        $cols = array_map(static fn($c) => trim($c, " `\t\r\n"), explode(',', $m[1]));
        return store_insert('download_items', array_combine($cols, $params) ?: []);
    }
    if (preg_match('/^UPDATE\s+download_items\s+SET\s+(.+?)\s+WHERE\s+id\s*=\s*\?/is', $sqlTrim, $m)) {
        $cols = [];
        foreach (explode(',', $m[1]) as $assign) {
            if (preg_match('/`?([A-Za-z0-9_]+)`?\s*=/', $assign, $mm)) $cols[] = $mm[1];
        }
        $id = (int)end($params);
        return store_update_by_id('download_items', $id, array_combine($cols, array_slice($params, 0, count($cols))) ?: []);
    }

    if (preg_match('/^INSERT\s+INTO\s+firmware_versions\s*\(([^)]+)\)/i', $sqlTrim, $m)) {
        $cols = array_map(static fn($c) => trim($c, " `\t\r\n"), explode(',', $m[1]));
        return store_insert('firmware_versions', array_combine($cols, $params) ?: []);
    }
    if (preg_match('/^UPDATE\s+firmware_versions\s+SET\s+(.+?)\s+WHERE\s+id\s*=\s*\?/is', $sqlTrim, $m)) {
        $cols = [];
        foreach (explode(',', $m[1]) as $assign) {
            if (preg_match('/`?([A-Za-z0-9_]+)`?\s*=/', $assign, $mm)) $cols[] = $mm[1];
        }
        $id = (int)end($params);
        return store_update_by_id('firmware_versions', $id, array_combine($cols, array_slice($params, 0, count($cols))) ?: []);
    }

    if (preg_match('/^INSERT\s+INTO\s+news_items\s*\(([^)]+)\)/i', $sqlTrim, $m)) {
        $cols = array_map(static fn($c) => trim($c, " `\t\r\n"), explode(',', $m[1]));
        return store_insert('news_items', array_combine($cols, $params) ?: []);
    }
    if (preg_match('/^UPDATE\s+news_items\s+SET\s+(.+?)\s+WHERE\s+id\s*=\s*\?/is', $sqlTrim, $m)) {
        $cols = [];
        foreach (explode(',', $m[1]) as $assign) {
            if (preg_match('/`?([A-Za-z0-9_]+)`?\s*=/', $assign, $mm)) $cols[] = $mm[1];
        }
        $id = (int)end($params);
        return store_update_by_id('news_items', $id, array_combine($cols, array_slice($params, 0, count($cols))) ?: []);
    }

    if (preg_match('/^INSERT\s+INTO\s+blog_posts\s*\(([^)]+)\)/i', $sqlTrim, $m)) {
        $cols = array_map(static fn($c) => trim($c, " `\t\r\n"), explode(',', $m[1]));
        return store_insert('blog_posts', array_combine($cols, $params) ?: []);
    }
    if (preg_match('/^UPDATE\s+blog_posts\s+SET\s+(.+?)\s+WHERE\s+id\s*=\s*\?/is', $sqlTrim, $m)) {
        $cols = [];
        foreach (explode(',', $m[1]) as $assign) {
            if (preg_match('/`?([A-Za-z0-9_]+)`?\s*=/', $assign, $mm)) $cols[] = $mm[1];
        }
        $id = (int)end($params);
        return store_update_by_id('blog_posts', $id, array_combine($cols, array_slice($params, 0, count($cols))) ?: []);
    }

    if (preg_match('/^INSERT\s+INTO\s+projects\s*\(([^)]+)\)/i', $sqlTrim, $m)) {
        $cols = array_map(static fn($c) => trim($c, " `\t\r\n"), explode(',', $m[1]));
        $row = array_combine($cols, $params) ?: [];
        $code = (string)($row['project_code'] ?? '');
        $rows = store_read_rows('projects');
        foreach ($rows as &$r) {
            if ($code !== '' && (string)($r['project_code'] ?? '') === $code) {
                $r = array_merge($r, $row, ['updated_at'=>store_now()]);
                store_write_rows('projects', $rows);
                return true;
            }
        }
        unset($r);
        return store_insert('projects', $row);
    }
    if (preg_match('/^UPDATE\s+projects\s+SET\s+(.+?)\s+WHERE\s+id\s*=\s*\?/is', $sqlTrim, $m)) {
        $cols = [];
        foreach (explode(',', $m[1]) as $assign) {
            if (preg_match('/`?([A-Za-z0-9_]+)`?\s*=/', $assign, $mm)) $cols[] = $mm[1];
        }
        $id = (int)end($params);
        return store_update_by_id('projects', $id, array_combine($cols, array_slice($params, 0, count($cols))) ?: []);
    }

    if (preg_match('/^REPLACE\s+INTO\s+site_settings/i', $sqlTrim)) {
        return store_upsert_setting((string)($params[0] ?? ''), (string)($params[1] ?? ''));
    }

    throw new RuntimeException('文件数据源暂不支持该 SQL：' . $sqlTrim);
}

final class FileStoreStatement
{
    public function __construct(private string $sql) {}
    public function execute(array $params = []): bool { return db_exec($this->sql, $params); }
    public function fetchAll(): array { return db_fetch_all($this->sql); }
    public function fetch(): array|false { return db_fetch_one($this->sql) ?: false; }
}

final class FileStoreDb
{
    public function quote(string $value): string { return "'" . str_replace("'", "''", $value) . "'"; }
    public function prepare(string $sql): FileStoreStatement { return new FileStoreStatement($sql); }
}

function db(): FileStoreDb
{
    static $db = null;
    if ($db instanceof FileStoreDb) return $db;
    store_bootstrap();
    $db = new FileStoreDb();
    return $db;
}
