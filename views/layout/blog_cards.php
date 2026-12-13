<?php
// A row of blog post cards, used by the Blog page and the home page.
// Set $blogPosts (rows from BlogController::getPublishedPosts) first.
?>
<ul class="blog-cards">
    <?php foreach ($blogPosts as $post): ?>
        <li>
            <a href="<?= url('views/blog.php?id=' . (int) $post['post_id']) ?>" class="blog-card">
                <span class="material-symbols-outlined blog-card-icon" aria-hidden="true">article</span>
                <p class="blog-card-date"><?= e(date('j F Y', strtotime($post['published_at']))) ?></p>
                <h3><?= e($post['post_title']) ?></h3>
                <p><?= e($post['post_summary']) ?></p>
                <span class="service-more">Read article <span aria-hidden="true">&rarr;</span></span>
            </a>
        </li>
    <?php endforeach; ?>
</ul>
