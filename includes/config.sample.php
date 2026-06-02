<?php
return [
    // File-data version: no MySQL/MariaDB/SQLite required.
    'site_url' => 'https://your-domain.example',

    // Remote admin entry for cloud deployment. Keep it hidden from public frontend pages.
    'admin_url' => 'https://admin.your-domain.example/',
    'admin_public_url' => 'https://admin.your-domain.example/',

    // Admin access policy:
    // domain_only    = only configured admin host can reach /admin/; recommended with Cloudflare Zero Trust.
    // lan_only       = LAN/private IP only; suitable for Synology/local deployment.
    // lan_or_domain  = LAN/private IP or configured admin host.
    // public_login   = any host can reach admin login; temporary testing only.
    'admin_access_mode' => 'domain_only',
    'admin_allowed_hosts' => ['admin.your-domain.example'],

    'upload_dir' => __DIR__ . '/../uploads',
    'upload_url' => '/uploads',
    'timezone' => 'Asia/Shanghai',
    'install_lock' => true,
];
