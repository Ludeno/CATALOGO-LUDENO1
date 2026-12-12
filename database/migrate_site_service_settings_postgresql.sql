-- Ejecutar una sola vez dentro de la base general existente.
CREATE TABLE IF NOT EXISTS site_settings (
  setting_key VARCHAR(80) PRIMARY KEY,
  setting_value TEXT,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
INSERT INTO site_settings (setting_key, setting_value) VALUES ('color_palette', 'ludeno')
ON CONFLICT (setting_key) DO NOTHING;
