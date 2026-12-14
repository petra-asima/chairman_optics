<?php
require_once __DIR__ . '/../classes/BlogClass.php';
require_once __DIR__ . '/../classes/AuditClass.php';

class BlogController
{
    private const MEDIA_TYPES = [
        'image/jpeg' => 'media:image',
        'image/png' => 'media:image',
        'image/webp' => 'media:image',
        'video/mp4' => 'media:video',
        'video/webm' => 'media:video',
    ];

    private $blog;

    public function __construct()
    {
        $this->blog = new BlogClass();
    }

    // Public

    /** @param int $limit 0 = all */
    public function getPublishedPosts(int $limit = 0): array
    {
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

    public static function bodyHtml(string $body): string
    {
        $body = str_replace(["\r\n", "\r"], "\n", $body);
        $html = '';
        foreach (preg_split('/\n(?:[ \t]*\n)+/', trim($body)) as $block) {
            $html .= '<p>' . nl2br(e(trim($block))) . '</p>';
        }
        return $html;
    }

    public static function readingMinutes(string $body): int
    {
        return max(1, (int) ceil(str_word_count($body) / 200));
    }

    public static function coverPath(array $post, bool $preview = false): ?string
    {
        $path = $post['post_image'] ?? '';
        if ($path === 'media:image') {
            return self::mediaPath($post, $preview);
        }
        if (!preg_match('~^images/site/[a-z0-9-]+\.(?:jpg|webp|png)$~D', $path) || !is_file(__DIR__ . '/../' . $path)) {
            return null;
        }
        return $path;
    }

    public static function videoPath(array $post, bool $preview = false): ?string
    {
        return ($post['post_image'] ?? '') === 'media:video' ? self::mediaPath($post, $preview) : null;
    }

    private static function mediaPath(array $post, bool $preview): string
    {
        return 'actions/blog_media_action.php?id=' . (int) $post['post_id'] . ($preview ? '&preview=1' : '');
    }

    public function getMedia(int $postId, bool $publishedOnly): ?array
    {
        return $this->blog->getMedia($postId, $publishedOnly);
    }

    public function supportsMedia(): bool
    {
        return $this->blog->supportsMedia();
    }

    // Staff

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
        } elseif (strlen($data['post_body']) > 65535) {
            $errors['post_body'] = 'The article uses too many bytes. Shorten it and try again.';
        }
        return $errors;
    }

    private function readMedia(array $file): ?array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        if (!$this->supportsMedia()) {
            return ['error' => 'Article uploads are unavailable. Ask the administrator to import database/update_blog_media.sql, or save the article without an attachment.'];
        }
        if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            return ['error' => 'The file exceeds the server upload limit. Try a smaller file.'];
        }
        $tmp = $file['tmp_name'] ?? '';
        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp)) {
            return ['error' => 'The upload did not finish. Choose the file again.'];
        }

        $type = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $marker = self::MEDIA_TYPES[$type] ?? null;
        if ($marker === null) {
            return ['error' => 'Upload a JPG, PNG, WebP, MP4, or WebM file.'];
        }
        $isImage = $marker === 'media:image';
        $maxMb = $isImage ? 5 : 12;
        if ($file['size'] > $maxMb * 1024 * 1024) {
            return ['error' => "This file must be {$maxMb} MB or smaller."];
        }
        if ($file['size'] > $this->blog->maxMediaBytes()) {
            return ['error' => 'This file exceeds the database upload limit. Choose a smaller file.'];
        }
        if ($isImage && (@getimagesize($tmp)['mime'] ?? null) !== $type) {
            return ['error' => 'That image could not be read.'];
        }
        $data = file_get_contents($tmp);
        if ($data === false || $data === '') {
            return ['error' => 'The uploaded file could not be read.'];
        }
        return ['marker' => $marker, 'type' => $type, 'data' => $data];
    }

    /** @return array ['success' => true, 'post_id', 'message'] or ['success' => false, 'errors'] */
    public function addPost(array $data, int $staffId, array $file = []): array
    {
        $errors = $this->validatePost($data);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        $media = $this->readMedia($file);
        if (isset($media['error'])) {
            return ['success' => false, 'errors' => ['post_media' => $media['error']]];
        }
        $published = $data['is_published'] === '1' ? 1 : 0;
        $newId = $this->blog->addPost($data['post_title'], $data['post_summary'], $data['post_body'], $published, $staffId, $media);
        if ($newId === false) {
            return ['success' => false, 'errors' => ['form' => "We couldn't save the post. Please try again."]];
        }
        (new AuditClass())->log($staffId, 'CREATE', 'Blog post "' . $data['post_title'] . '"' . ($published ? ' (published)' : ' (draft)'),
                                'co_blog_posts', $newId);
        return ['success' => true, 'post_id' => $newId,
                'message' => $published ? 'Post published on the Blog.' : 'Draft saved. It is not on the Blog until you publish it.'];
    }

    public function updatePost(int $postId, array $data, int $staffId, array $file = []): array
    {
        $post = $this->blog->getPost($postId, false);
        if (!$post) {
            return ['success' => false, 'errors' => ['form' => 'That post no longer exists.']];
        }
        $errors = $this->validatePost($data);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }
        $media = $this->readMedia($file);
        if (isset($media['error'])) {
            return ['success' => false, 'errors' => ['post_media' => $media['error']]];
        }
        $published = $data['is_published'] === '1' ? 1 : 0;
        $removeMedia = ($data['remove_media'] ?? '') === '1' && !empty($post['post_image']);
        if (!$this->blog->updatePost($postId, $data['post_title'], $data['post_summary'], $data['post_body'], $published, $media, $removeMedia)) {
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
