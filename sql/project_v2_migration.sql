-- 赛成电子项目管理 v2 迁移 SQL
-- 作用：
-- 1. 创建 projects 项目表
-- 2. 给 download_items / firmware_versions 增加 project_code 字段
-- 3. 不删除现有数据
--
-- 推荐方式：优先在后台访问 /admin/project_setup.php 自动初始化。
-- 如果自动初始化失败，再手动在 phpMyAdmin 执行本 SQL。

CREATE TABLE IF NOT EXISTS projects (
  id INT AUTO_INCREMENT PRIMARY KEY,
  project_code VARCHAR(80) NOT NULL UNIQUE,
  project_name VARCHAR(160) NOT NULL,
  description TEXT,
  icon_text VARCHAR(20) DEFAULT '',
  sort_order INT DEFAULT 0,
  is_enabled TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_enabled(is_enabled),
  INDEX idx_sort(sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE download_items
  ADD COLUMN IF NOT EXISTS project_code VARCHAR(80) DEFAULT '' AFTER category;

ALTER TABLE firmware_versions
  ADD COLUMN IF NOT EXISTS project_code VARCHAR(80) DEFAULT '' AFTER device;

ALTER TABLE download_items
  ADD INDEX IF NOT EXISTS idx_project_code(project_code);

ALTER TABLE firmware_versions
  ADD INDEX IF NOT EXISTS idx_project_code(project_code);

UPDATE download_items
SET project_code = product
WHERE (project_code IS NULL OR project_code = '')
  AND product IS NOT NULL
  AND product <> '';

UPDATE firmware_versions
SET project_code = device
WHERE (project_code IS NULL OR project_code = '')
  AND device IS NOT NULL
  AND device <> '';

INSERT INTO projects(project_code, project_name, description, icon_text, sort_order, is_enabled)
SELECT DISTINCT project_code,
       CONCAT(project_code, ' 项目'),
       CONCAT(project_code, ' 项目相关 APP、固件、文档和工具。'),
       LEFT(project_code, 2),
       10,
       1
FROM download_items
WHERE project_code IS NOT NULL AND project_code <> ''
ON DUPLICATE KEY UPDATE project_code = VALUES(project_code);

INSERT INTO projects(project_code, project_name, description, icon_text, sort_order, is_enabled)
SELECT DISTINCT project_code,
       CONCAT(project_code, ' 项目'),
       CONCAT(project_code, ' 项目相关 APP、固件、文档和工具。'),
       LEFT(project_code, 2),
       10,
       1
FROM firmware_versions
WHERE project_code IS NOT NULL AND project_code <> ''
ON DUPLICATE KEY UPDATE project_code = VALUES(project_code);

INSERT INTO projects(project_code, project_name, description, icon_text, sort_order, is_enabled)
VALUES('Common', '通用资源', '通用文档、工具和插件资源。', '通', 0, 1)
ON DUPLICATE KEY UPDATE project_code = VALUES(project_code);
