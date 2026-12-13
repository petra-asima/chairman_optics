<?php
// "Share" buttons for a product or an article: WhatsApp (the most used in
// Ghana), Facebook, and "Copy link". They are plain links to each site's
// public share page, so no outside code is loaded into our pages.
// Set $sharePath (e.g. 'views/single_product.php?id=5') and $shareTitle first.
$shareUrl = site_link($sharePath);
?>
<div class="share-buttons">
    <span class="share-label">Share:</span>
    <a href="https://wa.me/?text=<?= rawurlencode($shareTitle . ' ' . $shareUrl) ?>" target="_blank" rel="noopener" class="share-link">
        <span class="material-symbols-outlined" aria-hidden="true">chat</span> WhatsApp
    </a>
    <a href="https://www.facebook.com/sharer/sharer.php?u=<?= rawurlencode($shareUrl) ?>" target="_blank" rel="noopener" class="share-link">
        <span class="material-symbols-outlined" aria-hidden="true">thumb_up</span> Facebook
    </a>
    <button type="button" class="share-link js-copy-link" data-url="<?= e($shareUrl) ?>">
        <span class="material-symbols-outlined" aria-hidden="true">link</span> <span class="js-copy-label">Copy link</span>
    </button>
</div>
