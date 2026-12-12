-- Ejecutar una sola vez en la base general existente del catálogo.
ALTER TABLE projects
  ADD COLUMN IF NOT EXISTS client_name VARCHAR(160),
  ADD COLUMN IF NOT EXISTS client_phone VARCHAR(40);

CREATE TABLE IF NOT EXISTS mixed_quote_media (
  id BIGSERIAL PRIMARY KEY,
  mixed_quote_id BIGINT NOT NULL REFERENCES mixed_quotes(id) ON DELETE CASCADE,
  kind VARCHAR(20) NOT NULL DEFAULT 'image',
  image_url VARCHAR(500) NOT NULL,
  price NUMERIC(12,2),
  sort_order INTEGER NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_mixed_quote_media_order ON mixed_quote_media(mixed_quote_id, sort_order);
