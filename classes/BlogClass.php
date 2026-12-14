<?php
require_once __DIR__ . '/../core/db_class.php';

class BlogClass extends Database
{
    private ?bool $mediaAvailable = null;

    public function supportsMedia(): bool
    {
        if ($this->mediaAvailable === null) {
            $result = $this->conn->query(
                "SELECT COUNT(*) FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND ((TABLE_NAME = 'co_blog_posts' AND COLUMN_NAME = 'post_image')
                     OR (TABLE_NAME = 'co_blog_media' AND COLUMN_NAME IN ('post_id', 'media_type', 'media_data')))"
            );
            $this->mediaAvailable = (int) $result->fetch_row()[0] === 4;
        }
        return $this->mediaAvailable;
    }

    public function maxMediaBytes(): int
    {
        $packetSize = (int) $this->conn->query('SELECT @@max_allowed_packet')->fetch_row()[0];
        return max(0, $packetSize - 1024);
    }

    // Public pages: published posts only

    /** Published posts, newest first. @param int $limit 0 = all */
    public function getPublishedPosts(int $limit = 0): array
    {
        $sql = 'SELECT p.*, s.staff_fname, s.staff_lname
                FROM co_blog_posts p
                LEFT JOIN co_staff s ON s.staff_id = p.author_id
                WHERE p.is_published = 1
                ORDER BY p.published_at DESC, p.post_id DESC';
        if ($limit > 0) {
            $sql .= ' LIMIT ?';
        }
        $stmt = $this->conn->prepare($sql);
        if ($limit > 0) {
            $stmt->bind_param('i', $limit);
        }
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
        return $rows;
    }

    /** One post. @param bool $publishedOnly true for visitors @return array|false */
    public function getPost(int $postId, bool $publishedOnly)
    {
        $stmt = $this->conn->prepare(
            'SELECT p.*, s.staff_fname, s.staff_lname
             FROM co_blog_posts p
             LEFT JOIN co_staff s ON s.staff_id = p.author_id
             WHERE p.post_id = ?' . ($publishedOnly ? ' AND p.is_published = 1' : '')
        );
        $stmt->bind_param('i', $postId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: false;
    }

    // Staff: writing and editing posts

    public function getAllPosts(): array
    {
        $result = $this->conn->query(
            'SELECT p.post_id, p.post_title, p.is_published, p.created_at, p.published_at,
                    s.staff_fname, s.staff_lname
             FROM co_blog_posts p
             LEFT JOIN co_staff s ON s.staff_id = p.author_id
             ORDER BY p.post_id DESC'
        );
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    /** @return int|false the new post_id */
    public function addPost(string $title, string $summary, string $body, int $published, int $authorId, ?array $media)
    {
        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare(
                'INSERT INTO co_blog_posts (post_title, post_summary, post_body, is_published, author_id, published_at)
                 VALUES (?, ?, ?, ?, ?, IF(? = 1, NOW(), NULL))'
            );
            $stmt->bind_param('sssiii', $title, $summary, $body, $published, $authorId, $published);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            if ($media !== null) {
                $this->saveMedia($newId, $media);
            }
            $this->conn->commit();
            return $newId;
        } catch (mysqli_sql_exception $ex) {
            $this->conn->rollback();
            log_error('addPost failed: ' . $ex->getMessage());
            return false;
        }
    }

    public function updatePost(int $postId, string $title, string $summary, string $body, int $published, ?array $media, bool $removeMedia): bool
    {
        $this->conn->begin_transaction();
        try {
            $stmt = $this->conn->prepare(
                'UPDATE co_blog_posts
                 SET post_title = ?, post_summary = ?, post_body = ?, is_published = ?,
                     published_at = IF(? = 1, COALESCE(published_at, NOW()), published_at)
                 WHERE post_id = ?'
            );
            $stmt->bind_param('sssiii', $title, $summary, $body, $published, $published, $postId);
            $stmt->execute();
            $stmt->close();
            if ($media !== null) {
                $this->saveMedia($postId, $media);
            } elseif ($removeMedia) {
                $this->setMediaMarker($postId, null);
                if ($this->supportsMedia()) {
                    $stmt = $this->conn->prepare('DELETE FROM co_blog_media WHERE post_id = ?');
                    $stmt->bind_param('i', $postId);
                    $stmt->execute();
                    $stmt->close();
                }
            }
            $this->conn->commit();
            return true;
        } catch (mysqli_sql_exception $ex) {
            $this->conn->rollback();
            log_error('updatePost failed: ' . $ex->getMessage());
            return false;
        }
    }

    private function saveMedia(int $postId, array $media): void
    {
        $stmt = $this->conn->prepare(
            'INSERT INTO co_blog_media (post_id, media_type, media_data) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE media_type = VALUES(media_type), media_data = VALUES(media_data)'
        );
        $stmt->bind_param('iss', $postId, $media['type'], $media['data']);
        $stmt->execute();
        $stmt->close();
        $this->setMediaMarker($postId, $media['marker']);
    }

    private function setMediaMarker(int $postId, ?string $marker): void
    {
        $stmt = $this->conn->prepare('UPDATE co_blog_posts SET post_image = ? WHERE post_id = ?');
        $stmt->bind_param('si', $marker, $postId);
        $stmt->execute();
        $stmt->close();
    }

    public function getMedia(int $postId, bool $publishedOnly): ?array
    {
        if (!$this->supportsMedia()) {
            return null;
        }
        $stmt = $this->conn->prepare(
            'SELECT m.media_type, m.media_data
             FROM co_blog_media m JOIN co_blog_posts p ON p.post_id = m.post_id
             WHERE m.post_id = ?' . ($publishedOnly ? ' AND p.is_published = 1' : '')
        );
        $stmt->bind_param('i', $postId);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ?: null;
    }

    public function deletePost(int $postId): bool
    {
        $stmt = $this->conn->prepare('DELETE FROM co_blog_posts WHERE post_id = ?');
        $stmt->bind_param('i', $postId);
        $stmt->execute();
        $deleted = $stmt->affected_rows === 1;
        $stmt->close();
        return $deleted;
    }
}
