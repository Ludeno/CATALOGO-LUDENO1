-- Una sola vez, en la misma base general usada por el catálogo.
ALTER TABLE mixed_quote_items
  ADD COLUMN quote_reference VARCHAR(160),
  ADD COLUMN cover_image_url VARCHAR(500);

CREATE TABLE mixed_quote_item_proposals (
  id BIGSERIAL PRIMARY KEY,
  mixed_quote_item_id BIGINT NOT NULL REFERENCES mixed_quote_items(id) ON DELETE CASCADE,
  image_url VARCHAR(500) NOT NULL,
  price NUMERIC(12,2),
  sort_order INTEGER NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX idx_mixed_item_proposals_order ON mixed_quote_item_proposals(mixed_quote_item_id, sort_order);
