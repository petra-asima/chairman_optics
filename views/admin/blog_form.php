<?php
// Write or edit a blog post.
//   blog_form.php        → a new post
//   blog_form.php?id=N   → edit post N
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/BlogController.php';
require_staff(['Optometrist']);

$post   = isset($_GET['id']) ? (new BlogController())->getPost((int) $_GET['id']) : false;
$isEdit = $post !== false;
if (isset($_GET['id']) && !$isEdit) {
    set_flash('error', 'That post no longer exists.');
    redirect('views/admin/blog.php');
}

$errors = get_form_errors();
$values = $_SESSION['old'] ?? ($post ?: []);
$val    = fn(string $key): string => e($values[$key] ?? '');

$pageTitle = $isEdit ? 'Edit Post' : 'Write a Post';
require __DIR__ . '/../layout/admin_header.php';
?>

<p><a href="<?= url('views/admin/blog.php') ?>" class="admin-link-small">&larr; Back to blog posts</a></p>

<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<form action="<?= url($isEdit ? 'actions/update_post_action.php' : 'actions/add_post_action.php') ?>" method="POST" novalidate class="admin-form blog-form">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="post_id" value="<?= (int) $post['post_id'] ?>">
    <?php endif; ?>

    <fieldset class="admin-panel">
        <legend><?= $isEdit ? 'Edit post' : 'New post' ?></legend>

        <div class="form-group">
            <label for="post_title">Title <span class="required">*</span></label>
            <input type="text" id="post_title" name="post_title" value="<?= $val('post_title') ?>" maxlength="150" required>
            <?= field_error($errors, 'post_title') ?>
        </div>

        <div class="form-group">
            <label for="post_summary">Summary <span class="required">*</span></label>
            <textarea id="post_summary" name="post_summary" rows="2" maxlength="300" required><?= $val('post_summary') ?></textarea>
            <p class="field-hint">One or two sentences, shown on the Blog list and the home page.</p>
            <?= field_error($errors, 'post_summary') ?>
        </div>

        <div class="form-group">
            <label for="post_body">Article <span class="required">*</span></label>
            <textarea id="post_body" name="post_body" rows="16" maxlength="20000" required><?= $val('post_body') ?></textarea>
            <p class="field-hint">Plain text. Leave an empty line between paragraphs. Links and formatting are not supported, to keep the site safe.</p>
            <?= field_error($errors, 'post_body') ?>
        </div>

        <div class="form-group">
            <label class="check-label">
                <input type="checkbox" name="is_published" value="1" <?= ($values['is_published'] ?? '0') == '1' ? 'checked' : '' ?>>
                Publish on the Blog (untick to keep it as a hidden draft)
            </label>
        </div>

        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Save Post' ?></button>
    </fieldset>
</form>

<?php
clear_old();
require __DIR__ . '/../layout/admin_footer.php';
?>
