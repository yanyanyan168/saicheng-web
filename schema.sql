CREATE TABLE IF NOT EXISTS admin_users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  display_name VARCHAR(80) DEFAULT '',
  role VARCHAR(20) DEFAULT 'staff',
  is_enabled TINYINT(1) DEFAULT 1,
  last_login_at DATETIME NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS site_settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS download_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  category VARCHAR(40) NOT NULL,
  product VARCHAR(80) DEFAULT '',
  version VARCHAR(60) DEFAULT '',
  file_url VARCHAR(500) NOT NULL,
  file_size VARCHAR(60) DEFAULT '',
  description TEXT,
  tags VARCHAR(255) DEFAULT '',
  sort_order INT DEFAULT 0,
  is_enabled TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_category(category),
  INDEX idx_enabled(is_enabled),
  INDEX idx_sort(sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS firmware_versions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  device VARCHAR(100) NOT NULL,
  product_name VARCHAR(160) DEFAULT '',
  version VARCHAR(60) NOT NULL,
  file_url VARCHAR(500) NOT NULL,
  sha256 VARCHAR(128) DEFAULT '',
  file_size INT DEFAULT 0,
  release_note TEXT,
  is_latest TINYINT(1) DEFAULT 0,
  force_update TINYINT(1) DEFAULT 0,
  is_enabled TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_device(device),
  INDEX idx_latest(is_latest),
  INDEX idx_enabled(is_enabled)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS news_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  content TEXT,
  news_date DATE NOT NULL,
  sort_order INT DEFAULT 0,
  is_enabled TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_enabled(is_enabled),
  INDEX idx_date(news_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
