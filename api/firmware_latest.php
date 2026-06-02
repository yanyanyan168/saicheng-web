<?php
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$device = trim($_GET['device'] ?? '');
if ($device === '') json_response(['ok'=>false,'error'=>'missing device'], 400);

$row = db_fetch_one("SELECT * FROM firmware_versions WHERE device=? AND is_enabled=1 ORDER BY is_latest DESC, id DESC LIMIT 1", [$device]);
if (!$row) json_response(['ok'=>false,'error'=>'firmware not found'], 404);

json_response([
    'ok' => true,
    'device' => $row['device'],
    'product_name' => $row['product_name'],
    'version' => $row['version'],
    'file_url' => $row['file_url'],
    'sha256' => $row['sha256'],
    'file_size' => ((int)($row['file_size'] ?? 0)) > 0 ? (int)$row['file_size'] : (function_exists('project_local_file_size') ? project_local_file_size((string)($row['file_url'] ?? ''), 'firmware', (string)($row['project_code'] ?? $row['device'] ?? '')) : 0),
    'force_update' => (bool)$row['force_update'],
    'release_note' => $row['release_note'],
]);
