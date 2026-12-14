-- Ejecutar una sola vez dentro de la base general existente.
CREATE TABLE IF NOT EXISTS site_settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO site_settings (setting_key, setting_value) VALUES ('color_palette', 'ludeno')
ON CONFLICT (setting_key) DO NOTHING;

ALTER TABLE categories
  ADD COLUMN IF NOT EXISTS sort_order INTEGER NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS display_row INTEGER NOT NULL DEFAULT 0,
  ADD COLUMN IF NOT EXISTS display_column INTEGER NOT NULL DEFAULT 0;
ALTER TABLE projects ADD COLUMN IF NOT EXISTS sort_order INTEGER NOT NULL DEFAULT 0;
UPDATE categories SET sort_order = id WHERE sort_order = 0;
UPDATE projects SET sort_order = id WHERE sort_order = 0;
