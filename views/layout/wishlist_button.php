<?php
$wishAction = $isWished ? 'Remove from wishlist' : 'Save to wishlist';
?>
<form action="<?= url('actions/toggle_wishlist_action.php') ?>" method="POST" class="product-image-wish">
    <?= csrf_field() ?>
    <input type="hidden" name="product_id" value="<?= $wishProductId ?>">
    <button type="submit" class="pd-wish-button<?= $isWished ? ' is-saved' : '' ?>"
            aria-pressed="<?= $isWished ? 'true' : 'false' ?>" title="<?= e($wishAction) ?>">
        <span class="material-symbols-outlined" aria-hidden="true">favorite</span>
        <span class="visually-hidden"><?= e($wishAction . ': ' . $wishProductTitle) ?></span>
    </button>
</form>
