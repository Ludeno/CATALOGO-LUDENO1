-- Catalogo Ludeno Pro schema.
-- Import into a NEW, empty database. This script does not drop or alter legacy tables.
-- CLI example: mysql -u USER -p DATABASE_NAME < portfolio_pro.sql
-- In phpMyAdmin, select/create the empty database before importing this file.
-- Demo account: username "admin", email "admin@ludeno.test",
-- password "LudenoDemo#2026!" (must be changed before production use).

SET NAMES utf8mb4;
SET time_zone = '+00:00';

CREATE TABLE roles (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(40) NOT NULL,
    label VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_roles_name (name),
    KEY idx_roles_deleted_at (deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE users (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    role_id INT UNSIGNED NOT NULL,
    full_name VARCHAR(120) NOT NULL,
    username VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    is_active TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
    must_change_password TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
    failed_login_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME NULL,
    last_login_at DATETIME NULL,
    password_changed_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_users_username (username),
    UNIQUE KEY uq_users_email (email),
    KEY idx_users_role_active (role_id, is_active, deleted_at),
    KEY idx_users_locked_until (locked_until),
    KEY idx_users_deleted_at (deleted_at),
    CONSTRAINT fk_users_role
        FOREIGN KEY (role_id) REFERENCES roles (id)
        ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE password_resets (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_password_resets_token_hash (token_hash),
    KEY idx_password_resets_user_expiry (user_id, expires_at),
    KEY idx_password_resets_expiry (expires_at),
    CONSTRAINT fk_password_resets_user
        FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categories (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    description VARCHAR(500) NULL,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    is_active TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categories_name (name),
    UNIQUE KEY uq_categories_slug (slug),
    KEY idx_categories_active_order (is_active, deleted_at, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE projects (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    category_id INT UNSIGNED NOT NULL,
    created_by_user_id INT UNSIGNED NULL,
    updated_by_user_id INT UNSIGNED NULL,
    slug VARCHAR(180) NOT NULL,
    title VARCHAR(150) NOT NULL,
    short_description VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    client_name VARCHAR(160) NULL,
    room VARCHAR(100) NULL,
    technologies VARCHAR(500) NULL,
    price DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    currency VARCHAR(10) NOT NULL DEFAULT 'Bs',
    status ENUM('draft', 'published', 'archived') NOT NULL DEFAULT 'draft',
    is_featured TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    published_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_projects_slug (slug),
    KEY idx_projects_category_status (category_id, status, deleted_at),
    KEY idx_projects_catalog (status, deleted_at, sort_order, id),
    KEY idx_projects_featured (is_featured, status, deleted_at, sort_order),
    KEY idx_projects_client_name (client_name),
    KEY idx_projects_created_by (created_by_user_id),
    KEY idx_projects_updated_by (updated_by_user_id),
    CONSTRAINT fk_projects_category
        FOREIGN KEY (category_id) REFERENCES categories (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_projects_created_by
        FOREIGN KEY (created_by_user_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT fk_projects_updated_by
        FOREIGN KEY (updated_by_user_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE project_images (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    project_id INT UNSIGNED NOT NULL,
    storage_path VARCHAR(500) NOT NULL,
    alt_text VARCHAR(255) NOT NULL,
    mime_type VARCHAR(100) NOT NULL,
    file_size_bytes BIGINT UNSIGNED NULL,
    width_px INT UNSIGNED NULL,
    height_px INT UNSIGNED NULL,
    is_cover TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
    sort_order INT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_project_images_gallery (project_id, deleted_at, is_cover, sort_order),
    KEY idx_project_images_path (storage_path(191)),
    CONSTRAINT fk_project_images_project
        FOREIGN KEY (project_id) REFERENCES projects (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tags (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(80) NOT NULL,
    slug VARCHAR(100) NOT NULL,
    is_active TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tags_name (name),
    UNIQUE KEY uq_tags_slug (slug),
    KEY idx_tags_active_deleted (is_active, deleted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE project_tags (
    project_id INT UNSIGNED NOT NULL,
    tag_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (project_id, tag_id),
    KEY idx_project_tags_tag (tag_id, project_id),
    CONSTRAINT fk_project_tags_project
        FOREIGN KEY (project_id) REFERENCES projects (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_project_tags_tag
        FOREIGN KEY (tag_id) REFERENCES tags (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE messages (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(190) NOT NULL,
    subject VARCHAR(180) NOT NULL,
    message TEXT NOT NULL,
    status ENUM('new', 'read', 'responded') NOT NULL DEFAULT 'new',
    client_ip VARCHAR(45) NULL,
    user_agent VARCHAR(512) NULL,
    read_at DATETIME NULL,
    responded_at DATETIME NULL,
    responded_by_user_id INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_messages_status_created (status, created_at),
    KEY idx_messages_email (email),
    KEY idx_messages_deleted_at (deleted_at),
    KEY idx_messages_responded_by (responded_by_user_id),
    CONSTRAINT fk_messages_responded_by
        FOREIGN KEY (responded_by_user_id) REFERENCES users (id)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO roles (id, name, label) VALUES
    (1, 'admin', 'Administrador'),
    (2, 'editor', 'Editor'),
    (3, 'viewer', 'Solo lectura');

INSERT INTO users (
    id, role_id, full_name, username, email, password_hash,
    is_active, must_change_password, password_changed_at
) VALUES (
    1, 1, 'Administrador Lúdeno', 'admin', 'admin@ludeno.test',
    '$2y$10$iQKE6.btfxmvcE.OzWH4NOhPEwKxLWhOxjChKuPgVj8LjlKTCDCVy',
    1, 1, CURRENT_TIMESTAMP
);

INSERT INTO categories (id, name, slug, description, sort_order) VALUES
    (1, 'Cocinas', 'cocinas', 'Diseños de cocina personalizados.', 10),
    (2, 'Salas', 'salas', 'Muebles y soluciones para salas.', 20),
    (3, 'Dormitorios', 'dormitorios', 'Closets y muebles de dormitorio.', 30);

INSERT INTO projects (
    id, category_id, created_by_user_id, updated_by_user_id, slug, title,
    short_description, description, client_name, room, technologies,
    price, currency, status, is_featured, sort_order, published_at
) VALUES
    (
        1, 1, 1, 1, 'cocina-moderna-america', 'Cocina moderna América',
        'Cocina a medida con acabados cálidos y almacenamiento integrado.',
        'Propuesta de cocina personalizada con superficies de trabajo amplias, almacenamiento organizado y detalles de iluminación.',
        'Residencia América', 'Cocina', 'Melamina, iluminación LED',
        2350.00, 'Bs', 'published', 1, 10, CURRENT_TIMESTAMP
    ),
    (
        2, 2, 1, 1, 'mueble-tv-minimalista', 'Mueble para TV minimalista',
        'Centro de entretenimiento limpio y funcional para la sala.',
        'Diseño de mueble para TV con líneas sencillas, espacios de guardado y acabados coordinados con el ambiente.',
        'Residencia Central', 'Sala', 'Melamina, herrajes de cierre suave',
        1950.00, 'Bs', 'published', 0, 20, CURRENT_TIMESTAMP
    ),
    (
        3, 3, 1, 1, 'closet-madera-natural', 'Closet en madera natural',
        'Almacenamiento a medida con distribución interior práctica.',
        'Propuesta de closet con módulos configurables, cajones y espacio para colgar prendas.',
        'Residencia Norte', 'Dormitorio', 'Melamina, perfiles de aluminio',
        2950.00, 'Bs', 'published', 0, 30, CURRENT_TIMESTAMP
    );

-- Example paths only; replace them with files that exist in assets/uploads/.
INSERT INTO project_images (
    project_id, storage_path, alt_text, mime_type, is_cover, sort_order
) VALUES
    (1, 'assets/uploads/portfolio-pro/cocina-america-cover.webp', 'Vista general de la cocina moderna América.', 'image/webp', 1, 10),
    (1, 'assets/uploads/portfolio-pro/cocina-america-detalle.webp', 'Detalle de los acabados de la cocina América.', 'image/webp', 0, 20),
    (2, 'assets/uploads/portfolio-pro/sala-mueble-tv-cover.webp', 'Vista general del mueble para TV.', 'image/webp', 1, 10),
    (2, 'assets/uploads/portfolio-pro/sala-mueble-tv-detalle.webp', 'Detalle de almacenamiento del mueble para TV.', 'image/webp', 0, 20),
    (3, 'assets/uploads/portfolio-pro/closet-madera-cover.webp', 'Vista general del closet en madera natural.', 'image/webp', 1, 10),
    (3, 'assets/uploads/portfolio-pro/closet-madera-detalle.webp', 'Detalle de los módulos interiores del closet.', 'image/webp', 0, 20);

INSERT INTO tags (id, name, slug) VALUES
    (1, 'Minimalista', 'minimalista'),
    (2, 'Madera natural', 'madera-natural'),
    (3, 'Iluminación LED', 'iluminacion-led');

INSERT INTO project_tags (project_id, tag_id) VALUES
    (1, 2),
    (1, 3),
    (2, 1),
    (3, 2);
