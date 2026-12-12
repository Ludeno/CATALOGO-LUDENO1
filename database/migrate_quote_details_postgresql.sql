-- Ejecutar una sola vez sobre una base de datos existente.
ALTER TABLE projects
  ADD COLUMN IF NOT EXISTS price_current NUMERIC(12,2),
  ADD COLUMN IF NOT EXISTS price_proposal_one NUMERIC(12,2),
  ADD COLUMN IF NOT EXISTS price_proposal_two NUMERIC(12,2),
  ADD COLUMN IF NOT EXISTS quote_reference VARCHAR(160);

-- Conserva el precio anterior como valor inicial para ambas propuestas.
UPDATE projects
SET price_proposal_one = price,
    price_proposal_two = price
WHERE price > 0
  AND price_proposal_one IS NULL
  AND price_proposal_two IS NULL;
