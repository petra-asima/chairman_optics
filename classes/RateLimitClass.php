<?php
// Model: the co_rate_limits table. One row = one try (a wrong password, a
// message sent ...). Used by the helpers in core/security.php.
// Emails and IP addresses are saved as a hash, never as readable text.
require_once __DIR__ . '/../core/db_class.php';

class RateLimitClass extends Database
{
    private const KEEP_HOURS = 24;

    private static bool $tableReady = false;

    public function __construct()
    {
        parent::__construct();

        // Make the table if database/update_security.sql was not imported yet,
        // so the site is never running without its limits
        if (!self::$tableReady) {
            $this->conn->query(
                'CREATE TABLE IF NOT EXISTS co_rate_limits (
                    try_id     BIGINT AUTO_INCREMENT PRIMARY KEY,
                    limit_key  CHAR(64) NOT NULL,
                    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    KEY key_time (limit_key, created_at),
                    KEY created_at (created_at)
                 ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
            );
            self::$tableReady = true;
        }
    }

    public function countTries(string $key, int $seconds): int
    {
        $hash = hash('sha256', $key);
        $stmt = $this->conn->prepare(
            'SELECT COUNT(*) AS total FROM co_rate_limits
             WHERE limit_key = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)'
        );
        $stmt->bind_param('si', $hash, $seconds);
        $stmt->execute();
        $total = (int) $stmt->get_result()->fetch_assoc()['total'];
        $stmt->close();
        return $total;
    }

    public function addTry(string $key): void
    {
        $hash = hash('sha256', $key);
        $stmt = $this->conn->prepare('INSERT INTO co_rate_limits (limit_key) VALUES (?)');
        $stmt->bind_param('s', $hash);
        $stmt->execute();
        $stmt->close();

        // Tidy up old rows now and then
        if (random_int(1, 50) === 1) {
            $this->conn->query('DELETE FROM co_rate_limits WHERE created_at < DATE_SUB(NOW(), INTERVAL ' . self::KEEP_HOURS . ' HOUR)');
        }
    }

    public function clearTries(string $key): void
    {
        $hash = hash('sha256', $key);
        $stmt = $this->conn->prepare('DELETE FROM co_rate_limits WHERE limit_key = ?');
        $stmt->bind_param('s', $hash);
        $stmt->execute();
        $stmt->close();
    }
}
