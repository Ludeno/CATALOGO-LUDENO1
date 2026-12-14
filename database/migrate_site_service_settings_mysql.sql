-- Ejecutar una sola vez dentro de la base general existente.
CREATE TABLE IF NOT EXISTS site_settings (
  setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO site_settings (setting_key, setting_value) VALUES ('color_palette', 'ludeno')
ON DUPLICATE KEY UPDATE setting_key = VALUES(setting_key);

ALTER TABLE categories
  ADD COLUMN sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN display_row INT UNSIGNED NOT NULL DEFAULT 0,
  ADD COLUMN display_column INT UNSIGNED NOT NULL DEFAULT 0;

ALTER TABLE projects
  ADD COLUMN sort_order INT UNSIGNED NOT NULL DEFAULT 0;

UPDATE categories SET sort_order = id WHERE sort_order = 0;
UPDATE projects SET sort_order = id WHERE sort_order = 0;
