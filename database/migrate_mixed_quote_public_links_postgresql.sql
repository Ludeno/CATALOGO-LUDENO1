-- Ejecutar una sola vez en la base general existente.
ALTER TABLE mixed_quotes ADD COLUMN public_token CHAR(64);
UPDATE mixed_quotes
SET public_token = md5(id::text || clock_timestamp()::text || random()::text)
              || md5(random()::text || clock_timestamp()::text || id::text)
WHERE public_token IS NULL OR public_token = '';
CREATE UNIQUE INDEX uq_mixed_quotes_public_token ON mixed_quotes (public_token);
