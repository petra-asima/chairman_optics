<?php
// A row of blog post cards, used by the Blog page and the home page.
// Set $blogPosts (rows from BlogController::getPublishedPosts) first.
?>
<ul class="blog-cards">
    <?php foreach ($blogPosts as $entry): ?>
        <?php $cover = BlogController::coverPath($entry); ?>
        <li>
            <a href="<?= url('views/blog.php?id=' . (int) $entry['post_id']) ?>" class="blog-card">
                <?php if ($cover): ?>
                    <img class="blog-card-cover" src="<?= url($cover) ?>" alt="" loading="lazy" decoding="async">
                <?php else: ?>
                    <span class="material-symbols-outlined blog-card-icon" aria-hidden="true">article</span>
                <?php endif; ?>
                <div class="blog-card-content">
                    <p class="blog-meta">
                        <time datetime="<?= e(date('Y-m-d', strtotime($entry['published_at']))) ?>"><?= e(date('j F Y', strtotime($entry['published_at']))) ?></time>
                        <span><?= BlogController::readingMinutes($entry['post_body']) ?> min read</span>
                    </p>
                    <h3><?= e($entry['post_title']) ?></h3>
                </div>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
