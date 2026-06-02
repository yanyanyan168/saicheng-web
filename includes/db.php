<?php
declare(strict_types=1);

function app_config(): array
{
    static $cfg = null;
    if ($cfg !== null) return $cfg;

    $configFile = __DIR__ . '/config.php';
    if (!file_exists($configFile)) {
        $sampleFile = __DIR__ . '/config.sample.php';
        if (file_exists($sampleFile)) {
            $cfg = require $sampleFile;
        } else {
            $cfg = [];
        }
    } else {
        $cfg = require $configFile;
    }

    date_default_timezone_set($cfg['timezone'] ?? 'Asia/Shanghai');
    return $cfg;
}

require_once __DIR__ . '/file_store.php';
