-- Ejecutar una sola vez sobre la base MySQL existente desde phpMyAdmin.
ALTER TABLE projects
  ADD COLUMN price_current DECIMAL(12,2) NULL AFTER price,
  ADD COLUMN price_proposal_one DECIMAL(12,2) NULL AFTER price_current,
  ADD COLUMN price_proposal_two DECIMAL(12,2) NULL AFTER price_proposal_one,
  ADD COLUMN quote_reference VARCHAR(160) NULL AFTER price_proposal_two;

-- Conserva el precio anterior como valor inicial para ambas propuestas.
UPDATE projects
SET price_proposal_one = price,
    price_proposal_two = price
WHERE price > 0;
