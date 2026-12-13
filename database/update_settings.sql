-- Run this ONCE on a database created before the Business Settings page
-- (the school server and your laptop). It adds the co_settings table.
-- New installs from chairmanoptics.sql already have it.
-- The table starts empty: every setting keeps its current value until the
-- Admin saves the Business Settings page.
-- phpMyAdmin: choose the database, open the SQL tab, paste, Go.

CREATE TABLE IF NOT EXISTS co_settings (
    setting_key   VARCHAR(50) PRIMARY KEY,
    setting_value TEXT        NOT NULL,
    updated_by    INT         NULL,
    updated_at    DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (updated_by) REFERENCES co_staff(staff_id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
