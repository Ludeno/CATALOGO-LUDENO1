-- Ejecutar una sola vez en la misma base general del catálogo.
CREATE TABLE IF NOT EXISTS mixed_quotes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  client_name VARCHAR(160) NOT NULL,
  client_phone VARCHAR(40) NULL,
  public_token CHAR(64) NULL UNIQUE,
  notes TEXT NULL,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  status VARCHAR(24) NOT NULL DEFAULT 'draft',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mixed_quote_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  mixed_quote_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NULL,
  project_id INT UNSIGNED NULL,
  product_name VARCHAR(200) NOT NULL,
  description VARCHAR(255) NULL,
  quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  sort_order INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_mixed_quote_items_order (mixed_quote_id, sort_order),
  CONSTRAINT fk_mixed_quote_items_quote FOREIGN KEY (mixed_quote_id) REFERENCES mixed_quotes(id) ON DELETE CASCADE,
  CONSTRAINT fk_mixed_quote_items_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_mixed_quote_items_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
