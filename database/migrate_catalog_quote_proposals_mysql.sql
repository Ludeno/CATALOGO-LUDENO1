-- Ejecutar una sola vez sobre la base MySQL existente.
CREATE TABLE IF NOT EXISTS project_proposals (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT UNSIGNED NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 1,
  image_url VARCHAR(500) NOT NULL,
  price DECIMAL(12,2) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_project_proposals_order (project_id, sort_order),
  CONSTRAINT fk_project_proposals_project
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Importa las dos propuestas que ya existían en cada proyecto.
INSERT INTO project_proposals (project_id, sort_order, image_url, price)
SELECT p.id, 1, p.proposal_one_url, p.price_proposal_one
FROM projects p
WHERE p.proposal_one_url IS NOT NULL AND p.proposal_one_url <> ''
  AND NOT EXISTS (SELECT 1 FROM project_proposals q WHERE q.project_id = p.id AND q.sort_order = 1);

INSERT INTO project_proposals (project_id, sort_order, image_url, price)
SELECT p.id, 2, p.proposal_two_url, p.price_proposal_two
FROM projects p
WHERE p.proposal_two_url IS NOT NULL AND p.proposal_two_url <> ''
  AND p.proposal_two_url <> p.image_url
  AND p.proposal_two_url <> COALESCE(p.proposal_one_url, '')
  AND NOT EXISTS (SELECT 1 FROM project_proposals q WHERE q.project_id = p.id AND q.sort_order = 2);
