-- Run this ONCE on a database created before the e-commerce features module
-- (the school server and your laptop). New installs from chairmanoptics.sql
-- already have all of this.
-- phpMyAdmin: choose the database, open the SQL tab, paste, Go.

-- In person or online (video) appointments
ALTER TABLE co_appointments
    ADD COLUMN visit_type ENUM('In person', 'Online') NOT NULL DEFAULT 'In person' AFTER access_needs,
    ADD COLUMN meeting_link VARCHAR(255) NULL AFTER visit_type;

-- Customer reviews with star ratings (only from people who bought the
-- product; staff approve each one before it is shown)
CREATE TABLE IF NOT EXISTS co_reviews (
    review_id     INT AUTO_INCREMENT PRIMARY KEY,
    product_id    INT           NOT NULL,
    customer_id   INT           NULL,
    reviewer_name VARCHAR(60)   NOT NULL,              -- e.g. "Ama T." (first name and initial only)
    rating        TINYINT       NOT NULL,              -- 1 to 5 stars
    comment       VARCHAR(1000) NOT NULL,
    review_status ENUM('Pending', 'Approved', 'Hidden') NOT NULL DEFAULT 'Pending',
    moderated_by  INT           NULL,
    created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id)   REFERENCES co_products(product_id)   ON DELETE CASCADE,
    FOREIGN KEY (customer_id)  REFERENCES co_customer(customer_id)  ON DELETE SET NULL,
    FOREIGN KEY (moderated_by) REFERENCES co_staff(staff_id)        ON DELETE SET NULL,
    UNIQUE KEY one_review_each (product_id, customer_id),
    INDEX idx_review_status (review_status, product_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Saved frames (wishlist)
CREATE TABLE IF NOT EXISTS co_wishlist (
    customer_id INT      NOT NULL,
    product_id  INT      NOT NULL,
    added_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (customer_id, product_id),
    FOREIGN KEY (customer_id) REFERENCES co_customer(customer_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id)  REFERENCES co_products(product_id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Product page views, for "recommended for you" and the product insights
CREATE TABLE IF NOT EXISTS co_product_views (
    view_id     INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT      NOT NULL,
    customer_id INT      NULL,                          -- NULL for visitors who are not logged in
    viewed_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id)  REFERENCES co_products(product_id)  ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES co_customer(customer_id) ON DELETE SET NULL,
    INDEX idx_views_product (product_id, viewed_at),
    INDEX idx_views_customer (customer_id, viewed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Extra photos for a product (the main photo stays in co_products)
CREATE TABLE IF NOT EXISTS co_product_images (
    image_id   INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT          NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    sort_order INT          NOT NULL DEFAULT 0,
    added_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES co_products(product_id) ON DELETE CASCADE,
    INDEX idx_images_product (product_id, sort_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
