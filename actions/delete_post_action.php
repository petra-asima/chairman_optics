<?php
// Deletes a blog post (the Delete button on views/admin/blog.php).
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/BlogController.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('views/admin/blog.php');
}

require_staff(['Optometrist']);

if (!csrf_valid()) {
    set_flash('error', 'Your session expired. Please try again.');
    redirect('views/admin/blog.php');
}

$result = (new BlogController())->deletePost((int) ($_POST['post_id'] ?? 0), (int) $_SESSION['staff_id']);
set_flash($result['success'] ? 'success' : 'error', $result['message']);
redirect('views/admin/blog.php');
