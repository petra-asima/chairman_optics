-- Run this ONCE on a database that was created before the public pages
-- module (the school server and your laptop). It adds the Blog and
-- Contact tables. New installs from chairmanoptics.sql already have them.
-- phpMyAdmin: choose the database, open the SQL tab, paste, Go.

CREATE TABLE IF NOT EXISTS co_blog_posts (
    post_id      INT AUTO_INCREMENT PRIMARY KEY,
    post_title   VARCHAR(150) NOT NULL,
    post_summary VARCHAR(300) NOT NULL,              -- shown on the Blog list and home page
    post_body    TEXT         NOT NULL,
    post_image   VARCHAR(255) NULL,
    is_published TINYINT(1)   NOT NULL DEFAULT 0,
    author_id    INT          NULL,                  -- staff member who wrote it
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    published_at DATETIME     NULL,
    FOREIGN KEY (author_id) REFERENCES co_staff(staff_id) ON DELETE SET NULL,
    INDEX idx_post_published (is_published, published_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- co_contact_messages: messages sent with the Contact page form.
-- The front desk reads them and marks them handled.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS co_contact_messages (
    message_id   INT AUTO_INCREMENT PRIMARY KEY,
    sender_name  VARCHAR(100) NOT NULL,
    sender_phone VARCHAR(20)  NULL,
    sender_email VARCHAR(100) NULL,
    subject      VARCHAR(100) NOT NULL,
    message      TEXT         NOT NULL,
    customer_id  INT          NULL,                  -- set when a logged-in customer sends it
    is_handled   TINYINT(1)   NOT NULL DEFAULT 0,
    handled_by   INT          NULL,
    handled_at   DATETIME     NULL,
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES co_customer(customer_id) ON DELETE SET NULL,
    FOREIGN KEY (handled_by)  REFERENCES co_staff(staff_id)       ON DELETE SET NULL,
    INDEX idx_contact_handled (is_handled, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
