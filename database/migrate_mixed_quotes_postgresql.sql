-- Ejecutar una sola vez en la misma base general del catálogo.
CREATE TABLE IF NOT EXISTS mixed_quotes (
  id BIGSERIAL PRIMARY KEY,
  client_name VARCHAR(160) NOT NULL,
  client_phone VARCHAR(40),
  public_token CHAR(64) UNIQUE,
  notes TEXT,
  total NUMERIC(12,2) NOT NULL DEFAULT 0,
  status VARCHAR(24) NOT NULL DEFAULT 'draft',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS mixed_quote_items (
  id BIGSERIAL PRIMARY KEY,
  mixed_quote_id BIGINT NOT NULL REFERENCES mixed_quotes(id) ON DELETE CASCADE,
  category_id BIGINT REFERENCES categories(id) ON DELETE SET NULL,
  project_id BIGINT REFERENCES projects(id) ON DELETE SET NULL,
  product_name VARCHAR(200) NOT NULL,
  description VARCHAR(255),
  quantity NUMERIC(10,2) NOT NULL DEFAULT 1,
  unit_price NUMERIC(12,2) NOT NULL DEFAULT 0,
  sort_order INTEGER NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_mixed_quote_items_order ON mixed_quote_items(mixed_quote_id, sort_order);
