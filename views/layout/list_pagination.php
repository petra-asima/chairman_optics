<?php if ($paginationPages > 1): ?>
    <nav class="pagination" aria-label="<?= e($paginationLabel) ?>">
        <?php if ($paginationPage > 2): ?>
            <a href="<?= e($paginationUrl(1)) ?>">First</a>
        <?php endif; ?>
        <?php if ($paginationPage > 1): ?>
            <a href="<?= e($paginationUrl($paginationPage - 1)) ?>" rel="prev">&larr; Previous</a>
        <?php endif; ?>
        <span class="current" aria-current="page">Page <?= $paginationPage ?> of <?= $paginationPages ?></span>
        <?php if ($paginationPage < $paginationPages): ?>
            <a href="<?= e($paginationUrl($paginationPage + 1)) ?>" rel="next">Next &rarr;</a>
        <?php endif; ?>
        <?php if ($paginationPage < $paginationPages - 1): ?>
            <a href="<?= e($paginationUrl($paginationPages)) ?>">Last</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
