<?php

if (!function_exists('sc_lang')) {
    function sc_lang(): string
    {
        static $lang = null;
        if ($lang !== null) {
            return $lang;
        }

        $supported = ['zh', 'en'];
        $picked = '';

        if (isset($_GET['lang'])) {
            $q = strtolower(trim((string)$_GET['lang']));
            if (in_array($q, $supported, true)) {
                $picked = $q;
                @setcookie('sc_lang', $picked, time() + 365 * 24 * 3600, '/');
            }
        }

        if ($picked === '') {
            $cookie = strtolower(trim((string)($_COOKIE['sc_lang'] ?? '')));
            if (in_array($cookie, $supported, true)) {
                $picked = $cookie;
            }
        }

        if ($picked === '') {
            $accept = strtolower((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
            $picked = str_starts_with($accept, 'en') ? 'en' : 'zh';
        }

        $lang = $picked;
        return $lang;
    }

    function sc_is_en(): bool
    {
        return sc_lang() === 'en';
    }

    function sc_html_lang(): string
    {
        return sc_is_en() ? 'en' : 'zh-CN';
    }

    function sc_dict(): array
    {
        static $dict = null;
        if ($dict !== null) {
            return $dict;
        }

        $dict = [
            'zh' => [
                'site_title_suffix' => '技术服务平台',
                'brand_name' => '赛成电子科技',
                'brand_sub' => '技术服务与支持',
                'nav_home' => '首页',
                'nav_download' => '下载资源',
                'nav_firmware' => '固件更新',
                'nav_articles' => '技术文章',
                'nav_admin' => '管理后台',
                'lang_zh' => '中',
                'lang_en' => 'EN',
                'hero_kicker' => '气体检测 · 充电控制 · 智能控制 · 技术支持',
                'hero_title' => '赛成电子科技',
                'hero_lead_prefix' => '专注电子产品方案开发、PCBA 定制加工与 MCU 程序开发烧录，技术支持服务统一提供文档、固件、工具和下载资源。',
                'hero_subtitle' => '专注气体检测、锂电池充电器与智能控制方案开发，提供 PCBA 定制、MCU 程序开发与芯片烧录一站式服务。',
                'btn_enter_support' => '进入技术支持',
                'btn_view_firmware' => '查看固件更新',
                'panel_overview' => '门户概览',
                'status_online' => '在线',
                'status_project_mgmt' => '项目管理',
                'status_enabled' => '已启用',
                'status_pending' => '待初始化',
                'status_support_center' => '技术支持',
                'status_normal' => '正常',
                'status_fw_api' => '固件接口',
                'status_auto_detect' => '自动识别文件',
                'status_on' => '启用',
                'stat_projects' => '项目',
                'stat_resources' => '技术资源',
                'stat_fw_entries' => '固件入口',
                'stat_live' => '动态实时',
                'about_title' => '公司简介',
                'about_intro' => '东莞赛成电子科技有限公司成立于 2020 年，位于东莞市石碣镇，是一家专注于电子产品方案开发、PCBA 定制加工和 MCU 程序开发烧录的技术型企业。',
                'about_p1' => '公司重点服务于气体检测设备、锂电池充电器、动力电池充电控制、人体红外测温产品及各类智能控制电子产品，可根据客户需求提供从方案设计、PCB 设计、程序开发、样机调试到批量生产配套的一站式服务。',
                'about_p2' => '赛成电子熟悉传感器采集、信号处理、充电管理、报警保护、人机交互、通信控制等产品开发环节，能够协助客户降低开发难度，缩短产品落地周期，提升产品稳定性和量产一致性。',
                'about_p3' => '除整套 PCBA 方案开发外，公司还提供 MCU 软件开发、程序授权、程序烧录、芯片代烧录、SMT 贴片、插件焊接、成品测试等服务，支持小批量打样、试产验证和批量交付。',
                'about_p4' => '我们坚持以实用可靠为核心，重视技术沟通、品质控制和交付稳定，努力为客户提供省心、高效、可长期合作的电子产品开发与生产服务。',
                'quick_links_title' => '快捷入口与接口链接',
                'quick_links_sub' => '首页仅保留关键入口，更多资源请进入下载页或固件页。',
                'quick_link_download' => '项目资源下载',
                'quick_link_firmware' => '固件更新入口',
                'quick_link_download_api' => '下载接口 API',
                'quick_link_firmware_api' => '固件接口 API',
                'quick_link_contact' => '联系方式',
                'project_entry_title' => '项目入口',
                'project_entry_sub' => '项目来自后台“项目管理”。点击项目可进入对应资源列表。',
                'view_all_resources' => '查看全部资源',
                'no_projects' => '暂无项目，请进入后台初始化项目管理。',
                'project_desc_fallback' => '项目相关 APP、固件、文档和工具资源。',
                'label_downloads' => '下载',
                'label_firmwares' => '固件',
                'label_latest' => '最新',
                'support_center_title' => '技术支持',
                'support_center_sub' => '面向合作客户提供文档、固件、工具与应用资源下载服务。',
                'enter_download_center' => '进入下载页',
                'no_downloads' => '暂无下载资源。',
                'meta_project' => '项目',
                'meta_version' => '版本',
                'meta_size' => '大小',
				'meta_platform' => '适用平台',
                'meta_updated' => '更新时间',
                'btn_download_view' => '下载 / 查看',
                'firmware_title' => '最新固件',
                'firmware_sub' => '展示各项目最新固件版本与升级文件，方便现场安装与维护。',
                'view_firmware_page' => '查看固件页面',
                'no_firmware' => '暂无固件版本。',
                'btn_view_download' => '查看 / 下载',
                'meta_device' => '设备',
                'news_title' => '最新动态',
                'news_sub' => '发布公司更新、服务通知与合作信息。',
                'no_news' => '暂无公告。',
                'articles_title' => '技术文章',
                'articles_sub' => '整理产品应用、开发经验、使用说明和常见问题，方便客户快速了解方案与资料。',
                'articles_more' => '查看更多技术文章',
                'articles_read_more' => '阅读文章',
                'label_email' => '邮箱',
                'articles_empty' => '暂无技术文章。',
                'articles_page_title' => '技术文章',
                'articles_page_sub' => '用于发布产品应用、技术说明、常见问题和资料解读。',
                'articles_back' => '返回技术文章',
                'articles_not_found' => '文章不存在或已下架。',
                'contact_title' => '联系方式',
                'contact_sub' => '',
                'contact_company' => '东莞赛成电子科技有限公司',
                'contact_person' => '联系人：邹敏先生',
                'contact_phone' => '联系电话：16676423366',
                'contact_addr' => '公司地址：广东省东莞市石碣镇科技东路 2 号 201',
                'contact_dir' => '合作方向',
                'contact_dir_val' => '方案开发 / PCBA',
                'contact_tech' => '技术服务',
                'contact_tech_val' => 'MCU 开发 / 烧录',
                'contact_delivery' => '交付支持',
                'contact_delivery_val' => '打样 / 试产 / 批量',
                'contact_welcome' => '欢迎来电咨询',
                'contact_reply' => '工作日优先响应',
                'footer_portal' => '企业门户',
                'footer_support' => '技术支持',
                'contact_links_title' => '联系方式',
                'contact_links_sub' => '如需合作咨询，请通过以下方式联系。',
                'contact_link_call' => '电话联系',
                'contact_link_address' => '查看公司地址',

                'dl_title' => '下载资源',
                'dl_hero_title' => '技术支持资源下载',
                'dl_hero_sub' => '提供项目相关应用、文档与工具下载，请按项目或类别选择所需资源。',
                'dl_read_error' => '页面读取失败：',
                'dl_filter_project' => '项目筛选',
                'dl_filter_all_project' => '全部项目',
                'dl_filter_category' => '分类筛选',
                'dl_filter_all_category' => '全部分类',
                'dl_empty' => '当前筛选条件下暂无资源。',
                'dl_unnamed' => '未命名资源',
                'dl_file_missing' => '文件未上传',
                'qr_title' => '扫码下载',
                'qr_open_browser_tip' => '若在当前 App 内置浏览器无法下载，请右上角选择“在浏览器打开”。',
                'qr_badge_android' => '安卓',
                'qr_badge_ios' => '苹果',
                'mobile_title_android' => 'Android 下载',
                'mobile_title_ios' => 'iOS 下载',
                'mobile_tip_title' => '下载提示',
                'mobile_tip_body' => '若当前 App 内无法直接下载，请点击右上角并选择“在浏览器打开”。',
                'mobile_download_btn' => '立即下载',
                'ios_install_now_btn' => '立即安装（itms-services）',
                'ios_download_guide_btn' => '下载 IPA + 安装说明',
                'mobile_copy_btn' => '复制下载链接',
                'mobile_copy_ok' => '下载链接已复制',
                'mobile_invalid' => '下载链接无效，请返回重新扫码。',
                'mobile_inapp_title_android' => 'Android 下载',
                'mobile_inapp_title_ios' => 'iPhone / iOS 下载',
                'mobile_inapp_step_1' => '点击右上角 "..." 菜单',
                'mobile_inapp_step_2' => '选择 "在浏览器打开"',
                'mobile_inapp_step_3' => '再点击 "立即下载"',
                'mobile_inapp_got_it' => '知道了',
                'mobile_inapp_tip' => '当前 App 内可能无法直接下载，请按上方指引操作；也可以复制链接后在浏览器打开。',
                'mobile_copy_ok_browser' => '下载链接已复制，请在浏览器中打开。',

                'fw_page_title' => '固件更新',
                'fw_hero_kicker' => 'Firmware Center · Project Filter',
                'fw_hero_title' => '项目固件服务',
                'fw_hero_sub' => '提供项目固件版本与更新文件，支持客户快速获取对应升级包。',
                'fw_current_filter' => '当前筛选',
                'fw_realtime' => '实时',
                'fw_filter_project' => '项目',
                'fw_filter_all' => '全部',
                'fw_count' => '固件数量',
                'fw_list_error' => '固件列表暂时无法加载，请稍后再试。',
                'fw_project_filter' => '项目筛选',
                'fw_all_projects' => '全部项目',
                'fw_empty' => '当前条件下暂无固件。',
                'fw_footer' => '固件服务',
                'auto_label' => '自动识别',
            ],
            'en' => [
                'site_title_suffix' => 'Technical Service Platform',
                'brand_name' => 'SaiCheng Technology',
                'brand_sub' => 'Technical Services & Support',
                'nav_home' => 'Home',
                'nav_download' => 'Downloads',
                'nav_firmware' => 'Firmware',
                'nav_articles' => 'Articles',
                'nav_admin' => 'Admin',
                'lang_zh' => '中',
                'lang_en' => 'EN',
                'hero_kicker' => 'Gas Detection · Charging Control · Smart Control · Technical Support Center',
                'hero_title' => 'SaiCheng Technology',
                'hero_lead_prefix' => 'Focused on electronic solution development, PCBA customization, and MCU programming & burning. Our technical support center provides unified access to documents, firmware, tools, and downloads.',
                'hero_subtitle' => 'Focused on gas detection, lithium battery charger, and smart control solution development, we provide one-stop PCBA customization, MCU software development, and chip programming services.',
                'btn_enter_support' => 'Enter Support',
                'btn_view_firmware' => 'View Firmware Updates',
                'panel_overview' => 'Portal Overview',
                'status_online' => 'Online',
                'status_project_mgmt' => 'Project Management',
                'status_enabled' => 'Enabled',
                'status_pending' => 'Pending Setup',
                'status_support_center' => 'Technical Support',
                'status_normal' => 'Normal',
                'status_fw_api' => 'Firmware API',
                'status_auto_detect' => 'Auto File Detect',
                'status_on' => 'On',
                'stat_projects' => 'Projects',
                'stat_resources' => 'Resources',
                'stat_fw_entries' => 'Firmware Entries',
                'stat_live' => 'Live',
                'about_title' => 'Company Profile',
                'about_intro' => 'Dongguan SaiCheng Electronic Technology Co., Ltd. was founded in 2020 in Shijie Town, Dongguan. We are a technology-driven company focused on electronic solution development, PCBA customization, and MCU software programming & burning.',
                'about_p1' => 'We primarily serve gas detection devices, lithium battery chargers, power battery charging control, infrared temperature measurement products, and various intelligent control electronics. Based on customer needs, we provide one-stop services from solution design and PCB design to software development, prototype tuning, and mass-production support.',
                'about_p2' => 'Our team is experienced in sensor acquisition, signal processing, charging management, alarm protection, HMI, and communication control. We help customers reduce development difficulty, shorten product launch cycles, and improve stability and mass-production consistency.',
                'about_p3' => 'In addition to complete PCBA solution development, we provide MCU software development, program licensing, firmware burning, chip programming outsourcing, SMT assembly, through-hole soldering, and final product testing. We support small-batch sampling, pilot runs, and volume delivery.',
                'about_p4' => 'We focus on practicality and reliability, value technical communication, quality control, and stable delivery, and are committed to providing efficient and dependable long-term development and manufacturing support.',
                'quick_links_title' => 'Quick Links & API Endpoints',
                'quick_links_sub' => 'Only key entry links are kept on homepage. For details, open the download or firmware pages.',
                'quick_link_download' => 'Project Downloads',
                'quick_link_firmware' => 'Firmware Updates',
                'quick_link_download_api' => 'Download API',
                'quick_link_firmware_api' => 'Firmware API',
                'quick_link_contact' => 'Contact',
                'project_entry_title' => 'Project Entry',
                'project_entry_sub' => 'Projects are managed from the backend. Click a project to open its related resources.',
                'view_all_resources' => 'View All Resources',
                'no_projects' => 'No projects yet. Please initialize project management in backend.',
                'project_desc_fallback' => 'Project-related APP, firmware, documents, and tool resources.',
                'label_downloads' => 'Downloads',
                'label_firmwares' => 'Firmware',
                'label_latest' => 'Latest',
                'support_center_title' => 'Technical Support',
                'support_center_sub' => 'Customer-facing service for downloading documents, firmware, tools, and application packages.',
                'enter_download_center' => 'Open Downloads',
                'no_downloads' => 'No download resources yet.',
                'meta_project' => 'Project',
                'meta_version' => 'Version',
                'meta_size' => 'Size',
				'meta_platform' => 'Platform',
                'meta_updated' => 'Updated',
                'btn_download_view' => 'Download / View',
                'firmware_title' => 'Latest Firmware',
                'firmware_sub' => 'Shows the latest project firmware versions and update packages for installation and maintenance.',
                'view_firmware_page' => 'Open Firmware Page',
                'no_firmware' => 'No firmware version yet.',
                'btn_view_download' => 'View / Download',
                'meta_device' => 'Device',
                'news_title' => 'Latest News',
                'news_sub' => 'Company updates, service notices, and cooperation information.',
                'no_news' => 'No announcements yet.',
                'articles_title' => 'Technical Articles',
                'articles_sub' => 'Product applications, technical notes, FAQs, and document explanations for customers.',
                'articles_more' => 'View More Articles',
                'articles_read_more' => 'Read Article',
                'label_email' => 'Email',
                'articles_empty' => 'No technical articles yet.',
                'articles_page_title' => 'Technical Articles',
                'articles_page_sub' => 'Product applications, technical notes, FAQs, and technical document explanations.',
                'articles_back' => 'Back to Articles',
                'articles_not_found' => 'Article not found or unpublished.',
                'contact_title' => 'Contact',
                'contact_sub' => '',
                'contact_company' => 'Dongguan SaiCheng Electronic Technology Co., Ltd.',
                'contact_person' => 'Contact: Mr. Zou Min',
                'contact_phone' => 'Phone: 16676423366',
                'contact_addr' => 'Address: Room 201, No.2 Keji East Road, Shijie Town, Dongguan, Guangdong, China',
                'contact_dir' => 'Cooperation',
                'contact_dir_val' => 'Solution Dev / PCBA',
                'contact_tech' => 'Tech Service',
                'contact_tech_val' => 'MCU Dev / Programming',
                'contact_delivery' => 'Delivery',
                'contact_delivery_val' => 'Sample / Pilot / Mass',
                'contact_welcome' => 'Call Us Anytime',
                'contact_reply' => 'Priority response on business days',
                'footer_portal' => 'Corporate Portal',
                'footer_support' => 'Technical Support Center',
                'contact_links_title' => 'Contact Links',
                'contact_links_sub' => 'For cooperation inquiries, please use the links below.',
                'contact_link_call' => 'Call Us',
                'contact_link_address' => 'View Address',

                'dl_title' => 'Download Center',
                'dl_hero_title' => 'Technical Support Downloads',
                'dl_hero_sub' => 'Download project applications, documents, and tools. Select by project or category to find the files you need.',
                'dl_read_error' => 'Page load failed: ',
                'dl_filter_project' => 'Project Filter',
                'dl_filter_all_project' => 'All Projects',
                'dl_filter_category' => 'Category Filter',
                'dl_filter_all_category' => 'All Categories',
                'dl_empty' => 'No resources under current filters.',
                'dl_unnamed' => 'Untitled Resource',
                'dl_file_missing' => 'File Not Uploaded',
                'qr_title' => 'Scan to Download',
                'qr_open_browser_tip' => 'If download is blocked in in-app browsers (WeChat, etc.), open this link in your system browser.',
                'qr_badge_android' => 'Android',
                'qr_badge_ios' => 'iOS',
                'mobile_title_android' => 'Android Download',
                'mobile_title_ios' => 'iOS Download',
                'mobile_tip_title' => 'Download Tip',
                'mobile_tip_body' => 'If direct download is blocked, tap top-right menu and open this page in your system browser.',
                'mobile_download_btn' => 'Download Now',
                'ios_install_now_btn' => 'Install Now (itms-services)',
                'ios_download_guide_btn' => 'Download IPA + Install Guide',
                'mobile_copy_btn' => 'Copy Download Link',
                'mobile_copy_ok' => 'Download link copied',
                'mobile_invalid' => 'Invalid download link. Please rescan the QR code.',
                'mobile_inapp_title_android' => 'Android Download',
                'mobile_inapp_title_ios' => 'iPhone / iOS Download',
                'mobile_inapp_step_1' => 'Tap the top-right "..." menu',
                'mobile_inapp_step_2' => 'Choose "Open in Browser"',
                'mobile_inapp_step_3' => 'Then tap "Download"',
                'mobile_inapp_got_it' => 'Got it',
                'mobile_inapp_tip' => 'Downloading may not work inside this app. Follow the guide above, or copy the link and open it in your browser.',
                'mobile_copy_ok_browser' => 'Download link copied. Please open it in your browser.',

                'fw_page_title' => 'Firmware Updates',
                'fw_hero_kicker' => 'Firmware Center · Project Filter',
                'fw_hero_title' => 'Project Firmware Service',
                'fw_hero_sub' => 'Get project firmware versions and update packages quickly for deployment and maintenance.',
                'fw_current_filter' => 'Current Filter',
                'fw_realtime' => 'Realtime',
                'fw_filter_project' => 'Project',
                'fw_filter_all' => 'All',
                'fw_count' => 'Firmware Count',
                'fw_list_error' => 'Firmware list is temporarily unavailable. Please try again later.',
                'fw_project_filter' => 'Project Filter',
                'fw_all_projects' => 'All Projects',
                'fw_empty' => 'No firmware under current filters.',
                'fw_footer' => 'Firmware Service',
                'auto_label' => 'Auto-detected',
            ],
        ];

        return $dict;
    }

    function sc_t(string $key): string
    {
        $dict = sc_dict();
        $lang = sc_lang();
        if (isset($dict[$lang][$key])) {
            return $dict[$lang][$key];
        }
        if (isset($dict['zh'][$key])) {
            return $dict['zh'][$key];
        }
        return $key;
    }

    function sc_build_url(string $path, array $params = []): string
    {
        if ($params === []) {
            return $path;
        }
        return $path . '?' . http_build_query($params);
    }

    function sc_url(string $path, array $params = []): string
    {
        if (!isset($params['lang'])) {
            $params['lang'] = sc_lang();
        }
        return sc_build_url($path, $params);
    }

    function sc_switch_url(string $targetLang): string
    {
        $targetLang = strtolower(trim($targetLang));
        if (!in_array($targetLang, ['zh', 'en'], true)) {
            $targetLang = 'zh';
        }
        $path = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH) ?: '/');
        $params = $_GET;
        $params['lang'] = $targetLang;
        return sc_build_url($path, $params);
    }

    function sc_value_or_na($value): string
    {
        $text = trim((string)$value);
        if ($text === '' || $text === '-' || $text === '待填写' || strtolower($text) === 'tbd') {
            return 'N/A';
        }
        return $text;
    }
}
