-- The image bytes for new MySQL uploads are stored in this table.
-- The application creates it automatically on the first image upload.
CREATE TABLE IF NOT EXISTS project_images (
    id CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    mime VARCHAR(32) NOT NULL,
    content LONGBLOB NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
