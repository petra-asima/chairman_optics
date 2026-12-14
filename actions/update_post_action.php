<?php
// Handles the blog post form (views/admin/blog_form.php) when editing a post.
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/BlogController.php';

require_post('views/admin/blog.php');

// Optometrists (and the Admin) write the Blog
require_staff(['Optometrist']);

$postId   = (int) ($_POST['post_id'] ?? 0);
$formPage = 'views/admin/blog_form.php' . ($postId > 0 ? '?id=' . $postId : '');

require_csrf($formPage);

$data = [
    'post_title'   => trim((string) ($_POST['post_title'] ?? '')),
    'post_summary' => trim((string) ($_POST['post_summary'] ?? '')),
    'post_body'    => trim(str_replace("\r\n", "\n", (string) ($_POST['post_body'] ?? ''))),
    'is_published' => (string) ($_POST['is_published'] ?? '0'),
];

$controller = new BlogController();
$result = $controller->updatePost($postId, $data, (int) $_SESSION['staff_id']);

if (!$result['success']) {
    $_SESSION['form_errors'] = $result['errors'];
    set_old($data);
    redirect($formPage);
}

clear_old();
set_flash('success', $result['message']);
redirect('views/admin/blog.php');
