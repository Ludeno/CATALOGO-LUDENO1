-- Ejecutar una sola vez sobre la base PostgreSQL existente.
CREATE TABLE IF NOT EXISTS project_proposals (
  id BIGSERIAL PRIMARY KEY,
  project_id BIGINT NOT NULL REFERENCES projects(id) ON DELETE CASCADE,
  sort_order INTEGER NOT NULL DEFAULT 1,
  image_url VARCHAR(500) NOT NULL,
  price NUMERIC(12,2),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX IF NOT EXISTS idx_project_proposals_order ON project_proposals(project_id, sort_order);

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
