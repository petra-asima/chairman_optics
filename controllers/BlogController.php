<?php
// Controller: the Blog. Visitors read published posts; Optometrists and the
// Admin write them (eye-health advice should come from the clinician).
// [Confirm with the owner who may write posts.]
require_once __DIR__ . '/../classes/BlogClass.php';
require_once __DIR__ . '/../classes/AuditClass.php';

class BlogController
{
    private $blog;

    public function __construct()
    {
        $this->blog = new BlogClass();
    }

    // ---------- Public ----------

    /** @param int $limit 0 = all */
    public function getPublishedPosts(int $limit = 0): array
    {
        // The home page shows the latest posts, so a database problem here
        // (e.g. before database/update_public_pages.sql is run) must not
        // stop the whole page: it is logged and the blog section is left out.
        try {
            return $this->blog->getPublishedPosts($limit);
        } catch (mysqli_sql_exception $ex) {
            log_error('Blog posts could not be loaded: ' . $ex->getMessage());
            return [];
        }
    }

    /** A published post for visitors. @return array|false */
    public function getPublishedPost(int $postId)
    {
        return $this->blog->getPost($postId, true);
    }

    /**
     * A post body as safe HTML: escaped first, then each block of text
     * becomes a paragraph. Staff type plain text, so no HTML from a post
     * can ever reach the page.
     */
    public static function bodyHtml(string $body): string
    {
        $html = '';
        foreach (preg_split("/\R{2,}/", trim($body)) as $block) {
            $html .= '<p>' . nl2br(e(trim($block))) . '</p>';
        }
        return $html;
    }

    /** About how long a post takes to read (200 words a minute). */
    public static function readingMinutes(string $body): int
    {
        return max(1, (int) ceil(str_word_count($body) / 200));
    }

    public static function coverPath(array $post): ?string
    {
        $path = $post['post_image'] ?? '';
        if (!preg_match('~^images/site/[a-z0-9-]+\.(?:jpg|webp|png)$~D', $path) || !is_file(__DIR__ . '/../' . $path)) {
            return null;
        }
        return $path;
    }

    // ---------- Staff ----------

    public function getAllPosts(): array
    {
        return $this->blog->getAllPosts();
    }

    /** Any post, drafts too, for the edit form. @return array|false */
    public function getPost(int $postId)
    {
        return $this->blog->getPost($postId, false);
    }

    /** Check the post form. @return array field => error */
    public function validatePost(array $data): array
    {
        $errors = [];
        if (mb_strlen($data['post_title']) < 5 || mb_strlen($data['post_title']) > 150) {
            $errors['post_title'] = 'Enter a title of 5 to 150 characters.';
        }
        if (mb_strlen($data['post_summary']) < 20 || mb_strlen($data['post_summary']) > 300) {
            $errors['post_summary'] = 'Enter a summary of 20 to 300 characters. It is shown on the Blog list.';
        }
        if (mb_strlen($data['post_body']) < 100 || mb_strlen($data['post_body']) > 20000) {
            $errors['post_body'] = 'The article must be 100 to 20,000 characters.';
        }
        return $errors;
    }

    /** @return array ['success' => true, 'post_id', 'message'] or ['success' => false, 'errors'] */
    public function addPost(array $data, int $staffId): array
    {
        $errors = $this->validatePost($data);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        $published = $data['is_published'] === '1' ? 1 : 0;
        $newId = $this->blog->addPost($data['post_title'], $data['post_summary'], $data['post_body'], $published, $staffId);
        if ($newId === false) {
            return ['success' => false, 'errors' => ['form' => "We couldn't save the post. Please try again."]];
        }
        (new AuditClass())->log($staffId, 'CREATE', 'Blog post "' . $data['post_title'] . '"' . ($published ? ' (published)' : ' (draft)'),
                                'co_blog_posts', $newId);
        return ['success' => true, 'post_id' => $newId,
                'message' => $published ? 'Post published on the Blog.' : 'Draft saved. It is not on the Blog until you publish it.'];
    }

    public function updatePost(int $postId, array $data, int $staffId): array
    {
        if (!$this->blog->getPost($postId, false)) {
            return ['success' => false, 'errors' => ['form' => 'That post no longer exists.']];
        }
        $errors = $this->validatePost($data);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        $published = $data['is_published'] === '1' ? 1 : 0;
        if (!$this->blog->updatePost($postId, $data['post_title'], $data['post_summary'], $data['post_body'], $published)) {
            return ['success' => false, 'errors' => ['form' => "We couldn't save the post. Please try again."]];
        }
        (new AuditClass())->log($staffId, 'UPDATE', 'Edited blog post "' . $data['post_title'] . '"' . ($published ? ' (published)' : ' (draft)'),
                                'co_blog_posts', $postId);
        return ['success' => true, 'post_id' => $postId, 'message' => $published ? 'Post saved and shown on the Blog.' : 'Saved as a draft (hidden from the Blog).'];
    }

    public function deletePost(int $postId, int $staffId): array
    {
        $post = $this->blog->getPost($postId, false);
        if (!$post || !$this->blog->deletePost($postId)) {
            return ['success' => false, 'message' => 'That post no longer exists.'];
        }
        (new AuditClass())->log($staffId, 'DELETE', 'Deleted blog post "' . $post['post_title'] . '"', 'co_blog_posts', $postId);
        return ['success' => true, 'message' => 'Post "' . $post['post_title'] . '" deleted.'];
    }
}
