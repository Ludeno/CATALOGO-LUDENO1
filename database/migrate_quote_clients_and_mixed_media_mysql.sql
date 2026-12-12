-- Ejecutar una sola vez en la base general existente del catálogo.
ALTER TABLE projects
  ADD COLUMN client_name VARCHAR(160) NULL AFTER quote_reference,
  ADD COLUMN client_phone VARCHAR(40) NULL AFTER client_name;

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
