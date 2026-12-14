-- Una sola vez, en la misma base general usada por el catálogo.
ALTER TABLE mixed_quote_items
  ADD COLUMN quote_reference VARCHAR(160) NULL AFTER description,
  ADD COLUMN cover_image_url VARCHAR(500) NULL AFTER quote_reference;

CREATE TABLE mixed_quote_item_proposals (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  mixed_quote_item_id INT UNSIGNED NOT NULL,
  image_url VARCHAR(500) NOT NULL,
  price DECIMAL(12,2) NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_mixed_item_proposals_order (mixed_quote_item_id, sort_order),
  CONSTRAINT fk_mixed_item_proposals_item FOREIGN KEY (mixed_quote_item_id) REFERENCES mixed_quote_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
