-- Limits on tries (wrong passwords, forms sent too often).
-- Import once in phpMyAdmin. Safe to run again: nothing is deleted.
-- (classes/RateLimitClass.php also makes this table if it is missing.)
CREATE TABLE IF NOT EXISTS co_rate_limits (
    try_id     BIGINT AUTO_INCREMENT PRIMARY KEY,
    limit_key  CHAR(64) NOT NULL,                 -- hash of what + who, never readable
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY key_time (limit_key, created_at),
    KEY created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
