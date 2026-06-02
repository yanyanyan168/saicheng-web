<?php
header('Content-Type: application/json; charset=utf-8');

try {
    require_once __DIR__ . '/../includes/db.php';
    require_once __DIR__ . '/../includes/functions.php';
    if (file_exists(__DIR__ . '/../includes/project_lib.php')) {
        require_once __DIR__ . '/../includes/project_lib.php';
    }

    $cat = trim((string)($_GET['cat'] ?? ''));
    $project = trim((string)($_GET['project'] ?? ''));

    $where = ['is_enabled=1'];
    $params = [];

    if ($cat !== '') {
        $where[] = 'category=?';
        $params[] = $cat;
    }

    if ($project !== '') {
        if (function_exists('project_column_exists') && project_column_exists('download_items', 'project_code')) {
            $where[] = 'project_code=?';
            $params[] = $project;
        } else {
            $where[] = 'product=?';
            $params[] = $project;
        }
    }

    $columns = 'id,title,category,product,version,file_url,file_size,description,tags';
    if (function_exists('project_column_exists') && project_column_exists('download_items', 'project_code')) {
        $columns .= ',project_code';
    }

    $sql = "SELECT $columns FROM download_items WHERE " . implode(' AND ', $where) . " ORDER BY sort_order DESC,id DESC";
    $rows = db_fetch_all($sql, $params);
    if (function_exists('project_display_file_size')) {
        foreach ($rows as &$row) {
            $row['file_size'] = project_display_file_size(
                $row['file_size'] ?? '',
                (string)($row['file_url'] ?? ''),
                (string)($row['category'] ?? ''),
                (string)($row['project_code'] ?? $row['product'] ?? '')
            );
        }
        unset($row);
    }

    echo json_encode(['ok'=>true,'items'=>$rows], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'ok'=>false,
        'error'=>'downloads_api_failed',
        'message'=>$e->getMessage(),
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
