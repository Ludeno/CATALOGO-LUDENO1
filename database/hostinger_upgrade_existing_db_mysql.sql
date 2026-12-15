-- Actualiza la base existente de Lúdeno en Hostinger.
-- Selecciona la base u262272943_portfolio_db en phpMyAdmin antes de importar.
-- Ejecutar una sola vez. No elimina ni reemplaza registros existentes.

-- Ajustes del sitio y orden del catálogo.
CREATE TABLE IF NOT EXISTS site_settings (
  setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO site_settings (setting_key, setting_value) VALUES ('color_palette', 'ludeno')
ON DUPLICATE KEY UPDATE setting_key = VALUES(setting_key);

-- Agrega columnas de orden solo cuando todavía no existen.
SET @ddl = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE categories ADD COLUMN sort_order INT UNSIGNED NOT NULL DEFAULT 0', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'sort_order');
PREPARE ludeno_stmt FROM @ddl; EXECUTE ludeno_stmt; DEALLOCATE PREPARE ludeno_stmt;
SET @ddl = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE categories ADD COLUMN display_row INT UNSIGNED NOT NULL DEFAULT 0', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'display_row');
PREPARE ludeno_stmt FROM @ddl; EXECUTE ludeno_stmt; DEALLOCATE PREPARE ludeno_stmt;
SET @ddl = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE categories ADD COLUMN display_column INT UNSIGNED NOT NULL DEFAULT 0', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'categories' AND COLUMN_NAME = 'display_column');
PREPARE ludeno_stmt FROM @ddl; EXECUTE ludeno_stmt; DEALLOCATE PREPARE ludeno_stmt;
SET @ddl = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE projects ADD COLUMN sort_order INT UNSIGNED NOT NULL DEFAULT 0', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'projects' AND COLUMN_NAME = 'sort_order');
PREPARE ludeno_stmt FROM @ddl; EXECUTE ludeno_stmt; DEALLOCATE PREPARE ludeno_stmt;
UPDATE categories SET sort_order = id WHERE sort_order = 0;
UPDATE projects SET sort_order = id WHERE sort_order = 0;

-- Precios por fotografía y referencia corta para las cotizaciones de catálogo.
ALTER TABLE projects
  ADD COLUMN price_current DECIMAL(12,2) NULL AFTER price,
  ADD COLUMN price_proposal_one DECIMAL(12,2) NULL AFTER price_current,
  ADD COLUMN price_proposal_two DECIMAL(12,2) NULL AFTER price_proposal_one,
  ADD COLUMN quote_reference VARCHAR(160) NULL AFTER price_proposal_two;

UPDATE projects
SET price_proposal_one = price,
    price_proposal_two = price
WHERE price > 0;

-- Cotizaciones de catálogo con propuestas e imágenes/precios individuales.
CREATE TABLE IF NOT EXISTS project_proposals (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT UNSIGNED NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 1,
  image_url VARCHAR(500) NOT NULL,
  price DECIMAL(12,2) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_project_proposals_order (project_id, sort_order),
  CONSTRAINT fk_project_proposals_project
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO project_proposals (project_id, sort_order, image_url, price)
SELECT p.id, 1, p.proposal_one_url, p.price_proposal_one
FROM projects p
WHERE p.proposal_one_url IS NOT NULL AND p.proposal_one_url <> ''
  AND NOT EXISTS (SELECT 1 FROM project_proposals q WHERE q.project_id = p.id AND q.sort_order = 1);

INSERT INTO project_proposals (project_id, sort_order, image_url, price)
SELECT p.id, 2, p.proposal_two_url, p.price_proposal_two
FROM projects p
WHERE p.proposal_two_url IS NOT NULL AND p.proposal_two_url <> ''
  AND p.proposal_two_url <> p.image_url
  AND p.proposal_two_url <> COALESCE(p.proposal_one_url, '')
  AND NOT EXISTS (SELECT 1 FROM project_proposals q WHERE q.project_id = p.id AND q.sort_order = 2);

-- Datos del cliente en cotizaciones de catálogo.
ALTER TABLE projects
  ADD COLUMN client_name VARCHAR(160) NULL AFTER quote_reference,
  ADD COLUMN client_phone VARCHAR(40) NULL AFTER client_name;

-- Cotizaciones mixtas: cabecera y servicios/productos incluidos.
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

-- Imágenes de referencia/propuesta adjuntas a una cotización mixta.
CREATE TABLE IF NOT EXISTS mixed_quote_media (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  mixed_quote_id INT UNSIGNED NOT NULL,
  kind VARCHAR(20) NOT NULL DEFAULT 'image',
  image_url VARCHAR(500) NOT NULL,
  price DECIMAL(12,2) NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_mixed_quote_media_order (mixed_quote_id, sort_order),
  CONSTRAINT fk_mixed_quote_media_quote FOREIGN KEY (mixed_quote_id) REFERENCES mixed_quotes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Referencia, portada y propuestas individuales para cada servicio mixto.
ALTER TABLE mixed_quote_items
  ADD COLUMN quote_reference VARCHAR(160) NULL AFTER description,
  ADD COLUMN cover_image_url VARCHAR(500) NULL AFTER quote_reference;

CREATE TABLE IF NOT EXISTS mixed_quote_item_proposals (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  mixed_quote_item_id INT UNSIGNED NOT NULL,
  image_url VARCHAR(500) NOT NULL,
  price DECIMAL(12,2) NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_mixed_item_proposals_order (mixed_quote_item_id, sort_order),
  CONSTRAINT fk_mixed_item_proposals_item FOREIGN KEY (mixed_quote_item_id) REFERENCES mixed_quote_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Enlaces públicos cortos para cotizaciones mixtas existentes.
SET @ddl = (SELECT IF(COUNT(*) = 0, 'ALTER TABLE mixed_quotes ADD COLUMN public_token CHAR(64) NULL', 'SELECT 1') FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mixed_quotes' AND COLUMN_NAME = 'public_token');
PREPARE ludeno_stmt FROM @ddl; EXECUTE ludeno_stmt; DEALLOCATE PREPARE ludeno_stmt;
UPDATE mixed_quotes SET public_token = SHA2(CONCAT(id, '-', UUID(), '-', RAND()), 256) WHERE public_token IS NULL OR public_token = '';
SET @ddl = (SELECT IF(COUNT(*) = 0, 'CREATE UNIQUE INDEX uq_mixed_quotes_public_token ON mixed_quotes (public_token)', 'SELECT 1') FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'mixed_quotes' AND COLUMN_NAME = 'public_token' AND NON_UNIQUE = 0);
PREPARE ludeno_stmt FROM @ddl; EXECUTE ludeno_stmt; DEALLOCATE PREPARE ludeno_stmt;

-- Imágenes que se suban desde el panel se guardan en la base general.
CREATE TABLE IF NOT EXISTS project_images (
  id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
  mime VARCHAR(32) NOT NULL,
  content LONGBLOB NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
