<?php
// The Blog.
//   blog.php        → every published article
//   blog.php?id=N   → one article (drafts can never be opened here)
require_once __DIR__ . '/../core/core.php';
require_once __DIR__ . '/../controllers/BlogController.php';

$controller = new BlogController();
$post       = false;

if (isset($_GET['id'])) {
    $post = $controller->getPublishedPost((int) $_GET['id']);
    if (!$post) {
        set_flash('error', 'That article was not found.');
        redirect('views/blog.php');
    }
}

$pageTitle       = $post ? $post['post_title'] : 'Blog';
$pageDescription = $post ? $post['post_summary'] : 'Eye-health advice and news from ' . SITE_FULL_NAME . '.';
require __DIR__ . '/layout/header.php';
?>

<?php if (!$post): ?>
    <?php $blogPosts = $controller->getPublishedPosts(); ?>
    <section class="shop-banner">
        <div class="container">
            <h1>Blog</h1>
            <p>Eye-health advice and news from <?= e(SITE_NAME) ?>.</p>
        </div>
    </section>

    <div class="container home-section">
        <?php if (empty($blogPosts)): ?>
            <div class="shop-empty">
                <span class="material-symbols-outlined" aria-hidden="true">article</span>
                <h2>Articles are coming soon</h2>
                <p>Our optometrist is writing the first ones. In the meantime, <a href="<?= url('views/book_appointment.php') ?>">book an eye exam</a> if you have any worries about your sight.</p>
            </div>
        <?php else: ?>
            <?php require __DIR__ . '/layout/blog_cards.php'; ?>
        <?php endif; ?>
    </div>

<?php else: ?>
    <article class="container blog-article">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <ol>
                <li><a href="<?= url('views/blog.php') ?>">Blog</a></li>
                <li aria-current="page"><?= e($post['post_title']) ?></li>
            </ol>
        </nav>
        <header>
            <h1><?= e($post['post_title']) ?></h1>
            <p class="blog-meta">
                <?= e(date('j F Y', strtotime($post['published_at']))) ?>
                <?= $post['staff_fname'] ? '&middot; By ' . e($post['staff_fname'] . ' ' . $post['staff_lname']) : '' ?>
                &middot; <?= BlogController::readingMinutes($post['post_body']) ?> min read
            </p>
            <p class="blog-lead"><?= e($post['post_summary']) ?></p>
            <?php $listenTarget = '#article-text'; require __DIR__ . '/layout/listen_button.php'; ?>
        </header>
        <div class="blog-body" id="article-text">
            <?= BlogController::bodyHtml($post['post_body']) /* escaped inside bodyHtml() */ ?>
        </div>
        <?php $sharePath = 'views/blog.php?id=' . (int) $post['post_id']; $shareTitle = $post['post_title']; require __DIR__ . '/layout/share_buttons.php'; ?>
        <aside class="blog-note">
            <span class="material-symbols-outlined" aria-hidden="true">info</span>
            <p>This article is general advice, not a diagnosis. If you are worried about your eyes,
               <a href="<?= url('views/book_appointment.php') ?>">book an eye exam</a> or call us on <?= e(SITE_PHONE) ?>.</p>
        </aside>
        <p><a href="<?= url('views/blog.php') ?>">&larr; All articles</a></p>
    </article>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
