<?php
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
$pageImage = $post ? BlogController::coverPath($post) : null;
$postVideo = $post ? BlogController::videoPath($post) : null;
require __DIR__ . '/layout/header.php';
?>

<?php if (!$post): ?>
    <?php
    $blogPosts = $controller->getPublishedPosts();
    $leadPost = array_shift($blogPosts);
    ?>
    <section class="blog-masthead">
        <div class="container">
            <h1>Blog</h1>
        </div>
    </section>

    <div class="container blog-index">
        <?php if (!$leadPost): ?>
            <div class="shop-empty">
                <span class="material-symbols-outlined" aria-hidden="true">article</span>
                <h2>Articles are coming soon</h2>
                <p>You can <a href="<?= url('views/book_appointment.php') ?>">book an eye exam</a> if you have questions about your sight.</p>
            </div>
        <?php else: ?>
            <?php $leadCover = BlogController::coverPath($leadPost); ?>
            <article class="blog-feature<?= $leadCover ? ' has-cover' : '' ?>">
                <div class="blog-feature-content">
                    <h2><a href="<?= url('views/blog.php?id=' . (int) $leadPost['post_id']) ?>"><?= e($leadPost['post_title']) ?></a></h2>
                    <p><?= e($leadPost['post_summary']) ?></p>
                    <p class="blog-meta">
                        <time datetime="<?= e(date('Y-m-d', strtotime($leadPost['published_at']))) ?>"><?= e(date('j F Y', strtotime($leadPost['published_at']))) ?></time>
                        <span><?= BlogController::videoPath($leadPost) ? 'Video article' : BlogController::readingMinutes($leadPost['post_body']) . ' min read' ?></span>
                    </p>
                </div>
                <?php if ($leadCover): ?>
                    <img class="blog-feature-cover" src="<?= url($leadCover) ?>" alt="" fetchpriority="high" decoding="async">
                <?php endif; ?>
            </article>
            <?php if ($blogPosts): ?>
                <section class="blog-more" aria-labelledby="blog-library-title">
                    <h2 id="blog-library-title">More articles</h2>
                    <?php require __DIR__ . '/layout/blog_cards.php'; ?>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </div>

<?php else: ?>
    <article class="container blog-article">
        <a class="blog-back" href="<?= url('views/blog.php') ?>">&larr; All articles</a>
        <header class="blog-article-header<?= $pageImage ? ' has-cover' : '' ?>">
            <div class="blog-article-intro">
                <p class="blog-meta">
                    <time datetime="<?= e(date('Y-m-d', strtotime($post['published_at']))) ?>"><?= e(date('j F Y', strtotime($post['published_at']))) ?></time>
                    <span><?= BlogController::readingMinutes($post['post_body']) ?> min read</span>
                </p>
                <h1><?= e($post['post_title']) ?></h1>
                <p class="blog-lead"><?= e($post['post_summary']) ?></p>
                <?php if ($post['staff_fname']): ?>
                    <p class="blog-byline">By <?= e($post['staff_fname'] . ' ' . $post['staff_lname']) ?></p>
                <?php endif; ?>
            </div>
            <?php if ($pageImage): ?>
                <img class="blog-article-cover" src="<?= url($pageImage) ?>" alt="" fetchpriority="high" decoding="async">
            <?php endif; ?>
        </header>
        <div class="blog-reading-layout">
            <div>
                <?php if ($postVideo): ?>
                    <video class="blog-article-video" src="<?= e(url($postVideo)) ?>" controls preload="metadata" playsinline aria-label="<?= e($post['post_title'] . ' video') ?>"></video>
                <?php endif; ?>
                <?php $listenTarget = '#article-text'; require __DIR__ . '/layout/listen_button.php'; ?>
                <div class="blog-body" id="article-text">
                    <?= BlogController::bodyHtml($post['post_body'])   ?>
                </div>
                <?php $sharePath = 'views/blog.php?id=' . (int) $post['post_id']; $shareTitle = $post['post_title']; require __DIR__ . '/layout/share_buttons.php'; ?>
            </div>
            <aside class="blog-note" aria-labelledby="blog-note-title">
                <h2 id="blog-note-title">Questions about your eyes?</h2>
                <p>This article is general information, not personal advice.</p>
                <a class="btn btn-primary" href="<?= url('views/book_appointment.php') ?>">Book an eye exam</a>
            </aside>
        </div>
    </article>
    <?php $blogPosts = array_slice(array_filter($controller->getPublishedPosts(4), fn($entry) => (int) $entry['post_id'] !== (int) $post['post_id']), 0, 3); ?>
    <?php if ($blogPosts): ?>
        <section class="blog-related" aria-labelledby="blog-related-title">
            <div class="container">
                <h2 id="blog-related-title">Keep reading</h2>
                <?php require __DIR__ . '/layout/blog_cards.php'; ?>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/layout/footer.php'; ?>
