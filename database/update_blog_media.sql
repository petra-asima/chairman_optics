-- Add article media storage. Safe to rerun.
SET @blog_cover_sql = IF(
    EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = 'co_blog_posts' AND COLUMN_NAME = 'post_image'
    ),
    'SELECT 1',
    'ALTER TABLE co_blog_posts ADD COLUMN post_image VARCHAR(255) NULL'
);
PREPARE blog_cover_statement FROM @blog_cover_sql;
EXECUTE blog_cover_statement;
DEALLOCATE PREPARE blog_cover_statement;

CREATE TABLE IF NOT EXISTS co_blog_media (
    post_id      INT          PRIMARY KEY,
    media_type   VARCHAR(20)  NOT NULL,
    media_data   MEDIUMBLOB   NOT NULL,
    FOREIGN KEY (post_id) REFERENCES co_blog_posts(post_id) ON DELETE CASCADE
) ENGINE=InnoDB;
