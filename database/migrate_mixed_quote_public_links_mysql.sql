-- Ejecutar una sola vez en la base general existente.
ALTER TABLE mixed_quotes ADD COLUMN public_token CHAR(64) NULL;
UPDATE mixed_quotes
SET public_token = SHA2(CONCAT(id, '-', UUID(), '-', RAND()), 256)
WHERE public_token IS NULL OR public_token = '';
CREATE UNIQUE INDEX uq_mixed_quotes_public_token ON mixed_quotes (public_token);
