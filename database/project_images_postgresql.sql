-- Ejecutar una sola vez dentro de la base general existente.
CREATE TABLE IF NOT EXISTS project_images (
  id CHAR(32) PRIMARY KEY,
  mime VARCHAR(32) NOT NULL,
  content_base64 TEXT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
