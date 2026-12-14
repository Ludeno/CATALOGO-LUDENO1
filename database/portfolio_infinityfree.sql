-- Base de datos del catálogo digital Lúdeno
-- Crea el primer usuario administrativo con scripts/create_admin.php después de importar.

SET NAMES utf8mb4;

DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS mixed_quote_media;
DROP TABLE IF EXISTS mixed_quote_items;
DROP TABLE IF EXISTS mixed_quotes;
DROP TABLE IF EXISTS project_proposals;
DROP TABLE IF EXISTS projects;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS site_settings;

CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(80) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(120) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE site_settings (
  setting_key VARCHAR(80) NOT NULL PRIMARY KEY,
  setting_value TEXT NULL,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO site_settings (setting_key, setting_value) VALUES ('color_palette', 'ludeno');

CREATE TABLE categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL UNIQUE,
  slug VARCHAR(90) NOT NULL UNIQUE,
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  display_row INT UNSIGNED NOT NULL DEFAULT 0,
  display_column INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE projects (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NULL,
  title VARCHAR(150) NOT NULL,
  slug VARCHAR(180) NOT NULL UNIQUE,
  room VARCHAR(100) NOT NULL DEFAULT 'Cocina',
  short_description VARCHAR(255) NOT NULL,
  description TEXT NOT NULL,
  image_url VARCHAR(500) NOT NULL,
  proposal_one_url VARCHAR(500) NULL,
  proposal_two_url VARCHAR(500) NULL,
  project_url VARCHAR(500) NULL,
  technologies VARCHAR(255) NULL,
  price DECIMAL(12,2) NOT NULL DEFAULT 0,
  price_current DECIMAL(12,2) NULL,
  price_proposal_one DECIMAL(12,2) NULL,
  price_proposal_two DECIMAL(12,2) NULL,
  quote_reference VARCHAR(160) NULL,
  client_name VARCHAR(160) NULL,
  client_phone VARCHAR(40) NULL,
  public_token CHAR(64) NULL UNIQUE,
  currency VARCHAR(10) NOT NULL DEFAULT 'Bs',
  sort_order INT UNSIGNED NOT NULL DEFAULT 0,
  featured TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_project_category
    FOREIGN KEY (category_id) REFERENCES categories(id)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL,
  subject VARCHAR(180) NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO categories (name, slug) VALUES
('Cocinas', 'cocinas'),
('Salas', 'salas'),
('Dormitorios', 'dormitorios'),
('Muebles especiales', 'muebles-especiales');

INSERT INTO projects (
  category_id, title, slug, room, short_description, description,
  image_url, proposal_one_url, proposal_two_url, technologies,
  price, currency, featured
) VALUES
(
  1, 'Mueble de cocina América', 'mueble-cocina-america', 'Cocina',
  'Diseño de mueble de cocina con acabados cálidos.',
  'Propuesta de diseño para cocina América, comparando el estado actual con dos alternativas de acabado.',
  'https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?auto=format&fit=crop&w=1000&q=85',
  'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1000&q=85',
  'https://images.unsplash.com/photo-1600566753190-17f0baa2a6c3?auto=format&fit=crop&w=1000&q=85',
  'Melamina, iluminación LED', 2350, 'Bs', 1
),
(
  1, 'Cocina área de bar', 'cocina-area-bar', 'Área de bar',
  'Mueble de cocina para área de bar.',
  'Propuesta funcional para aprovechar el área de bar con almacenamiento y una barra integrada.',
  'https://images.unsplash.com/photo-1556912167-f556f1f39fdf?auto=format&fit=crop&w=1000&q=85',
  'https://images.unsplash.com/photo-1556910103-1c02745aae4d?auto=format&fit=crop&w=1000&q=85',
  'https://images.unsplash.com/photo-1556911220-bff31c812dba?auto=format&fit=crop&w=1000&q=85',
  'Melamina, granito', 1050, 'Bs', 1
),
(
  2, 'Mueble esquinero para sala', 'mueble-esquinero-sala', 'Sala',
  'Mueble esquinero para planta baja.',
  'Diseño de mueble esquinero con nichos decorativos e iluminación cálida.',
  'https://images.unsplash.com/photo-1618221195710-dd6b41faaea6?auto=format&fit=crop&w=1000&q=85',
  'https://images.unsplash.com/photo-1616486338812-3dadae4b4ace?auto=format&fit=crop&w=1000&q=85',
  'https://images.unsplash.com/photo-1617104678098-de229db51175?auto=format&fit=crop&w=1000&q=85',
  'MDF, madera, LED', 1950, 'Bs', 1
),
(
  1, 'Despensa de cocina', 'despensa-cocina', 'Cocina',
  'Diseño de despensa para planta baja.',
  'Organización completa para despensa con módulos de almacenamiento de fácil acceso.',
  'https://images.unsplash.com/photo-1556912173-3bb406ef7e77?auto=format&fit=crop&w=1000&q=85',
  'https://images.unsplash.com/photo-1556912167-f556f1f39fdf?auto=format&fit=crop&w=1000&q=85',
  'https://images.unsplash.com/photo-1556910103-1c02745aae4d?auto=format&fit=crop&w=1000&q=85',
  'Melamina', 7380, 'Bs', 0
),
(
  3, 'Mueble para TV moderno', 'mueble-tv-moderno', 'Sala',
  'Diseño para TV moderno para planta baja.',
  'Centro de entretenimiento con almacenamiento, panel decorativo e iluminación indirecta.',
  'https://images.unsplash.com/photo-1593784991095-a205069470b6?auto=format&fit=crop&w=1000&q=85',
  'https://images.unsplash.com/photo-1586023492125-27b2c045efd7?auto=format&fit=crop&w=1000&q=85',
  'https://images.unsplash.com/photo-1618220179428-22790b461013?auto=format&fit=crop&w=1000&q=85',
  'MDF, madera, LED', 2950, 'Bs', 0
);

UPDATE projects
SET price_proposal_one = price, price_proposal_two = price
WHERE price > 0;

CREATE TABLE project_proposals (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT UNSIGNED NOT NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 1,
  image_url VARCHAR(500) NOT NULL,
  price DECIMAL(12,2) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_project_proposals_order (project_id, sort_order),
  CONSTRAINT fk_project_proposals_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO project_proposals (project_id, sort_order, image_url, price)
SELECT id, 1, proposal_one_url, price_proposal_one FROM projects WHERE proposal_one_url IS NOT NULL AND proposal_one_url <> '';
INSERT INTO project_proposals (project_id, sort_order, image_url, price)
SELECT id, 2, proposal_two_url, price_proposal_two FROM projects
WHERE proposal_two_url IS NOT NULL AND proposal_two_url <> '' AND proposal_two_url <> image_url
AND proposal_two_url <> COALESCE(proposal_one_url, '');

CREATE TABLE mixed_quotes (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  client_name VARCHAR(160) NOT NULL,
  client_phone VARCHAR(40) NULL,
  notes TEXT NULL,
  total DECIMAL(12,2) NOT NULL DEFAULT 0,
  status VARCHAR(24) NOT NULL DEFAULT 'draft',
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE mixed_quote_items (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  mixed_quote_id INT UNSIGNED NOT NULL,
  category_id INT UNSIGNED NULL,
  project_id INT UNSIGNED NULL,
  product_name VARCHAR(200) NOT NULL,
  description VARCHAR(255) NULL,
  quote_reference VARCHAR(160) NULL,
  cover_image_url VARCHAR(500) NULL,
  quantity DECIMAL(10,2) NOT NULL DEFAULT 1,
  unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
  sort_order INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_mixed_quote_items_order (mixed_quote_id, sort_order),
  CONSTRAINT fk_mixed_quote_items_quote FOREIGN KEY (mixed_quote_id) REFERENCES mixed_quotes(id) ON DELETE CASCADE,
  CONSTRAINT fk_mixed_quote_items_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  CONSTRAINT fk_mixed_quote_items_project FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE mixed_quote_media (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  mixed_quote_id INT UNSIGNED NOT NULL,
  kind VARCHAR(20) NOT NULL DEFAULT 'image',
  image_url VARCHAR(500) NOT NULL,
  price DECIMAL(12,2) NULL,
  sort_order INT UNSIGNED NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_mixed_quote_media_order (mixed_quote_id, sort_order),
  CONSTRAINT fk_mixed_quote_media_quote FOREIGN KEY (mixed_quote_id) REFERENCES mixed_quotes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
