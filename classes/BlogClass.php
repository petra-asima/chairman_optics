<?php
// Model: all SQL for co_blog_posts (the public Blog's articles).
require_once __DIR__ . '/../core/db_class.php';

class BlogClass extends Database
{
    // =================================================================
    // Public pages: published posts only
    // =================================================================

    /** Published posts, newest first. @param int $limit 0 = all */
    public function getPublishedPosts(int $limit = 0): array
    {
        $sql = 'SELECT p.post_id, p.post_title, p.post_summary, p.published_at,
                       s.staff_fname, s.staff_lname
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

    // =================================================================
    // Staff: writing and editing posts
    // =================================================================

    /** Every post, drafts too, newest first. */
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
    public function addPost(string $title, string $summary, string $body, int $published, int $authorId)
    {
        try {
            // published_at is set the first time a post is published
            $stmt = $this->conn->prepare(
                'INSERT INTO co_blog_posts (post_title, post_summary, post_body, is_published, author_id, published_at)
                 VALUES (?, ?, ?, ?, ?, IF(? = 1, NOW(), NULL))'
            );
            $stmt->bind_param('sssiii', $title, $summary, $body, $published, $authorId, $published);
            $stmt->execute();
            $newId = $stmt->insert_id;
            $stmt->close();
            return $newId;
        } catch (mysqli_sql_exception $ex) {
            log_error('addPost failed: ' . $ex->getMessage());
            return false;
        }
    }

    public function updatePost(int $postId, string $title, string $summary, string $body, int $published): bool
    {
        try {
            // Keep the first publishing date; set it if this is the first time
            $stmt = $this->conn->prepare(
                'UPDATE co_blog_posts
                 SET post_title = ?, post_summary = ?, post_body = ?, is_published = ?,
                     published_at = IF(? = 1, COALESCE(published_at, NOW()), published_at)
                 WHERE post_id = ?'
            );
            $stmt->bind_param('sssiii', $title, $summary, $body, $published, $published, $postId);
            $ok = $stmt->execute();
            $stmt->close();
            return $ok;
        } catch (mysqli_sql_exception $ex) {
            log_error('updatePost failed: ' . $ex->getMessage());
            return false;
        }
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
