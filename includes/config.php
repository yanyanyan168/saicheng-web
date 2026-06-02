<?php
return [
    // No MySQL/MariaDB/SQLite required. Data is saved under /data/*.php.
    'site_url' => 'https://saichengs123.top',

    // Migration branch note:
    // The admin panel is designed for a remote cloud server. Do not show the remote admin URL on the public frontend.
    // Configure Cloudflare DNS/Zero Trust so only trusted staff can reach admin.saichengs123.top.
    'admin_url' => 'https://admin.saichengs123.top/',
    'admin_public_url' => 'https://admin.saichengs123.top/',

    // Admin access policy:
    // - domain_only: only requests whose Host is in admin_allowed_hosts may enter /admin/. Recommended for cloud server + Zero Trust.
    // - lan_only: only LAN/private IPs may enter /admin/. Suitable for Synology/local deployment.
    // - lan_or_domain: allow LAN/private IPs or configured admin host.
    // - public_login: allow the login page from any host. Use only during temporary testing.
    'admin_access_mode' => 'domain_only',
    'admin_allowed_hosts' => ['admin.saichengs123.top'],

    'upload_dir' => __DIR__ . '/../uploads',
    'upload_url' => '/uploads',
    'timezone' => 'Asia/Shanghai',
    'install_lock' => true,
];
