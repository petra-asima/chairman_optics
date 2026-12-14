<?php
require_once __DIR__ . '/../../core/core.php';
require_once __DIR__ . '/../../controllers/BlogController.php';
require_staff(['Optometrist']);

$blog = new BlogController();
$post   = isset($_GET['id']) ? $blog->getPost((int) $_GET['id']) : false;
$isEdit = $post !== false;
if (isset($_GET['id']) && !$isEdit) {
    set_flash('error', 'That post no longer exists.');
    redirect('views/admin/blog.php');
}

$errors = get_form_errors();
$values = $_SESSION['old'] ?? ($post ?: []);
$val    = fn(string $key): string => e($values[$key] ?? '');
$currentImage = $isEdit ? BlogController::coverPath($post, true) : null;
$currentVideo = $isEdit ? BlogController::videoPath($post, true) : null;
$mediaAvailable = $blog->supportsMedia();

$pageTitle = $isEdit ? 'Edit Post' : 'Write a Post';
require __DIR__ . '/../layout/admin_header.php';
?>

<p><a href="<?= url('views/admin/blog.php') ?>" class="admin-link-small">&larr; Back to blog posts</a></p>

<?php if (isset($errors['form'])): ?>
    <div class="alert alert-error" role="alert"><?= e($errors['form']) ?></div>
<?php endif; ?>

<form action="<?= url($isEdit ? 'actions/update_post_action.php?id=' . (int) $post['post_id'] : 'actions/add_post_action.php') ?>" method="POST" enctype="multipart/form-data" novalidate class="admin-form blog-form">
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
            <textarea id="post_body" name="post_body" rows="16" aria-describedby="post-body-hint" required><?= $val('post_body') ?></textarea>
            <p class="field-hint" id="post-body-hint">Type or paste your article here. Paragraph breaks are kept, and formatting is pasted as plain text. The article can be up to 20,000 characters.</p>
            <?= field_error($errors, 'post_body') ?>
        </div>

        <div class="form-group">
            <?php if ($mediaAvailable): ?>
                <label for="post_media">Article image or video</label>
            <?php endif; ?>
            <?php if ($currentImage): ?>
                <img class="blog-media-preview" src="<?= e(url($currentImage)) ?>" alt="Current article image">
            <?php elseif ($currentVideo): ?>
                <video class="blog-media-preview" src="<?= e(url($currentVideo)) ?>" controls preload="metadata" playsinline aria-label="Current article video"></video>
            <?php endif; ?>
            <?php if ($mediaAvailable): ?>
                <input type="file" id="post_media" name="post_media" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" aria-describedby="post-media-hint">
                <p class="field-hint" id="post-media-hint">JPG, PNG or WebP up to 5 MB. MP4 or WebM up to 12 MB. A new upload replaces the current one.</p>
            <?php else: ?>
                <p class="field-hint">You can save the article now. Ask the administrator to import <code>database/update_blog_media.sql</code> to enable uploads.</p>
            <?php endif; ?>
            <?= field_error($errors, 'post_media') ?>
            <?php if ($currentImage || $currentVideo): ?>
                <label class="check-label">
                    <input type="checkbox" name="remove_media" value="1" <?= ($values['remove_media'] ?? '') === '1' ? 'checked' : '' ?>>
                    Remove current media
                </label>
            <?php endif; ?>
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
