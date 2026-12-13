<?php
// Blog Posts: every article, drafts too, with Edit and Delete.
// Visitors only ever see published posts (views/blog.php).
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/BlogController.php';
require_staff(['Optometrist']);

$posts = (new BlogController())->getAllPosts();

$pageTitle = 'Blog Posts';
require __DIR__ . '/../layout/admin_header.php';
?>

<div class="admin-toolbar">
    <p class="admin-intro">
        Eye-health articles for the public Blog. Write in plain text: leave an empty line between paragraphs.
        A draft stays hidden until you tick "Publish".
    </p>
    <a href="<?= url('views/admin/blog_form.php') ?>" class="btn btn-primary btn-small">
        <span class="material-symbols-outlined" aria-hidden="true">edit_note</span> Write a Post
    </a>
</div>

<div class="admin-panel">
    <?php if (empty($posts)): ?>
        <p class="admin-empty">No posts yet. The Blog page tells visitors that articles are coming soon.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col">Title</th>
                        <th scope="col">Status</th>
                        <th scope="col">Written by</th>
                        <th scope="col">Date</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($posts as $p): ?>
                        <tr>
                            <td><strong><?= e($p['post_title']) ?></strong></td>
                            <td>
                                <?php if ((int) $p['is_published'] === 1): ?>
                                    <span class="badge badge-success">Published</span>
                                <?php else: ?>
                                    <span class="badge badge-warning">Draft</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $p['staff_fname'] ? e($p['staff_fname'] . ' ' . $p['staff_lname']) : '<span class="muted">-</span>' ?></td>
                            <td><?= e(date('d M Y', strtotime($p['published_at'] ?? $p['created_at']))) ?></td>
                            <td class="admin-actions">
                                <?php if ((int) $p['is_published'] === 1): ?>
                                    <a href="<?= url('views/blog.php?id=' . (int) $p['post_id']) ?>" target="_blank" rel="noopener" class="btn btn-outline btn-small">View</a>
                                <?php endif; ?>
                                <a href="<?= url('views/admin/blog_form.php?id=' . (int) $p['post_id']) ?>" class="btn btn-outline btn-small">Edit</a>
                                <form action="<?= url('actions/delete_post_action.php') ?>" method="POST"
                                      data-confirm="Delete the post &quot;<?= e($p['post_title']) ?>&quot;? This cannot be undone.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="post_id" value="<?= (int) $p['post_id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-small">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../layout/admin_footer.php'; ?>
